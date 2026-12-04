<?php

namespace App\Http\Controllers\Search;

use App\Search\Suggestions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SuggestionController
{
    public function __invoke(Request $request, Suggestions $suggestions): JsonResponse
    {
        $valid = $request->validate(['q' => ['nullable', 'string', 'max:100']]);

        return response()->json($suggestions->for((string) ($valid['q'] ?? '')));
    }
}
