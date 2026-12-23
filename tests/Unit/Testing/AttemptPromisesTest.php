<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Unit\Testing;

use EugeneErg\Auths\Password\AttemptRepositoryInterface;
use EugeneErg\Auths\Testing\AttemptPromises;
use EugeneErg\Auths\Tests\Support\InMemoryAttempts;
use PHPUnit\Framework\TestCase;

/**
 * The repository of the other tests keeps the promises too.
 *
 * @internal
 */
final class AttemptPromisesTest extends TestCase
{
    use AttemptPromises;

    private InMemoryAttempts $repository;

    protected function setUp(): void
    {
        $this->repository = new InMemoryAttempts();
    }

    protected function attempts(): AttemptRepositoryInterface
    {
        return $this->repository;
    }
}
