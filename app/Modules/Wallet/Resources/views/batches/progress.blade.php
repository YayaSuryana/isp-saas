{{-- Progress of a queued voucher batch (S3.7). The page polls the status route every second. --}}
@php
    $status = $progress?->status->value ?? 'queued';
    $labels = ['queued' => 'Menunggu antrean', 'processing' => 'Sedang dibuat', 'done' => 'Selesai', 'failed' => 'Gagal'];
@endphp
<x-layouts.admin title="Membuat Voucher">
    <x-isp.page-header title="Membuat Voucher" description="Voucher dibuat di antrean. Saldo dipotong saat semua voucher selesai; bila gagal, tidak ada voucher dan saldo tetap.">
        <x-slot:actions>
            <a href="{{ route('billing.wallet.index', array_filter(['wallet' => $walletId])) }}" class="btn btn-outline-secondary"><x-isp.icon name="arrow_back" />Kembali ke deposit</a>
        </x-slot:actions>
    </x-isp.page-header>

    <section class="isp-panel isp-progress-panel" data-isp-progress data-url="{{ route('billing.voucher-batches.progress.status', $requestId) }}">
        <div class="isp-panel__head">
            <div>
                <h2 class="isp-panel__title">Status: <span data-isp-progress-label>{{ $labels[$status] }}</span></h2>
                <p class="isp-panel__description isp-num">ID permintaan {{ $requestId }}</p>
            </div>
        </div>
        <div class="isp-form__section d-block">
            <div class="isp-progress" role="progressbar" aria-label="Progres pembuatan voucher" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress?->percent() ?? 0 }}">
                <div class="isp-progress__bar" style="width: {{ $progress?->percent() ?? 0 }}%" data-isp-progress-bar></div>
            </div>
            <p class="isp-num mt-3 mb-0" data-isp-progress-count aria-live="polite">{{ $progress?->generated ?? 0 }} dari {{ $progress?->total ?? 0 }} voucher</p>
            <p class="text-muted mt-2 mb-0" data-isp-progress-hint @if ($status !== 'queued') hidden @endif>
                Bila status tidak berubah, worker antrean belum berjalan: <code>docker compose --profile queue up -d</code>.
            </p>
            <div class="alert alert-danger mt-3 mb-0" role="alert" data-isp-progress-error @if ($status !== 'failed') hidden @endif>{{ $progress?->error }}</div>
            <a href="{{ $progress?->batchId ? route('billing.voucher-batches.show', $progress->batchId) : '#' }}" class="btn btn-primary mt-3" data-isp-progress-done @if ($status !== 'done') hidden @endif>
                <x-isp.icon name="confirmation_number" />Lihat voucher
            </a>
        </div>
    </section>
</x-layouts.admin>
