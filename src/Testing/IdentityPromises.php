<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Testing;

use DateTimeImmutable;
use EugeneErg\Auths\Identity\Identity;
use EugeneErg\Auths\Identity\IdentityRepositoryInterface;
use EugeneErg\Auths\ValueObjects\ChannelAddress;
use EugeneErg\Auths\ValueObjects\ProviderType;
use EugeneErg\Auths\ValueObjects\UserId;

/**
 * The promises of an IdentityRepositoryInterface, for a PHPUnit test of any implementation. Every test begins with an
 * empty repository.
 *
 * It does not check what two processes do at the same moment: an implementation must try that by itself.
 */
trait IdentityPromises
{
    abstract protected function identities(): IdentityRepositoryInterface;

    public function testAddressesOfAUserComeFromTheFirstGiven(): void
    {
        self::assertSame([], $this->identities()->findByUser($this->userId()));

        $this->claim('telegram', '100', $this->userId(), '2026-01-03');
        $this->claim('email', 'a@example.com', $this->userId(), '2026-01-01');
        $this->claim('google', 'aZ', $this->anotherUserId(), '2026-01-01');
        $this->claim('email', 'b@example.com', $this->userId(), '2026-01-02');
        $this->claim('google', 'aZ', $this->userId(), '2026-01-04');

        $email = new Identity(new ProviderType('email'), new ChannelAddress('a@example.com'), new DateTimeImmutable('2026-01-01'));
        $another = new Identity(new ProviderType('email'), new ChannelAddress('b@example.com'), new DateTimeImmutable('2026-01-02'));
        $telegram = new Identity(new ProviderType('telegram'), new ChannelAddress('100'), new DateTimeImmutable('2026-01-03'));
        self::assertEquals([$email, $another, $telegram], $this->identities()->findByUser($this->userId()));
        self::assertCount(1, $this->identities()->findByUser($this->anotherUserId()));

        $this->release('a@example.com', $this->userId());
        self::assertEquals([$another, $telegram], $this->identities()->findByUser($this->userId()));
    }

    public function testAnAddressIsGivenToTheFirstWhoClaimsIt(): void
    {
        self::assertNull($this->owner('email', 'a@example.com'));
        self::assertTrue($this->claim('email', 'a@example.com', $this->userId()));
        self::assertFalse($this->claim('email', 'a@example.com', $this->anotherUserId()));
        self::assertFalse($this->claim('email', 'a@example.com', $this->userId()), 'it was given before, not now');
        self::assertEquals($this->userId(), $this->owner('email', 'a@example.com'));
    }

    public function testAddressesAreComparedExactlyAndWithTheirType(): void
    {
        $this->claim('email', 'a@example.com', $this->userId());

        self::assertNull($this->owner('email', 'A@example.com'));
        self::assertNull($this->owner('google', 'a@example.com'));
        self::assertTrue($this->claim('google', 'a@example.com', $this->anotherUserId()));
        self::assertTrue($this->claim('email', 'A@example.com', $this->anotherUserId()));
        self::assertEquals($this->userId(), $this->owner('email', 'a@example.com'));
    }

    public function testOnlyTheOwnerReleasesAnAddress(): void
    {
        $this->claim('email', 'a@example.com', $this->userId());
        $this->claim('email', 'b@example.com', $this->userId());

        self::assertFalse($this->release('a@example.com', $this->anotherUserId()));
        self::assertEquals($this->userId(), $this->owner('email', 'a@example.com'));
        self::assertTrue($this->release('a@example.com', $this->userId()));
        self::assertFalse($this->release('a@example.com', $this->userId()));
        self::assertNull($this->owner('email', 'a@example.com'));
        self::assertEquals($this->userId(), $this->owner('email', 'b@example.com'));
    }

    public function testAReleasedAddressMayGetANewOwner(): void
    {
        $this->claim('email', 'a@example.com', $this->userId());
        $this->release('a@example.com', $this->userId());

        self::assertTrue($this->claim('email', 'a@example.com', $this->anotherUserId()));
        self::assertEquals($this->anotherUserId(), $this->owner('email', 'a@example.com'));
    }

    /**
     * A user that may be stored: override it when the storage knows only those that exist.
     */
    protected function userId(): UserId
    {
        return new UserId('1');
    }

    /**
     * Another one.
     */
    protected function anotherUserId(): UserId
    {
        return new UserId('2');
    }

    private function owner(string $type, string $address): UserId|null
    {
        return $this->identities()->findOwner(new ProviderType($type), new ChannelAddress($address));
    }

    private function claim(string $type, string $address, UserId $userId, string $at = '2026-01-01'): bool
    {
        return $this->identities()->claim(
            new ProviderType($type),
            new ChannelAddress($address),
            $userId,
            new DateTimeImmutable($at),
        );
    }

    private function release(string $address, UserId $userId): bool
    {
        return $this->identities()->release(new ProviderType('email'), new ChannelAddress($address), $userId);
    }
}
