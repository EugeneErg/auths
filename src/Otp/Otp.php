<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Otp;

use EugeneErg\Auths\Exceptions\TooManyChallengesException;
use EugeneErg\Auths\Exceptions\VerificationFailedException;
use EugeneErg\Auths\Proof;
use EugeneErg\Auths\ValueObjects\Action;
use EugeneErg\Auths\ValueObjects\ChannelAddress;
use EugeneErg\Auths\ValueObjects\ProviderType;
use EugeneErg\Auths\ValueObjects\UserId;
use InvalidArgumentException;
use Psr\Clock\ClockInterface;
use SensitiveParameter;

use function strlen;

/**
 * Proves that somebody owns an address by a code sent to it. One object serves one channel (email, sms…).
 *
 * It never looks for an account, so nothing here can tell whether an address has one.
 */
final readonly class Otp
{
    private const int MIN_SECRET_BYTES = 32;

    /**
     * @param string $secret the key of the code hashes, at least 32 random bytes, kept apart from the database: six
     *                       digits are found from a plain hash at once
     */
    public function __construct(
        private ProviderType $type,
        private CodeSenderInterface $sender,
        private ChallengeRepositoryInterface $challenges,
        private ClockInterface $clock,
        #[SensitiveParameter]
        private string $secret,
        private OtpPolicy $policy = new OtpPolicy(),
    ) {
        if (strlen($secret) < self::MIN_SECRET_BYTES) {
            throw new InvalidArgumentException('The secret must have at least 32 bytes.');
        }
    }

    /**
     * Sends a code. The address must be normalized by the application: the limit counts exact addresses.
     *
     * @param UserId|null $startedBy the signed-in user, when there is one
     *
     * @throws TooManyChallengesException whether the address has an account or not
     */
    public function start(ChannelAddress $address, Action $action, UserId|null $startedBy = null): StartedChallenge
    {
        $now = $this->clock->now();
        $id = new ChallengeId(bin2hex(random_bytes(16)));
        $code = $this->generateCode();
        $challenge = new Challenge(
            id: $id,
            type: $this->type,
            address: $address,
            action: $action,
            startedBy: $startedBy,
            codeHash: $this->hash($id, $code),
            createdAt: $now,
            expiresAt: $now->add($this->policy->ttl),
        );

        if (!$this->challenges->add($challenge, $this->policy->maxChallenges, $now->sub($this->policy->window))) {
            throw new TooManyChallengesException();
        }

        $this->sender->send($address, $code, $action, $challenge->expiresAt);

        return new StartedChallenge($id, $challenge->expiresAt);
    }

    /**
     * Checks an entered code.
     *
     * @param Action $action what is being confirmed now: a code sent for one action does not confirm another
     *
     * @throws VerificationFailedException one for every reason, so that it tells nothing to who guesses
     */
    public function verify(ChallengeId $id, #[SensitiveParameter] string $code, Action $action): Proof
    {
        $now = $this->clock->now();
        // counted before the code is compared, so that guesses made at the same time do not pass the limit
        $challenge = $this->challenges->attempt($id, $this->policy->maxAttempts, $now);

        if ($challenge === null
            || !hash_equals($challenge->codeHash, $this->hash($id, $code))
            || $challenge->type->value !== $this->type->value
            || $challenge->action->value !== $action->value
            || !$this->challenges->consume($id, $now)
        ) {
            throw new VerificationFailedException();
        }

        return new Proof($challenge->type, $challenge->address, $challenge->action, $challenge->startedBy, $now);
    }

    private function generateCode(): string
    {
        $code = '';

        for ($i = 0; $i < $this->policy->digits; ++$i) {
            $code .= random_int(0, 9);
        }

        return $code;
    }

    private function hash(ChallengeId $id, #[SensitiveParameter] string $code): string
    {
        return hash_hmac('sha256', $id->value . '|' . $code, $this->secret);
    }
}
