<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Unit\Otp;

use EugeneErg\Auths\Exceptions\TooManyChallengesException;
use EugeneErg\Auths\Exceptions\VerificationFailedException;
use EugeneErg\Auths\Otp\Challenge;
use EugeneErg\Auths\Otp\ChallengeId;
use EugeneErg\Auths\Otp\ChallengeRepositoryInterface;
use EugeneErg\Auths\Otp\Otp;
use EugeneErg\Auths\Otp\OtpPolicy;
use EugeneErg\Auths\Otp\StartedChallenge;
use EugeneErg\Auths\Proof;
use EugeneErg\Auths\Tests\Support\FrozenClock;
use EugeneErg\Auths\Tests\Support\InMemoryChallenges;
use EugeneErg\Auths\Tests\Support\RecordingSender;
use EugeneErg\Auths\ValueObjects\Action;
use EugeneErg\Auths\ValueObjects\ChannelAddress;
use EugeneErg\Auths\ValueObjects\ProviderType;
use EugeneErg\Auths\ValueObjects\UserId;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Otp::class)]
#[CoversClass(OtpPolicy::class)]
#[CoversClass(Challenge::class)]
#[CoversClass(ChallengeId::class)]
#[CoversClass(StartedChallenge::class)]
#[CoversClass(Proof::class)]
#[CoversClass(TooManyChallengesException::class)]
#[CoversClass(VerificationFailedException::class)]
#[UsesClass(Action::class)]
#[UsesClass(ChannelAddress::class)]
#[UsesClass(ProviderType::class)]
#[UsesClass(UserId::class)]
final class OtpTest extends TestCase
{
    private const string SECRET = '0123456789abcdef0123456789abcdef';

    private FrozenClock $clock;

    private InMemoryChallenges $challenges;

    private RecordingSender $sender;

    private Action $signIn;

    protected function setUp(): void
    {
        $this->clock = new FrozenClock();
        $this->challenges = new InMemoryChallenges();
        $this->sender = new RecordingSender();
        $this->signIn = new Action('sign-in');
    }

    #[Test]
    public function theSentCodeProvesTheAddress(): void
    {
        $started = $this->otp()->start(new ChannelAddress('a@example.com'), $this->signIn, new UserId('alice'));
        $proof = $this->otp()->verify($started->id, $this->sender->lastCode(), $this->signIn);

        $this->assertSame('email', $proof->type->value);
        $this->assertSame('a@example.com', $proof->address->value);
        $this->assertSame('sign-in', $proof->action->value);
        $this->assertSame('alice', $proof->startedBy?->value);
        $this->assertEquals($this->clock->now(), $proof->provedAt);
    }

    #[Test]
    public function theCodeIsSentToTheAddressWithItsPurposeAndTime(): void
    {
        $started = $this->start();

        $this->assertCount(1, $this->sender->sent);
        $this->assertSame('a@example.com', $this->sender->sent[0]['to']);
        $this->assertSame('sign-in', $this->sender->sent[0]['action']);
        $this->assertMatchesRegularExpression('/^\\d{6}$/', $this->sender->lastCode());
        $this->assertEquals($started->expiresAt, $this->sender->sent[0]['expiresAt']);
        $this->assertEquals($this->clock->now()->modify('+5 minutes'), $started->expiresAt);
    }

    #[Test]
    public function theCodeIsNotStored(): void
    {
        $started = $this->start();
        $stored = $this->challenges->challenges[$started->id->value];

        $this->assertStringNotContainsString($this->sender->lastCode(), $stored->codeHash);
        $this->assertNotSame(
            hash('sha256', $started->id->value . '|' . $this->sender->lastCode()),
            $stored->codeHash,
        );
    }

    #[Test]
    public function aWrongCodeFailsAndTheRightOneStillWorks(): void
    {
        $started = $this->start();

        $this->assertFails($started->id, $this->wrongCode());
        $this->otp()->verify($started->id, $this->sender->lastCode(), $this->signIn);
    }

