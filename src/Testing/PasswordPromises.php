<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Testing;

use EugeneErg\Auths\Password\PasswordRepositoryInterface;
use EugeneErg\Auths\ValueObjects\UserId;

/**
 * The promises of a PasswordRepositoryInterface, for a PHPUnit test of any implementation. Every test begins without
 * users.
 *
 * It does not check what two processes do at the same moment: an implementation must try that by itself.
 */
trait PasswordPromises
{
    abstract protected function passwords(): PasswordRepositoryInterface;

    /**
     * Adds a user to where the repository looks for them.
     */
    abstract protected function saveUser(string $login, string|null $hash): UserId;

    public function testAPasswordIsFoundByTheExactLogin(): void
    {
        $user = $this->saveUser('anna', 'hash of anna');

        self::assertEquals($user, $this->passwords()->find('anna')?->userId);
        self::assertSame('hash of anna', $this->passwords()->find('anna')?->hash);

        foreach (['Anna', 'anna ', "ann\u{E1}", 'boris', ''] as $other) {
            self::assertNull($this->passwords()->find($other), 'found by "' . $other . '"');
        }
    }

    public function testAUserWithoutAPasswordIsNotFound(): void
    {
        $this->saveUser('anna', null);

        self::assertNull($this->passwords()->find('anna'));
    }

    public function testAHashIsReplacedUnlessThePasswordWasChanged(): void
    {
        $anna = $this->saveUser('anna', 'old');
        $this->saveUser('boris', 'old');

        $this->passwords()->rehash($anna, 'old', 'new');
        self::assertSame('new', $this->passwords()->find('anna')?->hash);
        self::assertSame('old', $this->passwords()->find('boris')?->hash);

        $this->passwords()->rehash($anna, 'old', 'late');
        self::assertSame('new', $this->passwords()->find('anna')?->hash);
    }
}
