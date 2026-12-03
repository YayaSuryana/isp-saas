<?php

namespace App\Modules\Reporting\Services;

/**
 * What can be exported (decision EXP-A). Each type also needs the view
 * permission of the module whose data it holds (docs/rbac.md: an export
 * only covers modules the role can see).
 */
enum ExportType: string
{
    case Invoices = 'invoices';
    case Payments = 'payments';
    case FinanceSummary = 'finance_summary';

    public function label(): string
    {
        return match ($this) {
            self::Invoices => 'Daftar tagihan',
            self::Payments => 'Transaksi masuk',
            self::FinanceSummary => 'Laporan ringkas keuangan',
        };
    }

    public function permission(): string
    {
        return 'billing.view';
    }

    /**
     * @return list<ExportFormat>
     */
    public function formats(): array
    {
        return match ($this) {
            self::FinanceSummary => [ExportFormat::Pdf],
            default => [ExportFormat::Csv, ExportFormat::Xlsx, ExportFormat::Pdf],
        };
    }
}
