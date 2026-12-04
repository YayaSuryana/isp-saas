<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One live reset link per portal account. Only the hash of the token is
 * stored; password_reset_tokens is keyed by email, which customers of
 * different tenants may share.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_password_reset_tokens', function (Blueprint $table) {
            $table->foreignId('customer_account_id')->primary()->constrained()->restrictOnDelete();
            $table->foreignId('tenant_id')->index()->constrained()->restrictOnDelete();
            $table->string('token');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_password_reset_tokens');
    }
};
