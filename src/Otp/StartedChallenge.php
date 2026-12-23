<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Otp;

use DateTimeImmutable;

/**
 * What the client may know of a started challenge. It is the same for any address, known to the application or not.
 */
final readonly class StartedChallenge
{
    public function __construct(
        public ChallengeId $id,
        public DateTimeImmutable $expiresAt,
    ) {
    }
}
