<?php

declare(strict_types=1);

namespace EugeneErg\Auths\OAuth;

use DateTimeImmutable;

final readonly class StartedAuthorization
{
    public function __construct(
        /**
         * Where to redirect the user.
         */
        public string $url,
        /**
         * Keep it in the browser, in a cookie with HttpOnly, Secure and SameSite=Lax (None for a provider that comes
         * back with a POST), and give it to finish(). Without it anybody could sign the user in to a foreign account
         * by a link.
         */
        public string $browserToken,
        public DateTimeImmutable $expiresAt,
    ) {
    }
}
