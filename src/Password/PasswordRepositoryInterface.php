<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Password;

use EugeneErg\Auths\ValueObjects\UserId;

/**
 * Where the application keeps the hashes, its table of users for example.
 */
interface PasswordRepositoryInterface
{
    /**
     * Null when there is no such user or they have no password. The login must be compared exactly, byte for byte: were
     * "Admin" to find "admin", every spelling would have attempts of its own.
     */
    public function find(string $login): StoredPassword|null;

    /**
     * Replaces the hash by one of the same password, made with newer settings. Changes nothing when the stored hash is
     * not $oldHash any more: the user has changed the password meanwhile.
     */
    public function rehash(UserId $userId, string $oldHash, string $newHash): void;
}
