<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Unit\OAuth;

use EugeneErg\Auths\Exceptions\VerificationFailedException;
use EugeneErg\Auths\OAuth\Authorization;
use EugeneErg\Auths\OAuth\AuthorizationRequest;
use EugeneErg\Auths\OAuth\ExternalAccount;
use EugeneErg\Auths\OAuth\FinishedAuthorization;
use EugeneErg\Auths\OAuth\OAuth;
use EugeneErg\Auths\OAuth\Pkce;
use EugeneErg\Auths\OAuth\StartedAuthorization;
use EugeneErg\Auths\Proof;
use EugeneErg\Auths\Tests\Support\FakeOAuthProvider;
use EugeneErg\Auths\Tests\Support\FrozenClock;
use EugeneErg\Auths\Tests\Support\InMemoryAuthorizations;
use EugeneErg\Auths\ValueObjects\Action;
use EugeneErg\Auths\ValueObjects\ChannelAddress;
use EugeneErg\Auths\ValueObjects\ProviderType;
use EugeneErg\Auths\ValueObjects\UserId;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(OAuth::class)]
#[CoversClass(Authorization::class)]
#[CoversClass(AuthorizationRequest::class)]
#[CoversClass(ExternalAccount::class)]
#[CoversClass(FinishedAuthorization::class)]
#[CoversClass(StartedAuthorization::class)]
#[UsesClass(VerificationFailedException::class)]
#[UsesClass(Pkce::class)]
#[UsesClass(Proof::class)]
#[UsesClass(Action::class)]
#[UsesClass(ChannelAddress::class)]
#[UsesClass(ProviderType::class)]
#[UsesClass(UserId::class)]
final class OAuthTest extends TestCase
{
    private const string CALLBACK = 'https://app.example/google';

    private FrozenClock $clock;

    private InMemoryAuthorizations $authorizations;

    private FakeOAuthProvider $provider;

    private Action $signIn;

    protected function setUp(): void
    {
        $this->clock = new FrozenClock();
        $this->authorizations = new InMemoryAuthorizations();
        $this->provider = new FakeOAuthProvider();
        $this->signIn = new Action('sign-in');
    }

    #[Test]
    public function theReturnFromTheProviderProvesTheAccount(): void
    {
        $started = $this->oauth()->start($this->signIn, self::CALLBACK, new UserId('bob'));
        $finished = $this->oauth()->finish($this->state(), $this->provider->approve(), $started->browserToken, $this->signIn);

        $this->assertSame('google', $finished->proof->type->value);
        $this->assertSame('sub-1', $finished->proof->address->value);
        $this->assertSame('sign-in', $finished->proof->action->value);
        $this->assertSame('bob', $finished->proof->startedBy?->value);
        $this->assertEquals($this->clock->now(), $finished->proof->provedAt);
        $this->assertSame('bob@example.com', $finished->account->email);
        $this->assertTrue($finished->account->emailVerified);
        $this->assertSame('Bob', $finished->account->name);
    }

    #[Test]
    public function theUserIsSentToTheProvider(): void
    {
        $started = $this->start();

        $this->assertSame('https://provider.example/authorize?state=' . $this->state(), $started->url);
        $this->assertEquals($this->clock->now()->modify('+10 minutes'), $started->expiresAt);
        $this->assertSame(self::CALLBACK, $this->provider->request?->redirectUri);
    }

    #[Test]
    public function noSecretIsStoredOrGivenToTheProvider(): void
    {
        $started = $this->start();
        $stored = serialize($this->authorizations->authorizations);
        $request = serialize($this->provider->request);

        $this->assertStringNotContainsString($started->browserToken, $stored);
        $this->assertStringNotContainsString($this->state(), $stored);
        $this->assertStringNotContainsString($started->browserToken, $request);
        $this->assertStringNotContainsString($started->browserToken, $started->url);
    }

    #[Test]
    public function everyAuthorizationHasItsOwnSecrets(): void
    {
        $this->start();
        $first = $this->provider->request;
        $this->start();
        $second = $this->provider->request;

        $this->assertNotSame($first?->state, $second?->state);
        $this->assertNotSame($first?->nonce, $second?->nonce);
        $this->assertNotSame($first?->codeChallenge, $second?->codeChallenge);
    }

    /**
     * Login CSRF: an attacker sends the victim a link that ends the attacker's own authorization.
     */
    #[Test]
    public function anotherBrowserCannotFinish(): void
    {
        $victim = $this->start();
        $this->start();
        $attackerState = $this->state();
        $attackerCode = $this->provider->approve();

        $this->assertFails($attackerState, $attackerCode, $victim->browserToken);
        $this->assertSame(0, $this->provider->exchanges);
    }

    #[Test]
    public function aBrowserWithoutTheTokenCannotFinish(): void
    {
        $this->start();

        $this->assertFails($this->state(), $this->provider->approve(), '');
    }

    /**
     * A stolen code put into the attacker's own authorization: PKCE.
     */
    #[Test]
    public function aCodeOfAnotherAuthorizationIsRefused(): void
    {
        $this->start();
        $stolen = $this->provider->approve();
        $attacker = $this->start();

        $this->assertFails($this->state(), $stolen, $attacker->browserToken);
        $this->assertSame(1, $this->provider->exchanges);
    }

    #[Test]
    public function anAuthorizationIsFinishedOnce(): void
    {
        $started = $this->start();
        $state = $this->state();
        $code = $this->provider->approve();
        $this->oauth()->finish($state, $code, $started->browserToken, $this->signIn);

        $this->assertFails($state, $code, $started->browserToken);
        $this->assertSame(1, $this->provider->exchanges);
    }

    #[Test]
    public function anAuthorizationExpires(): void
    {
        $started = $this->start();
        $this->clock->move('+10 minutes');

        $this->assertFails($this->state(), $this->provider->approve(), $started->browserToken);
    }

    #[Test]
    public function anUnknownStateIsRefused(): void
    {
        $started = $this->start();

        $this->assertFails('unknown', $this->provider->approve(), $started->browserToken);
    }

    #[Test]
    public function anAuthorizationForOneActionDoesNotConfirmAnother(): void
    {
        $started = $this->start();

        $this->expectException(VerificationFailedException::class);
        $this->oauth()->finish($this->state(), $this->provider->approve(), $started->browserToken, new Action('transfer'));
    }

    #[Test]
    public function anAuthorizationOfOneProviderIsNotFinishedByAnother(): void
    {
        $started = $this->start();

        $this->expectException(VerificationFailedException::class);
        $this->oauth('github')->finish($this->state(), $this->provider->approve(), $started->browserToken, $this->signIn);
    }

    private function oauth(string $type = 'google'): OAuth
    {
        return new OAuth(new ProviderType($type), $this->provider, $this->authorizations, $this->clock);
    }

    private function start(): StartedAuthorization
    {
        return $this->oauth()->start($this->signIn, self::CALLBACK);
    }

    private function state(): string
    {
        return $this->provider->request->state ?? '';
    }

    private function assertFails(string $state, string $code, string $browserToken): void
    {
        try {
            $this->oauth()->finish($state, $code, $browserToken, $this->signIn);
        } catch (VerificationFailedException $exception) {
            $this->assertSame('The verification failed.', $exception->getMessage());

            return;
        }

        $this->fail('The authorization must not be finished.');
    }
}
