<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Password;

use EugeneErg\Auths\ValueObjects\UserId;

final readonly class StoredPassword
{
    public function __construct(
        public UserId $userId,
        public string $hash,
    ) {
    }
}
