<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Inbound;

use DateTimeImmutable;
use EugeneErg\Auths\ValueObjects\ChannelAddress;

/**
 * An expired request ($now is not before expiresAt) is not found by any method.
 */
interface InboundRequestRepositoryInterface
{
    public function add(InboundRequest $request): void;

    public function findByCode(string $codeHash, DateTimeImmutable $now): InboundRequest|null;

    public function findByBrowserToken(string $browserTokenHash, DateTimeImmutable $now): InboundRequest|null;

    /**
     * Saves who approved the request. Must be atomic: only the first one is saved.
     *
     * @return bool whether it was saved
     */
    public function approve(string $codeHash, ChannelAddress $approvedBy, DateTimeImmutable $now): bool;

    /**
     * Removes the request. Must be atomic: of two calls only one gets true.
     */
    public function remove(string $browserTokenHash): bool;
}
