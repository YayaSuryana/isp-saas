<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * S3.4:
 * - Q1: the tenant trigger of radacct/radpostauth also looks in vouchers, so
 *   hotspot sessions get their tenant. Safe because voucher usernames
 *   (v + 7 characters) never equal service usernames (Q2).
 * - Index for active sessions per username: Simultaneous-Use counting
 *   (simul_count_query) and marking vouchers as used.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION radius_fill_tenant_id() RETURNS trigger AS $$
            BEGIN
                IF NEW.tenant_id IS NULL THEN
                    SELECT tenant_id INTO NEW.tenant_id FROM internet_services WHERE username = NEW.username;
                END IF;
                IF NEW.tenant_id IS NULL THEN
                    SELECT tenant_id INTO NEW.tenant_id FROM vouchers WHERE username = NEW.username;
                END IF;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            CREATE INDEX IF NOT EXISTS radacct_username_active_idx ON radacct (username) WHERE acctstoptime IS NULL;
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP INDEX IF EXISTS radacct_username_active_idx;

            CREATE OR REPLACE FUNCTION radius_fill_tenant_id() RETURNS trigger AS $$
            BEGIN
                IF NEW.tenant_id IS NULL THEN
                    SELECT tenant_id INTO NEW.tenant_id FROM internet_services WHERE username = NEW.username;
                END IF;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;
            SQL);
    }
};
