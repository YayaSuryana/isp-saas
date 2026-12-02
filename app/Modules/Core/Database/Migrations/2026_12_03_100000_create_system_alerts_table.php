<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alerts for the NOC (decision ISO-F), shown on System Status: a queued
 * job that failed for good, or a queue that is backing up. One open alert
 * per dedup_key; a repeat adds to occurrences.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index()->constrained()->restrictOnDelete();
            $table->string('type', 50);
            $table->string('title');
            $table->string('dedup_key');
            $table->jsonb('context')->nullable();
            $table->text('error')->nullable();
            $table->uuid('failed_job_uuid')->nullable();
            $table->unsignedInteger('occurrences')->default(1);
            $table->timestamp('last_seen_at');
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('resolution', 20)->nullable();
            $table->timestamps();
        });

        DB::statement('create unique index system_alerts_open_unique on system_alerts (tenant_id, dedup_key) where resolved_at is null');
    }

    public function down(): void
    {
        Schema::dropIfExists('system_alerts');
    }
};
