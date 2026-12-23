<?php

declare(strict_types=1);

namespace EugeneErg\Auths;

use DateTimeImmutable;
use EugeneErg\Auths\ValueObjects\Action;
use EugeneErg\Auths\ValueObjects\ChannelAddress;
use EugeneErg\Auths\ValueObjects\ProviderType;
use EugeneErg\Auths\ValueObjects\UserId;

/**
 * The fact that somebody has just proved they own an address, whatever way they did it.
 *
 * It says nothing about whose account the address belongs to: ask Identities::ownerOf().
 */
final readonly class Proof
{
    /**
     * @internal made by the ways to prove (Otp and others), never by an application
     */
    public function __construct(
        public ProviderType $type,
        public ChannelAddress $address,
        public Action $action,
        /**
         * The user who started it when they were signed in; NOT the owner of the address.
         */
        public UserId|null $startedBy,
        public DateTimeImmutable $provedAt,
    ) {
    }
}
