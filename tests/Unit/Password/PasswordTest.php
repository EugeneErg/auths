<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Unit\Password;

use EugeneErg\Auths\Exceptions\TooManyAttemptsException;
use EugeneErg\Auths\Exceptions\UnacceptablePasswordException;
use EugeneErg\Auths\Exceptions\VerificationFailedException;
use EugeneErg\Auths\Password\Password;
use EugeneErg\Auths\Password\PasswordHasher;
use EugeneErg\Auths\Password\StoredPassword;
use EugeneErg\Auths\Tests\Support\FrozenClock;
use EugeneErg\Auths\Tests\Support\InMemoryAttempts;
use EugeneErg\Auths\Tests\Support\InMemoryPasswords;
use EugeneErg\Auths\ValueObjects\UserId;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use const PASSWORD_BCRYPT;

/**
 * @internal
 */
#[CoversClass(Password::class)]
#[CoversClass(StoredPassword::class)]
#[CoversClass(TooManyAttemptsException::class)]
#[UsesClass(PasswordHasher::class)]
#[UsesClass(UnacceptablePasswordException::class)]
#[UsesClass(VerificationFailedException::class)]
#[UsesClass(UserId::class)]
final class PasswordTest extends TestCase
{
    private const string PASSWORD = 'correct horse';

    private FrozenClock $clock;

    private InMemoryPasswords $passwords;

    private InMemoryAttempts $attempts;

    protected function setUp(): void
    {
        $this->clock = new FrozenClock();
        $this->attempts = new InMemoryAttempts();
        $this->passwords = new InMemoryPasswords();
        $this->store(self::PASSWORD, 4);
    }

    #[Test]
    public function theRightPasswordGivesTheUser(): void
    {
        $hash = $this->storedHash();

        $this->assertSame('1', $this->password()->verify('alice', self::PASSWORD)->value);
        $this->assertSame($hash, $this->storedHash());
    }

    #[Test]
    public function anUnknownLoginFailsAsAWrongPassword(): void
    {
        $this->assertSame($this->failure('alice'), $this->failure('nobody'));
    }

    #[Test]
    public function anUnknownLoginTakesTheTimeOfAWrongPassword(): void
    {
        $this->store(self::PASSWORD, 9);
        $wrong = $this->fastest('alice', 9);
        $unknown = $this->fastest('nobody', 9);

        $this->assertGreaterThan($wrong / 2, $unknown);
        $this->assertLessThan($wrong * 2, $unknown);
    }

    #[Test]
    public function attemptsAreLimitedWhetherThereIsAUserOrNot(): void
    {
        foreach (['alice', 'nobody'] as $login) {
            for ($i = 0; $i < 10; ++$i) {
                $this->failure($login);
            }

            try {
                $this->password()->verify($login, self::PASSWORD);
                $this->fail('The limit must be reached for ' . $login);
            } catch (TooManyAttemptsException $exception) {
                $this->assertSame('Too many attempts, try later.', $exception->getMessage());
            }
        }

        $this->clock->move('+15 minutes');
        $this->assertSame('1', $this->password()->verify('alice', self::PASSWORD)->value);
    }

    #[Test]
    public function theRightPasswordForgetsTheWrongOnes(): void
    {
        $this->failure('alice');
        $this->password()->verify('alice', self::PASSWORD);

        $this->assertSame([], $this->attempts->attempts);
    }

    #[Test]
    public function theLoginIsNotStoredWithAttempts(): void
    {
        $this->failure('my password typed as a login');

        $this->assertStringNotContainsString('typed', serialize($this->attempts->attempts));
    }

    #[Test]
    public function anOldHashIsMadeAnew(): void
    {
        $hash = $this->storedHash();
        $this->password(5)->verify('alice', self::PASSWORD);

        $this->assertNotSame($hash, $this->storedHash());
        $this->assertStringStartsWith('$2y$05$', $this->storedHash());
        $this->password(5)->verify('alice', self::PASSWORD);
    }

    #[Test]
    public function anOldPasswordTooShortForTodayStillSignsIn(): void
    {
        $this->store('short', 4);
        $hash = $this->storedHash();

        $this->assertSame('1', $this->password(5)->verify('alice', 'short')->value);
        $this->assertSame($hash, $this->storedHash());
    }

    #[Test]
    public function noAttemptsAreRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Password($this->passwords, $this->attempts, new PasswordHasher(), $this->clock, 0);
    }

    private function password(int $cost = 4, int $maxAttempts = 10): Password
    {
        $hasher = new PasswordHasher(algorithm: PASSWORD_BCRYPT, options: ['cost' => $cost]);

        return new Password($this->passwords, $this->attempts, $hasher, $this->clock, $maxAttempts);
    }

    private function store(string $password, int $cost): void
    {
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => $cost]);
        $this->passwords->passwords['alice'] = new StoredPassword(new UserId('1'), $hash);
    }

    private function storedHash(): string
    {
        return $this->passwords->passwords['alice']->hash;
    }

    private function failure(string $login, int $cost = 4): string
    {
        try {
            $this->password($cost, 100)->verify($login, 'wrong password');
        } catch (VerificationFailedException $exception) {
            return $exception->getMessage();
        }

        $this->fail('The password must not pass.');
    }

    private function fastest(string $login, int $cost): int
    {
        $times = [];

        for ($i = 0; $i < 5; ++$i) {
            $start = hrtime(true);
            $this->failure($login, $cost);
            $times[] = hrtime(true) - $start;
        }

        return (int) min($times);
    }
}
