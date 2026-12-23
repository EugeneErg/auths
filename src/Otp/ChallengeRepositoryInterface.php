<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Otp;

use DateTimeImmutable;

/**
 * Every method must be atomic: the limits hold only if requests made at the same time cannot pass them together.
 */
interface ChallengeRepositoryInterface
{
    /**
     * Saves the challenge, unless $limit challenges for the same type and address were created after $since.
     *
     * @return bool whether it was saved
     */
    public function add(Challenge $challenge, int $limit, DateTimeImmutable $since): bool;

    /**
     * Counts one attempt and returns the challenge; null, counting nothing, when there is none with this id, it has
     * expired ($now is not before expiresAt), is consumed, or has had $maxAttempts attempts already.
     */
    public function attempt(ChallengeId $id, int $maxAttempts, DateTimeImmutable $now): Challenge|null;

    /**
     * Marks the challenge consumed.
     *
     * @return bool false when it was consumed before: of two requests with the right code only one gets true
     */
    public function consume(ChallengeId $id, DateTimeImmutable $now): bool;
}
