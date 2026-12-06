<?php

namespace App\Http\Controllers\Orders;

use App\Checkout\CheckPayment;
use App\Checkout\CloseOrder;
use App\Checkout\CloseReason;
use App\Checkout\OrderStatus;
use App\Checkout\PaymentSession;
use App\Checkout\RevealKey;
use App\Checkout\StartOrder;
use App\Http\OrderJson;
use App\Http\Requests\StartOrderRequest;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController
{
    private const int PER_PAGE = 10;

    public function index(Request $request): JsonResponse
    {
        $page = (int) ($request->validate(['page' => ['integer', 'between:1,10000']])['page'] ?? 1);

        $orders = Order::query()->with('items')->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')->orderByDesc('id')
            ->offset(($page - 1) * self::PER_PAGE)->limit(self::PER_PAGE + 1)->get();

        return response()->json([
            'orders' => $orders->take(self::PER_PAGE)->map(OrderJson::short(...))->all(),
            'has_more' => $orders->count() > self::PER_PAGE,
        ]);
    }

    public function store(StartOrderRequest $request, StartOrder $startOrder): JsonResponse
    {
        $order = $startOrder->handle(
            $request->user()->id,
            $request->cart(),
            $request->validated('shown_total_cents'),
            strtolower($request->validated('idempotency_key')),
            $request->validated('payment_method'),
        );

        return response()->json(OrderJson::full($order), $order->wasRecentlyCreated ? 201 : 200);
    }

    /** Only reads: opening a page never changes an order (decision 38). */
    public function show(Request $request, string $order): JsonResponse
    {
        return response()->json(OrderJson::full($this->find($request, $order)));
    }

    public function checkPayment(Request $request, string $order, CheckPayment $checkPayment): JsonResponse
    {
        return response()->json(OrderJson::full($checkPayment->handle($this->find($request, $order))));
    }

    public function cancel(Request $request, string $order, CloseOrder $closeOrder): JsonResponse
    {
        $order = $this->find($request, $order);

        return response()->json(OrderJson::full($closeOrder->handle($order, CloseReason::BuyerCancelled)));
    }

    /** After a moment without the provider, the order has no payment session yet. */
    public function openPayment(Request $request, string $order, PaymentSession $session): JsonResponse
    {
        $order = $this->find($request, $order);

        if ($order->status === OrderStatus::Pending) {
            $session->idOf($order);
        }

        return response()->json(OrderJson::full($order));
    }

    public function reveal(Request $request, string $order, string $key, RevealKey $revealKey): JsonResponse
    {
        return response()->json(['code' => $revealKey->handle($this->find($request, $order), $key)])
            ->header('Cache-Control', 'no-store, private');
    }

    /** Someone else's order is "not found", so nobody learns that it exists. */
    private function find(Request $request, string $publicId): Order
    {
        return Order::query()->where('user_id', $request->user()->id)->where('public_id', $publicId)->firstOrFail();
    }
}
