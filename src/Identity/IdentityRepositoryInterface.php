<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Identity;

use DateTimeImmutable;
use EugeneErg\Auths\ValueObjects\ChannelAddress;
use EugeneErg\Auths\ValueObjects\ProviderType;
use EugeneErg\Auths\ValueObjects\UserId;

/**
 * Which address belongs to which user. An address has one owner at most; detached ones have none.
 */
interface IdentityRepositoryInterface
{
    public function findOwner(ProviderType $type, ChannelAddress $address): UserId|null;

    /**
     * Gives the address to the user, unless it has an owner. Must be atomic: a unique key on (type, address).
     *
     * @return bool whether it was given now
     */
    public function claim(
        ProviderType $type,
        ChannelAddress $address,
        UserId $userId,
        DateTimeImmutable $createdAt,
    ): bool;
}
