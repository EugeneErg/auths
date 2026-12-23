<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Identity;

use DateTimeImmutable;
use EugeneErg\Auths\ValueObjects\ChannelAddress;
use EugeneErg\Auths\ValueObjects\ProviderType;

/**
 * An address a user can sign in by.
 */
final readonly class Identity
{
    public function __construct(
        public ProviderType $type,
        public ChannelAddress $address,
        public DateTimeImmutable $attachedAt,
    ) {
    }
}
