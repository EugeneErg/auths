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
     * The addresses of the user, the first given first.
     *
     * @return list<Identity>
     */
    public function findByUser(UserId $userId): array;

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

    /**
     * Takes the address away from the user. Must be atomic.
     *
     * @return bool false when it is not theirs: nothing is changed then
     */
    public function release(ProviderType $type, ChannelAddress $address, UserId $userId): bool;
}
