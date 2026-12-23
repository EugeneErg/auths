<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Support;

use DateTimeImmutable;
use EugeneErg\Auths\Identity\Identity;
use EugeneErg\Auths\Identity\IdentityRepositoryInterface;
use EugeneErg\Auths\ValueObjects\ChannelAddress;
use EugeneErg\Auths\ValueObjects\ProviderType;
use EugeneErg\Auths\ValueObjects\UserId;

use const ARRAY_FILTER_USE_KEY;

final class InMemoryIdentities implements IdentityRepositoryInterface
{
    /**
     * @var array<string, UserId>
     */
    private array $owners = [];

    /**
     * @var array<string, Identity>
     */
    private array $identities = [];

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
        $this->identities[$type->value . '|' . $address->value] = new Identity($type, $address, $createdAt);

        return true;
    }

    public function release(ProviderType $type, ChannelAddress $address, UserId $userId): bool
    {
        if ($this->findOwner($type, $address)?->value !== $userId->value) {
            return false;
        }

        $key = $type->value . '|' . $address->value;
        unset($this->owners[$key], $this->identities[$key]);

        return true;
    }

    public function findByUser(UserId $userId): array
    {
        $result = array_values(array_filter(
            $this->identities,
            fn (string $key): bool => $this->owners[$key]->value === $userId->value,
            ARRAY_FILTER_USE_KEY,
        ));
        usort($result, static fn (Identity $a, Identity $b): int => $a->attachedAt <=> $b->attachedAt);

        return $result;
    }
}
