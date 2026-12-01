<?php

namespace Tests\Feature\Schema;

use App\Modules\Billing\Models\BillingPackage;
use App\Modules\Billing\Models\CashAccount;
use App\Modules\Billing\Models\CashTransaction;
use App\Modules\Billing\Models\FinanceCategory;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;

class BillingSchemaTest extends SchemaTestCase
{
    public function test_billing_tables_exist(): void
    {
        $this->assertTablesExist([
            'billing_packages', 'invoices', 'payments',
            'finance_categories', 'cash_accounts', 'cash_transactions',
        ]);
    }

    public function test_billing_factories_create_rows(): void
    {
        $this->assertFactoriesCreateRows([
            BillingPackage::class, Invoice::class, Payment::class,
            FinanceCategory::class, CashAccount::class, CashTransaction::class,
        ]);
    }

    public function test_duplicate_gateway_reference_is_rejected(): void
    {
        $payment = Payment::factory()->create(['gateway' => 'midtrans', 'reference_number' => 'MT-001']);

        $this->assertQueryRejected(
            fn () => Payment::factory()->create([
                'tenant_id' => $payment->tenant_id,
                'invoice_id' => $payment->invoice_id,
                'gateway' => 'midtrans',
                'reference_number' => 'MT-001',
            ]),
            'payments_tenant_id_gateway_reference_number_unique',
        );
    }
}
