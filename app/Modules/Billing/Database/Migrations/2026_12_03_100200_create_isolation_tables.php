<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Auto-isolation (decisions ISO-B to ISO-G).
 *
 * isolation_runs: one daily run per tenant and local date, so the
 * scheduler can run often and still isolate once a day.
 *
 * service_isolations: isolations made by the system. A payment restores
 * only these; a manual isolation has no row. At most one open row
 * (restored_at empty) per service.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('isolation_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->date('run_date');
            $table->unsignedInteger('isolations_queued')->default(0);
            $table->unsignedInteger('restorations_queued')->default(0);
            $table->timestamps();
            $table->unique(['tenant_id', 'run_date']);
        });

        Schema::create('service_isolations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('internet_service_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->jsonb('invoice_ids');
            $table->timestamp('isolated_at');
            $table->timestamp('restored_at')->nullable();
            $table->string('restore_reason', 20)->nullable();
            $table->timestamps();
        });

        DB::statement('create unique index service_isolations_open_unique on service_isolations (internet_service_id) where restored_at is null');
    }

    public function down(): void
    {
        Schema::dropIfExists('service_isolations');
        Schema::dropIfExists('isolation_runs');
    }
};
