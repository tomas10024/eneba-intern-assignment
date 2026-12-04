<?php

namespace App\Http\Controllers\Catalogue;

use App\Catalogue\Offers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController
{
    public function index(Request $request, Offers $offers): JsonResponse
    {
        $page = (int) ($request->validate(['page' => ['integer', 'between:1,10000']])['page'] ?? 1);

        return response()->json($offers->popularProducts($page));
    }
}
