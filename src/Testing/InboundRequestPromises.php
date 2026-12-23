<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Testing;

use DateTimeImmutable;
use EugeneErg\Auths\Inbound\InboundRequest;
use EugeneErg\Auths\Inbound\InboundRequestRepositoryInterface;
use EugeneErg\Auths\ValueObjects\Action;
use EugeneErg\Auths\ValueObjects\ChannelAddress;
use EugeneErg\Auths\ValueObjects\ProviderType;
use EugeneErg\Auths\ValueObjects\UserId;

/**
 * The promises of an InboundRequestRepositoryInterface, for a PHPUnit test of any implementation. Every test begins
 * with an empty repository.
 *
 * It does not check what two processes do at the same moment: an implementation must try that by itself.
 */
trait InboundRequestPromises
{
    abstract protected function requests(): InboundRequestRepositoryInterface;

    public function testARequestIsFoundAsItWasSaved(): void
    {
        $full = $this->request('a', $this->userId(), "Chrome, \u{411}\u{435}\u{440}\u{43B}\u{438}\u{43D}");
        $bare = $this->request('b');
        $this->requests()->add($full);
        $this->requests()->add($bare);

        self::assertEquals($full, $this->byCode('a'));
        self::assertEquals($full, $this->byBrowser('a'));
        self::assertEquals($bare, $this->byCode('b'));
        self::assertNull($this->byCode('c'));
        self::assertNull($this->byBrowser('c'));
        self::assertNull($this->requests()->findByCode($this->browserHash('a'), $this->now()), 'the token is no code');
        self::assertNull($this->requests()->findByBrowserToken($this->codeHash('a'), $this->now()), 'the code is no token');
    }

    public function testOnlyTheFirstApprovalIsSaved(): void
    {
        $this->requests()->add($this->request('a'));
        $this->requests()->add($this->request('b'));

        self::assertTrue($this->approve('a', '100'));
        self::assertFalse($this->approve('a', '200'));
        self::assertFalse($this->approve('c', '100'));
        self::assertEquals($this->request('a', approvedBy: '100'), $this->byBrowser('a'));
        self::assertEquals($this->request('a', approvedBy: '100'), $this->byCode('a'));
        self::assertEquals($this->request('b'), $this->byBrowser('b'));
    }

    public function testAnExpiredRequestIsNotFound(): void
    {
        $this->requests()->add($this->request('a'));

        self::assertNotNull($this->byCode('a', '00:09:59'));
        self::assertNull($this->byCode('a', '00:10:00'));
        self::assertNull($this->byBrowser('a', '00:10:00'));
        self::assertFalse($this->approve('a', '100', '00:10:00'));
        self::assertTrue($this->approve('a', '100', '00:09:59'));
    }

    public function testARequestIsRemovedOnce(): void
    {
        $this->requests()->add($this->request('a'));
        $this->requests()->add($this->request('b'));

        self::assertTrue($this->requests()->remove($this->browserHash('a')));
        self::assertFalse($this->requests()->remove($this->browserHash('a')));
        self::assertNull($this->byCode('a'));
        self::assertNull($this->byBrowser('a'));
        self::assertNotNull($this->byCode('b'));
    }

    /**
     * A user that may be stored: override it when the storage knows only those that exist.
     */
    protected function userId(): UserId
    {
        return new UserId('1');
    }

    private function request(
        string $name,
        UserId|null $startedBy = null,
        string|null $origin = null,
        string|null $approvedBy = null,
    ): InboundRequest {
        return new InboundRequest(
            codeHash: $this->codeHash($name),
            browserTokenHash: $this->browserHash($name),
            type: new ProviderType('telegram'),
            action: new Action('sign-in'),
            startedBy: $startedBy,
            origin: $origin,
            createdAt: new DateTimeImmutable('2026-01-01 00:00:00'),
            expiresAt: new DateTimeImmutable('2026-01-01 00:10:00'),
            approvedBy: $approvedBy === null ? null : new ChannelAddress($approvedBy),
        );
    }

    private function codeHash(string $name): string
    {
        return hash('sha256', 'code ' . $name);
    }

    private function browserHash(string $name): string
    {
        return hash('sha256', 'browser ' . $name);
    }

    private function byCode(string $name, string $at = '00:01:00'): InboundRequest|null
    {
        return $this->requests()->findByCode($this->codeHash($name), $this->now($at));
    }

    private function byBrowser(string $name, string $at = '00:01:00'): InboundRequest|null
    {
        return $this->requests()->findByBrowserToken($this->browserHash($name), $this->now($at));
    }

    private function approve(string $name, string $sender, string $at = '00:01:00'): bool
    {
        return $this->requests()->approve($this->codeHash($name), new ChannelAddress($sender), $this->now($at));
    }

    private function now(string $time = '00:01:00'): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-01-01 ' . $time);
    }
}
