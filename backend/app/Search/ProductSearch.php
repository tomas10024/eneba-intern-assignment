<?php

namespace App\Search;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Finds products for a typed text (decisions 52, 53 and 58). One score per product, made of:
 *
 * - the whole text is the game's title (1000) or one of its aliases, like "gta 5" (900)
 * - the title or an alias starts with the text (300)
 * - every word is in the product's search text, the last one may be unfinished (200, plus up to 100 for a closer match)
 * - the text looks like the title or an alias despite typos, or holds it, like "elden ring steam" (up to 150), only from 3 letters
 * - how much of the title the text covers (up to 100), so "elden" puts Elden Ring above its DLC
 *
 * Popularity decides between equal scores. Stock is not looked at here, so the result can be kept
 * for 10 minutes (decision 132); prices and stock are read live by the store.
 */
class ProductSearch
{
    /** How alike a typed text and a title must be to count as a typo. Tuned with the query list in the tests. */
    public const float TYPO_SIMILARITY = 0.5;

    private const int CACHE_SECONDS = 600;

    public function __construct(private TextNormalizer $normalizer) {}

    public function normalize(string $text): string
    {
        return mb_substr($this->normalizer->normalize($text), 0, 100);
    }

    /**
     * Active products that match, best first.
     *
     * @return list<array{product_id: int, score: float}>
     */
    public function matches(string $normalized): array
    {
        if ($normalized === '') {
            return [];
        }

        return Cache::store(config('ameba.search_cache_store'))->remember(
            'search:v1:'.sha1($normalized),
            self::CACHE_SECONDS,
            fn () => $this->find($normalized),
        );
    }

    /**
     * Product IDs as a Postgres array like `{4,1,9}`, to send as one value in a query.
     *
     * @param  list<array{product_id: int, score: float}>  $matches
     */
    public static function idArray(array $matches): string
    {
        return '{'.implode(',', array_map(fn (array $match) => (int) $match['product_id'], $matches)).'}';
    }

    /** @return list<array{product_id: int, score: float}> */
    private function find(string $text): array
    {
        $words = explode(' ', $text);
        // Only letters, digits and spaces are left after normalizing, so the words are safe in a query.
        $fullText = implode(' & ', [...array_slice($words, 0, -1), end($words).':*']);
        $allowTypos = mb_strlen($text) >= 3;

        // Neon's pooler shares connections between visitors, so the setting lives only in this transaction (decision 54).
        return DB::transaction(function () use ($text, $fullText, $allowTypos): array {
            DB::statement('SET LOCAL pg_trgm.word_similarity_threshold = '.self::TYPO_SIMILARITY);

            $rows = DB::select(<<<'SQL'
                WITH titles AS (
                    -- Every name of a game: its title and its aliases. The indexes find exact and prefix matches and typos.
                    SELECT id AS game_id, normalized_title AS name, 1000 AS exact_score FROM games
                    UNION ALL
                    SELECT game_id, normalized, 900 FROM game_aliases
                ),
                games_found AS (
                    SELECT game_id,
                        max(CASE WHEN name = :text THEN exact_score ELSE 0 END)
                        + max(CASE WHEN name LIKE :prefix THEN 300 ELSE 0 END)
                        -- A typo in the title, or the title inside a longer text like "elden ring steam".
                        + max(CASE WHEN :typos AND (:text <% name OR name <% :text)
                            THEN 150 * greatest(word_similarity(:text, name), word_similarity(name, :text)) ELSE 0 END)
                        + max(100 * similarity(:text, name)) AS score
                    FROM titles
                    WHERE name LIKE :prefix OR (:typos AND (:text <% name OR name <% :text))
                    GROUP BY game_id
                ),
                products_found AS (
                    SELECT id AS product_id,
                        200 + 100 * ts_rank(to_tsvector('simple', search_text), to_tsquery('simple', :full_text)) AS score
                    FROM products
                    WHERE to_tsvector('simple', search_text) @@ to_tsquery('simple', :full_text)
                )
                SELECT products.id AS product_id,
                    coalesce(games_found.score, 0) + coalesce(products_found.score, 0) AS score
                FROM products
                LEFT JOIN games_found ON games_found.game_id = products.game_id
                LEFT JOIN products_found ON products_found.product_id = products.id
                WHERE products.is_active AND (games_found.game_id IS NOT NULL OR products_found.product_id IS NOT NULL)
                ORDER BY score DESC, products.sold_count DESC, products.id
                SQL, [
                'text' => $text,
                'prefix' => $text.'%',
                'typos' => $allowTypos,
                'full_text' => $fullText,
            ]);

            return array_map(fn (object $row) => ['product_id' => $row->product_id, 'score' => round((float) $row->score, 2)], $rows);
        });
    }
}
