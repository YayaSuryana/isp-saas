<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Charges created at the payment gateway from the customer portal (decision
 * PRT-E). Pressing "Bayar" again reuses a pending charge that has not
 * expired, so one invoice never gets two live charges.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->string('gateway', 50);
            $table->string('reference', 100);
            $table->decimal('amount', 15, 2);
            $table->string('payment_url', 2048);
            $table->string('status', 20);
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->unique(['tenant_id', 'gateway', 'reference']);
            $table->index(['invoice_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_charges');
    }
};
