{{--
    Finance section of the dashboard (admin-dashboard.png). Colours of the
    revenue series follow the entity: packages 1–3 in package id order,
    "Paket lain", then vouchers (palette validated with the dataviz
    validator; three slots sit below 3:1 on white, so the chart always has
    a legend and a table view).
--}}
@use('App\Modules\Billing\Support\Rupiah')
@php
    $summary = $finance['summary'];
    $periodLabel = $finance['period']->locale('id')->translatedFormat('F Y');
    $short = function (string $amount): string {
        $value = (float) $amount;
        return match (true) {
            $value >= 1_000_000_000 => 'Rp'.number_format($value / 1_000_000_000, 2, ',', '.').' M',
            $value >= 1_000_000 => 'Rp'.number_format($value / 1_000_000, 1, ',', '.').' jt',
            $value >= 1_000 => 'Rp'.number_format($value / 1_000, 0, ',', '.').' rb',
            default => 'Rp'.number_format($value, 0, ',', '.'),
        };
    };
    $slot = function (string $key, int $index): int {
        return match ($key) { 'package:other' => 4, 'voucher' => 5, default => $index + 1 };
    };
    $series = collect($summary['series'])->values()->map(fn ($item, $index) => [...$item, 'slot' => $slot($item['key'], $index)]);
    $maxTotal = max(array_map(fn ($month) => (float) $month['total'], $summary['months'])) ?: 0;
    $revenue = (float) $summary['revenue'];
    $collect = $summary['collectibility'];
    $aging = $summary['aging'];
    $unpaid = $summary['unpaid'];
