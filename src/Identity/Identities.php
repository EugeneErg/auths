<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Identity;

use EugeneErg\Auths\Exceptions\ProofOfAnotherUserException;
use EugeneErg\Auths\Proof;
use EugeneErg\Auths\ValueObjects\UserId;
use Psr\Clock\ClockInterface;

/**
 * Addresses of users. It takes a Proof everywhere, so an address nobody has confirmed cannot be looked up or attached.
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
}
