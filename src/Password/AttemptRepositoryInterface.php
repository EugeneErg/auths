<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Password;

use DateTimeImmutable;

interface AttemptRepositoryInterface
{
    /**
     * Saves an attempt at $now, unless there are $limit of them with this key after $since. Must be atomic, or requests
     * made at the same time pass the limit together.
     *
     * @return bool whether it was saved
     */
    public function add(string $key, int $limit, DateTimeImmutable $since, DateTimeImmutable $now): bool;

    /**
     * Forgets the attempts of the key.
     */
    public function clear(string $key): void;
}
