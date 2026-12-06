<?php

namespace App\Http\Controllers\Catalogue;

use App\Checkout\CartCheck;
use App\Http\Requests\CartRequest;
use App\Payments\PaymentProviders;
use Illuminate\Http\JsonResponse;

class CartController
{
    public function check(CartRequest $request, CartCheck $cartCheck, PaymentProviders $providers): JsonResponse
    {
        // The checkout page offers these payment methods (decision 148).
        return response()->json([...$cartCheck->describe($request->cart()), 'payment_methods' => $providers->available()]);
    }
}
