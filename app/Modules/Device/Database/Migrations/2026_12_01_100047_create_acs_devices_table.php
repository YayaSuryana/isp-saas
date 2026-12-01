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
        Schema::create('acs_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('internet_service_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('genieacs_id')->unique();
            $table->string('serial_number', 100);
            $table->macAddress('mac_address')->nullable();
            $table->string('vendor', 100)->nullable();
            $table->string('product_class', 100)->nullable();
            $table->string('software_version', 100)->nullable();
            $table->timestamp('last_inform_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('acs_devices');
    }
};
