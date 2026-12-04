<?php

namespace App\Http\Controllers\Catalogue;

use App\Catalogue\ProductPage;
use App\Catalogue\Store;
use App\Catalogue\StoreQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController
{
    public function index(Request $request, Store $store): JsonResponse
    {
        return response()->json($store->page(StoreQuery::fromRequest($request)));
    }

    public function filters(Request $request, Store $store): JsonResponse
    {
        return response()->json(['groups' => $store->filters(StoreQuery::fromRequest($request))]);
    }

    public function show(string $slug, ProductPage $page): JsonResponse
    {
        $product = $page->find($slug) ?? abort(404);

        return response()->json([...$page->details($product), 'also_viewed' => $page->alsoViewed($product)]);
    }

    public function offers(string $slug, ProductPage $page): JsonResponse
    {
        return response()->json($page->offers($page->find($slug) ?? abort(404)));
    }
}
