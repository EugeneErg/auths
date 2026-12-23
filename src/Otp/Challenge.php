<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Otp;

use DateTimeImmutable;
use EugeneErg\Auths\ValueObjects\Action;
use EugeneErg\Auths\ValueObjects\ChannelAddress;
use EugeneErg\Auths\ValueObjects\ProviderType;
use EugeneErg\Auths\ValueObjects\UserId;

/**
 * A code sent to an address and waiting to be entered. The code itself is not kept, only its keyed hash.
 */
final readonly class Challenge
{
    public function __construct(
        public ChallengeId $id,
        public ProviderType $type,
        public ChannelAddress $address,
        public Action $action,
        public UserId|null $startedBy,
        public string $codeHash,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $expiresAt,
    ) {
    }
}
