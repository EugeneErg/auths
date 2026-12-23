<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Unit;

use DateTimeImmutable;
use EugeneErg\Auths\Entities\AuthVerification;
use EugeneErg\Auths\ValueObjects\Action;
use EugeneErg\Auths\ValueObjects\AuthVerificationToken;
use EugeneErg\Auths\ValueObjects\ChannelAddress;
use EugeneErg\Auths\ValueObjects\CodeType;
use EugeneErg\Auths\ValueObjects\ProviderType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(AuthVerification::class)]
final class AuthVerificationTest extends TestCase
{
    #[Test]
    public function itExpiresOnlyAfterItsTime(): void
    {
        $verification = $this->verification();

        $this->assertFalse($verification->isExpired(new DateTimeImmutable('2026-01-01 00:05:00')));
        $this->assertTrue($verification->isExpired(new DateTimeImmutable('2026-01-01 00:05:01')));
    }

    #[Test]
    public function itIsConsumedOnceItHasTheTimeOfUse(): void
    {
        $this->assertFalse($this->verification()->isConsumed());
        $this->assertTrue($this->verification(new DateTimeImmutable('2026-01-01 00:01:00'))->isConsumed());
    }

    private function verification(DateTimeImmutable|null $consumedAt = null): AuthVerification
    {
        return new AuthVerification(
            token: new AuthVerificationToken('token'),
            type: new ProviderType('email'),
            address: new ChannelAddress('user@example.com'),
            code: '123456',
            codeType: CodeType::Sent,
            createdAt: new DateTimeImmutable('2026-01-01 00:00:00'),
            expiresAt: new DateTimeImmutable('2026-01-01 00:05:00'),
            action: new Action('auth'),
            consumedAt: $consumedAt,
        );
    }
}
