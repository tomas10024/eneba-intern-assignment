<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Title, seller and price are copied when the order starts and never change (rule O4).
 *
 * @property int $id
 * @property int $offer_id
 * @property int $quantity
 * @property string $product_title
 * @property string $seller_name
 * @property int $unit_price_cents
 */
class OrderItem extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    /** @return BelongsTo<Offer, $this> */
    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    /** @return HasMany<GameKey, $this> */
    public function keys(): HasMany
    {
        return $this->hasMany(GameKey::class)->orderBy('id');
    }
}
