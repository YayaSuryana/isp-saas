<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Key of the field form that wrote the reply (S4.7): a form sent twice over
 * a bad connection is recorded once.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_replies', function (Blueprint $table) {
            $table->uuid('submission_key')->nullable()->after('is_internal');
            $table->unique(['tenant_id', 'submission_key']);
        });
    }

    public function down(): void
    {
        Schema::table('ticket_replies', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'submission_key']);
            $table->dropColumn('submission_key');
        });
    }
};
