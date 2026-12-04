<?php

use App\Http\Middleware\VerifyRequestOrigin;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        then: function (): void {
            // Outside the "api" group on purpose: no session, so no database call.
            // The keep-awake ping must not stop Neon from sleeping.
            Route::get('/api/health', fn () => response()->json(['status' => 'ok']));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(VerifyRequestOrigin::class);

        // Login with cookies for requests that come from our own frontend.
        // Not for the whole API: every visit to a public address would create a session.
        $middleware->group('visitor', [EnsureFrontendRequestsAreStateful::class]);

        // Recording a view changes nothing of value, and guests call it without a session or token.
        // Signed-in visitors' cookies are not sent with requests from other sites (SameSite=Lax).
        $middleware->validateCsrfTokens(except: ['api/products/*/views']);

        // There is no server-rendered login page to redirect guests to.
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Waited 5 seconds for a lock (ShortTransaction). Nothing was changed, so trying again is safe.
        $exceptions->render(fn (QueryException $exception) => $exception->getCode() === '55P03'
            ? response()->json(['message' => 'Too many buyers at once. Please try again.', 'reason' => 'busy'], 503)
            : null);

        // Laravel's own text names the model class.
        $exceptions->render(fn (NotFoundHttpException $exception, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'This was not found.'], 404)
            : null);
    })->create();
