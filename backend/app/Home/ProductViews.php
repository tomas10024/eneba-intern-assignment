<?php

namespace App\Home;

use Illuminate\Support\Facades\DB;

/** Recently viewed products: one row per visitor and product, a new view updates its time (rule U2). */
class ProductViews
{
    /** Only the newest views are used, so older ones are deleted. */
    public const int KEPT = 20;

    public function record(Visitor $visitor, int $productId): void
    {
        [$column, $value] = $visitor->column();

        DB::transaction(function () use ($column, $value, $productId): void {
            DB::statement(
                "INSERT INTO product_views (product_id, {$column}, viewed_at) VALUES (?, ?, ?)
                 ON CONFLICT ({$column}, product_id) DO UPDATE SET viewed_at = excluded.viewed_at",
                [$productId, $value, now()],
            );
            $this->keepNewest($column, $value);
        });
    }

    /** After signing in, the guest's views belong to the account. The newer time wins when both exist. */
    public function moveToUser(string $guestId, int $userId): void
    {
        DB::transaction(function () use ($guestId, $userId): void {
            DB::statement(
                'INSERT INTO product_views (product_id, user_id, viewed_at)
                 SELECT product_id, ?, viewed_at FROM product_views WHERE guest_id = ?
                 ON CONFLICT (user_id, product_id) DO UPDATE SET viewed_at = greatest(product_views.viewed_at, excluded.viewed_at)',
                [$userId, $guestId],
            );
            DB::table('product_views')->where('guest_id', $guestId)->delete();
            $this->keepNewest('user_id', $userId);
        });
    }

    private function keepNewest(string $column, int|string $value): void
    {
        DB::statement(
            "DELETE FROM product_views WHERE {$column} = ? AND id NOT IN (
                SELECT id FROM product_views WHERE {$column} = ? ORDER BY viewed_at DESC, id DESC LIMIT ".self::KEPT.')',
            [$value, $value],
        );
    }
}
