<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Unit\Testing;

use EugeneErg\Auths\Inbound\InboundRequestRepositoryInterface;
use EugeneErg\Auths\Testing\InboundRequestPromises;
use EugeneErg\Auths\Tests\Support\InMemoryInboundRequests;
use PHPUnit\Framework\TestCase;

/**
 * The repository of the other tests keeps the promises too.
 *
 * @internal
 */
final class InboundRequestPromisesTest extends TestCase
{
    use InboundRequestPromises;

    private InMemoryInboundRequests $repository;

    protected function setUp(): void
    {
        $this->repository = new InMemoryInboundRequests();
    }

    protected function requests(): InboundRequestRepositoryInterface
    {
        return $this->repository;
    }
}
