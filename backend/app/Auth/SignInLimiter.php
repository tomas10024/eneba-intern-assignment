<?php

namespace App\Auth;

use App\Http\VisitorAddress;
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
        $address = VisitorAddress::of($request);

        // Address first: someone who is already refused cannot use up the owner's attempts.
        $this->count("sign-in-address:{$address}", 20, self::MINUTE);
        $this->count($this->pairKey($address, $email), 5, self::MINUTE);
        $this->count($this->emailKey($email), 30, self::HOUR);
    }

    /** Only failed attempts count for an email. */
    public function forgetSuccess(Request $request, string $email): void
    {
        $this->limiter->clear($this->pairKey(VisitorAddress::of($request), $email));
        $this->limiter->decrement($this->emailKey($email), self::HOUR);
    }

    /** The demo button sends no password, so only the address is counted (decision 150). */
    public function countDemoSignIn(Request $request): void
    {
        $this->count('sign-in-address:'.VisitorAddress::of($request), 20, self::MINUTE);
    }

    public function countRegistration(Request $request): void
    {
        $this->count('register-address:'.VisitorAddress::of($request), 10, self::HOUR);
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
}
