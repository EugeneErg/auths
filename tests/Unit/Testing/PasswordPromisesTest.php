<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Unit\Testing;

use EugeneErg\Auths\Password\PasswordRepositoryInterface;
use EugeneErg\Auths\Password\StoredPassword;
use EugeneErg\Auths\Testing\PasswordPromises;
use EugeneErg\Auths\Tests\Support\InMemoryPasswords;
use EugeneErg\Auths\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;

use function count;

/**
 * The repository of the other tests keeps the promises too.
 *
 * @internal
 */
final class PasswordPromisesTest extends TestCase
{
    use PasswordPromises;

    private InMemoryPasswords $repository;

    protected function setUp(): void
    {
        $this->repository = new InMemoryPasswords();
    }

    protected function passwords(): PasswordRepositoryInterface
    {
        return $this->repository;
    }

    protected function saveUser(string $login, string|null $hash): UserId
    {
        $userId = new UserId((string) (count($this->repository->passwords) + 1));

        if ($hash !== null) {
            $this->repository->passwords[$login] = new StoredPassword($userId, $hash);
        }

        return $userId;
    }
}
