<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Export status for the user (decision EXP-B): file format, rows written,
 * the error of a failed run, and when the worker started.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exports', function (Blueprint $table) {
            $table->string('format', 10)->default('csv')->after('type');
            $table->integer('row_count')->nullable()->after('file_path');
            $table->text('error')->nullable()->after('row_count');
            $table->timestamp('started_at')->nullable()->after('error');
            $table->index(['tenant_id', 'user_id', 'created_at']);
            $table->index(['status', 'finished_at']);
        });
    }

    public function down(): void
    {
        Schema::table('exports', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'user_id', 'created_at']);
            $table->dropIndex(['status', 'finished_at']);
            $table->dropColumn(['format', 'row_count', 'error', 'started_at']);
        });
    }
};
