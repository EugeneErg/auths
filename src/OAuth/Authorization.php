<?php

declare(strict_types=1);

namespace EugeneErg\Auths\OAuth;

use DateTimeImmutable;
use EugeneErg\Auths\ValueObjects\Action;
use EugeneErg\Auths\ValueObjects\ProviderType;
use EugeneErg\Auths\ValueObjects\UserId;

/**
 * An authorization that waits for the user to come back from the provider. It keeps hashes only: what is stored is of
 * no use to who reads it.
 */
final readonly class Authorization
{
    public function __construct(
        public string $stateHash,
        public string $browserTokenHash,
        public ProviderType $type,
        public Action $action,
        public UserId|null $startedBy,
        public string $redirectUri,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $expiresAt,
    ) {
    }
}
