<?php

namespace App\Http\Middleware;

use App\Checkout\ContinueOrders;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Continues a few overdue or stuck orders after the answer is sent, so nobody waits for it (decision 100). */
class ContinueOrdersAfterwards
{
    public function __construct(private ContinueOrders $orders) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(): void
    {
        try {
            $this->orders->few();
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
