<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Unit\Testing;

use EugeneErg\Auths\Identity\IdentityRepositoryInterface;
use EugeneErg\Auths\Testing\IdentityPromises;
use EugeneErg\Auths\Tests\Support\InMemoryIdentities;
use PHPUnit\Framework\TestCase;

/**
 * The repository of the other tests keeps the promises too.
 *
 * @internal
 */
final class IdentityPromisesTest extends TestCase
{
    use IdentityPromises;

    private InMemoryIdentities $repository;

    protected function setUp(): void
    {
        $this->repository = new InMemoryIdentities();
    }

    protected function identities(): IdentityRepositoryInterface
    {
        return $this->repository;
    }
}
