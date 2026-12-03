@use('App\Modules\Billing\Support\Rupiah')
@use('App\Modules\Billing\Http\Controllers\InvoiceController')
@php
    $canCashier = auth()->user()->can('billing.cashier');
    $periodLabel = fn ($date) => $date->locale('id')->translatedFormat('M Y');
    $operator = auth()->user()->name;
@endphp
<x-layouts.admin title="Tagihan & Kasir">
    <x-isp.page-header title="Manajemen Tagihan & Kasir" description="Tagihan pelanggan per periode, pembayaran di loket kasir, dan struk pembayaran.">
        @canany(['billing.reminder.send', 'reporting.export'])
            <x-slot:actions>
                @can('reporting.export')
                    <div class="dropdown">
                        <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <x-isp.icon name="download" />Export CSV/Excel
                        </button>
                        <div class="dropdown-menu">
                            @foreach (['csv' => 'CSV', 'xlsx' => 'Excel', 'pdf' => 'PDF (maks. 2.000 baris)'] as $format => $label)
                                <form method="POST" action="{{ route('exports.store') }}">
                                    @csrf
                                    <input type="hidden" name="type" value="invoices">
                                    <input type="hidden" name="format" value="{{ $format }}">
                                    @foreach (array_filter(['period' => $period->format('Y-m'), 'status' => $status, 'q' => $search, 'branch' => $branchId]) as $name => $value)
                                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                                    @endforeach
                                    <button type="submit" class="dropdown-item">{{ $label }}</button>
                                </form>
                            @endforeach
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="{{ route('exports.index') }}">Ekspor saya</a>
                        </div>
                    </div>
                @endcan
                @can('billing.reminder.send')
                    <button type="button" class="btn btn-outline-primary" data-toggle="modal" data-target="#reminder-modal" @disabled($unpaidCount === 0)>
                        <x-isp.icon name="campaign" />Kirim Pengingat Massal (WhatsApp)
                    </button>
                @endcan
            </x-slot:actions>
        @endcanany
    </x-isp.page-header>
    <x-isp.billing-tabs active="invoices" />
    <x-isp.flash />
    @error('export')
        <div class="alert alert-danger isp-flash" role="alert">{{ $message }}</div>
    @enderror
    @error('cashier')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
    @if (session('receipt_url'))
        <div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between" role="status">
            <span>Struk pembayaran siap dicetak.</span>
            <a href="{{ session('receipt_url') }}" target="_blank" rel="noopener" class="btn btn-sm btn-primary"><x-isp.icon name="print" />Buka struk PDF</a>
        </div>
    @endif

    <div class="row">
        <div class="col-md-4 mb-4">
            <x-isp.stat-card label="Total tagihan terbit" icon="receipt_long" :value="Rupiah::format($stats['issued'])" :hint="$stats['issuedCount'].' invoice · '.$periodLabel($period)" />
        </div>
        <div class="col-md-4 mb-4">
            <x-isp.stat-card label="Terbayar" icon="task_alt" tone="success" :value="Rupiah::format($stats['paid'])" :hint="$stats['paidCount'].' invoice lunas'" />
        </div>
        <div class="col-md-4 mb-4">
            <a href="{{ route('billing.index', array_filter(['period' => $period->format('Y-m'), 'status' => $status === 'overdue' ? null : 'overdue'])) }}"
                @class(['isp-stat-link', 'is-active' => $status === 'overdue']) @if ($status === 'overdue') aria-current="true" @endif>
                <x-isp.stat-card label="Menunggak" icon="warning" tone="danger" :value="Rupiah::format($stats['overdue'])" :hint="$stats['overdueCount'].' invoice lewat jatuh tempo'" />
            </a>
        </div>
    </div>

    <x-isp.table title="Daftar tagihan" :description="$invoices->total().' invoice · periode '.$periodLabel($period)" :paginator="$invoices"
        empty-title="Tidak ada tagihan" :empty-text="$search !== '' || $status ? 'Tidak ada tagihan yang cocok dengan pencarian atau saringan ini.' : 'Tagihan periode ini dibuat otomatis oleh job harian (billing:run).'">
        <x-slot:actions>
            <form method="GET" action="{{ route('billing.index') }}" class="isp-table-filter" role="search">
                <label for="invoice-period" class="sr-only">Periode</label>
                <select id="invoice-period" name="period" class="custom-select" data-isp-autosubmit>
                    @foreach ($periods as $option)
                        <option value="{{ $option->format('Y-m') }}" @selected($option->format('Y-m') === $period->format('Y-m'))>{{ $periodLabel($option) }}</option>
                    @endforeach
                </select>
                @if ($branches !== [])
                    <label for="invoice-branch" class="sr-only">Cabang</label>
                    <select id="invoice-branch" name="branch" class="custom-select" data-isp-autosubmit>
                        <option value="">Semua cabang</option>
                        @foreach ($branches as $id => $name)
                            <option value="{{ $id }}" @selected($branchId === $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                @endif
                <label for="invoice-status" class="sr-only">Status</label>
                <select id="invoice-status" name="status" class="custom-select" data-isp-autosubmit>
                    <option value="">Semua status</option>
                    @foreach (InvoiceController::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <div class="isp-table-search">
                    <label for="invoice-search" class="sr-only">Cari tagihan</label>
                    <x-isp.icon name="search" />
                    <input type="search" id="invoice-search" name="q" value="{{ $search }}" class="form-control" placeholder="No. invoice atau pelanggan">
                </div>
            </form>
        </x-slot:actions>
        <x-slot:head>
            <th scope="col">Invoice</th>
            <th scope="col">Pelanggan</th>
            <th scope="col" class="text-right">Tagihan</th>
            <th scope="col">Jatuh tempo</th>
            <th scope="col">Status</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
        </x-slot:head>
        @foreach ($invoices as $invoice)
            @php
                $customer = $customers[$invoice->customer_id] ?? ['name' => '–', 'code' => '', 'phone' => null];
                $package = $packages[$packageOfService[$invoice->internet_service_id] ?? 0] ?? null;
                $owed = $outstanding[$invoice->id];
                $lastPayment = $lastPayments[$invoice->id] ?? null;
                $overdue = $overdueDays[$invoice->id];
                $partial = $invoice->status === 'unpaid' && bccomp($owed, (string) $invoice->getRawOriginal('total'), 2) < 0;
                $taxPercent = bccomp((string) $invoice->getRawOriginal('subtotal'), '0', 2) > 0
                    ? rtrim(rtrim(bcdiv(bcmul((string) $invoice->getRawOriginal('tax'), '100', 4), (string) $invoice->getRawOriginal('subtotal'), 1), '0'), '.') : '0';
            @endphp
            <tr>
                <td>
                    <span @class(['isp-table__name', 'isp-num', 'text-nowrap', 'text-danger' => $overdue > 0])>{{ $invoice->invoice_number }}</span>
                    <span class="isp-table__sub">{{ $lastPayment ? ($lastPayment->gateway === 'manual' ? 'Kasir' : 'Online · '.$lastPayment->gateway) : ($invoice->period_start->day > 1 ? 'Prorate dari '.$invoice->period_start->format('j') : 'Bulanan') }}</span>
                </td>
                <td>
                    {{ $customer['name'] }}
                    <span class="isp-table__sub">{{ $customer['code'] }}{{ $package ? ' · '.$package : '' }}</span>
                </td>
                <td class="text-right isp-num text-nowrap">
                    <strong>{{ Rupiah::format((string) $invoice->getRawOriginal('total')) }}</strong>
                    <span class="isp-table__sub">{{ Rupiah::format((string) $invoice->getRawOriginal('subtotal')) }} + PPN {{ $taxPercent }}%{{ bccomp((string) $invoice->getRawOriginal('penalty'), '0', 2) > 0 ? ' + denda '.Rupiah::format((string) $invoice->getRawOriginal('penalty')) : '' }}</span>
                    @if ($partial)
                        <span class="isp-table__sub text-danger">Sisa {{ Rupiah::format($owed) }}</span>
                    @endif
                </td>
                <td class="text-nowrap">
                    {{ $invoice->due_date->locale('id')->translatedFormat('j M Y') }}
                    @if ($overdue > 0)
                        <span class="isp-table__sub text-danger">Terlambat {{ $overdue }} hari</span>
                    @elseif ($invoice->status === 'paid' && $invoice->paid_at)
                        <span class="isp-table__sub">Lunas {{ $invoice->paid_at->locale('id')->translatedFormat('j M') }}</span>
                    @endif
                </td>
                <td>
                    @if ($invoice->status === 'paid')
                        <x-isp.badge status="success" :dot="true">Lunas</x-isp.badge>
                    @elseif ($invoice->status === 'cancelled')
                        <x-isp.badge :dot="true">Dibatalkan</x-isp.badge>
                    @elseif ($overdue > 0)
                        <x-isp.badge status="danger" :dot="true">Terlambat</x-isp.badge>
                    @else
                        <x-isp.badge status="info" :dot="true">{{ $partial ? 'Dicicil' : 'Belum bayar' }}</x-isp.badge>
                    @endif
                </td>
                <td class="text-right">
                    <div class="isp-row-actions">
                        @if ($canCashier && $invoice->status === 'unpaid')
                            <button type="button" class="btn btn-sm btn-primary text-nowrap" data-toggle="modal" data-target="#cashier-{{ $invoice->id }}"><x-isp.icon name="point_of_sale" />Bayar di Kasir</button>
                        @endif
                        @if ($lastPayment)
                            <a href="{{ route('billing.payments.receipt', $lastPayment) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary text-nowrap"><x-isp.icon name="print" />Struk</a>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-isp.table>

    @if ($canCashier)
        @foreach ($invoices->where('status', 'unpaid') as $invoice)
            @php
                $customer = $customers[$invoice->customer_id] ?? ['name' => '–', 'code' => '', 'phone' => null];
                $package = $packages[$packageOfService[$invoice->internet_service_id] ?? 0] ?? null;
                $owed = $outstanding[$invoice->id];
                $owedWhole = (int) explode('.', $owed)[0];
                $quick = collect([$owedWhole, (int) (ceil($owedWhole / 50000) * 50000), (int) (ceil($owedWhole / 100000) * 100000)])->unique()->values();
                $overdue = $overdueDays[$invoice->id];
                $isThis = (string) old('invoice_id') === (string) $invoice->id;
                $suffix = '-'.$invoice->id;
            @endphp
            <x-isp.modal :id="'cashier'.$suffix" title="Kasir Pembayaran Tagihan Manual" :subtitle="'Invoice '.$invoice->invoice_number.' · '.$customer['name'].' ('.$customer['code'].')'" icon="point_of_sale" size="lg"
                :data-isp-autoshow="$isThis && $errors->any() ? 'true' : null">
                <div class="isp-cashier__due">
                    <div>
                        <p class="isp-cashier__label">Total belum dibayar</p>
                        <p class="isp-cashier__amount isp-num">{{ Rupiah::format($owed) }}</p>
                        <p class="isp-cashier__meta">{{ $package ? 'Paket '.$package.' · ' : '' }}Periode {{ $periodLabel($period) }}</p>
                    </div>
                    <div class="text-sm-right">
                        @if ($overdue > 0)
                            <x-isp.badge status="danger"><x-isp.icon name="schedule" />Terlambat {{ $overdue }} hari</x-isp.badge>
                        @endif
                        <p class="isp-cashier__meta mb-0 mt-1">Jatuh tempo: {{ $invoice->due_date->locale('id')->translatedFormat('j M Y') }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('billing.invoices.payments.store', $invoice) }}" id="cashier-form{{ $suffix }}" novalidate data-isp-cashier data-owed="{{ $owedWhole }}">
                    @csrf
                    <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
                    <x-isp.form.input :id="'cashier-amount'.$suffix" name="amount" label="Nominal pembayaran diterima (Rp)" :value="$isThis ? null : (string) $owedWhole" inputmode="numeric" required autocomplete="off"
                        data-isp-cashier-amount help="Lebih dari tagihan: selisihnya kembalian. Kurang: dicatat sebagai cicilan." />
                    <div class="isp-cashier__quick" role="group" aria-label="Pilihan cepat nominal">
                        <span>Pilihan cepat:</span>
                        @foreach ($quick as $amount)
                            <button type="button" class="btn btn-sm btn-outline-secondary isp-num" data-isp-cashier-quick="{{ $amount }}">{{ $loop->first ? 'Uang pas ('.number_format($amount, 0, ',', '.').')' : 'Rp'.number_format($amount, 0, ',', '.') }}</button>
                        @endforeach
                    </div>
                    <p class="isp-cashier__change" aria-live="polite" data-isp-cashier-change></p>
                    <div class="form-row">
                        <div class="col-md-6">
                            <x-isp.form.select :id="'cashier-account'.$suffix" name="cash_account_id" label="Metode pembayaran" required :value="$isThis ? null : $cashAccounts->first()?->id"
                                :options="$cashAccounts->mapWithKeys(fn ($account) => [$account->id => $account->name.($account->bank_name ? ' · '.$account->bank_name : '')])->all()"
                                :placeholder="$cashAccounts->isEmpty() ? 'Belum ada akun kas aktif' : null" />
                        </div>
                        <div class="col-md-6">
                            <x-isp.form.input :id="'cashier-reference'.$suffix" name="reference_number" label="Nomor referensi kasir / no. struk" required maxlength="100" autocomplete="off"
                                :value="$isThis ? null : 'KAS-'.$today->format('Ymd').'-'.$invoice->id" />
                        </div>
                    </div>
                    <x-isp.form.textarea :id="'cashier-notes'.$suffix" name="notes" label="Catatan kasir / operator" rows="2" maxlength="1000" placeholder="Mis. diterima langsung di meja kasir oleh ..." />
                    @if ($customer['phone'])
                        <x-isp.form.checkbox :id="'cashier-receipt'.$suffix" name="send_receipt" :checked="! $isThis"
                            :label="'Kirim kwitansi lunas via WhatsApp ke nomor terdaftar '.$customer['phone']" help="Teks kwitansi dengan tautan struk PDF, dikirim lewat antrean." />
                    @else
                        <p class="isp-cashier__meta">Pelanggan belum punya nomor WhatsApp; kwitansi hanya dicetak.</p>
                    @endif
                </form>
                <x-slot:footer>
                    <span class="isp-cashier__operator mr-auto">Operator bertugas: <strong>{{ $operator }}</strong></span>
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" form="cashier-form{{ $suffix }}" class="btn btn-primary" @disabled($cashAccounts->isEmpty())><x-isp.icon name="print" />Proses &amp; Cetak Struk</button>
                </x-slot:footer>
            </x-isp.modal>
        @endforeach
    @endif
    @can('billing.reminder.send')
        <x-isp.modal id="reminder-modal" title="Kirim pengingat massal" :subtitle="'Periode '.$periodLabel($period)" icon="campaign">
            <p>Pengingat WhatsApp dikirim ke <strong class="isp-num">{{ $unpaidCount }}</strong> tagihan belum lunas di periode ini, bertahap sesuai jeda siaran.</p>
            <p class="text-muted small mb-0">Tagihan yang sudah diingatkan hari ini dilewati, dan pelanggan tanpa nomor WhatsApp dicatat sebagai dilewati.</p>
            <x-slot:footer>
                <form method="POST" action="{{ route('billing.reminders.store') }}">
                    @csrf
                    <input type="hidden" name="period" value="{{ $period->format('Y-m') }}">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Kirim pengingat</button>
                </form>
            </x-slot:footer>
        </x-isp.modal>
    @endcan
</x-layouts.admin>
