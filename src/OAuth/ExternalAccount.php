<?php

declare(strict_types=1);

namespace EugeneErg\Auths\OAuth;

use EugeneErg\Auths\ValueObjects\ChannelAddress;

/**
 * An account at the provider.
 */
final readonly class ExternalAccount
{
    public function __construct(
        /**
         * The permanent id at the provider ("sub" in OpenID Connect), never an email: emails change hands.
         */
        public ChannelAddress $id,
        public string|null $email = null,
        /**
         * Whether the provider says it has verified the email. False when it does not say.
         */
        public bool $emailVerified = false,
        public string|null $name = null,
    ) {
    }
}
