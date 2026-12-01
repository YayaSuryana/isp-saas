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
        Schema::create('internet_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index()->constrained()->restrictOnDelete();
            $table->string('code', 50);
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('router_id')->constrained()->restrictOnDelete();
            $table->foreignId('profile_id')->constrained('router_profiles')->restrictOnDelete();
            $table->foreignId('billing_package_id')->constrained()->restrictOnDelete();
            $table->string('service_type', 20);
            $table->string('username', 64)->unique();
            $table->string('password', 253);
            $table->ipAddress('static_ip')->nullable();
            $table->macAddress('mac_address')->nullable();
            $table->string('billing_cycle', 20);
            $table->string('status', 20);
            $table->timestamp('installed_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('internet_services');
    }
};