@endphp
<section class="mb-4" aria-labelledby="dashboard-finance-heading">
    <h2 class="sr-only" id="dashboard-finance-heading">Keuangan {{ $periodLabel }}</h2>
    <div class="row">
        <div class="col-sm-6 col-xl-3 mb-4">
            <x-isp.stat-card label="Total Pendapatan Bulan Ini" icon="payments" :value="Rupiah::format($summary['revenue'])" :hint="$periodLabel.' · tagihan dan voucher'" />
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <x-isp.stat-card label="Tagihan" icon="warning" tone="danger" :alert="$unpaid['count'] > 0" :badge="$unpaid['count'] > 0 ? 'Penting' : null"
                :value="Rupiah::format($unpaid['amount'])" :hint="number_format($unpaid['count'], 0, ',', '.').' invoice belum lunas · per hari ini'" />
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <x-isp.stat-card label="Saldo Mengendap Reseller" icon="account_balance_wallet" tone="warning" :value="Rupiah::format($summary['heldBalance'])" hint="Deposit agen, belum menjadi pendapatan" />
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <x-isp.stat-card label="Kolektibilitas Tagihan" icon="fact_check" tone="success" empty-text="Belum ada tagihan periode ini"
                :value="$collect['percent'] === null ? null : number_format($collect['percent'], 1, ',', '.').'%'"
                :hint="$collect['percent'] === null ? null : '/ 100% target · rerata pelunasan '.($collect['averageDaysToPay'] === null ? '–' : number_format($collect['averageDaysToPay'], 1, ',', '.').' hari')" />
        </div>
    </div>

    <div class="row">
        <div class="col-xl-8 mb-4">
            <section class="isp-panel" aria-labelledby="trend-title">
                <div class="isp-panel__head">
                    <div>
                        <h3 class="isp-panel__title" id="trend-title">Tren Pendapatan Bulanan</h3>
                        <p class="isp-panel__description">{{ $summary['months'][0]['fullLabel'] }} – {{ $periodLabel }}, per layanan</p>
                    </div>
                    <ul class="isp-chart-legend" aria-label="Keterangan warna">
                        @foreach ($series as $item)
                            <li><span class="isp-chart-swatch isp-series-{{ $item['slot'] }}" aria-hidden="true"></span>{{ $item['label'] }}</li>
                        @endforeach
                    </ul>
                </div>
                <div class="isp-panel__body">
                    @if ($maxTotal <= 0)
                        <x-isp.empty-state title="Belum ada pendapatan" icon="bar_chart">Grafik terisi setelah ada pembayaran tagihan atau penjualan voucher.</x-isp.empty-state>
                    @else
                        <div class="isp-chart" role="group" aria-label="Pendapatan per bulan">
                            <div class="isp-chart__grid" aria-hidden="true">
                                <span style="bottom: 100%">{{ $short((string) $maxTotal) }}</span>
                                <span style="bottom: 50%">{{ $short((string) ($maxTotal / 2)) }}</span>
                                <span style="bottom: 0">Rp0</span>
                            </div>
                            <ol class="isp-chart__bars">
                                @foreach ($summary['months'] as $month)
                                    @php($isCurrent = $loop->last)
                                    <li class="isp-chart__col @if ($isCurrent) is-current @endif" tabindex="0"
                                        aria-label="{{ $month['fullLabel'] }}: {{ Rupiah::format($month['total']) }}">
                                        <div class="isp-chart__plot">
                                            @if ($isCurrent && (float) $month['total'] > 0)
                                                <span class="isp-chart__peak isp-num" style="bottom: {{ round((float) $month['total'] / $maxTotal * 100, 2) }}%">{{ $short($month['total']) }}</span>
                                            @endif
                                            <div class="isp-chart__stack" style="height: {{ round((float) $month['total'] / $maxTotal * 100, 2) }}%">
                                                @foreach ($series as $item)
                                                    @php($value = (float) $month['values'][$item['key']])
                                                    @if ($value > 0)
                                                        <span class="isp-chart__segment isp-series-{{ $item['slot'] }}" style="flex-grow: {{ $value }}"></span>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                        <span class="isp-chart__label">{{ $month['label'] }}</span>
                                        <div class="isp-chart__tip" role="tooltip">
                                            <strong>{{ $month['fullLabel'] }}</strong>
                                            <dl>
                                                @foreach ($series->reverse() as $item)
                                                    <div><dt><span class="isp-chart-swatch isp-series-{{ $item['slot'] }}" aria-hidden="true"></span>{{ $item['label'] }}</dt><dd class="isp-num">{{ Rupiah::format($month['values'][$item['key']]) }}</dd></div>
                                                @endforeach
                                                <div class="isp-chart__tip-total"><dt>Total</dt><dd class="isp-num">{{ Rupiah::format($month['total']) }}</dd></div>
                                            </dl>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @endif
                    <details class="isp-chart-table">
                        <summary>Lihat sebagai tabel</summary>
                        <div class="table-responsive">
                            <table class="table table-sm isp-num">
                                <thead><tr><th scope="col">Bulan</th>@foreach ($series as $item)<th scope="col" class="text-right">{{ $item['label'] }}</th>@endforeach<th scope="col" class="text-right">Total</th></tr></thead>
                                <tbody>
                                    @foreach ($summary['months'] as $month)
                                        <tr><th scope="row">{{ $month['fullLabel'] }}</th>@foreach ($series as $item)<td class="text-right">{{ Rupiah::format($month['values'][$item['key']]) }}</td>@endforeach<td class="text-right">{{ Rupiah::format($month['total']) }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                </div>
            </section>
        </div>

        <div class="col-xl-4 mb-4">
            <section class="isp-panel mb-4" aria-labelledby="distribution-title">
                <div class="isp-panel__head">
                    <h3 class="isp-panel__title" id="distribution-title">Distribusi Pendapatan Layanan</h3>
                    <span class="isp-panel__description">{{ $finance['period']->locale('id')->translatedFormat('M Y') }}</span>
                </div>
                <div class="isp-panel__body">
                    @if ($revenue <= 0)
                        <p class="text-muted mb-0">Belum ada pendapatan di {{ $periodLabel }}.</p>
                    @else
                        <ul class="isp-share-list">
                            @foreach ($series as $item)
                                @php($value = (float) $summary['revenueByService'][$item['key']])
                                @php($percent = $value / $revenue * 100)
                                <li>
                                    <div class="isp-share-list__row">
                                        <span><span class="isp-chart-swatch isp-series-{{ $item['slot'] }}" aria-hidden="true"></span>{{ $item['label'] }}</span>
                                        <span class="isp-num"><strong>{{ number_format($percent, 0, ',', '.') }}%</strong> <span class="text-muted">({{ $short($summary['revenueByService'][$item['key']]) }})</span></span>
                                    </div>
                                    <div class="isp-share-list__track" aria-hidden="true"><span class="isp-series-{{ $item['slot'] }}" style="width: {{ round($percent, 2) }}%"></span></div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>

            <section class="isp-panel" aria-labelledby="aging-title">
                <div class="isp-panel__head">
                    <div>
                        <h3 class="isp-panel__title" id="aging-title">Status Aging Piutang Pelanggan</h3>
                        <p class="isp-panel__description">Sisa tagihan belum lunas per hari ini, menurut jatuh tempo</p>
                    </div>
                </div>
                <div class="isp-panel__body">
                    <ul class="isp-aging">
                        @foreach ([
                            ['current', 'Lancar', 'Belum jatuh tempo', null],
                            ['grace', 'Masa tenggang', '1–'.$aging['graceDays'].' hari lewat jatuh tempo', null],
                            ['overdue', 'Overdue', 'Lebih dari '.$aging['graceDays'].' hari', $aging['isolated'].' layanan diisolir'],
                        ] as [$bucket, $label, $rule, $extra])
                            <li class="isp-aging__row is-{{ $bucket }}">
                                <span>
                                    <span class="isp-aging__label">{{ $label }}</span>
                                    <span class="isp-aging__meta isp-num">{{ $rule }} · {{ $aging[$bucket]['customers'] }} pelanggan{{ $extra ? ' · '.$extra : '' }}</span>
                                </span>
                                <strong class="isp-num">{{ Rupiah::format($aging[$bucket]['amount']) }}</strong>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        </div>
    </div>

    <x-isp.table class="isp-table-stack" title="Aktivitas Transaksi Masuk Terkini" :description="'Pembayaran kasir dan payment gateway yang berhasil, '.$periodLabel"
        :empty="$finance['recent'] === []" empty-title="Belum ada pembayaran" :empty-text="'Belum ada pembayaran tercatat di '.$periodLabel.'.'">
        @can('billing.cashier')
            <x-slot:actions>
                <a href="{{ route('billing.index') }}" class="btn btn-primary"><x-isp.icon name="point_of_sale" />Buka Kasir</a>
            </x-slot:actions>
        @endcan
        <x-slot:head>
            <th scope="col">Waktu</th>
            <th scope="col">Invoice</th>
            <th scope="col">Pelanggan</th>
            <th scope="col">Paket</th>
            <th scope="col">Metode</th>
            <th scope="col" class="text-right">Nominal</th>
            <th scope="col">Status</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
        </x-slot:head>
        @foreach ($finance['recent'] as $payment)
            @php($customer = $finance['customers'][$payment['customerId']] ?? ['name' => '–', 'code' => ''])
            <tr>
                <td class="isp-num text-nowrap">{{ $payment['paidAt']->setTimezone($finance['timezone'])->locale('id')->translatedFormat('j M H:i') }}</td>
                <td data-label="Invoice"><span class="isp-table__name isp-num text-nowrap">{{ $payment['invoiceNumber'] }}</span></td>
                <td data-label="Pelanggan">{{ $customer['name'] }}<span class="isp-table__sub">{{ $customer['code'] }}</span></td>
                <td data-label="Paket">{{ $finance['packageNames'][$finance['packageOfService'][$payment['serviceId']] ?? 0] ?? '–' }}</td>
                <td data-label="Metode">{{ $payment['method'] }}</td>
                <td class="text-right isp-num text-nowrap" data-label="Nominal"><strong>{{ Rupiah::format($payment['amount']) }}</strong></td>
                <td data-label="Status"><x-isp.badge status="success" :dot="true">Berhasil</x-isp.badge></td>
                <td class="text-right"><a href="{{ route('billing.payments.receipt', $payment['id']) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary text-nowrap"><x-isp.icon name="print" />Struk</a></td>
            </tr>
        @endforeach
    </x-isp.table>
    @if ($finance['pages'] > 1)
        <nav class="isp-pager" aria-label="Halaman transaksi">
            <span class="isp-num">Halaman {{ $finance['page'] }} dari {{ $finance['pages'] }} · {{ number_format($finance['recentTotal'], 0, ',', '.') }} transaksi</span>
            <span>
                @if ($finance['page'] > 1)
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('dashboard', ['period' => $finance['period']->format('Y-m'), 'page' => $finance['page'] - 1]) }}">Sebelumnya</a>
                @endif
                @if ($finance['page'] < $finance['pages'])
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('dashboard', ['period' => $finance['period']->format('Y-m'), 'page' => $finance['page'] + 1]) }}">Selanjutnya</a>
                @endif
            </span>
        </nav>
    @endif
</section>
