<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Support;

use DateTimeImmutable;
use EugeneErg\Auths\Identity\IdentityRepositoryInterface;
use EugeneErg\Auths\ValueObjects\ChannelAddress;
use EugeneErg\Auths\ValueObjects\ProviderType;
use EugeneErg\Auths\ValueObjects\UserId;

final class InMemoryIdentities implements IdentityRepositoryInterface
{
    /**
     * @var array<string, UserId>
     */
    private array $owners = [];

    public function findOwner(ProviderType $type, ChannelAddress $address): UserId|null
    {
        return $this->owners[$type->value . '|' . $address->value] ?? null;
    }

    public function claim(
        ProviderType $type,
        ChannelAddress $address,
        UserId $userId,
        DateTimeImmutable $createdAt,
    ): bool {
        if ($this->findOwner($type, $address) !== null) {
            return false;
        }

        $this->owners[$type->value . '|' . $address->value] = $userId;

        return true;
    }

    public function release(ProviderType $type, ChannelAddress $address, UserId $userId): bool
    {
        if ($this->findOwner($type, $address)?->value !== $userId->value) {
            return false;
        }

        unset($this->owners[$type->value . '|' . $address->value]);

        return true;
    }
}
