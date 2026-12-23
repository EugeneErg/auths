<?php

declare(strict_types=1);

namespace EugeneErg\Auths\Tests\Unit\OAuth;

use EugeneErg\Auths\OAuth\Pkce;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Pkce::class)]
final class PkceTest extends TestCase
{
    /**
     * The example of RFC 7636, appendix B.
     */
    #[Test]
    public function theChallengeIsThatOfTheStandard(): void
    {
        $this->assertSame(
            'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM',
            Pkce::challenge('dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk'),
        );
    }
}
