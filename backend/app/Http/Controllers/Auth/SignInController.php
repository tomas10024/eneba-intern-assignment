<?php

namespace App\Http\Controllers\Auth;

use App\Auth\SignInLimiter;
use App\Home\ProductViews;
use App\Home\Visitor;
use App\Http\Requests\SignInRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class SignInController
{
    public function __invoke(SignInRequest $request, SignInLimiter $limiter, ProductViews $views): JsonResponse
    {
        $email = $request->validated('email');
        $limiter->countSignIn($request, $email);

        $user = User::firstWhere('email', $email);

        if (! $this->passwordMatches($user, $request->validated('password'))) {
            // The same answer for an unknown email and a wrong password.
            throw ValidationException::withMessages(['email' => 'The email or password is wrong.']);
        }

        $limiter->forgetSuccess($request, $email);

        // Gives the session a new ID and a new forgery token.
        Auth::guard('web')->login($user);

        // What the guest looked at before signing in now belongs to the account (decision 134).
        if ($guestId = Visitor::guestIdOf($request)) {
            $views->moveToUser($guestId, $user->id);
        }

        return response()->json($user->only('email'));
    }

    private function passwordMatches(?User $user, #[\SensitiveParameter] string $password): bool
    {
        // Nobody can have registered such a password, and bcrypt would cut it off or refuse it.
        if (strlen($password) > 72 || str_contains($password, "\0")) {
            $password = '';
        }

        if ($user === null) {
            // As slow as a real check, so the time does not show which emails exist.
            Hash::make($password);

            return false;
        }

        return Hash::check($password, $user->password);
    }
}
