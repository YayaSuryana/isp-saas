@php
    use App\Modules\Billing\Support\Rupiah;
@endphp
@if ($payments === [])
    <div class="isp-empty">
        <x-isp.icon name="history" />
        <h2>Belum ada pembayaran</h2>
        <p>Pembayaran yang sudah diterima tercatat di sini beserta struknya.</p>
    </div>
@else
    <ul class="isp-card isp-portal-rows">
        @foreach ($payments as $payment)
            <li>
                <div>
                    <span>
                        <strong class="isp-num">{{ Rupiah::format($payment->amount) }}</strong>
                        <small>{{ $payment->paidAt->translatedFormat('j M Y, H:i') }} · {{ $payment->method }} · <span class="isp-num">{{ $payment->invoiceNumber }}</span></small>
                    </span>
                    <a class="isp-btn isp-btn--outline isp-btn--small" href="{{ route('portal.payments.receipt', $payment->id) }}"><x-isp.icon name="download" />Struk</a>
                </div>
            </li>
        @endforeach
    </ul>
@endif
