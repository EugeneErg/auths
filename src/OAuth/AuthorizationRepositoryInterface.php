<?php

declare(strict_types=1);

namespace EugeneErg\Auths\OAuth;

use DateTimeImmutable;

interface AuthorizationRepositoryInterface
{
    public function add(Authorization $authorization): void;

    /**
     * Removes the authorization and returns it; null when there is none or it has expired ($now is not before
     * expiresAt). Must be atomic: of two requests with one state only one gets it.
     */
    public function take(string $stateHash, DateTimeImmutable $now): Authorization|null;
}
