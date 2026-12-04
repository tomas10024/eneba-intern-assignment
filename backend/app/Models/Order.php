<?php

namespace App\Models;

use App\Checkout\CloseReason;
use App\Checkout\OrderStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property string $idempotency_key
 * @property OrderStatus $status
 * @property CloseReason|null $close_reason
 * @property string $cart_hash
 * @property int $total_cents
 * @property int|null $paid_amount_cents
 * @property string|null $payment_session_id
 * @property CarbonInterface $reserved_until
 * @property CarbonInterface $payment_session_expires_at
 */
class Order extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'close_reason' => CloseReason::class,
            'total_cents' => 'integer',
            'paid_amount_cents' => 'integer',
            'reserved_until' => 'datetime',
            'payment_session_expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'fulfilled_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    public function isOverdue(): bool
    {
        return $this->reserved_until->lte(now());
    }

    /**
     * Changes the status only if it is still the one this object knows (rule O9).
     * Never use save() for it: that could overwrite what another request did meanwhile.
     *
     * @param  array<string, mixed>  $values  saved together with the status
     */
    public function changeStatus(OrderStatus $next, array $values = []): bool
    {
        if (! $this->status->canBecome($next)) {
            throw new LogicException("An order cannot go from {$this->status->value} to {$next->value}.");
        }

        $changed = self::query()->whereKey($this->getKey())->where('status', $this->status)
            ->update(['status' => $next, ...$values]);

        $this->refresh();

        return $changed === 1;
    }

    /** Reads the order again and holds it until the transaction ends. */
    public function lockAgain(): static
    {
        return self::query()->whereKey($this->getKey())->lock('for no key update')->firstOrFail();
    }
}
