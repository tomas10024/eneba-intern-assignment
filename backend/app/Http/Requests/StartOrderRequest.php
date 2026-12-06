<?php

namespace App\Http\Requests;

use App\Payments\PaymentProviders;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StartOrderRequest extends CartRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'idempotency_key' => ['required', 'string', 'uuid'],
            'shown_total_cents' => ['required', 'integer:strict', 'between:1,2000000000'],
            'payment_method' => ['required', 'string', Rule::in(app(PaymentProviders::class)->available())],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $limit = config('ameba.max_per_order');

            // O6
            if ($validator->errors()->isEmpty() && array_sum(array_column($validator->getData()['items'], 'quantity')) > $limit) {
                $validator->errors()->add('items', "One order can have at most {$limit} keys.");
            }
        }];
    }
}
