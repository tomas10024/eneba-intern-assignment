<?php

namespace App\Http;

use App\Checkout\OrderStatus;
use App\Models\GameKey;
use App\Models\Order;
use App\Models\OrderItem;

/** What a buyer sees of their own order. Key codes are never part of it. */
class OrderJson
{
    /** @return array<string, mixed> */
    public static function short(Order $order): array
    {
        return [
            'id' => $order->public_id,
            'status' => $order->status->value,
            'close_reason' => $order->close_reason?->value,
            'total_cents' => $order->total_cents,
            'created_at' => $order->created_at->toIso8601String(),
            // A length, not a time: the buyer's clock may be wrong.
            'seconds_left' => $order->status === OrderStatus::Pending ? max(0, (int) now()->diffInSeconds($order->reserved_until)) : 0,
            'payment_session_id' => $order->status === OrderStatus::Pending ? $order->payment_session_id : null,
            // Where the buyer pays: "/pay/…" in Ameba, or Stripe's page.
            'payment_url' => $order->status === OrderStatus::Pending && $order->payment_session_id !== null ? $order->payment_url : null,
            'titles' => $order->items->pluck('product_title')->all(),
        ];
    }

    /** @return array<string, mixed> */
    public static function full(Order $order): array
    {
        $isFulfilled = $order->status === OrderStatus::Fulfilled;
        $order->loadMissing($isFulfilled ? ['items.offer.product', 'items.keys'] : ['items.offer.product']);

        return [
            ...self::short($order),
            'items' => $order->items->map(fn (OrderItem $item) => [
                'offer_id' => $item->offer_id,
                'title' => $item->product_title,
                'product_slug' => $item->offer->product->slug,
                'seller' => $item->seller_name,
                'quantity' => $item->quantity,
                'unit_price_cents' => $item->unit_price_cents,
                'key_ids' => $isFulfilled ? $item->keys->map(fn (GameKey $key) => $key->public_id)->all() : [],
            ])->all(),
        ];
    }
}
