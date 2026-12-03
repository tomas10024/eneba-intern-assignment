<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class SignOutController
{
    /** Works for guests too, so signing out never fails because the session already ended. */
    public function __invoke(Request $request): Response
    {
        Auth::guard('web')->logout();

        // Deletes the old session row, so a copied cookie stops working.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
