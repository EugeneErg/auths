<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Unit\Inbound;

use EugeneErg\Auths\Exceptions\VerificationFailedException;
use EugeneErg\Auths\Inbound\InboundCode;
use EugeneErg\Auths\Inbound\InboundRequest;
use EugeneErg\Auths\Inbound\PendingRequest;
use EugeneErg\Auths\Inbound\StartedInboundCode;
use EugeneErg\Auths\Proof;
use EugeneErg\Auths\Tests\Support\FrozenClock;
use EugeneErg\Auths\Tests\Support\InMemoryInboundRequests;
use EugeneErg\Auths\ValueObjects\Action;
use EugeneErg\Auths\ValueObjects\ChannelAddress;
use EugeneErg\Auths\ValueObjects\ProviderType;
use EugeneErg\Auths\ValueObjects\UserId;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(InboundCode::class)]
#[CoversClass(InboundRequest::class)]
#[CoversClass(PendingRequest::class)]
#[CoversClass(StartedInboundCode::class)]
#[UsesClass(VerificationFailedException::class)]
#[UsesClass(Proof::class)]
#[UsesClass(Action::class)]
#[UsesClass(ChannelAddress::class)]
#[UsesClass(ProviderType::class)]
#[UsesClass(UserId::class)]
final class InboundCodeTest extends TestCase
{
    private FrozenClock $clock;

    private InMemoryInboundRequests $requests;

    private Action $signIn;

    protected function setUp(): void
    {
        $this->clock = new FrozenClock();
        $this->requests = new InMemoryInboundRequests();
        $this->signIn = new Action('sign-in');
    }

    #[Test]
    public function theSenderOfTheCodeIsProvedInTheBrowserThatShowsIt(): void
    {
        $started = $this->code()->start($this->signIn, new UserId('bob'), 'Chrome, Berlin');
        $this->assertNull($this->code()->finish($started->browserToken, $this->signIn));

        $pending = $this->code()->find($started->code);
        $this->assertSame('sign-in', $pending?->action->value);
        $this->assertSame('Chrome, Berlin', $pending->origin);
        $this->assertEquals($this->clock->now(), $pending->createdAt);
        $this->assertNull($this->code()->finish($started->browserToken, $this->signIn), 'Looking approves nothing.');

        $this->assertTrue($this->code()->approve($started->code, new ChannelAddress('tg-1')));
        $proof = $this->code()->finish($started->browserToken, $this->signIn);

        $this->assertSame('telegram', $proof?->type->value);
        $this->assertSame('tg-1', $proof->address->value);
        $this->assertSame('sign-in', $proof->action->value);
        $this->assertSame('bob', $proof->startedBy?->value);
        $this->assertEquals($this->clock->now(), $proof->provedAt);
    }

    #[Test]
    public function aCodeIsReadAsPeopleTypeIt(): void
    {
        $started = $this->start();

        $this->assertMatchesRegularExpression('/^[BCDFGHJKLMNPQRSTVWXZ]{12}$/', $started->code);
        $this->assertNotNull($this->code()->find(' ' . strtolower(implode('-', str_split($started->code, 4))) . "\n"));
        $this->assertEquals($this->clock->now()->modify('+10 minutes'), $started->expiresAt);
    }

    #[Test]
    public function noSecretIsStored(): void
    {
        $started = $this->start();
        $stored = serialize($this->requests->requests);

        $this->assertStringNotContainsString($started->code, $stored);
        $this->assertStringNotContainsString($started->browserToken, $stored);
    }

    #[Test]
    public function theCodeIsNoTokenOfTheBrowser(): void
    {
        $started = $this->start();
        $this->code()->approve($started->code, new ChannelAddress('tg-1'));

        $this->assertFails($started->code);
        $this->assertFails('');
    }

    #[Test]
    public function onlyTheFirstApprovalCounts(): void
    {
        $started = $this->start();
        $this->code()->approve($started->code, new ChannelAddress('tg-1'));

        $this->assertNull($this->code()->find($started->code));
        $this->assertFalse($this->code()->approve($started->code, new ChannelAddress('tg-2')));
        $this->assertSame('tg-1', $this->code()->finish($started->browserToken, $this->signIn)?->address->value);
    }

    #[Test]
    public function aProofIsGivenOnce(): void
    {
        $started = $this->start();
        $this->code()->approve($started->code, new ChannelAddress('tg-1'));
        $this->code()->finish($started->browserToken, $this->signIn);

        $this->assertFails($started->browserToken);
    }

    #[Test]
    public function ofTwoRequestsAtOnceOnlyOneGetsTheProof(): void
    {
        $started = $this->start();
        $this->code()->approve($started->code, new ChannelAddress('tg-1'));
        $this->requests->loseRace = true;

        $this->assertFails($started->browserToken);
    }

    #[Test]
    public function aCodeExpires(): void
    {
        $approved = $this->start();
        $this->code()->approve($approved->code, new ChannelAddress('tg-1'));
        $waiting = $this->start();
        $this->clock->move('+10 minutes');

        $this->assertNull($this->code()->find($waiting->code));
        $this->assertFalse($this->code()->approve($waiting->code, new ChannelAddress('tg-1')));
        $this->assertFails($waiting->browserToken);
        $this->assertFails($approved->browserToken);
    }

    #[Test]
    public function aCodeOfOneActionDoesNotConfirmAnother(): void
    {
        $started = $this->start();
        $this->code()->approve($started->code, new ChannelAddress('tg-1'));

        $this->expectException(VerificationFailedException::class);
        $this->code()->finish($started->browserToken, new Action('transfer'));
    }

    #[Test]
    public function aCodeOfOneChannelDoesNotPassInAnother(): void
    {
        $started = $this->start();

        $this->assertNull($this->code('whatsapp')->find($started->code));
        $this->assertFalse($this->code('whatsapp')->approve($started->code, new ChannelAddress('tg-1')));
        $this->expectException(VerificationFailedException::class);
        $this->code('whatsapp')->finish($started->browserToken, $this->signIn);
    }

    #[Test]
    public function aShortCodeIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new InboundCode(new ProviderType('telegram'), $this->requests, $this->clock, length: 11);
    }

    private function code(string $type = 'telegram'): InboundCode
    {
        return new InboundCode(new ProviderType($type), $this->requests, $this->clock);
    }

    private function start(): StartedInboundCode
    {
        return $this->code()->start($this->signIn);
    }

    private function assertFails(string $browserToken): void
    {
        try {
            $this->code()->finish($browserToken, $this->signIn);
        } catch (VerificationFailedException $exception) {
            $this->assertSame('The verification failed.', $exception->getMessage());

            return;
        }

        $this->fail('There must be no proof.');
    }
}
