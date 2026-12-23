<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Exceptions;

use RuntimeException;

final class UnacceptablePasswordException extends RuntimeException implements AuthExceptionInterface
{
    public function __construct()
    {
        parent::__construct('The password is too short, too long or is not valid UTF-8.');
    }
}
