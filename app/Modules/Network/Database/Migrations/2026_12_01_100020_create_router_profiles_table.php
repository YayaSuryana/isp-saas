<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('router_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('router_id')->constrained()->restrictOnDelete();
            $table->string('mikrotik_id', 50)->nullable();
            $table->string('name');
            $table->string('type', 20);
            $table->string('local_address', 100)->nullable();
            $table->string('remote_address', 100)->nullable();
            $table->string('rate_limit', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->jsonb('raw_data')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('router_profiles');
    }
};
