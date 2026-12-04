<?php

namespace App\Http\Controllers\Payments;

use App\Http\OrderJson;
use App\Http\Requests\SimulatedPaymentRequest;
use App\Models\Order;
use App\Payments\SimulatedProvider;
use App\Payments\SimulatedWebhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/** The simulated provider's own payment page. With a real provider this would be another website. */
class SimulatedPaymentController
{
    private const int UNAVAILABLE_SECONDS = 60;

    public function __construct(private SimulatedProvider $provider, private SimulatedWebhook $webhook) {}

    public function show(Request $request, string $session): JsonResponse
    {
        return $this->answer($this->order($request, $session), $session);
    }

    public function complete(SimulatedPaymentRequest $request, string $session): JsonResponse
    {
        $order = $this->order($request, $session);
        $outcome = $request->validated('outcome');

        if ($outcome === 'decline') {
            // A declined card changes nothing, the buyer may try again (decision 29).
            return response()->json(['message' => 'The card was declined.', 'reason' => 'declined'], 402);
        }
        if ($outcome === 'unavailable') {
            $this->provider->stopAnswering($session, self::UNAVAILABLE_SECONDS);

            return $this->answer($order, $session);
        }

        abort_unless($this->provider->pay($session), 409, 'This payment has ended. Nothing was paid.');

        for ($times = ['pay' => 1, 'webhook_twice' => 2, 'webhook_later' => 0][$outcome]; $times > 0; $times--) {
            $this->send($order, $session);
        }

        return $this->answer($order->refresh(), $session);
    }

    /** The delayed webhook, sent by hand (decision 104). */
    public function sendWebhook(Request $request, string $session): JsonResponse
    {
        $order = $this->order($request, $session);
        abort_unless($this->provider->session($session)->status === 'complete', 409, 'This payment is not paid.');
        $this->send($order, $session);

        return $this->answer($order->refresh(), $session);
    }

    /** A real provider would not notice our problems: the payment stays, and the return page checks again. */
    private function send(Order $order, string $session): void
    {
        try {
            $this->webhook->send($session, $order->public_id);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function answer(Order $order, string $session): JsonResponse
    {
        $payment = $this->provider->session($session);

        return response()->json([
            'status' => $payment->status,
            'amount_cents' => $payment->amount_cents,
            'is_answering' => $payment->unavailable_until === null || now()->gte($payment->unavailable_until),
            'order' => OrderJson::short($order),
        ]);
    }

    private function order(Request $request, string $session): Order
    {
        return Order::query()->where('user_id', $request->user()->id)
            ->where('payment_provider', $this->provider->name())->where('payment_session_id', $session)
            ->firstOrFail();
    }
}
