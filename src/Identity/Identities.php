<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Identity;

use EugeneErg\Auths\Exceptions\ProofOfAnotherUserException;
use EugeneErg\Auths\Proof;
use EugeneErg\Auths\ValueObjects\ChannelAddress;
use EugeneErg\Auths\ValueObjects\ProviderType;
use EugeneErg\Auths\ValueObjects\UserId;
use Psr\Clock\ClockInterface;

/**
 * Addresses of users. An address nobody has confirmed cannot be looked up or attached: that takes a Proof.
 */
final readonly class Identities
{
    public function __construct(
        private IdentityRepositoryInterface $identities,
        private ClockInterface $clock,
    ) {
    }

    /**
     * The user to sign in; null when nobody has this address yet.
     */
    public function ownerOf(Proof $proof): UserId|null
    {
        return $this->identities->findOwner($proof->type, $proof->address);
    }

    /**
     * What the user can sign in by, for a page of settings and before detach(): that something is left. A password is not
     * among them.
     *
     * @return list<Identity> the first attached first
     */
    public function of(UserId $userId): array
    {
        return $this->identities->findByUser($userId);
    }

    /**
     * @throws ProofOfAnotherUserException when the proof was started by another signed-in user
     */
    public function attach(UserId $userId, Proof $proof): AttachResult
    {
        if ($proof->startedBy !== null && $proof->startedBy->value !== $userId->value) {
            throw new ProofOfAnotherUserException();
        }

        if ($this->identities->claim($proof->type, $proof->address, $userId, $this->clock->now())) {
            return AttachResult::Attached;
        }

        return $this->ownerOf($proof)?->value === $userId->value
            ? AttachResult::AlreadyAttached
            : AttachResult::OwnedByAnother;
    }

    /**
     * Needs no proof: people detach addresses they have lost. That the user has another way to sign in, and is who they
     * say, is for the application to check.
     *
     * @return bool false when the address is not of this user
     */
    public function detach(UserId $userId, ProviderType $type, ChannelAddress $address): bool
    {
        return $this->identities->release($type, $address, $userId);
    }
}
