<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Support;

use DateTimeImmutable;
use EugeneErg\Auths\OAuth\Authorization;
use EugeneErg\Auths\OAuth\AuthorizationRepositoryInterface;

final class InMemoryAuthorizations implements AuthorizationRepositoryInterface
{
    /**
     * @var array<string, Authorization>
     */
    public array $authorizations = [];

    public function add(Authorization $authorization): void
    {
        $this->authorizations[$authorization->stateHash] = $authorization;
    }

    public function take(string $stateHash, DateTimeImmutable $now): Authorization|null
    {
        $authorization = $this->authorizations[$stateHash] ?? null;
        unset($this->authorizations[$stateHash]);

        return $authorization === null || $now >= $authorization->expiresAt ? null : $authorization;
    }
}
