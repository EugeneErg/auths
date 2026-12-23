<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Testing;

use DateTimeImmutable;
use EugeneErg\Auths\Otp\Challenge;
use EugeneErg\Auths\Otp\ChallengeId;
use EugeneErg\Auths\Otp\ChallengeRepositoryInterface;
use EugeneErg\Auths\ValueObjects\Action;
use EugeneErg\Auths\ValueObjects\ChannelAddress;
use EugeneErg\Auths\ValueObjects\ProviderType;
use EugeneErg\Auths\ValueObjects\UserId;

/**
 * The promises of a ChallengeRepositoryInterface, for a PHPUnit test of any implementation. Every test begins with an
 * empty repository.
 *
 * It does not check what two processes do at the same moment: an implementation must try that by itself.
 */
trait ChallengePromises
{
    abstract protected function challenges(): ChallengeRepositoryInterface;

    public function testAChallengeIsGivenAsItWasSaved(): void
    {
        $byUser = $this->challenge(1, startedBy: $this->userId());
        $byNobody = $this->challenge(2, address: "\u{44F}+tag'\"@example.com");
        self::assertTrue($this->add($byUser));
        self::assertTrue($this->add($byNobody));

        self::assertEquals($byUser, $this->attempt(1));
        self::assertEquals($byNobody, $this->attempt(2));
        self::assertNull($this->attempt(3));
    }

    public function testAttemptsEnd(): void
    {
        $this->add($this->challenge(1));
        $this->add($this->challenge(2));

        self::assertNotNull($this->attempt(1, max: 2));
        self::assertNotNull($this->attempt(1, max: 2));
        self::assertNull($this->attempt(1, max: 2));
        self::assertNotNull($this->attempt(2, max: 2), 'the attempts of another challenge are its own');
    }

    public function testAnExpiredChallengeIsNotGiven(): void
    {
        $this->add($this->challenge(1));

        self::assertNotNull($this->attempt(1, '00:04:59'));
        self::assertNull($this->attempt(1, '00:05:00'));
    }

    public function testAChallengeIsConsumedOnce(): void
    {
        $this->add($this->challenge(1));
        $this->add($this->challenge(2));

        self::assertTrue($this->challenges()->consume($this->challengeId(1), $this->time('00:01:00')));
        self::assertFalse($this->challenges()->consume($this->challengeId(1), $this->time('00:01:00')));
        self::assertFalse($this->challenges()->consume($this->challengeId(3), $this->time('00:01:00')));
        self::assertNull($this->attempt(1));
        self::assertNotNull($this->attempt(2));
    }

    public function testChallengesOfAnAddressAreLimited(): void
    {
        self::assertTrue($this->add($this->challenge(1), limit: 2));
        self::assertTrue($this->add($this->challenge(2), limit: 2));
        self::assertFalse($this->add($this->challenge(3), limit: 2));
        self::assertNull($this->attempt(3), 'what was refused is not saved');

        self::assertTrue($this->add($this->challenge(4, type: 'sms'), limit: 2));
        self::assertTrue($this->add($this->challenge(5, address: 'b@example.com'), limit: 2));
        self::assertTrue($this->add($this->challenge(6, address: 'A@example.com'), limit: 2), 'addresses are compared exactly');
    }

    public function testConsumedAndExpiredChallengesCountToo(): void
    {
        $this->add($this->challenge(1));
        $this->challenges()->consume($this->challengeId(1), $this->time('00:01:00'));

        self::assertFalse($this->add($this->challenge(2, at: '00:30:00'), limit: 1));
    }

    public function testOldChallengesAreNotCounted(): void
    {
        $this->add($this->challenge(1));

        self::assertFalse($this->add($this->challenge(2, at: '00:59:59'), limit: 1, since: '2025-12-31 23:59:59'));
        self::assertTrue($this->add($this->challenge(2, at: '01:00:00'), limit: 1, since: '2026-01-01 00:00:00'));
    }

    /**
     * A user that may be stored: override it when the storage knows only those that exist.
     */
    protected function userId(): UserId
    {
        return new UserId('1');
    }

    private function challenge(
        int $number,
        string $type = 'email',
        string $address = 'a@example.com',
        UserId|null $startedBy = null,
        string $at = '00:00:00',
    ): Challenge {
        return new Challenge(
            $this->challengeId($number),
            new ProviderType($type),
            new ChannelAddress($address),
            new Action('sign-in'),
            $startedBy,
            hash('sha256', (string) $number),
            $this->time($at),
            $this->time($at)->modify('+5 minutes'),
        );
    }

    private function challengeId(int $number): ChallengeId
    {
        return new ChallengeId(md5((string) $number));
    }

    private function add(Challenge $challenge, int $limit = 10, string $since = '2025-12-31 23:00:00'): bool
    {
        return $this->challenges()->add($challenge, $limit, new DateTimeImmutable($since));
    }

    private function attempt(int $number, string $at = '00:01:00', int $max = 5): Challenge|null
    {
        return $this->challenges()->attempt($this->challengeId($number), $max, $this->time($at));
    }

    private function time(string $time): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-01-01 ' . $time);
    }
}
