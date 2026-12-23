<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Inbound;

use DateTimeImmutable;

final readonly class StartedInboundCode
{
    public function __construct(
        /**
         * Show it to the user, or put it into a link that opens the bot.
         */
        public string $code,
        /**
         * Keep it in the browser, in a cookie with HttpOnly, Secure and SameSite=Lax, and give it to finish().
         */
        public string $browserToken,
        public DateTimeImmutable $expiresAt,
    ) {
    }
}
