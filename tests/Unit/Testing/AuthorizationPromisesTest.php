<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Unit\Testing;

use EugeneErg\Auths\OAuth\AuthorizationRepositoryInterface;
use EugeneErg\Auths\Testing\AuthorizationPromises;
use EugeneErg\Auths\Tests\Support\InMemoryAuthorizations;
use PHPUnit\Framework\TestCase;

/**
 * The repository of the other tests keeps the promises too.
 *
 * @internal
 */
final class AuthorizationPromisesTest extends TestCase
{
    use AuthorizationPromises;

    private InMemoryAuthorizations $repository;

    protected function setUp(): void
    {
        $this->repository = new InMemoryAuthorizations();
    }

    protected function authorizations(): AuthorizationRepositoryInterface
    {
        return $this->repository;
    }
}