    #[Test]
    public function theRightCodeFailsAfterTooManyWrongOnes(): void
    {
        $started = $this->start();

        for ($i = 0; $i < 5; ++$i) {
            $this->assertFails($started->id, $this->wrongCode());
        }

        $this->assertFails($started->id, $this->sender->lastCode());
    }

    #[Test]
    public function aCodeWorksOnce(): void
    {
        $started = $this->start();
        $this->otp()->verify($started->id, $this->sender->lastCode(), $this->signIn);

        $this->assertFails($started->id, $this->sender->lastCode());
    }

    #[Test]
    public function ofTwoRequestsAtOnceOnlyOnePasses(): void
    {
        $started = $this->start();
        // the other request has consumed it between our attempt and our consume
        $challenges = $this->createStub(ChallengeRepositoryInterface::class);
        $challenges->method('attempt')->willReturn($this->challenges->challenges[$started->id->value]);
        $challenges->method('consume')->willReturn(false);
        $otp = new Otp(new ProviderType('email'), $this->sender, $challenges, $this->clock, self::SECRET);

        $this->expectException(VerificationFailedException::class);
        $otp->verify($started->id, $this->sender->lastCode(), $this->signIn);
    }

    #[Test]
    public function aCodeExpires(): void
    {
        $started = $this->start();
        $this->clock->move('+5 minutes');

        $this->assertFails($started->id, $this->sender->lastCode());
    }

    #[Test]
    public function aCodeOfOneActionDoesNotConfirmAnother(): void
    {
        $started = $this->start();

        $this->expectException(VerificationFailedException::class);
        $this->otp()->verify($started->id, $this->sender->lastCode(), new Action('transfer'));
    }

    #[Test]
    public function aCodeOfOneChannelDoesNotPassInAnother(): void
    {
        $started = $this->start();

        $this->expectException(VerificationFailedException::class);
        $this->otp('sms')->verify($started->id, $this->sender->lastCode(), $this->signIn);
    }

    #[Test]
    public function anUnknownChallengeFailsAsAWrongCode(): void
    {
        $this->assertFails(new ChallengeId('unknown'), '123456');
    }

    #[Test]
    public function codesToOneAddressAreLimited(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            $this->start();
        }

        $this->start('b@example.com');

        try {
            $this->start();
            $this->fail('The sixth code must not be sent.');
        } catch (TooManyChallengesException) {
            $this->assertCount(6, $this->sender->sent);
        }

        $this->clock->move('+1 hour');
        $this->start();
        $this->assertCount(7, $this->sender->sent);
    }

    #[Test]
    public function aShortSecretIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Otp(new ProviderType('email'), $this->sender, $this->challenges, $this->clock, str_repeat('a', 31));
    }

    #[Test]
    #[DataProvider('provideAWeakPolicyIsRefusedCases')]
    public function aWeakPolicyIsRefused(int $digits, int $maxAttempts, int $maxChallenges): void
    {
        $this->expectException(InvalidArgumentException::class);
        new OtpPolicy($digits, $maxAttempts, $maxChallenges);
    }

    /**
     * @return iterable<string, array{int, int, int}>
     */
    public static function provideAWeakPolicyIsRefusedCases(): iterable
    {
        yield 'short code' => [5, 5, 5];

        yield 'long code' => [13, 5, 5];

        yield 'no attempts' => [6, 0, 5];

        yield 'no challenges' => [6, 5, 0];
    }

    private function otp(string $type = 'email'): Otp
    {
        return new Otp(new ProviderType($type), $this->sender, $this->challenges, $this->clock, self::SECRET);
    }

    private function start(string $address = 'a@example.com'): StartedChallenge
    {
        return $this->otp()->start(new ChannelAddress($address), $this->signIn);
    }

    private function wrongCode(): string
    {
        return $this->sender->lastCode() === '000000' ? '000001' : '000000';
    }

    private function assertFails(ChallengeId $id, string $code): void
    {
        try {
            $this->otp()->verify($id, $code, $this->signIn);
        } catch (VerificationFailedException $exception) {
            $this->assertSame('The verification failed.', $exception->getMessage());

            return;
        }

        $this->fail('The code must not pass.');
    }
}
