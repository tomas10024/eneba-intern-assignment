<?php

use App\Http\Controllers\Auth\DemoSignInController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\SignInController;
use App\Http\Controllers\Auth\SignOutController;
use App\Http\Controllers\Catalogue\CartController;
use App\Http\Controllers\Catalogue\ProductController;
use App\Http\Controllers\Home\HomeController;
use App\Http\Controllers\Home\ProductViewController;
use App\Http\Controllers\Orders\OrderController;
use App\Http\Controllers\Payments\SimulatedPaymentController;
use App\Http\Controllers\Payments\SimulatedWebhookController;
use App\Http\Controllers\Payments\StripeWebhookController;
use App\Http\Controllers\Search\SuggestionController;
use App\Http\Middleware\ContinueOrdersAfterwards;
use App\Http\Middleware\RequireSession;
use App\Http\Middleware\UseSessionIfPresent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public addresses (catalogue, search, cart check) go here. They have no session and no cookies,
// so a slow answer can never replace the login cookie.
Route::middleware(ContinueOrdersAfterwards::class)->group(function (): void {
    Route::controller(ProductController::class)->group(function (): void {
        // Counted only with a search text (decision 132).
        Route::get('/products', 'index')->middleware('throttle:search');
        Route::get('/filters', 'filters')->middleware('throttle:search');
        Route::get('/products/{slug}', 'show');
        Route::get('/products/{slug}/offers', 'offers');
    });
    Route::get('/search/suggestions', SuggestionController::class)->middleware('throttle:suggestions');

    // Home page blocks (decisions 47 and 133). Recently viewed and recommended belong to one visitor (decision 134).
    Route::prefix('home')->controller(HomeController::class)->group(function (): void {
        Route::get('/layout', 'layout');
        Route::get('/banners', 'banners');
        Route::get('/shortcuts', 'shortcuts');
        Route::get('/bestsellers', 'bestsellers');
        Route::get('/deals', 'deals');
        Route::get('/gift-cards', 'giftCards');
        Route::get('/categories', 'categories');
        Route::middleware(UseSessionIfPresent::class)->group(function (): void {
            Route::get('/recently-viewed', 'recentlyViewed');
            Route::get('/recommended', 'recommended');
        });
    });
    Route::post('/products/{slug}/views', ProductViewController::class)->middleware([UseSessionIfPresent::class, 'throttle:views']);
    Route::post('/cart/validate', [CartController::class, 'check'])->middleware('throttle:cart');
});

// The payment providers call these. The signature is checked first.
Route::post('/payments/simulated/webhook', SimulatedWebhookController::class);
Route::post('/payments/stripe/webhook', StripeWebhookController::class);

// Addresses that know the visitor: session, cookies and protection against request forgery.
Route::middleware('visitor')->group(function (): void {
    Route::middleware(RequireSession::class)->group(function (): void {
        Route::post('/register', RegisterController::class);
        Route::post('/login', SignInController::class);
        Route::post('/login/demo', DemoSignInController::class);
        Route::post('/logout', SignOutController::class);
    });

    Route::middleware('auth:web')->group(function (): void {
        Route::get('/user', fn (Request $request) => $request->user()->only('email'));

        // Wrong IDs are refused here, the database would answer them with an error.
        Route::middleware(ContinueOrdersAfterwards::class)->prefix('orders')->controller(OrderController::class)
            ->whereUuid(['order', 'key'])->group(function (): void {
                Route::get('/', 'index');
                Route::post('/', 'store')->middleware('throttle:start-order');
                Route::get('/{order}', 'show');
                Route::post('/{order}/check-payment', 'checkPayment')->middleware('throttle:check-payment');
                Route::post('/{order}/open-payment', 'openPayment')->middleware('throttle:check-payment');
                Route::post('/{order}/cancel', 'cancel')->middleware('throttle:check-payment');
                Route::post('/{order}/keys/{key}/reveal', 'reveal')->middleware('throttle:reveal');
            });

        Route::prefix('simulated-payments')->controller(SimulatedPaymentController::class)
            ->whereUuid('session')->group(function (): void {
                Route::get('/{session}', 'show');
                Route::post('/{session}/complete', 'complete')->middleware('throttle:simulated-payment');
                Route::post('/{session}/webhook', 'sendWebhook')->middleware('throttle:simulated-payment');
            });
    });
});
