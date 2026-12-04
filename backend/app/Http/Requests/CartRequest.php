<?php

namespace App\Http\Requests;

use App\Checkout\Cart;
use Illuminate\Foundation\Http\FormRequest;

class CartRequest extends FormRequest
{
    /** Bigger numbers do not fit into the database column. */
    private const int BIGGEST_ID = PHP_INT_MAX;

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'list', 'max:'.config('ameba.max_per_order')],
            'items.*' => ['array'],
            'items.*.offer_id' => ['required', 'integer:strict', 'between:1,'.self::BIGGEST_ID, 'distinct'],
            'items.*.quantity' => ['required', 'integer:strict', 'between:1,'.config('ameba.max_per_offer')],
        ];
    }

    public function cart(): Cart
    {
        return Cart::fromItems($this->validated('items'));
    }
}
