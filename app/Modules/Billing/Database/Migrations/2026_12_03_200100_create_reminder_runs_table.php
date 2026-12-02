<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One daily payment-reminder run per tenant and local date (decision
 * NTF-F), like isolation_runs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminder_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->date('run_date');
            $table->timestamps();
            $table->unique(['tenant_id', 'run_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_runs');
    }
};
