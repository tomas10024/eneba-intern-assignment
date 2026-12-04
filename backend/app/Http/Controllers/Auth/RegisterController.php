<?php

namespace App\Http\Controllers\Auth;

use App\Auth\SignInLimiter;
use App\Home\ProductViews;
use App\Home\Visitor;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterController
{
    public function __invoke(RegisterRequest $request, SignInLimiter $limiter, ProductViews $views): JsonResponse
    {
        $limiter->countRegistration($request);

        try {
            // The unique index decides, so two people registering one email at once cannot both succeed.
            $user = DB::transaction(fn () => User::create($request->safe(['email', 'password'])));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'This email is already registered. Sign in instead.']);
        }

        // Gives the session a new ID and a new forgery token.
        Auth::guard('web')->login($user);

        // What the guest looked at before signing in now belongs to the account (decision 134).
        if ($guestId = Visitor::guestIdOf($request)) {
            $views->moveToUser($guestId, $user->id);
        }

        return response()->json($user->only('email'), 201);
    }
}
