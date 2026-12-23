<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Support;

use DateTimeImmutable;
use EugeneErg\Auths\Inbound\InboundRequest;
use EugeneErg\Auths\Inbound\InboundRequestRepositoryInterface;
use EugeneErg\Auths\ValueObjects\ChannelAddress;

final class InMemoryInboundRequests implements InboundRequestRepositoryInterface
{
    /**
     * @var array<string, InboundRequest>
     */
    public array $requests = [];

    /**
     * Another request has just removed it.
     */
    public bool $loseRace = false;

    public function add(InboundRequest $request): void
    {
        $this->requests[$request->browserTokenHash] = $request;
    }

    public function findByCode(string $codeHash, DateTimeImmutable $now): InboundRequest|null
    {
        foreach ($this->requests as $request) {
            if ($request->codeHash === $codeHash && $now < $request->expiresAt) {
                return $request;
            }
        }

        return null;
    }

    public function findByBrowserToken(string $browserTokenHash, DateTimeImmutable $now): InboundRequest|null
    {
        $request = $this->requests[$browserTokenHash] ?? null;

        return $request === null || $now >= $request->expiresAt ? null : $request;
    }

    public function approve(string $codeHash, ChannelAddress $approvedBy, DateTimeImmutable $now): bool
    {
        $request = $this->findByCode($codeHash, $now);

        if ($request === null || $request->approvedBy !== null) {
            return false;
        }

        $this->requests[$request->browserTokenHash] = new InboundRequest(
            $request->codeHash,
            $request->browserTokenHash,
            $request->type,
            $request->action,
            $request->startedBy,
            $request->origin,
            $request->createdAt,
            $request->expiresAt,
            $approvedBy,
        );

        return true;
    }

    public function remove(string $browserTokenHash): bool
    {
        $found = isset($this->requests[$browserTokenHash]);
        unset($this->requests[$browserTokenHash]);

        return $found && !$this->loseRace;
    }
}
