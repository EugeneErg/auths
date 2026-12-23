<?php

declare(strict_types=1);

namespace EugeneErg\Auths\OAuth;

use DateInterval;
use EugeneErg\Auths\Exceptions\VerificationFailedException;
use EugeneErg\Auths\Proof;
use EugeneErg\Auths\ValueObjects\Action;
use EugeneErg\Auths\ValueObjects\ProviderType;
use EugeneErg\Auths\ValueObjects\UserId;
use Psr\Clock\ClockInterface;
use SensitiveParameter;

/**
 * Proves that somebody owns an account at an OAuth provider. One object serves one provider, and every provider must
 * have a redirect URI of its own, so that the answer of one is never taken for the answer of another.
 */
final readonly class OAuth
{
    public function __construct(
        private ProviderType $type,
        private OAuthProviderInterface $provider,
        private AuthorizationRepositoryInterface $authorizations,
        private ClockInterface $clock,
        private DateInterval $ttl = new DateInterval('PT10M'),
    ) {
    }

    /**
     * @param string $redirectUri one of the application's own, never taken from the request
     * @param UserId|null $startedBy the signed-in user, when there is one
     */
    public function start(Action $action, string $redirectUri, UserId|null $startedBy = null): StartedAuthorization
    {
        $now = $this->clock->now();
        $state = Pkce::base64Url(random_bytes(32));
        $browserToken = Pkce::base64Url(random_bytes(32));
        $expiresAt = $now->add($this->ttl);

        $this->authorizations->add(new Authorization(
            stateHash: $this->derive('state', $state),
            browserTokenHash: $this->derive('browser', $browserToken),
            type: $this->type,
            action: $action,
            startedBy: $startedBy,
            redirectUri: $redirectUri,
            createdAt: $now,
            expiresAt: $expiresAt,
        ));

        $url = $this->provider->authorizationUrl(new AuthorizationRequest(
            state: $state,
            codeChallenge: Pkce::challenge($this->derive('verifier', $browserToken)),
            nonce: $this->derive('nonce', $browserToken),
            redirectUri: $redirectUri,
        ));

        return new StartedAuthorization($url, $browserToken, $expiresAt);
    }

    /**
     * Call it on the return from the provider. An authorization is finished once, whether it succeeds or not.
     *
     * @param string $state "state" of the request
     * @param string $code "code" of the request
     * @param string $browserToken the token of start(), from the cookie; '' when there is no cookie
     * @param Action $action what is being confirmed now: an authorization started for one action does not confirm another
     *
     * @throws VerificationFailedException one for every reason
     */
    public function finish(
        #[SensitiveParameter]
        string $state,
        #[SensitiveParameter]
        string $code,
        #[SensitiveParameter]
        string $browserToken,
        Action $action,
    ): FinishedAuthorization {
        $now = $this->clock->now();
        $authorization = $this->authorizations->take($this->derive('state', $state), $now);

        if ($authorization === null
            || !hash_equals($authorization->browserTokenHash, $this->derive('browser', $browserToken))
            || $authorization->type->value !== $this->type->value
            || $authorization->action->value !== $action->value
        ) {
            throw new VerificationFailedException();
        }

        $account = $this->provider->exchange(
            $code,
            $this->derive('verifier', $browserToken),
            $this->derive('nonce', $browserToken),
            $authorization->redirectUri,
        );

        if ($account === null) {
            throw new VerificationFailedException();
        }

        return new FinishedAuthorization(
            new Proof($this->type, $account->id, $authorization->action, $authorization->startedBy, $now),
            $account,
        );
    }

    /**
     * Values for different purposes out of one random token of 256 bits: none of them gives away the token or another,
     * and the verifier need not be stored.
     */
    private function derive(string $purpose, #[SensitiveParameter] string $token): string
    {
        return Pkce::base64Url(hash_hmac('sha256', $purpose, $token, true));
    }
}
