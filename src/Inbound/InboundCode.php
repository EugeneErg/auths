<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Inbound;

use DateInterval;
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
 * Proves that somebody owns an address by a code they send from it: the site shows the code, the user sends it to a bot.
 * One object serves one channel.
 *
 * Only for channels that tell for certain who the sender is, as messengers do. The number of an SMS and the From of an
 * email are easy to forge.
 */
final readonly class InboundCode
{
    /**
     * No vowels, so no words; no digits, so nothing to confuse with letters (RFC 8628, 6.1).
     */
    private const string ALPHABET = 'BCDFGHJKLMNPQRSTVWXZ';

    /**
     * 12 of 20 letters are 51 bits: they are not guessed in the time a code lives.
     */
    private const int MIN_LENGTH = 12;

    public function __construct(
        private ProviderType $type,
        private InboundRequestRepositoryInterface $requests,
        private ClockInterface $clock,
        private DateInterval $ttl = new DateInterval('PT10M'),
        private int $length = self::MIN_LENGTH,
    ) {
        if ($length < self::MIN_LENGTH) {
            throw new InvalidArgumentException('A code must have at least 12 letters.');
        }
    }

    /**
     * In the browser: makes a code to show.
     *
     * @param UserId|null $startedBy the signed-in user, when there is one
     * @param string|null $origin where it is started, for the user to recognize: "Chrome, Berlin". Never the
     *                            User-Agent as it is: it is written by whoever has started it
     */
    public function start(Action $action, UserId|null $startedBy = null, string|null $origin = null): StartedInboundCode
    {
        $now = $this->clock->now();
        $code = $this->generateCode();
        $browserToken = bin2hex(random_bytes(32));
        $expiresAt = $now->add($this->ttl);

        $this->requests->add(new InboundRequest(
            codeHash: $this->hashCode($code),
            browserTokenHash: hash('sha256', $browserToken),
            type: $this->type,
            action: $action,
            startedBy: $startedBy,
            origin: $origin,
            createdAt: $now,
            expiresAt: $expiresAt,
        ));

        return new StartedInboundCode($code, $browserToken, $expiresAt);
    }

    /**
     * In the bot: what the code would approve. Show it and ask before approve(): somebody else may have started it and
     * talked the user into sending the code.
     *
     * @return PendingRequest|null null when the code is wrong, has expired or is approved already
     */
    public function find(#[SensitiveParameter] string $code): PendingRequest|null
    {
        $request = $this->requests->findByCode($this->hashCode($code), $this->clock->now());

        if ($request === null || $request->approvedBy !== null || $request->type->value !== $this->type->value) {
            return null;
        }

        return new PendingRequest($request->action, $request->origin, $request->createdAt);
    }

    /**
     * In the bot, once the user has agreed.
     *
     * @param ChannelAddress $sender the permanent id of the sender, told by the messenger and not by the message; the
     *                               application must have checked that the webhook came from the messenger
     *
     * @return bool false when there is nothing to approve any more
     */
    public function approve(#[SensitiveParameter] string $code, ChannelAddress $sender): bool
    {
        return $this->find($code) !== null
            && $this->requests->approve($this->hashCode($code), $sender, $this->clock->now());
    }

    /**
     * In the browser: call it now and then until it gives a proof.
     *
     * @param string $browserToken the token of start(), from the cookie; '' when there is no cookie
     * @param Action $action what is being confirmed now: a code for one action does not confirm another
     *
     * @return Proof|null null while the user has not approved
     *
     * @throws VerificationFailedException when there is nothing to wait for; one for every reason
     */
    public function finish(#[SensitiveParameter] string $browserToken, Action $action): Proof|null
    {
        $now = $this->clock->now();
        $hash = hash('sha256', $browserToken);
        $request = $this->requests->findByBrowserToken($hash, $now);

        if ($request === null
            || $request->type->value !== $this->type->value
            || $request->action->value !== $action->value
        ) {
            throw new VerificationFailedException();
        }

        if ($request->approvedBy === null) {
            return null;
        }

        if (!$this->requests->remove($hash)) {
            throw new VerificationFailedException();
        }

        return new Proof($request->type, $request->approvedBy, $request->action, $request->startedBy, $now);
    }

    private function generateCode(): string
    {
        $code = '';

        for ($i = 0; $i < $this->length; ++$i) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $code;
    }

    /**
     * People type codes in small letters, with spaces and dashes.
     */
    private function hashCode(#[SensitiveParameter] string $code): string
    {
        return hash('sha256', strtoupper(str_replace([' ', '-'], '', trim($code))));
    }
}
