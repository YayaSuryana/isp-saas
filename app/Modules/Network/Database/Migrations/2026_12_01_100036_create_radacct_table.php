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
        Schema::create('radacct', function (Blueprint $table) {
            $table->bigIncrements('radacctid');
            $table->foreignId('tenant_id')->nullable()->index()->constrained()->restrictOnDelete();
            $table->text('acctsessionid');
            $table->text('acctuniqueid')->unique();
            $table->text('username')->nullable();
            $table->text('realm')->nullable();
            $table->ipAddress('nasipaddress');
            $table->text('nasportid')->nullable();
            $table->text('nasporttype')->nullable();
            $table->timestampTz('acctstarttime')->nullable();
            $table->timestampTz('acctupdatetime')->nullable();
            $table->timestampTz('acctstoptime')->nullable();
            $table->bigInteger('acctinterval')->nullable();
            $table->bigInteger('acctsessiontime')->nullable();
            $table->text('acctauthentic')->nullable();
            $table->text('connectinfo_start')->nullable();
            $table->text('connectinfo_stop')->nullable();
            $table->bigInteger('acctinputoctets')->nullable();
            $table->bigInteger('acctoutputoctets')->nullable();
            $table->text('calledstationid')->nullable();
            $table->text('callingstationid')->nullable();
            $table->text('acctterminatecause')->nullable();
            $table->text('servicetype')->nullable();
            $table->text('framedprotocol')->nullable();
            $table->ipAddress('framedipaddress')->nullable();
            $table->ipAddress('framedipv6address')->nullable();
            $table->ipAddress('framedipv6prefix')->nullable();
            $table->text('framedinterfaceid')->nullable();
            $table->ipAddress('delegatedipv6prefix')->nullable();
            $table->text('class')->nullable();

            $table->index(['acctstarttime', 'username'], 'radacct_start_user_idx');
            $table->index('class', 'radacct_calss_idx');
        });

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION radius_fill_tenant_id() RETURNS trigger AS $$
            BEGIN
                IF NEW.tenant_id IS NULL THEN
                    SELECT tenant_id INTO NEW.tenant_id FROM internet_services WHERE username = NEW.username;
                END IF;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER radacct_fill_tenant_id
            BEFORE INSERT ON radacct
            FOR EACH ROW EXECUTE FUNCTION radius_fill_tenant_id();

            CREATE INDEX radacct_active_session_idx ON radacct (acctuniqueid) WHERE acctstoptime IS NULL;
            CREATE INDEX radacct_bulk_close ON radacct (nasipaddress, acctstarttime) WHERE acctstoptime IS NULL;
            SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('radacct');
        DB::unprepared('DROP FUNCTION IF EXISTS radius_fill_tenant_id() CASCADE');
    }
};
