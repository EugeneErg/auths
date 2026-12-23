<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Unit\Password;

use EugeneErg\Auths\Exceptions\UnacceptablePasswordException;
use EugeneErg\Auths\Password\PasswordHasher;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function defined;

use const PASSWORD_BCRYPT;

/**
 * @internal
 */
#[CoversClass(PasswordHasher::class)]
#[CoversClass(UnacceptablePasswordException::class)]
final class PasswordHasherTest extends TestCase
{
    #[Test]
    public function aHashFitsItsPasswordOnly(): void
    {
        $hasher = $this->bcrypt();
        $hash = $hasher->hash('пароль12');

        $this->assertTrue($hasher->verify('пароль12', $hash));
        $this->assertFalse($hasher->verify('пароль13', $hash));
        $this->assertFalse($hasher->needsRehash($hash));
        $this->assertTrue((new PasswordHasher(options: ['cost' => 5], algorithm: PASSWORD_BCRYPT))->needsRehash($hash));
    }

    #[Test]
    public function theDefaultIsTheStrongestPhpHas(): void
    {
        $hash = (new PasswordHasher())->hash('password');

        $this->assertSame(
            defined('PASSWORD_ARGON2ID') ? 'argon2id' : 'bcrypt',
            password_get_info($hash)['algoName'],
        );
    }

    #[Test]
    #[DataProvider('provideAnUnacceptablePasswordIsRefusedCases')]
    public function anUnacceptablePasswordIsRefused(string $password): void
    {
        $this->expectException(UnacceptablePasswordException::class);
        $this->bcrypt()->hash($password);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideAnUnacceptablePasswordIsRefusedCases(): iterable
    {
        yield 'seven letters of two bytes' => ['парольч'];

        yield 'more than bcrypt reads' => [str_repeat('a', 73)];

        yield 'a null byte' => ["password\0"];

        yield 'not UTF-8' => ["password\xff"];
    }

    #[Test]
    public function aVeryLongPasswordIsNotHashed(): void
    {
        $password = str_repeat('a', 1025);

        $this->assertFalse($this->bcrypt()->verify($password, password_hash($password, PASSWORD_BCRYPT, ['cost' => 4])));
    }

    #[Test]
    public function aShortMinimumIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new PasswordHasher(minLength: 7);
    }

    private function bcrypt(): PasswordHasher
    {
        return new PasswordHasher(algorithm: PASSWORD_BCRYPT, options: ['cost' => 4]);
    }
}
