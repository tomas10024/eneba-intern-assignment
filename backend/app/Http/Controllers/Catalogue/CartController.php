<?php

namespace App\Http\Controllers\Catalogue;

use App\Checkout\CartCheck;
use App\Http\Requests\CartRequest;
use Illuminate\Http\JsonResponse;

class CartController
{
    public function check(CartRequest $request, CartCheck $cartCheck): JsonResponse
    {
        return response()->json($cartCheck->describe($request->cart()));
    }
}
