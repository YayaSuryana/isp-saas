<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Replies written by the customer in the portal (decision PRT-G): the author
 * is customer_id instead of user_id, exactly one of the two.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_replies', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('user_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });

        DB::statement('ALTER TABLE ticket_replies ADD CONSTRAINT ticket_replies_one_author CHECK ((user_id IS NULL) <> (customer_id IS NULL))');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE ticket_replies DROP CONSTRAINT ticket_replies_one_author');

        Schema::table('ticket_replies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });
    }
};
