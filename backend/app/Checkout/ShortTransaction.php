<?php

namespace App\Checkout;

use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Every transaction of the checkout goes through here.
 *
 * Locks are always taken in this order: user, order, offers by ID, keys by ID, products by ID.
 * Waiting for a lock ends after 5 seconds, so one stuck request cannot block the few server threads.
 * A deadlock (which the order above prevents) is tried again.
 */
class ShortTransaction
{
    /**
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public static function run(Closure $work): mixed
    {
        return DB::transaction(function () use ($work) {
            // LOCAL: ends with the transaction. Neon's pooler gives the connection to others afterwards.
            DB::statement("SET LOCAL lock_timeout = '5s'");

            return $work();
        }, attempts: 3);
    }
}
