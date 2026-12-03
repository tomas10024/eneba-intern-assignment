<?php

namespace App\Auth;

use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;

/**
 * Attempts are counted before the password is checked. Laravel's own middleware counts failures
 * afterwards, so many requests sent at once would all get through while the first is still hashing.
 */
class SignInLimiter
{
    private const int MINUTE = 60;

    private const int HOUR = 3600;

    public function __construct(private RateLimiter $limiter) {}

    public function countSignIn(Request $request, string $email): void
    {
        $address = $this->address($request);

        // Address first: someone who is already refused cannot use up the owner's attempts.
        $this->count("sign-in-address:{$address}", 20, self::MINUTE);
        $this->count($this->pairKey($address, $email), 5, self::MINUTE);
        $this->count($this->emailKey($email), 30, self::HOUR);
    }

    /** Only failed attempts count for an email. */
    public function forgetSuccess(Request $request, string $email): void
    {
        $this->limiter->clear($this->pairKey($this->address($request), $email));
        $this->limiter->decrement($this->emailKey($email), self::HOUR);
    }

    public function countRegistration(Request $request): void
    {
        $this->count('register-address:'.$this->address($request), 10, self::HOUR);
    }

    private function count(string $key, int $limit, int $seconds): void
    {
        if ($this->limiter->hit($key, $seconds) <= $limit) {
            return;
        }

        $wait = max(1, $this->limiter->availableIn($key));

        throw new ThrottleRequestsException(
            'Too many attempts. Try again in '.($wait < 120 ? "{$wait} seconds." : ceil($wait / 60).' minutes.'),
            headers: ['Retry-After' => (string) $wait],
        );
    }

    private function pairKey(string $address, string $email): string
    {
        return 'sign-in-pair:'.hash('sha256', "{$address}|{$email}");
    }

    private function emailKey(string $email): string
    {
        return 'sign-in-email:'.hash('sha256', $email);
    }

    /** One IPv6 customer has a whole /64 network, so its addresses count together. */
    private function address(Request $request): string
    {
        $bytes = (string) @inet_pton((string) $request->ip());

        return bin2hex(strlen($bytes) === 16 ? substr($bytes, 0, 8) : $bytes);
    }
}
