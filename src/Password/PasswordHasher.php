<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Password;

use EugeneErg\Auths\Exceptions\UnacceptablePasswordException;
use InvalidArgumentException;
use SensitiveParameter;

use function defined;
use function strlen;

use const PASSWORD_ARGON2ID;
use const PASSWORD_BCRYPT;

/**
 * Makes hashes for the application to store and checks them. It checks any hash of password_hash(), so those the
 * application has already go on working.
 */
final readonly class PasswordHasher
{
    /**
     * Bcrypt drops the rest silently: two passwords with the same beginning would be one.
     */
    private const int BCRYPT_BYTES = 72;

    private const int MAX_BYTES = 1024;

    private string $algorithm;

    /**
     * @param string|null $algorithm one of the PASSWORD_ constants; Argon2id by default, bcrypt where PHP is built
     *                               without it
     * @param array<string, int> $options of password_hash()
     */
    public function __construct(
        private int $minLength = 8,
        string|null $algorithm = null,
        private array $options = [],
    ) {
        if ($minLength < 8) {
            throw new InvalidArgumentException('A password must have at least 8 characters.');
        }

        $this->algorithm = $algorithm ?? (defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT);
    }

    /**
     * @throws UnacceptablePasswordException
     */
    public function hash(#[SensitiveParameter] string $password): string
    {
        $length = preg_match_all('/./us', $password);
        $maxBytes = $this->algorithm === PASSWORD_BCRYPT ? self::BCRYPT_BYTES : self::MAX_BYTES;

        if ($length === false
            || $length < $this->minLength
            || strlen($password) > $maxBytes
            || str_contains($password, "\0")
        ) {
            throw new UnacceptablePasswordException();
        }

        return password_hash($password, $this->algorithm, $this->options);
    }

    public function verify(#[SensitiveParameter] string $password, string $hash): bool
    {
        return strlen($password) <= self::MAX_BYTES && password_verify($password, $hash);
    }

    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, $this->algorithm, $this->options);
    }

    /**
     * Takes the time of verify() when there is nothing to verify.
     *
     * @return string a hash of nobody's password, of no use but for the time it takes
     */
    public function pretend(): string
    {
        return password_hash('nobody', $this->algorithm, $this->options);
    }
}
