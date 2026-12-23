<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Exceptions;

use RuntimeException;

final class ProofOfAnotherUserException extends RuntimeException implements AuthExceptionInterface
{
    public function __construct()
    {
        parent::__construct('The proof was started by another user.');
    }
}
