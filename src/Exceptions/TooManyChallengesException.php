<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Exceptions;

use RuntimeException;

final class TooManyChallengesException extends RuntimeException implements AuthExceptionInterface
{
    public function __construct()
    {
        parent::__construct('Too many codes were requested, try later.');
    }
}
