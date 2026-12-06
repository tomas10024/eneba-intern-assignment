<?php

namespace Database\Seeders;

use App\Checkout\Cart;
use App\Checkout\CheckPayment;
use App\Checkout\RevealKey;
use App\Checkout\StartOrder;
use App\Models\User;
use App\Payments\SimulatedProvider;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The shared demo buyer (decision 150), with one finished order and a revealed key, so Orders is not empty.
 * The order goes through the real checkout: start, pay, deliver, reveal. Only once: an existing demo buyer is left alone.
 */
class DemoSeeder extends Seeder
{
    /** The game the browser journey buys too. */
    private const string GAME = 'elden-ring';

    public function run(): void
    {
        if (User::query()->where('email', config('ameba.demo.email'))->exists()) {
            return;
        }

        $user = User::query()->create(config('ameba.demo'));
        $offer = $this->cheapestOffer();

        if ($offer === null) {
            return; // An empty store: the account is there, without history.
        }

        $order = app(StartOrder::class)->handle($user->id, new Cart([$offer->id => 1]), $offer->price_cents, (string) Str::uuid(), 'simulated');
        app(SimulatedProvider::class)->pay($order->payment_session_id);
        $order = app(CheckPayment::class)->handle($order->fresh());

        app(RevealKey::class)->handle($order, $order->items()->sole()->keys()->sole()->public_id);
    }

    private function cheapestOffer(): ?object
    {
        return DB::table('offers')
            ->join('products', 'products.id', 'offers.product_id')
            ->join('games', 'games.id', 'products.game_id')
            ->where('games.slug', self::GAME)->where('offers.is_active', true)->where('products.is_active', true)
            ->whereExists(fn ($keys) => $keys->from('game_keys')->whereColumn('game_keys.offer_id', 'offers.id')->where('game_keys.status', 'available'))
            ->orderBy('offers.price_cents')->orderBy('offers.id')
            ->first(['offers.id', 'offers.price_cents']);
    }
}
