<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HomeSeeder extends Seeder
{
    public function run(): void
    {
        $store = require __DIR__.'/data/store.php';

        DB::table('home_blocks')->insert(array_map(fn ($block, $index) => [
            'block_type' => $block[0],
            'title' => $block[1],
            'item_limit' => $block[2],
            'sort_order' => $index + 1,
        ], $store['home_blocks'], array_keys($store['home_blocks'])));

        DB::table('banners')->insert(array_map(fn ($banner, $index) => [
            'title' => $banner[0],
            'subtitle' => $banner[1],
            'link_url' => $banner[2],
            'cover_color' => $banner[3],
            'cover_pattern' => $banner[4],
            'sort_order' => $index + 1,
        ], $store['banners'], array_keys($store['banners'])));
    }
}
