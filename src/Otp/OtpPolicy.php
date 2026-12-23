<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Otp;

use DateInterval;
use InvalidArgumentException;

/**
 * With the defaults, one address gives an attacker 25 guesses an hour out of a million codes.
 */
final readonly class OtpPolicy
{
    public function __construct(
        public int $digits = 6,
        public int $maxAttempts = 5,
        public int $maxChallenges = 5,
        public DateInterval $ttl = new DateInterval('PT5M'),
        /**
         * The time within which no more than $maxChallenges codes are sent to one address.
         */
        public DateInterval $window = new DateInterval('PT1H'),
    ) {
        if ($digits < 6 || $digits > 12) {
            throw new InvalidArgumentException('A code has from 6 to 12 digits.');
        }

        if ($maxAttempts < 1 || $maxChallenges < 1) {
            throw new InvalidArgumentException('At least one attempt and one challenge must be allowed.');
        }
    }
}
