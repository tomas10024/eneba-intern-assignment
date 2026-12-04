<?php

namespace App\Checkout;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use LogicException;

/** The only place that changes keys. Runs in a transaction that has locked their offers. */
class Keys
{
    /** Locks the offers of an order in ID order, so every change of their keys is one after another. */
    public static function lockOffers(Order $order): void
    {
        self::requireTransaction();

        DB::table('offers')->whereIn('id', DB::table('order_items')->where('order_id', $order->id)->select('offer_id'))
            ->orderBy('id')->lock('for no key update')->pluck('id');
    }

    /** False if there are not enough free keys. */
    public static function reserve(OrderItem $item): bool
    {
        self::requireTransaction();

        $ids = DB::table('game_keys')->where('offer_id', $item->offer_id)->where('status', 'available')
            ->orderBy('id')->limit($item->quantity)->lock('for no key update')->pluck('id');

        return $ids->count() === $item->quantity
            && DB::table('game_keys')->whereIn('id', $ids)->where('status', 'available')->update([
                'status' => 'reserved', 'order_item_id' => $item->id, 'updated_at' => now(),
            ]) === $item->quantity;
    }

    public static function release(Order $order): void
    {
        self::requireTransaction();

        self::reservedBy($order)->update(['status' => 'available', 'order_item_id' => null, 'updated_at' => now()]);
    }

    /** False if the order does not hold all of its keys. Then nothing is sold (rule O8). */
    public static function sell(Order $order): bool
    {
        self::requireTransaction();

        $reserved = self::reservedBy($order)->groupBy('order_item_id')
            ->selectRaw('order_item_id, count(*) AS amount')->pluck('amount', 'order_item_id');

        foreach ($order->items as $item) {
            if ((int) ($reserved[$item->id] ?? 0) !== $item->quantity) {
                return false;
            }
        }

        self::reservedBy($order)->update(['status' => 'sold', 'sold_at' => now(), 'updated_at' => now()]);
        self::countAsSold($order);

        return true;
    }

    /** Products are last in the locking order. */
    private static function countAsSold(Order $order): void
    {
        $amounts = DB::table('order_items')->join('offers', 'offers.id', 'order_items.offer_id')
            ->where('order_id', $order->id)->groupBy('offers.product_id')->orderBy('offers.product_id')
            ->selectRaw('offers.product_id, sum(quantity) AS amount')->pluck('amount', 'product_id');

        foreach ($amounts as $productId => $amount) {
            DB::table('products')->where('id', $productId)->increment('sold_count', (int) $amount);
        }
    }

    private static function reservedBy(Order $order): Builder
    {
        return DB::table('game_keys')->whereIn('order_item_id', $order->items->modelKeys())->where('status', 'reserved');
    }

    private static function requireTransaction(): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Keys may only change inside a transaction.');
        }
    }
}
