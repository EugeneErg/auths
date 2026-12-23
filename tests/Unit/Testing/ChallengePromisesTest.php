<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Unit\Testing;

use EugeneErg\Auths\Otp\ChallengeRepositoryInterface;
use EugeneErg\Auths\Testing\ChallengePromises;
use EugeneErg\Auths\Tests\Support\InMemoryChallenges;
use PHPUnit\Framework\TestCase;

/**
 * The repository of the other tests keeps the promises too.
 *
 * @internal
 */
final class ChallengePromisesTest extends TestCase
{
    use ChallengePromises;

    private InMemoryChallenges $repository;

    protected function setUp(): void
    {
        $this->repository = new InMemoryChallenges();
    }

    protected function challenges(): ChallengeRepositoryInterface
    {
        return $this->repository;
    }
}
