<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Otp;

final readonly class ChallengeId
{
    public function __construct(public string $value)
    {
    }
}
