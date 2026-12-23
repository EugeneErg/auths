<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Support;

use DateTimeImmutable;
use EugeneErg\Auths\Otp\CodeSenderInterface;
use EugeneErg\Auths\ValueObjects\Action;
use EugeneErg\Auths\ValueObjects\ChannelAddress;

use function count;

final class RecordingSender implements CodeSenderInterface
{
    /**
     * @var list<array{to: string, code: string, action: string, expiresAt: DateTimeImmutable}>
     */
    public array $sent = [];

    public function send(ChannelAddress $to, string $code, Action $action, DateTimeImmutable $expiresAt): void
    {
        $this->sent[] = [
            'to' => $to->value,
            'code' => $code,
            'action' => $action->value,
            'expiresAt' => $expiresAt,
        ];
    }

    public function lastCode(): string
    {
        return $this->sent[count($this->sent) - 1]['code'] ?? '';
    }
}
