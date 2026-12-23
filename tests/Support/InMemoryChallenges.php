<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Support;

use DateTimeImmutable;
use EugeneErg\Auths\Otp\Challenge;
use EugeneErg\Auths\Otp\ChallengeId;
use EugeneErg\Auths\Otp\ChallengeRepositoryInterface;

use function count;

final class InMemoryChallenges implements ChallengeRepositoryInterface
{
    /**
     * @var array<string, Challenge>
     */
    public array $challenges = [];

    /**
     * @var array<string, int>
     */
    private array $attempts = [];

    /**
     * @var array<string, DateTimeImmutable>
     */
    private array $consumed = [];

    public function add(Challenge $challenge, int $limit, DateTimeImmutable $since): bool
    {
        $recent = array_filter(
            $this->challenges,
            static fn (Challenge $other): bool => $other->type->value === $challenge->type->value
                && $other->address->value === $challenge->address->value
                && $other->createdAt > $since,
        );

        if (count($recent) >= $limit) {
            return false;
        }

        $this->challenges[$challenge->id->value] = $challenge;

        return true;
    }

    public function attempt(ChallengeId $id, int $maxAttempts, DateTimeImmutable $now): Challenge|null
    {
        $challenge = $this->challenges[$id->value] ?? null;
        $attempts = $this->attempts[$id->value] ?? 0;

        if ($challenge === null
            || $now >= $challenge->expiresAt
            || isset($this->consumed[$id->value])
            || $attempts >= $maxAttempts
        ) {
            return null;
        }

        $this->attempts[$id->value] = $attempts + 1;

        return $challenge;
    }

    public function consume(ChallengeId $id, DateTimeImmutable $now): bool
    {
        if (!isset($this->challenges[$id->value]) || isset($this->consumed[$id->value])) {
            return false;
        }

        $this->consumed[$id->value] = $now;

        return true;
    }
}
