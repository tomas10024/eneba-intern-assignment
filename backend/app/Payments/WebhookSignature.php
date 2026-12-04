<?php

namespace App\Payments;

use RuntimeException;

/** "t=<seconds>,v1=<hash of time and message>", the same idea as Stripe's. */
class WebhookSignature
{
    private const int MAX_AGE_SECONDS = 300;

    private string $secret;

    public function __construct(#[\SensitiveParameter] ?string $secret)
    {
        $bytes = str_starts_with((string) $secret, 'base64:') ? base64_decode(substr($secret, 7), strict: true) : false;

        if ($bytes === false || strlen($bytes) !== 32) {
            throw new RuntimeException('SIMULATED_PAYMENT_SECRET must be "base64:" followed by 32 random bytes.');
        }

        $this->secret = $bytes;
    }

    public function sign(string $message): string
    {
        $time = now()->getTimestamp();

        return "t={$time},v1={$this->hash($time, $message)}";
    }

    public function isValid(string $message, string $signature): bool
    {
        if (preg_match('/^t=(\d{1,12}),v1=([0-9a-f]{64})$/D', $signature, $parts) !== 1) {
            return false;
        }

        // The time is part of the hash, so an old message cannot be given a new time.
        return hash_equals($this->hash((int) $parts[1], $message), $parts[2])
            && abs(now()->getTimestamp() - (int) $parts[1]) <= self::MAX_AGE_SECONDS;
    }

    private function hash(int $time, string $message): string
    {
        return hash_hmac('sha256', "{$time}.{$message}", $this->secret);
    }
}
