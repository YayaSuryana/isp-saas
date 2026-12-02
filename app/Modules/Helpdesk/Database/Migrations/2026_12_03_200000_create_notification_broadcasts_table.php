<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Staged sending of many messages (GAMAS, payment reminders), decisions
 * NTF-A to NTF-F. One row per broadcast; one notification_logs row per
 * recipient, each with a dedup_key unique per tenant so nobody gets the same
 * message twice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_broadcasts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index()->constrained()->restrictOnDelete();
            $table->string('kind', 30);
            $table->foreignId('gamas_id')->nullable()->constrained('gamas')->restrictOnDelete();
            $table->string('status', 20);
            $table->unsignedInteger('batch_size');
            $table->unsignedInteger('batch_delay');
            $table->unsignedInteger('jitter');
            $table->unsignedSmallInteger('max_attempts');
            $table->unsignedInteger('batches_sent')->default(0);
            $table->timestamp('next_batch_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'next_batch_at']);
        });

        Schema::table('notification_logs', function (Blueprint $table) {
            $table->foreignId('broadcast_id')->nullable()->after('invoice_id')->constrained('notification_broadcasts')->restrictOnDelete();
            $table->string('dedup_key')->nullable()->after('broadcast_id');
            $table->index(['broadcast_id', 'status']);
        });

        DB::statement("update notification_logs set dedup_key = payload->>'key' where payload->>'key' is not null");
        DB::statement('create unique index notification_logs_dedup_unique on notification_logs (tenant_id, dedup_key) where dedup_key is not null');

        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('due_at')->nullable()->after('status');
            $table->foreignId('gamas_id')->nullable()->after('category_id')->constrained('gamas')->restrictOnDelete();
            $table->index(['tenant_id', 'status', 'due_at']);
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'status', 'due_at']);
            $table->dropConstrainedForeignId('gamas_id');
            $table->dropColumn('due_at');
        });

        DB::statement('drop index if exists notification_logs_dedup_unique');

        Schema::table('notification_logs', function (Blueprint $table) {
            $table->dropIndex(['broadcast_id', 'status']);
            $table->dropConstrainedForeignId('broadcast_id');
            $table->dropColumn('dedup_key');
        });

        Schema::dropIfExists('notification_broadcasts');
    }
};
