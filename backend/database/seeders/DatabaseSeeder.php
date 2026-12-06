<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('games')->exists()) {
            $this->command?->warn('There is already a store, so no games were added.');
        } else {
            // All or nothing, so a failed run never leaves half a store.
            DB::transaction(function (): void {
                $this->call([CatalogueSeeder::class, OfferSeeder::class, HomeSeeder::class]);
                app(ProductDetails::class)->fill();
            });

            // Fresh statistics. Without them Postgres can choose a slow way until it collects its own.
            DB::statement('ANALYZE');
        }

        // Also for a store filled before the demo buyer existed. It runs the checkout, so never inside a transaction.
        $this->call(DemoSeeder::class);
    }
}
