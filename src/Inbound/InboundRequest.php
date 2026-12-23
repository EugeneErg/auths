<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Inbound;

use DateTimeImmutable;
use EugeneErg\Auths\ValueObjects\Action;
use EugeneErg\Auths\ValueObjects\ChannelAddress;
use EugeneErg\Auths\ValueObjects\ProviderType;
use EugeneErg\Auths\ValueObjects\UserId;

/**
 * A code shown in a browser that waits to be sent to us. It keeps hashes of the code and of the browser's token only.
 */
final readonly class InboundRequest
{
    public function __construct(
        public string $codeHash,
        public string $browserTokenHash,
        public ProviderType $type,
        public Action $action,
        public UserId|null $startedBy,
        public string|null $origin,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $expiresAt,
        /**
         * Who approved it; null while nobody has.
         */
        public ChannelAddress|null $approvedBy = null,
    ) {
    }
}
