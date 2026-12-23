<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Identity;

enum AttachResult
{
    case Attached;

    /**
     * It was attached to this very user before.
     */
    case AlreadyAttached;

    /**
     * Nothing was changed. The application decides what to do; the user need not be told whose the address is.
     */
    case OwnedByAnother;
}
