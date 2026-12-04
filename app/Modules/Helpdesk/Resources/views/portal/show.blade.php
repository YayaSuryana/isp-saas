@php
    use App\Modules\Helpdesk\Services\FieldStatus;
    $tz = config('app.timezone');
    $fieldStatus = $ticket->field_status ? FieldStatus::tryFrom($ticket->field_status) : null;
@endphp
<x-layouts.portal title="Tiket {{ $ticket->code }}" heading="Tiket {{ $ticket->code }}" :subheading="$category" :back="route('portal.tickets.index')" back-label="Kembali ke daftar tiket" nav="help">
    <section class="isp-card" aria-labelledby="judul-tiket">
        <div class="isp-head-row">
            <span class="isp-ticket__code">Dibuat {{ $ticket->created_at->setTimezone($tz)->locale('id')->translatedFormat('j M Y, H.i') }}</span>
            @include('helpdesk::portal._status', ['ticket' => $ticket])
        </div>
        <h2 class="isp-card__title" id="judul-tiket">{{ $ticket->subject }}</h2>
        @if ($ticket->description)
            <p class="isp-prewrap mb-0">{{ $ticket->description }}</p>
        @endif
        @if ($fieldStatus && $ticket->status !== 'resolved')
            <p class="isp-portal-field"><x-isp.icon name="construction" />Teknisi: {{ $fieldStatus->label() }}. {{ $fieldStatus->hint() }}</p>
        @endif
    </section>

    <section class="isp-card" id="percakapan" aria-labelledby="judul-percakapan">
        <h2 class="isp-card__title" id="judul-percakapan">Percakapan</h2>
        @if ($replies->isEmpty())
            <p class="isp-help mt-0">Belum ada balasan. Tim kami akan membalas di sini.</p>
        @else
            <ol class="isp-thread">
                @foreach ($replies as $reply)
                    <li @class(['isp-msg', 'isp-msg--mine' => $reply->customer_id])>
                        <div class="isp-msg__head">
                            <strong>{{ $reply->customer_id ? 'Anda' : ($staff[$reply->user_id] ?? 'Tim ISP') }}</strong>
                            <time datetime="{{ $reply->created_at->toAtomString() }}">{{ $reply->created_at->setTimezone($tz)->locale('id')->translatedFormat('j M, H.i') }}</time>
                        </div>
                        <p class="isp-prewrap">{{ $reply->message }}</p>
                    </li>
                @endforeach
            </ol>
        @endif

        @if ($ticket->status === 'resolved')
            <p class="isp-note">Tiket ini sudah selesai. Bila masalahnya muncul lagi, <a href="{{ route('portal.tickets.create') }}">buat tiket baru</a>.</p>
        @else
            <form class="isp-portal-reply" method="POST" action="{{ route('portal.tickets.reply', $ticket->code) }}" data-isp-busy-form novalidate>
                @csrf
                <label class="isp-label" for="message">Balas</label>
                <textarea class="form-control isp-input @error('message') is-invalid @enderror" id="message" name="message" rows="3" maxlength="2000" required
                    @error('message') aria-describedby="message-error" aria-invalid="true" @enderror>{{ old('message') }}</textarea>
                @error('message')
                    <p class="isp-error" id="message-error">{{ $message }}</p>
                @enderror
                <div class="isp-actions">
                    <button class="isp-btn isp-btn--primary isp-btn--grow" type="submit" data-busy-label="Mengirim…">Kirim balasan</button>
                </div>
            </form>
        @endif
    </section>
</x-layouts.portal>
