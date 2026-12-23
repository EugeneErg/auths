<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Support;

use EugeneErg\Auths\OAuth\AuthorizationRequest;
use EugeneErg\Auths\OAuth\ExternalAccount;
use EugeneErg\Auths\OAuth\OAuthProviderInterface;
use EugeneErg\Auths\ValueObjects\ChannelAddress;

use function assert;
use function count;

/**
 * Checks what a real provider checks: the code belongs to the request with this verifier, nonce and redirect URI.
 */
final class FakeOAuthProvider implements OAuthProviderInterface
{
    public AuthorizationRequest|null $request = null;

    public int $exchanges = 0;

    /**
     * @var array<string, AuthorizationRequest>
     */
    private array $codes = [];

    public function authorizationUrl(AuthorizationRequest $request): string
    {
        $this->request = $request;

        return 'https://provider.example/authorize?' . http_build_query(['state' => $request->state]);
    }

    /**
     * The user agrees on the page of the last request.
     */
    public function approve(): string
    {
        assert($this->request !== null);
        $code = 'code' . count($this->codes);
        $this->codes[$code] = $this->request;

        return $code;
    }

    public function exchange(string $code, string $codeVerifier, string $nonce, string $redirectUri): ExternalAccount|null
    {
        ++$this->exchanges;
        $request = $this->codes[$code] ?? null;
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        if ($request === null
            || $request->codeChallenge !== $challenge
            || $request->nonce !== $nonce
            || $request->redirectUri !== $redirectUri
        ) {
            return null;
        }

        return new ExternalAccount(new ChannelAddress('sub-1'), 'bob@example.com', true, 'Bob');
    }
}
