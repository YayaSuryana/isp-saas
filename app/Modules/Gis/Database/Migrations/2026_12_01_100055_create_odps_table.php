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
        Schema::create('odps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('odc_id')->constrained()->restrictOnDelete();
            $table->string('code', 50);
            $table->string('name');
            $table->integer('total_ports');
            $table->geography('location', subtype: 'point', srid: 4326);
            $table->timestamps();

            $table->unique(['tenant_id', 'code']);
            $table->spatialIndex('location');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('odps');
    }
};
