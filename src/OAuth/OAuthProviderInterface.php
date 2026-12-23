<?php

declare(strict_types=1);

namespace EugeneErg\Auths\OAuth;

use SensitiveParameter;

/**
 * One OAuth 2.0 or OpenID Connect provider: the authorization code flow with PKCE.
 */
interface OAuthProviderInterface
{
    /**
     * The address of the authorization page. It must carry everything the request has: state, code_challenge with
     * code_challenge_method=S256, redirect_uri, and nonce for OpenID Connect.
     */
    public function authorizationUrl(AuthorizationRequest $request): string;

    /**
     * Exchanges the code for an account. With OpenID Connect it must check the ID token: its signature, unless it came
     * from the token endpoint over TLS, its iss, aud and exp, and that its nonce is $nonce.
     *
     * @return ExternalAccount|null null when the provider refuses the code or the ID token is wrong; when the provider
     *                              cannot be reached, throw
     */
    public function exchange(
        #[SensitiveParameter]
        string $code,
        #[SensitiveParameter]
        string $codeVerifier,
        string $nonce,
        string $redirectUri,
    ): ExternalAccount|null;
}
