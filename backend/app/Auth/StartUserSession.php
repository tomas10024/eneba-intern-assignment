<?php

namespace App\Auth;

use App\Home\ProductViews;
use App\Home\Visitor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Signs a user in once they are known: with a password, or as the demo buyer. */
class StartUserSession
{
    public function __construct(private ProductViews $views) {}

    public function handle(Request $request, User $user): void
    {
        // Gives the session a new ID and a new forgery token.
        Auth::guard('web')->login($user);

        // What the guest looked at before signing in now belongs to the account (decision 134).
        if ($guestId = Visitor::guestIdOf($request)) {
            $this->views->moveToUser($guestId, $user->id);
        }
    }
}
