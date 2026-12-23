<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Unit\Identity;

use DateTimeImmutable;
use EugeneErg\Auths\Exceptions\ProofOfAnotherUserException;
use EugeneErg\Auths\Identity\AttachResult;
use EugeneErg\Auths\Identity\Identities;
use EugeneErg\Auths\Identity\Identity;
use EugeneErg\Auths\Proof;
use EugeneErg\Auths\Tests\Support\FrozenClock;
use EugeneErg\Auths\Tests\Support\InMemoryIdentities;
use EugeneErg\Auths\ValueObjects\Action;
use EugeneErg\Auths\ValueObjects\ChannelAddress;
use EugeneErg\Auths\ValueObjects\ProviderType;
use EugeneErg\Auths\ValueObjects\UserId;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Identities::class)]
#[CoversClass(Identity::class)]
#[CoversClass(ProofOfAnotherUserException::class)]
#[UsesClass(Proof::class)]
#[UsesClass(Action::class)]
#[UsesClass(ChannelAddress::class)]
#[UsesClass(ProviderType::class)]
#[UsesClass(UserId::class)]
final class IdentitiesTest extends TestCase
{
    private Identities $identities;

    protected function setUp(): void
    {
        $this->identities = new Identities(new InMemoryIdentities(), new FrozenClock());
    }

    #[Test]
    public function aNewAddressHasNoOwnerUntilItIsAttached(): void
    {
        $this->assertNull($this->identities->ownerOf($this->proof()));
        $this->assertSame(AttachResult::Attached, $this->identities->attach(new UserId('bob'), $this->proof()));
        $this->assertSame('bob', $this->identities->ownerOf($this->proof())?->value);
    }

    #[Test]
    public function attachingTwiceIsNoConflict(): void
    {
        $this->identities->attach(new UserId('bob'), $this->proof());

        $this->assertSame(AttachResult::AlreadyAttached, $this->identities->attach(new UserId('bob'), $this->proof()));
    }

    #[Test]
    public function anAddressOfAnotherUserStaysTheirs(): void
    {
        $this->identities->attach(new UserId('bob'), $this->proof());

        $result = $this->identities->attach(new UserId('alice'), $this->proof(new UserId('alice')));

        $this->assertSame(AttachResult::OwnedByAnother, $result);
        $this->assertSame('bob', $this->identities->ownerOf($this->proof())?->value);
    }

    #[Test]
    public function aProofStartedByOneUserIsNotTakenForAnother(): void
    {
        $this->expectException(ProofOfAnotherUserException::class);
        $this->identities->attach(new UserId('bob'), $this->proof(new UserId('alice')));
    }

    #[Test]
    public function onlyTheOwnerDetachesAnAddress(): void
    {
        $proof = $this->proof();
        $this->identities->attach(new UserId('bob'), $proof);

        $this->assertFalse($this->identities->detach(new UserId('alice'), $proof->type, $proof->address));
        $this->assertSame('bob', $this->identities->ownerOf($proof)?->value);
        $this->assertTrue($this->identities->detach(new UserId('bob'), $proof->type, $proof->address));
        $this->assertNull($this->identities->ownerOf($proof));
    }

    #[Test]
    public function aUserSeesWhatTheySignInBy(): void
    {
        $proof = $this->proof();
        $this->assertSame([], $this->identities->of(new UserId('bob')));
        $this->identities->attach(new UserId('bob'), $proof);

        $expected = new Identity($proof->type, $proof->address, (new FrozenClock())->now());
        $this->assertEquals([$expected], $this->identities->of(new UserId('bob')));
        $this->assertSame([], $this->identities->of(new UserId('alice')));
    }

    private function proof(UserId|null $startedBy = null): Proof
    {
        return new Proof(
            new ProviderType('google'),
            new ChannelAddress('bob-google'),
            new Action('attach'),
            $startedBy,
            new DateTimeImmutable('2026-01-01'),
        );
    }
}
