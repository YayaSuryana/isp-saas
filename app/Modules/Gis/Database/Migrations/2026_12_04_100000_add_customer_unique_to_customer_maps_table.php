<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One location per customer (decision GIS-E): the customer form replaces
 * the row instead of adding another.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_maps', function (Blueprint $table) {
            $table->unique(['tenant_id', 'customer_id']);
            $table->index('odp_id');
        });
    }

    public function down(): void
    {
        Schema::table('customer_maps', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'customer_id']);
            $table->dropIndex(['odp_id']);
        });
    }
};
