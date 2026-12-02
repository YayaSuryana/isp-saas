<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Every payment gateway webhook as received (decision PAY-E), append-only
 * like audit_logs. The payload is stored without card fields (PAY-F); the
 * headers without Authorization and cookies.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index()->constrained()->restrictOnDelete();
            $table->string('gateway', 50);
            $table->string('reference_number', 100)->nullable();
            $table->boolean('signature_valid');
            $table->smallInteger('http_status');
            $table->text('payload');
            $table->jsonb('headers')->nullable();
            $table->string('result', 20);
            $table->foreignId('payment_id')->nullable()->constrained()->restrictOnDelete();
            $table->text('error')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tenant_id', 'gateway', 'reference_number']);
        });

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION payment_webhook_logs_prevent_change() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'payment_webhook_logs is append-only: % is not allowed', TG_OP;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER payment_webhook_logs_prevent_change
            BEFORE UPDATE OR DELETE ON payment_webhook_logs
            FOR EACH ROW EXECUTE FUNCTION payment_webhook_logs_prevent_change();
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_logs');
        DB::unprepared('DROP FUNCTION IF EXISTS payment_webhook_logs_prevent_change() CASCADE');
    }
};
