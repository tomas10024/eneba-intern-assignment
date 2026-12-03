<?php

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\SignInController;
use App\Http\Controllers\Auth\SignOutController;
use App\Http\Middleware\RequireSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public addresses (catalogue, search) go here. They have no session and no cookies,
// so they write nothing to the database and a slow answer can never replace the login cookie.

// Addresses that know the visitor: session, cookies and protection against request forgery.
Route::middleware('visitor')->group(function (): void {
    Route::middleware(RequireSession::class)->group(function (): void {
        Route::post('/register', RegisterController::class);
        Route::post('/login', SignInController::class);
        Route::post('/logout', SignOutController::class);
    });

    Route::middleware('auth:web')->group(function (): void {
        Route::get('/user', fn (Request $request) => $request->user()->only('email'));
    });
});
