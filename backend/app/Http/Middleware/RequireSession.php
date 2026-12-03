<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Sanctum starts a session only for requests from our own pages. Without one nobody can sign in. */
class RequireSession
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->hasSession(), 403, 'Please use the Ameba website.');

        return $next($request);
    }
}
