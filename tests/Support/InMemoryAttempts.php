<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Support;

use DateTimeImmutable;
use EugeneErg\Auths\Password\AttemptRepositoryInterface;

use function count;

final class InMemoryAttempts implements AttemptRepositoryInterface
{
    /**
     * @var array<string, list<DateTimeImmutable>>
     */
    public array $attempts = [];

    public function add(string $key, int $limit, DateTimeImmutable $since, DateTimeImmutable $now): bool
    {
        $recent = array_filter(
            $this->attempts[$key] ?? [],
            static fn (DateTimeImmutable $time): bool => $time > $since,
        );

        if (count($recent) >= $limit) {
            return false;
        }

        $this->attempts[$key][] = $now;

        return true;
    }

    public function clear(string $key): void
    {
        unset($this->attempts[$key]);
    }
}
