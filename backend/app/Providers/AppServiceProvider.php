<?php

namespace App\Providers;

use App\Http\VisitorAddress;
use App\Keys\KeyVault;
use App\Payments\PaymentProvider;
use App\Payments\PaymentProviders;
use App\Payments\StripeProvider;
use App\Payments\StripeWebhook;
use App\Payments\WebhookHandler;
use App\Payments\WebhookSignature;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(KeyVault::class, fn () => new KeyVault(config('keys.secret')));
        $this->app->singleton(WebhookSignature::class, fn () => new WebhookSignature(config('payments.simulated.webhook_secret')));
        $this->app->bind(StripeProvider::class, fn () => new StripeProvider(config('payments.stripe.secret_key')));
        $this->app->bind(StripeWebhook::class, fn ($app) => new StripeWebhook($app->make(WebhookHandler::class), config('payments.stripe.webhook_secret')));
        // The provider for new orders. An existing order asks PaymentProviders for its own.
        $this->app->bind(PaymentProvider::class, fn ($app) => $app->make(PaymentProviders::class)->current());
    }

    public function boot(): void
    {
        // Signing in and registering have their own limits in SignInLimiter.
        RateLimiter::for('start-order', fn (Request $request) => [
            Limit::perMinute(10)->by('minute:'.$request->user()->id),
            Limit::perHour(30)->by('hour:'.$request->user()->id),
        ]);
        RateLimiter::for('check-payment', fn (Request $request) => Limit::perMinute(30)->by($request->user()->id));
        RateLimiter::for('reveal', fn (Request $request) => Limit::perMinute(30)->by($request->user()->id));
        RateLimiter::for('simulated-payment', fn (Request $request) => Limit::perMinute(20)->by($request->user()->id));
        RateLimiter::for('cart', fn (Request $request) => Limit::perMinute(60)->by(VisitorAddress::of($request)));
        RateLimiter::for('views', fn (Request $request) => Limit::perMinute(60)->by(VisitorAddress::of($request)));

        // Search (decision 132): fast typing fits the short limit, a script does not fit the long one.
        // Suggestions and full results are counted apart. Browsing the store without a text is not counted.
        $tooMany = fn (Request $request, array $headers) => response()->json(
            ['message' => 'Too many searches. Please wait a few seconds and try again.'], 429, $headers);
        $search = fn (Request $request) => [
            Limit::perSecond(30, 10)->by('short:'.VisitorAddress::of($request))->response($tooMany),
            Limit::perMinutes(10, 300)->by('long:'.VisitorAddress::of($request))->response($tooMany),
        ];
        RateLimiter::for('suggestions', $search);
        RateLimiter::for('search', fn (Request $request) => filled($request->query('q')) ? $search($request) : Limit::none());
    }
}
