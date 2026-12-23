<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Password;

use DateInterval;
use EugeneErg\Auths\Exceptions\TooManyAttemptsException;
use EugeneErg\Auths\Exceptions\UnacceptablePasswordException;
use EugeneErg\Auths\Exceptions\VerificationFailedException;
use EugeneErg\Auths\ValueObjects\UserId;
use InvalidArgumentException;
use Psr\Clock\ClockInterface;
use SensitiveParameter;

/**
 * Checks a login and a password. A user nobody knows and a wrong password look the same: one error, one time, one limit.
 *
 * It gives the user and not a Proof: a password proves an account, not that somebody owns an address.
 */
final readonly class Password
{
    public function __construct(
        private PasswordRepositoryInterface $passwords,
        private AttemptRepositoryInterface $attempts,
        private PasswordHasher $hasher,
        private ClockInterface $clock,
        private int $maxAttempts = 10,
        /**
         * The time within which no more than $maxAttempts wrong passwords are taken for one login.
         */
        private DateInterval $window = new DateInterval('PT15M'),
    ) {
        if ($maxAttempts < 1) {
            throw new InvalidArgumentException('At least one attempt must be allowed.');
        }
    }

    /**
     * @param string $login normalized by the application, in the same way as when it was stored
     *
     * @throws TooManyAttemptsException whether there is such a user or not, and even if the password is right
     * @throws VerificationFailedException one for every reason
     */
    public function verify(string $login, #[SensitiveParameter] string $password): UserId
    {
        $now = $this->clock->now();
        // people type passwords into the field of the login: what is stored must not show them
        $key = hash('sha256', $login);

        // counted before the password is checked, so that guesses made at the same time do not pass the limit
        if (!$this->attempts->add($key, $this->maxAttempts, $now->sub($this->window), $now)) {
            throw new TooManyAttemptsException();
        }

        $stored = $this->passwords->find($login);

        if ($stored === null) {
            $this->hasher->pretend();

            throw new VerificationFailedException();
        }

        if (!$this->hasher->verify($password, $stored->hash)) {
            throw new VerificationFailedException();
        }

        $this->attempts->clear($key);
        $this->rehash($stored, $password);

        return $stored->userId;
    }

    private function rehash(StoredPassword $stored, #[SensitiveParameter] string $password): void
    {
        if (!$this->hasher->needsRehash($stored->hash)) {
            return;
        }

        try {
            $hash = $this->hasher->hash($password);
        } catch (UnacceptablePasswordException) {
            // set before the rules of today: it still signs in, with the hash it has
            return;
        }

        $this->passwords->rehash($stored->userId, $stored->hash, $hash);
    }
}
