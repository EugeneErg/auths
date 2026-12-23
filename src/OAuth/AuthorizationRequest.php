<?php

declare(strict_types=1);

namespace EugeneErg\Auths\OAuth;

/**
 * What a provider puts into the address of its authorization page.
 */
final readonly class AuthorizationRequest
{
    public function __construct(
        public string $state,
        /**
         * For code_challenge, with code_challenge_method=S256.
         */
        public string $codeChallenge,
        /**
         * For nonce, when the provider supports OpenID Connect.
         */
        public string $nonce,
        public string $redirectUri,
    ) {
    }
}
