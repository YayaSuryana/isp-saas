<?php

namespace App\Modules\Core\Rbac;

/**
 * The eight roles of docs/rbac.md. Superadmin is global (platform level),
 * the others are created for every tenant.
 */
enum SystemRole: string
{
    case Superadmin = 'superadmin';
    case AdminCabang = 'admin_cabang';
    case Noc = 'noc';
    case Keuangan = 'keuangan';
    case Teknisi = 'teknisi';
    case Helpdesk = 'helpdesk';
    case Reseller = 'reseller';
    case Eksekutif = 'eksekutif';

    /**
     * Name as written in docs/rbac.md.
     */
    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin',
            self::AdminCabang => 'Admin Cabang',
            self::Noc => 'NOC',
            self::Keuangan => 'Keuangan',
            self::Teknisi => 'Teknisi',
            self::Helpdesk => 'Helpdesk',
            self::Reseller => 'Reseller',
            self::Eksekutif => 'Eksekutif',
        };
    }

    public function isGlobal(): bool
    {
        return $this === self::Superadmin;
    }
}
