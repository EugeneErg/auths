<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Support;

use EugeneErg\Auths\Password\PasswordRepositoryInterface;
use EugeneErg\Auths\Password\StoredPassword;
use EugeneErg\Auths\ValueObjects\UserId;

final class InMemoryPasswords implements PasswordRepositoryInterface
{
    /**
     * @var array<string, StoredPassword>
     */
    public array $passwords = [];

    public function find(string $login): StoredPassword|null
    {
        return $this->passwords[$login] ?? null;
    }

    public function rehash(UserId $userId, string $oldHash, string $newHash): void
    {
        foreach ($this->passwords as $login => $stored) {
            if ($stored->userId->value === $userId->value && $stored->hash === $oldHash) {
                $this->passwords[$login] = new StoredPassword($userId, $newHash);
            }
        }
    }
}
