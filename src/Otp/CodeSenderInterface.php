<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Otp;

use DateTimeImmutable;
use EugeneErg\Auths\ValueObjects\Action;
use EugeneErg\Auths\ValueObjects\ChannelAddress;
use SensitiveParameter;

/**
 * Delivers a code to an address: an SMS gateway, a mailer, a bot.
 *
 * It must not tell the caller whether the address has an account, by its answer, an exception or its time.
 */
interface CodeSenderInterface
{
    /**
     * @param Action $action what the code confirms; say it in the message, so that nobody is tricked into sharing it
     */
    public function send(
        ChannelAddress $to,
        #[SensitiveParameter]
        string $code,
        Action $action,
        DateTimeImmutable $expiresAt,
    ): void;
}
