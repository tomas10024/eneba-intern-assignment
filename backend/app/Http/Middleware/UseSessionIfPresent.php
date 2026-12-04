<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Symfony\Component\HttpFoundation\Response;

/**
 * Recently viewed works for guests and for signed-in users (decision 134). A visitor who already has a
 * session gets it here, so the user is known. Anyone else stays without one: no session row, no cookie.
 */
class UseSessionIfPresent
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->cookies->has(config('session.cookie'))) {
            return $next($request);
        }

        return app(EnsureFrontendRequestsAreStateful::class)->handle($request, $next);
    }
}
