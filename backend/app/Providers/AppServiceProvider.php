<?php

namespace App\Providers;

use App\Http\VisitorAddress;
use App\Keys\KeyVault;
use App\Payments\PaymentProvider;
use App\Payments\SimulatedProvider;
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
        $this->app->singleton(PaymentProvider::class, SimulatedProvider::class);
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
    }
}
