<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * In production, visitors reach Laravel only through Vercel, which adds a secret header.
 * Anyone can call the Render address directly, so requests without the secret are refused.
 * The visitor's address is trusted only when the secret is right, otherwise
 * a caller could fake it and avoid the rate limits.
 */
class VerifyRequestOrigin
{
    /** Called from outside Vercel: the health ping, and webhooks, which carry their own signature. */
    private const OPEN_PATHS = ['api/health', 'api/payments/*/webhook'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is(...self::OPEN_PATHS)) {
            return $next($request);
        }

        $secret = (string) config('services.origin.secret');

        if ($secret === '') {
            // Locally there is no Vercel. In production a missing secret must not open the API.
            if (app()->isProduction()) {
                Log::critical('ORIGIN_SECRET is not set, refusing all requests.');
                abort(403);
            }

            return $next($request);
        }

        abort_unless(hash_equals($secret, (string) $request->header('X-Origin-Secret')), 403);

        $this->useVisitorAddress($request);

        return $next($request);
    }

    private function useVisitorAddress(Request $request): void
    {
        $forwarded = $request->header('X-Vercel-Forwarded-For') ?? $request->header('X-Forwarded-For', '');
        $address = trim(explode(',', (string) $forwarded)[0]);

        if (filter_var($address, FILTER_VALIDATE_IP)) {
            $request->server->set('REMOTE_ADDR', $address);
        }
    }
}
