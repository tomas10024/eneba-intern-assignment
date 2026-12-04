<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Where the buyer pays: Ameba's simulated page or Stripe's hosted page (decision 146). The same SQL is in docs/database.md.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE orders ADD COLUMN payment_url text NULL
                CHECK (payment_url ~ '^(/pay/[0-9a-f-]{36}|https://checkout\.stripe\.com/\S+)$'); -- the browser is sent there
            UPDATE orders SET payment_url = '/pay/' || payment_session_id
                WHERE payment_provider = 'simulated' AND payment_session_id IS NOT NULL;
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE orders DROP COLUMN payment_url');
    }
};
