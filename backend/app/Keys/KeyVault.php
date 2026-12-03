<?php

namespace App\Keys;

use Illuminate\Encryption\Encrypter;
use RuntimeException;

/** Encrypts game keys for storage and finds duplicates without decrypting (rules K2 and K7). */
class KeyVault
{
    private Encrypter $encrypter;

    private string $hashSecret;

    public function __construct(#[\SensitiveParameter] ?string $secret)
    {
        $bytes = str_starts_with((string) $secret, 'base64:')
            ? base64_decode(substr($secret, 7), strict: true)
            : false;

        if ($bytes === false || strlen($bytes) !== 32) {
            throw new RuntimeException('GAME_KEY_SECRET must be "base64:" followed by 32 random bytes.');
        }

        // One secret in the settings, two independent ones in use.
        $this->encrypter = new Encrypter(hash_hkdf('sha256', $bytes, 32, 'game key encryption'), 'aes-256-gcm');
        $this->hashSecret = hash_hkdf('sha256', $bytes, 32, 'game key hash');
    }

    public function encrypt(#[\SensitiveParameter] string $code): string
    {
        return $this->encrypter->encryptString($code);
    }

    public function decrypt(string $encrypted): string
    {
        return $this->encrypter->decryptString($encrypted);
    }

    /** The same code always gives the same hash, however it was typed. Encryption gives a new result each time. */
    public function hash(#[\SensitiveParameter] string $code): string
    {
        return hash_hmac('sha256', mb_strtoupper(trim($code)), $this->hashSecret);
    }
}
