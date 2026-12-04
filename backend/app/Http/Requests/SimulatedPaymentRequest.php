<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimulatedPaymentRequest extends FormRequest
{
    public function rules(): array
    {
        return ['outcome' => ['required', 'string', Rule::in(['pay', 'decline', 'webhook_later', 'webhook_twice', 'unavailable'])]];
    }
}
