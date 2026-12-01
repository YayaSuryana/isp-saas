<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('radpostauth', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('tenant_id')->nullable()->index()->constrained()->restrictOnDelete();
            $table->text('username');
            $table->text('pass')->nullable();
            $table->text('reply')->nullable();
            $table->text('calledstationid')->nullable();
            $table->text('callingstationid')->nullable();
            $table->timestampTz('authdate')->useCurrent();
            $table->text('class')->nullable();

            $table->index('username', 'radpostauth_username_idx');
            $table->index('class', 'radpostauth_class_idx');
        });

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER radpostauth_fill_tenant_id
            BEFORE INSERT ON radpostauth
            FOR EACH ROW EXECUTE FUNCTION radius_fill_tenant_id();
            SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('radpostauth');
    }
};
