{{-- Billing menu tabs (decision PAY-J); shown only to users who may open both. --}}
@props(['active'])
<x-isp.subnav label="Halaman Billing" :items="array_values(array_filter([
    auth()->user()->can('billing.view') ? ['label' => 'Tagihan & Kasir', 'icon' => 'receipt_long', 'href' => route('billing.index'), 'active' => $active === 'invoices'] : null,
    auth()->user()->can('wallet.view') ? ['label' => 'Wallet & Voucher', 'icon' => 'account_balance_wallet', 'href' => route('billing.wallet.index'), 'active' => $active === 'wallet'] : null,
]))" />
