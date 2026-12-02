<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Numbers for wallet_transactions.code (TRX-WLT-000001, decision WLT-C).
 * A sequence stays unique when transactions on different wallets of the
 * same tenant run at the same time; numbers per tenant are not contiguous.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE IF NOT EXISTS wallet_transaction_code_seq');
    }

    public function down(): void
    {
        DB::statement('DROP SEQUENCE IF EXISTS wallet_transaction_code_seq');
    }
};
