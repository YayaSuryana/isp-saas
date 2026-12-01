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
        Schema::create('radgroupcheck', function (Blueprint $table) {
            $table->increments('id');
            $table->foreignId('tenant_id')->index()->constrained()->restrictOnDelete();
            $table->text('groupname')->default('');
            $table->text('attribute')->default('');
            $table->string('op', 2)->default('==');
            $table->text('value')->default('');

            $table->index(['groupname', 'attribute'], 'radgroupcheck_groupname');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('radgroupcheck');
    }
};
