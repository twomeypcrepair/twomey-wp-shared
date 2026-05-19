<?php
declare(strict_types=1);

namespace Twomey\Shared\Security;

/**
 * Libsodium-backed symmetric encryption used by every Twomey plugin that
 * persists third-party API credentials. Key is generated on first call and
 * stored in wp_options with autoload=false under {@see self::OPTION_KEY}.
 *
 * Reference: spec §0.3 of the FluentCart plugins technical specification.
 */
final class Crypto
{
    private const OPTION_KEY = 'twomey_crypto_key';

    public static function encrypt(string $plaintext): string
    {
        $key   = self::key();
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = sodium_crypto_secretbox($plaintext, $nonce, $key);

        return base64_encode($nonce . $cipher);
    }

    public static function decrypt(string $payload): ?string
    {
        $raw = base64_decode($payload, true);
        if ($raw === false || strlen($raw) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + 1) {
            return null;
        }

        $key    = self::key();
        $nonce  = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plain  = sodium_crypto_secretbox_open($cipher, $nonce, $key);

        return $plain === false ? null : $plain;
    }

    private static function key(): string
    {
        $stored = \function_exists('get_option') ? \get_option(self::OPTION_KEY) : '';

        if (! $stored) {
            $stored = base64_encode(sodium_crypto_secretbox_keygen());
            if (\function_exists('update_option')) {
                \update_option(self::OPTION_KEY, $stored, false);
            }
        }

        return base64_decode($stored, true);
    }
}
