<?php

namespace App\Http\Controllers\Auth;

use App\Auth\SignInLimiter;
use App\Auth\StartUserSession;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * "Sign in as demo buyer" (decision 150). No password is sent, so wrong passwords typed by others
 * can never lock the shared account (B78).
 */
class DemoSignInController
{
    public function __invoke(Request $request, SignInLimiter $limiter, StartUserSession $session): JsonResponse
    {
        $limiter->countDemoSignIn($request);

        $user = User::firstWhere('email', config('ameba.demo.email'));
        abort_if($user === null, 404, 'There is no demo account here.');

        $session->handle($request, $user);

        return response()->json($user->only('email'));
    }
}
