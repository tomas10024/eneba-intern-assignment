<?php

namespace App\Checkout;

use App\Models\Order;
use Illuminate\Support\Facades\DB;

/** Creates an order and reserves all of its keys, or nothing. */
class StartOrder
{
    /** At most: close the old order, free overdue keys, start. One more for a race with another tab. */
    private const int ATTEMPTS = 4;

    public function __construct(
        private CartCheck $cartCheck,
        private CloseOrder $closeOrder,
        private ContinueOrders $continueOrders,
        private PaymentSession $paymentSession,
    ) {}

    /** @throws CheckoutRefused */
    /** @param string $provider the payment method the buyer picked, already checked (decision 148) */
    public function handle(int $userId, Cart $cart, int $shownTotalCents, string $idempotencyKey, string $provider): Order
    {
        $order = $this->repeated($userId, $cart, $idempotencyKey)
            ?? $this->startOrResume($userId, $cart, $shownTotalCents, $idempotencyKey, $provider);

        // After the commit. If the server stops before this, the next request does it.
        return $this->paymentSession->ensure($order);
    }

    /** The same attempt again: a double click, a lost answer, a reloaded page (rule O3). */
    private function repeated(int $userId, Cart $cart, string $idempotencyKey): ?Order
    {
        $order = Order::query()->where('user_id', $userId)->where('idempotency_key', $idempotencyKey)->first();

        if ($order === null) {
            return null;
        }
        if ($order->cart_hash !== $cart->hash()) {
            throw CheckoutRefused::keyUsedForAnotherCart();
        }
        if ($order->status === OrderStatus::Closing || ($order->status === OrderStatus::Pending && $order->isOverdue())) {
            $order = $this->closeOrder->handle($order, CloseReason::TimeRanOut);
        }

        return match ($order->status) {
            OrderStatus::Pending, OrderStatus::Paid, OrderStatus::Fulfilled => $order,
            OrderStatus::Closing => throw CheckoutRefused::oldOrderIsClosing($order->public_id),
            default => throw CheckoutRefused::orderEnded(),
        };
    }

    private function startOrResume(int $userId, Cart $cart, int $shownTotalCents, string $idempotencyKey, string $provider): Order
    {
        $triedToFreeKeys = false;

        for ($attempt = 0; $attempt < self::ATTEMPTS; $attempt++) {
            try {
                $order = ShortTransaction::run(fn () => $this->tryToStart($userId, $cart, $shownTotalCents, $idempotencyKey, $provider));
            } catch (KeysMissing) {
                if ($triedToFreeKeys || ! $this->continueOrders->holdingKeysOf($cart->offerIds())) {
                    throw CheckoutRefused::soldOut();
                }
                $triedToFreeKeys = true;

                continue;
            }

            if ($order->wasRecentlyCreated || $this->canResume($order, $cart, $idempotencyKey, $provider)) {
                return $order;
            }

            $this->close($order);
        }

        // Only if other tabs keep starting orders in between.
        throw CheckoutRefused::tooManyAtOnce();
    }

    /** Returns the new order, or the one that is in the way. */
    private function tryToStart(int $userId, Cart $cart, int $shownTotalCents, string $idempotencyKey, string $provider): Order
    {
        // Two checkouts of one person run one after another. The unique index is the backup (rule O2).
        DB::table('users')->where('id', $userId)->lock('for no key update')->value('id');

        $inTheWay = Order::query()->where('user_id', $userId)
            ->where(fn ($query) => $query->where('idempotency_key', $idempotencyKey)
                ->orWhereIn('status', [OrderStatus::Pending, OrderStatus::Closing]))
            ->orderByRaw('idempotency_key = ? DESC', [$idempotencyKey])
            ->first();

        if ($inTheWay !== null) {
            return $inTheWay;
        }

        // From here nobody else can take keys of these offers or change their price.
        DB::table('offers')->whereIn('id', $cart->offerIds())->orderBy('id')->lock('for no key update')->pluck('id');

        $lines = $this->cartCheck->lines($cart);

        if (! CartCheck::canBeBought($lines)) {
            throw new KeysMissing;
        }
        if (CartCheck::totalCents($lines) !== $shownTotalCents) {
            throw CheckoutRefused::priceChanged();
        }

        return $this->create($userId, $cart, $lines, $idempotencyKey, $provider);
    }

    /** @param list<CartLine> $lines */
    private function create(int $userId, Cart $cart, array $lines, string $idempotencyKey, string $provider): Order
    {
        $order = Order::query()->create([
            'user_id' => $userId,
            'status' => OrderStatus::Pending,
            'idempotency_key' => $idempotencyKey,
            'cart_hash' => $cart->hash(),
            'total_cents' => CartCheck::totalCents($lines),
            'reserved_until' => now()->addMinutes(config('ameba.reservation_minutes')),
            'payment_provider' => $provider,
            'payment_session_expires_at' => now()->addMinutes(config('ameba.payment_session_minutes')),
        ]);

        foreach ($lines as $line) {
            $item = $order->items()->create([
                'offer_id' => $line->offerId,
                'quantity' => $line->quantity,
                'product_title' => $line->offer->title,
                'seller_name' => $line->offer->seller,
                'unit_price_cents' => $line->offer->price_cents,
            ]);

            if (! Keys::reserve($item)) {
                throw new KeysMissing;
            }
        }

        // The random public ID is made by the database.
        return $order->refresh();
    }

    private function canResume(Order $order, Cart $cart, string $idempotencyKey, string $provider): bool
    {
        // The same attempt finished in another request while this one waited for the lock.
        if ($order->idempotency_key === $idempotencyKey) {
            return $order->cart_hash === $cart->hash() ? true : throw CheckoutRefused::keyUsedForAnotherCart();
        }

        // Another payment method replaces the open order, like another cart does.
        return $order->status === OrderStatus::Pending && ! $order->isOverdue() && $order->cart_hash === $cart->hash()
            && $order->payment_provider === $provider;
    }

    private function close(Order $order): void
    {
        $reason = $order->isOverdue() ? CloseReason::TimeRanOut : CloseReason::CartReplaced;
        $order = $this->closeOrder->handle($order, $reason);

        // Never start a second order while the first may still be paid (decision 105).
        match ($order->status) {
            OrderStatus::Pending, OrderStatus::Closing => throw CheckoutRefused::oldOrderIsClosing($order->public_id),
            OrderStatus::Paid, OrderStatus::Fulfilled => throw CheckoutRefused::oldOrderIsPaid($order->public_id),
            default => null,
        };
    }
}
