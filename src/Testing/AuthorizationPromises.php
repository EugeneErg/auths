<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Testing;

use DateTimeImmutable;
use EugeneErg\Auths\OAuth\Authorization;
use EugeneErg\Auths\OAuth\AuthorizationRepositoryInterface;
use EugeneErg\Auths\ValueObjects\Action;
use EugeneErg\Auths\ValueObjects\ProviderType;
use EugeneErg\Auths\ValueObjects\UserId;

/**
 * The promises of an AuthorizationRepositoryInterface, for a PHPUnit test of any implementation. Every test begins with
 * an empty repository.
 *
 * It does not check what two processes do at the same moment: an implementation must try that by itself.
 */
trait AuthorizationPromises
{
    abstract protected function authorizations(): AuthorizationRepositoryInterface;

    public function testAnAuthorizationIsTakenOnceAndAsItWasSaved(): void
    {
        $byUser = $this->authorization('aZ', $this->userId());
        $byNobody = $this->authorization('az');
        $this->authorizations()->add($byUser);
        $this->authorizations()->add($byNobody);

        self::assertEquals($byUser, $this->take('aZ'));
        self::assertNull($this->take('aZ'));
        self::assertEquals($byNobody, $this->take('az'), 'hashes are compared exactly, and the others stay');
        self::assertNull($this->take('unknown'));
    }

    public function testAnExpiredAuthorizationIsNotGiven(): void
    {
        $this->authorizations()->add($this->authorization('a'));
        $this->authorizations()->add($this->authorization('b'));

        self::assertNotNull($this->take('a', '00:09:59'));
        self::assertNull($this->take('b', '00:10:00'));
    }

    /**
     * A user that may be stored: override it when the storage knows only those that exist.
     */
    protected function userId(): UserId
    {
        return new UserId('1');
    }

    private function authorization(string $name, UserId|null $startedBy = null): Authorization
    {
        return new Authorization(
            stateHash: str_pad($name, 43, '_'),
            browserTokenHash: str_pad('browser-' . $name, 43, '_'),
            type: new ProviderType('google'),
            action: new Action('sign-in'),
            startedBy: $startedBy,
            redirectUri: 'https://app.example/oauth?a=1&b=%20',
            createdAt: new DateTimeImmutable('2026-01-01 00:00:00'),
            expiresAt: new DateTimeImmutable('2026-01-01 00:10:00'),
        );
    }

    private function take(string $name, string $at = '00:01:00'): Authorization|null
    {
        return $this->authorizations()->take(str_pad($name, 43, '_'), new DateTimeImmutable('2026-01-01 ' . $at));
    }
}
