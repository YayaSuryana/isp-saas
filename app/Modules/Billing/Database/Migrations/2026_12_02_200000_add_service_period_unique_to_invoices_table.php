<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One invoice per internet service per period (recurring invoices): running
 * the billing job twice, or in two processes at once, cannot duplicate.
 * Invoices are cancelled by status, never deleted, so the index also covers
 * soft-deleted rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->unique(['internet_service_id', 'period_year', 'period_month'], 'invoices_service_period_unique');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique('invoices_service_period_unique');
        });
    }
};
