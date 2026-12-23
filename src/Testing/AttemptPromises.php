<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Testing;

use DateTimeImmutable;
use EugeneErg\Auths\Password\AttemptRepositoryInterface;

/**
 * The promises of an AttemptRepositoryInterface, for a PHPUnit test of any implementation. Every test begins with an
 * empty repository.
 *
 * It does not check what two processes do at the same moment: an implementation must try that by itself.
 */
trait AttemptPromises
{
    abstract protected function attempts(): AttemptRepositoryInterface;

    public function testAttemptsOfAKeyAreLimited(): void
    {
        self::assertTrue($this->add('a', '00:00:00'));
        self::assertTrue($this->add('a', '00:00:00'), 'two at one moment are two');
        self::assertFalse($this->add('a', '00:00:01'));
        self::assertTrue($this->add('b', '00:00:01'), 'another key has its own');
    }

    public function testOldAttemptsAndRefusedOnesAreNotCounted(): void
    {
        $this->add('a', '00:00:00');
        $this->add('a', '00:10:00');

        self::assertFalse($this->add('a', '00:14:59'));
        self::assertTrue($this->add('a', '00:15:00'), 'the first is 15 minutes old, and the refused one was not saved');
        self::assertFalse($this->add('a', '00:15:01'));
    }

    public function testAttemptsAreForgotten(): void
    {
        foreach (['a', 'b'] as $key) {
            $this->add($key, '00:00:00');
            $this->add($key, '00:00:00');
        }

        $this->attempts()->clear(hash('sha256', 'a'));
        $this->attempts()->clear(hash('sha256', 'unknown'));

        self::assertTrue($this->add('a', '00:00:01'));
        self::assertFalse($this->add('b', '00:00:01'));
    }

    /**
     * No more than two in 15 minutes.
     */
    private function add(string $key, string $at): bool
    {
        $now = new DateTimeImmutable('2026-01-01 ' . $at);

        return $this->attempts()->add(hash('sha256', $key), 2, $now->modify('-15 minutes'), $now);
    }
}
