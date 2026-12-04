<?php

namespace App\Checkout;

use App\Keys\KeyVault;
use App\Models\GameKey;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class RevealKey
{
    public function __construct(private KeyVault $vault) {}

    /** The order is already limited to its owner. Anything else is "not found". */
    public function handle(Order $order, string $keyId): string
    {
        abort_unless($order->status === OrderStatus::Fulfilled, 404);

        $key = GameKey::query()->where('public_id', $keyId)->where('status', 'sold')
            ->whereIn('order_item_id', $order->items()->reorder()->select('id'))
            ->firstOrFail();
        $code = $this->vault->decrypt($key->encrypted_code);

        // K8: if it cannot be recorded, it is not shown.
        DB::table('key_reveals')->insert(['game_key_id' => $key->id, 'user_id' => $order->user_id, 'revealed_at' => now()]);

        return $code;
    }
}
