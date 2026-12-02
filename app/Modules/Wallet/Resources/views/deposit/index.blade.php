{{--
    Billing → Manajemen Deposit (S3.7), after docs/ui/admin-wallet.png.
    Not built (docs/ui/design-tokens.md): Atur Limit Kredit (C1), Cluster/PJ
    (C6), ledger hash footer (C7), trend figures without comparison data.
--}}
@php
    $rupiah = function (string $amount): string {
        [$whole, $cents] = explode('.', bcadd($amount, '0', 2));

        return 'Rp'.number_format((int) $whole, 0, ',', '.').($cents === '00' ? '' : ','.$cents);
    };
    $canTopUp = $selected !== null && auth()->user()->can('topup', $selected);
    $canGenerate = $selected !== null && auth()->user()->can('generateVouchers', $selected);
    $owner = $selected === null ? null : ($owners[$selected->user_id] ?? null);
    $ledgerUrl = fn (?string $ledgerType) => route('billing.wallet.index', array_filter(['wallet' => $selected?->id, 'q' => $search ?: null, 'filter' => $filter === 'low' ? 'low' : null, 'type' => $ledgerType]));
@endphp
<x-layouts.admin title="Manajemen Deposit">
    <x-isp.page-header title="Manajemen Deposit" :description="$isReseller
        ? 'Saldo wallet Anda, mutasi ledger, dan pembuatan voucher hotspot.'
        : 'Saldo agen reseller, mutasi ledger, top-up, dan pembuatan voucher hotspot.'" />
    <x-isp.billing-tabs active="wallet" />
    <x-isp.flash />

    <div class="row">
        <div class="col-md-4 mb-4">
            <x-isp.stat-card :label="$isReseller ? 'Saldo Wallet Anda' : 'Total Saldo Mengendap Reseller'" icon="account_balance_wallet"
                :value="$rupiah($stats['balance'])" :hint="$isReseller ? null : $stats['agents'].' agen terdaftar'" />
        </div>
        <div class="col-md-4 mb-4">
            <x-isp.stat-card label="Voucher Dibuat Hari Ini" icon="confirmation_number" tone="info"
                :value="number_format($stats['vouchersToday'], 0, ',', '.').' voucher'" :hint="'Nominal '.$rupiah($stats['voucherSalesToday'])" />
        </div>
        @unless ($isReseller)
            <div class="col-md-4 mb-4">
                <x-isp.stat-card label="Butuh Top-Up Segera" icon="warning" :alert="$stats['low'] > 0" :tone="$stats['low'] > 0 ? 'danger' : 'success'"
                    :value="$stats['low'].' agen'" :hint="'Saldo di bawah '.$rupiah($threshold)" />
            </div>
        @endunless
    </div>

    @if ($wallets->isEmpty())
        <section class="isp-panel">
            <x-isp.empty-state title="Belum ada wallet reseller" icon="account_balance_wallet">
                {{ $isReseller ? 'Akun Anda belum punya wallet. Hubungi admin ISP.' : 'Wallet dibuat saat akun reseller didaftarkan.' }}
            </x-isp.empty-state>
        </section>
    @else
        <div class="isp-deposit">
            @unless ($isReseller)
                <section class="isp-panel isp-deposit__agents" aria-labelledby="agent-list-heading">
                    <div class="isp-panel__head">
                        <div>
                            <h2 class="isp-panel__title" id="agent-list-heading">Daftar Mitra Agen</h2>
                            <p class="isp-panel__description">{{ $wallets->count() }} agen</p>
                        </div>
                    </div>
                    <div class="isp-toolbar">
                        <form method="GET" action="{{ route('billing.wallet.index') }}" class="isp-table-search w-100" role="search">
                            <label for="agent-search" class="sr-only">Cari agen</label>
                            <x-isp.icon name="search" />
                            <input type="search" id="agent-search" name="q" value="{{ $search }}" class="form-control w-100" placeholder="Cari nama atau kode agen">
                            @if ($filter === 'low')
                                <input type="hidden" name="filter" value="low">
                            @endif
                        </form>
                        <nav aria-label="Saring agen">
                            <ul class="isp-subnav isp-subnav--compact">
                                <li><a href="{{ route('billing.wallet.index', array_filter(['q' => $search ?: null])) }}" @class(['isp-subnav__link', 'is-active' => $filter === 'all']) @if ($filter === 'all') aria-current="page" @endif>Semua ({{ $wallets->count() }})</a></li>
                                <li><a href="{{ route('billing.wallet.index', array_filter(['q' => $search ?: null, 'filter' => 'low'])) }}" @class(['isp-subnav__link', 'is-active' => $filter === 'low']) @if ($filter === 'low') aria-current="page" @endif>Saldo Rendah ({{ $stats['low'] }})</a></li>
                            </ul>
                        </nav>
                    </div>
                    @if ($listed->isEmpty())
                        <x-isp.empty-state title="Tidak ada agen" icon="search_off">Tidak ada agen yang cocok dengan pencarian atau saringan ini.</x-isp.empty-state>
                    @else
                        <ul class="isp-agent-list">
                            @foreach ($listed as $wallet)
                                @php($low = $isLow($wallet))
                                <li>
                                    <a href="{{ route('billing.wallet.index', array_filter(['wallet' => $wallet->id, 'q' => $search ?: null, 'filter' => $filter === 'low' ? 'low' : null])) }}"
                                        @class(['isp-agent', 'is-selected' => $selected?->is($wallet), 'is-low' => $low])
                                        @if ($selected?->is($wallet)) aria-current="true" @endif>
                                        <span class="isp-agent__head">
                                            <span class="isp-num isp-agent__code">{{ $wallet->code }}</span>
                                            @if ($low)
                                                <x-isp.badge status="danger" :dot="true">Saldo Rendah</x-isp.badge>
                                            @endif
                                        </span>
                                        <span class="isp-agent__name">{{ $owners[$wallet->user_id]['name'] ?? $wallet->code }}</span>
                                        <span class="isp-agent__balance">
                                            <span>Saldo dompet</span>
                                            <strong class="isp-num">{{ $rupiah((string) $wallet->getRawOriginal('balance')) }}</strong>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endunless

            @if ($selected !== null)
                <div class="isp-deposit__ledger">
                    <x-isp.table title="Buku Mutasi Wallet" :paginator="$ledger"
                        :description="$selected->code.' · '.($owner['name'] ?? '').' · saldo '.$rupiah((string) $selected->getRawOriginal('balance'))"
                        empty-title="Belum ada mutasi" :empty-text="$type === null ? 'Mutasi tampil setelah top-up atau pembuatan voucher pertama.' : 'Tidak ada mutasi dengan jenis ini.'">
                        @if ($canTopUp || $canGenerate)
                            <x-slot:actions>
                                @if ($canTopUp)
                                    <button type="button" class="btn btn-outline-secondary" data-toggle="modal" data-target="#topup-modal"><x-isp.icon name="add" />Top-Up Saldo</button>
                                @endif
                                @if ($canGenerate)
                                    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#batch-modal"><x-isp.icon name="confirmation_number" />Buat Voucher</button>
                                @endif
                            </x-slot:actions>
                        @endif
                        <x-slot:toolbar>
                            <nav aria-label="Saring mutasi">
                                <ul class="isp-subnav isp-subnav--compact">
                                    @foreach ([null => 'Semua Mutasi', 'credit' => 'Kredit (Top-Up)', 'debit' => 'Debit (Voucher)'] as $value => $label)
                                        @php($active = $type === ($value === '' ? null : $value))
                                        <li><a href="{{ $ledgerUrl($value === '' ? null : $value) }}" @class(['isp-subnav__link', 'is-active' => $active]) @if ($active) aria-current="page" @endif>{{ $label }}</a></li>
                                    @endforeach
                                </ul>
                            </nav>
                        </x-slot:toolbar>
                        <x-slot:head>
                            <th scope="col">Waktu &amp; ID</th>
                            <th scope="col">Tipe &amp; keterangan</th>
                            <th scope="col" class="text-right">Nominal</th>
                            <th scope="col" class="text-right">Saldo</th>
                        </x-slot:head>

                        @foreach ($ledger as $row)
                            @php($credit = $row->type === 'credit')
                            <tr>
                                <td class="isp-num text-nowrap">
                                    {{ $row->created_at->translatedFormat('j M Y H:i') }}
                                    <span class="isp-table__sub">{{ $row->code }}</span>
                                </td>
                                <td>
                                    <div class="isp-cell-identity">
                                        <span @class(['isp-tile', 'isp-tile--sm', 'isp-tile--success' => $credit, 'isp-tile--danger' => ! $credit])>
                                            <x-isp.icon :name="$credit ? 'arrow_downward' : 'arrow_upward'" />
                                        </span>
                                        <div>
                                            <span class="isp-table__name">{{ $credit ? 'Top-up' : 'Debit' }}</span>
                                            <span class="isp-table__sub">{{ $row->description ?? '–' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td @class(['text-right', 'isp-num', 'text-nowrap', 'text-success' => $credit, 'text-danger' => ! $credit])>
                                    {{ $credit ? '+' : '−' }}{{ $rupiah((string) $row->getRawOriginal('amount')) }}
                                </td>
                                <td class="text-right isp-num text-nowrap">{{ $rupiah((string) $row->getRawOriginal('balance_after')) }}</td>
                            </tr>
                        @endforeach
                    </x-isp.table>

                    <x-isp.table title="Batch Voucher Terbaru" class="mt-4" :empty="$batches->isEmpty()"
                        empty-title="Belum ada batch voucher" empty-text="Voucher yang dibuat dari wallet ini tampil di sini.">
                        <x-slot:head>
                            <th scope="col">Dibuat</th>
                            <th scope="col">Profil</th>
                            <th scope="col" class="text-right">Jumlah</th>
                            <th scope="col" class="text-right">Total</th>
                            <th scope="col"><span class="sr-only">Aksi</span></th>
                        </x-slot:head>
                        @foreach ($batches as $batch)
                            <tr>
                                <td class="isp-num text-nowrap">{{ $batch->created_at->translatedFormat('j M Y H:i') }}</td>
                                <td>{{ $profiles->firstWhere('id', $batch->hotspot_profile_id)?->name ?? '–' }}</td>
                                <td class="text-right isp-num">{{ $batch->qty }}</td>
                                <td class="text-right isp-num">{{ $rupiah((string) $batch->getRawOriginal('total_price')) }}</td>
                                <td class="text-right">
                                    <div class="isp-row-actions">
                                        <x-isp.icon-link :href="route('billing.voucher-batches.show', $batch)" icon="confirmation_number" :label="'Lihat voucher batch '.$batch->id" />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </x-isp.table>
                </div>
            @endif
        </div>
    @endif

    @if ($canTopUp)
        <x-isp.modal id="topup-modal" title="Top-Up Saldo Agen" :subtitle="$selected->code.' · '.($owner['name'] ?? '')" icon="account_balance_wallet"
            :data-isp-autoshow="old('form') === 'topup' && $errors->any() ? 'true' : null">
            <form method="POST" action="{{ route('billing.wallets.topups.store', $selected) }}" id="topup-form" novalidate>
                @csrf
                <input type="hidden" name="form" value="topup">
                <input type="hidden" name="token" value="{{ old('form') === 'topup' ? old('token') : (string) \Illuminate\Support\Str::uuid() }}">
                <x-isp.form.input name="amount" label="Nominal (Rp)" inputmode="decimal" required autocomplete="off" placeholder="500000"
                    help="Angka tanpa titik ribuan. Saldo sekarang {{ $rupiah((string) $selected->getRawOriginal('balance')) }}." />
                <x-isp.form.select name="method" label="Cara setoran" :options="\App\Modules\Wallet\Http\Requests\TopUpRequest::METHODS" value="tunai" required />
                <x-isp.form.input name="note" label="Catatan" maxlength="255" placeholder="Mis. nomor kwitansi atau rekening pengirim" />
            </form>
            <x-slot:footer>
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" form="topup-form" class="btn btn-primary">Catat Top-Up</button>
            </x-slot:footer>
        </x-isp.modal>
    @endif

    @if ($canGenerate)
        <x-isp.modal id="batch-modal" title="Buat Voucher Hotspot" :subtitle="$selected->code.' · saldo '.$rupiah((string) $selected->getRawOriginal('balance'))" icon="confirmation_number"
            :data-isp-autoshow="old('form') === 'batch' && $errors->any() ? 'true' : null">
            @if ($profiles->isEmpty())
                <p class="mb-0">Belum ada profil voucher hotspot di ISP ini.</p>
            @else
                <form method="POST" action="{{ route('billing.voucher-batches.store', $selected) }}" id="batch-form" novalidate data-isp-batch-total>
                    @csrf
                    <input type="hidden" name="form" value="batch">
                    <input type="hidden" name="request_id" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <x-isp.form.select name="hotspot_profile_id" label="Profil voucher" required>
                        @foreach ($profiles as $profile)
                            <option value="{{ $profile->id }}" data-price="{{ $profile->getRawOriginal('reseller_price') }}" @selected((string) old('hotspot_profile_id') === (string) $profile->id)>
                                {{ $profile->name }} · {{ $rupiah((string) $profile->getRawOriginal('reseller_price')) }}/voucher
                            </option>
                        @endforeach
                    </x-isp.form.select>
                    <x-isp.form.input name="qty" type="number" label="Jumlah voucher" value="10" min="1" max="{{ \App\Modules\Wallet\Services\VoucherBatchService::MAX_QTY }}" required
                        help="1 sampai {{ \App\Modules\Wallet\Services\VoucherBatchService::MAX_QTY }}. Saldo dipotong saat voucher selesai dibuat." />
                    <p class="isp-batch-total" aria-live="polite">Total: <strong class="isp-num" data-isp-batch-total-value>–</strong></p>
                </form>
            @endif
            <x-slot:footer>
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
                @unless ($profiles->isEmpty())
                    <button type="submit" form="batch-form" class="btn btn-primary">Buat Voucher</button>
                @endunless
            </x-slot:footer>
        </x-isp.modal>
    @endif
</x-layouts.admin>
