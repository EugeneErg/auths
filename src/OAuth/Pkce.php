<?php

declare(strict_types=1);

namespace EugeneErg\Auths\OAuth;

use SensitiveParameter;

/**
 * @internal the S256 method of RFC 7636
 */
final class Pkce
{
    public static function challenge(#[SensitiveParameter] string $verifier): string
    {
        return self::base64Url(hash('sha256', $verifier, true));
    }

    public static function base64Url(#[SensitiveParameter] string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
