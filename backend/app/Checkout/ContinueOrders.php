<?php

namespace App\Checkout;

use App\Models\Order;
use App\Payments\PaymentProviderUnavailable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Takes the place of a background worker: finishes orders whose buyer did not return. */
class ContinueOrders
{
    private const int PER_REQUEST = 3;

    private const int PER_CHECKOUT = 5;

    /** An order that was just worked on is left alone for this long. */
    private const int PAUSE_SECONDS = 30;

    public function __construct(private CheckPayment $checkPayment) {}

    public function few(): void
    {
        $this->continue($this->claim());
    }

    /**
     * Another buyer needs the keys: end the overdue reservations that hold them.
     *
     * @param  list<int>  $offerIds
     * @return bool whether there was anything to try
     */
    public function holdingKeysOf(array $offerIds): bool
    {
        $orders = $this->stuck()
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('order_items')
                ->whereColumn('order_items.order_id', 'orders.id')->whereIn('order_items.offer_id', $offerIds))
            ->orderBy('reserved_until')->limit(self::PER_CHECKOUT)->get()->all();

        $this->continue($orders);

        return $orders !== [];
    }

    /**
     * Marks and reads in one step, so two requests do not work on the same orders.
     *
     * @return list<Order>
     */
    private function claim(): array
    {
        $waiting = $this->stuck()->where('updated_at', '<', now()->subSeconds(self::PAUSE_SECONDS));

        // Almost always there is nothing to do: one read of a small index.
        if ((clone $waiting)->doesntExist()) {
            return [];
        }

        return DB::transaction(function () use ($waiting): array {
            $ids = $waiting->orderBy('updated_at')->limit(self::PER_REQUEST)
                ->lock('for no key update skip locked')->pluck('id');
            Order::query()->whereKey($ids)->update(['updated_at' => now()]);

            return Order::query()->whereKey($ids)->orderBy('id')->get()->all();
        });
    }

    /** @return Builder<Order> */
    private function stuck(): Builder
    {
        return Order::query()
            // The same list as the index, so it can be used.
            ->whereIn('status', OrderStatus::unfinished())
            ->where(fn ($query) => $query->where('status', '<>', OrderStatus::Pending)->orWhere('reserved_until', '<=', now()));
    }

    /** @param list<Order> $orders */
    private function continue(array $orders): void
    {
        foreach ($orders as $order) {
            try {
                $this->checkPayment->handle($order);
            } catch (PaymentProviderUnavailable) {
                // Tried again later.
            } catch (Throwable $exception) {
                // One broken order must not stop the others, nor the visitor's request.
                report($exception);
            }
        }
    }
}
