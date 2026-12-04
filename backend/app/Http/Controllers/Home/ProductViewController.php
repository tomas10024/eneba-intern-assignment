<?php

namespace App\Http\Controllers\Home;

use App\Home\ProductViews;
use App\Home\Visitor;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ProductViewController
{
    public function __invoke(string $slug, Request $request, ProductViews $views): Response
    {
        $productId = DB::table('products')->where('slug', $slug)->where('is_active', true)->value('id') ?? abort(404);
        $visitor = Visitor::of($request);

        // Without a guest ID there is nobody to remember the view for.
        if ($visitor->isKnown()) {
            $views->record($visitor, $productId);
        }

        return response()->noContent();
    }
}
