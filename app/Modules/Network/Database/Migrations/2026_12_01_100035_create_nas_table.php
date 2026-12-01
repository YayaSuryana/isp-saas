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
        Schema::create('nas', function (Blueprint $table) {
            $table->increments('id');
            $table->foreignId('tenant_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('router_id')->unique()->constrained()->restrictOnDelete();
            $table->text('nasname');
            $table->text('shortname');
            $table->text('type')->default('other');
            $table->integer('ports')->nullable();
            $table->text('secret');
            $table->text('server')->nullable();
            $table->text('community')->nullable();
            $table->text('description')->nullable();
            $table->text('require_ma')->nullable();
            $table->text('limit_proxy_state')->nullable();

            $table->index('nasname', 'nas_nasname');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nas');
    }
};
