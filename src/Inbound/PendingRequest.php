<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Inbound;

use DateTimeImmutable;
use EugeneErg\Auths\ValueObjects\Action;

/**
 * What the user must see before they approve.
 */
final readonly class PendingRequest
{
    public function __construct(
        public Action $action,
        /**
         * Where it was started, as given to start(): "Chrome, Berlin".
         */
        public string|null $origin,
        public DateTimeImmutable $createdAt,
    ) {
    }
}
