<?php

namespace App\Http\Controllers\Home;

use App\Home\HomeBlocks;
use App\Home\Visitor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HomeController
{
    public function __construct(private HomeBlocks $home) {}

    public function layout(): JsonResponse
    {
        return response()->json(['blocks' => $this->home->layout()]);
    }

    public function banners(): JsonResponse
    {
        return $this->block('banners', fn (int $limit) => $this->home->banners($limit));
    }

    public function shortcuts(): JsonResponse
    {
        return $this->block('shortcuts', fn (int $limit) => $this->home->shortcuts($limit));
    }

    public function bestsellers(): JsonResponse
    {
        return $this->block('bestsellers', fn (int $limit) => $this->home->bestsellers($limit));
    }

    public function deals(): JsonResponse
    {
        return $this->block('deals', fn (int $limit) => $this->home->deals($limit));
    }

    public function giftCards(): JsonResponse
    {
        return $this->block('gift_cards', fn (int $limit) => $this->home->giftCards($limit));
    }

    public function categories(): JsonResponse
    {
        return $this->block('categories', fn (int $limit) => $this->home->categories($limit));
    }

    public function recentlyViewed(Request $request): JsonResponse
    {
        return $this->personal($this->block('recently_viewed', fn (int $limit) => $this->home->recentlyViewed(Visitor::of($request), $limit)));
    }

    public function recommended(Request $request): JsonResponse
    {
        return $this->personal($this->block('recommended', fn (int $limit) => $this->home->recommended(Visitor::of($request), $limit)));
    }

    /** A switched off block is not found, so an old page cannot show it. */
    private function block(string $type, callable $items): JsonResponse
    {
        $limit = $this->home->limit($type) ?? abort(404);

        return response()->json(['items' => $items($limit)]);
    }

    /** One visitor's list must not be kept by a shared cache. */
    private function personal(JsonResponse $response): JsonResponse
    {
        return $response->header('Cache-Control', 'private, no-store');
    }
}
