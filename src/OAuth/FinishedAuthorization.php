<?php

declare(strict_types=1);

namespace EugeneErg\Auths\OAuth;

use EugeneErg\Auths\Proof;

final readonly class FinishedAuthorization
{
    public function __construct(
        /**
         * Proves the account at the provider, NOT the email in it.
         */
        public Proof $proof,
        /**
         * What the provider tells, to fill in a registration form.
         */
        public ExternalAccount $account,
    ) {
    }
}
