<?php

namespace App\Modules\Core\Rbac;

/**
 * Initial permissions per role, copied from docs/rbac.md (approved
 * 2026-12-01). Only used to provision new roles; after that, roles are
 * changed through configuration (dynamic RBAC, KAK 2.2 Module 1).
 *
 * RolePermissionMatrixTest reads docs/rbac.md directly and fails when this
 * class and the document differ.
 */
final class RoleMatrix
{
    public const MODULES = ['core', 'customer', 'billing', 'wallet', 'network', 'device', 'helpdesk', 'gis', 'reporting'];

    /**
     * L = view, B = create, U = update, H = delete.
     */
    private const ACTIONS = ['L' => 'view', 'B' => 'create', 'U' => 'update', 'H' => 'delete'];

    /**
     * Matriks CRUD. Footnote ¹ (billing: delete only master data) is enforced
     * by the Billing module, so those roles hold billing.delete.
     *
     * @var array<string, array<string, string>>
     */
    private const CRUD = [
        'superadmin' => ['core' => 'LBUH', 'customer' => 'LBUH', 'billing' => 'LBUH', 'wallet' => 'LBU', 'network' => 'LBUH', 'device' => 'LBUH', 'helpdesk' => 'LBUH', 'gis' => 'LBUH', 'reporting' => 'L'],
        'admin_cabang' => ['core' => 'LBU', 'customer' => 'LBUH', 'billing' => 'LBUH', 'wallet' => 'LBU', 'network' => 'LBUH', 'device' => 'LBUH', 'helpdesk' => 'LBUH', 'gis' => 'LBUH', 'reporting' => 'L'],
        'noc' => ['core' => '', 'customer' => 'LU', 'billing' => 'L', 'wallet' => 'L', 'network' => 'LBUH', 'device' => 'LBUH', 'helpdesk' => 'LBU', 'gis' => 'LBUH', 'reporting' => 'L'],
        'keuangan' => ['core' => '', 'customer' => 'LU', 'billing' => 'LBUH', 'wallet' => 'LBU', 'network' => 'L', 'device' => 'L', 'helpdesk' => 'LB', 'gis' => 'L', 'reporting' => 'L'],
        'teknisi' => ['core' => '', 'customer' => 'LBU', 'billing' => 'L', 'wallet' => 'L', 'network' => 'LBU', 'device' => 'LBU', 'helpdesk' => 'LBU', 'gis' => 'LBU', 'reporting' => 'L'],
        'helpdesk' => ['core' => '', 'customer' => 'LBU', 'billing' => 'L', 'wallet' => 'L', 'network' => 'L', 'device' => 'LU', 'helpdesk' => 'LBUH', 'gis' => 'L', 'reporting' => 'L'],
        'reseller' => ['core' => '', 'customer' => '', 'billing' => '', 'wallet' => 'LB', 'network' => '', 'device' => '', 'helpdesk' => '', 'gis' => '', 'reporting' => ''],
        'eksekutif' => ['core' => 'L', 'customer' => 'L', 'billing' => 'L', 'wallet' => 'L', 'network' => 'L', 'device' => 'L', 'helpdesk' => 'L', 'gis' => 'L', 'reporting' => 'L'],
    ];

    /**
     * Izin khusus and Izin khusus tambahan.
     *
     * @var array<string, list<string>>
     */
    private const SPECIAL = [
        'billing.isolate' => ['superadmin', 'admin_cabang', 'noc', 'keuangan'],
        'device.ont.reboot' => ['superadmin', 'admin_cabang', 'noc', 'teknisi', 'helpdesk'],
        'wallet.topup' => ['superadmin', 'admin_cabang', 'keuangan'],
        'reporting.export' => ['superadmin', 'admin_cabang', 'noc', 'keuangan', 'teknisi', 'helpdesk', 'eksekutif'],
        'helpdesk.gamas.broadcast' => ['superadmin', 'admin_cabang', 'noc', 'helpdesk'],
        'network.session.disconnect' => ['superadmin', 'admin_cabang', 'noc', 'teknisi'],
        'device.ont.configure' => ['superadmin', 'admin_cabang', 'noc', 'teknisi', 'helpdesk'],
        'wallet.voucher.generate' => ['superadmin', 'admin_cabang', 'keuangan', 'reseller'],
        'billing.period.close' => ['superadmin', 'keuangan'],
        'billing.reminder.send' => ['superadmin', 'admin_cabang', 'keuangan'],
        'core.role.manage' => ['superadmin', 'admin_cabang'],
        'billing.cashier' => ['keuangan'],
        'core.alerts.manage' => ['superadmin', 'admin_cabang', 'noc'],
    ];

    /**
     * Every permission name the application knows.
     *
     * @return list<string>
     */
    public static function permissions(): array
    {
        $names = [];

        foreach (self::MODULES as $module) {
            foreach (self::ACTIONS as $action) {
                $names[] = "{$module}.{$action}";
            }
        }

        return [...$names, ...array_keys(self::SPECIAL)];
    }

    /**
     * Initial permissions of a role.
     *
     * @return list<string>
     */
    public static function permissionsFor(SystemRole $role): array
    {
        $names = [];

        foreach (self::CRUD[$role->value] as $module => $letters) {
            foreach (str_split($letters) as $letter) {
                if ($letter !== '') {
                    $names[] = $module.'.'.self::ACTIONS[$letter];
                }
            }
        }

        foreach (self::SPECIAL as $permission => $roles) {
            if (in_array($role->value, $roles, true)) {
                $names[] = $permission;
            }
        }

        return $names;
    }
}
