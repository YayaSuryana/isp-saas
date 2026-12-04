@php
    use App\Modules\Helpdesk\Http\Controllers\Field\FieldPresenter;
    use App\Modules\Helpdesk\Services\FieldStatus;
    use App\Modules\Helpdesk\Services\TicketPriority;

    $priority = TicketPriority::from($ticket->priority);
    $sla = FieldPresenter::sla($ticket, $timezone);
    $selected = old('field_status', $current?->value);
    $tones = [FieldStatus::EnRoute->value => null, FieldStatus::OnSite->value => 'info', FieldStatus::Working->value => 'info', FieldStatus::Done->value => 'success'];
@endphp
<x-layouts.teknisi :title="'Tindakan '.$ticket->code" heading="Tindakan lapangan"
    :subheading="collect([$customer['name'] ?? null, $customer['code'] ?? null])->filter()->implode(' · ')"
    :back="route('teknisi.tickets.show', $ticket->code)" :back-label="'Kembali ke detail tiket '.$ticket->code" :nav="false" :form="true">

    <div class="isp-alert isp-alert--danger" role="alert" tabindex="-1" data-isp-report-error hidden>
        <x-isp.icon name="warning" />
        <span data-isp-alert-text></span>
    </div>

    <section @class(['isp-card', 'isp-ticket-ref'])>
        <div class="isp-ticket-ref__top">
            <span class="isp-ticket-ref__code">{{ $ticket->code }} <span @class(['isp-badge', 'isp-badge--'.$priority->tone() => $priority->tone()])>{{ $priority->label() }}</span></span>
            @if ($sla)
                <span @class(['isp-sla', 'isp-sla--urgent' => $sla['tone'] === 'urgent', 'isp-sla--late' => $sla['tone'] === 'late'])><x-isp.icon :name="$sla['icon']" />{{ $sla['label'] }}</span>
            @endif
        </div>
        <h2 class="isp-card__title">{{ $ticket->subject }}</h2>
        @if ($odp)
            <p class="isp-card__meta"><x-isp.icon name="hub" /> <span class="isp-num">{{ $odp['code'] }}</span>@if ($odp['name']) · {{ $odp['name'] }}@endif</p>
        @endif
    </section>

    <form class="isp-card" id="form-tindakan" method="POST" action="{{ route('teknisi.reports.store', $ticket->code) }}" enctype="multipart/form-data" novalidate
        data-isp-report data-max-photos="{{ $maxPhotos }}">
        @csrf
        <input type="hidden" name="submission_key" value="{{ old('submission_key', $submissionKey) }}">

        <fieldset class="isp-field-group border-0 p-0 m-0" @error('field_status') aria-describedby="field-status-error" @enderror>
            <legend class="isp-label">Status lapangan <span class="isp-required" aria-hidden="true">*</span></legend>
            <div class="isp-status-options">
                @foreach ($statuses as $status)
                    <div class="isp-status-option">
                        <input type="radio" name="field_status" id="status-{{ $status->value }}" value="{{ $status->value }}" @checked($selected === $status->value) required>
                        <label for="status-{{ $status->value }}">
                            <span class="isp-status-option__check" aria-hidden="true"></span>
                            <span>{{ $status->label() }}<span class="d-block isp-help mt-0 font-weight-normal">{{ $status->hint() }}</span></span>
                            <span @class(['isp-badge', 'isp-badge--'.$tones[$status->value] => $tones[$status->value]])>{{ $status->ticketStatus()->label() }}</span>
                        </label>
                    </div>
                @endforeach
            </div>
            <p class="isp-help">Badge menunjukkan status tiket di layar NOC dan Helpdesk setelah disimpan.</p>
            @error('field_status')
                <p class="isp-error" id="field-status-error">{{ $message }}</p>
            @enderror
        </fieldset>

        <div class="isp-field-group">
            <label class="isp-label" for="note">Laporan penanganan <span class="isp-required" aria-hidden="true">*</span></label>
            <textarea @class(['form-control', 'isp-input', 'is-invalid' => $errors->has('note')]) id="note" name="note" rows="5" required minlength="15" maxlength="5000"
                aria-describedby="note-help{{ $errors->has('note') ? ' note-error' : '' }}" @error('note') aria-invalid="true" @enderror>{{ old('note') }}</textarea>
            <div class="isp-count">
                <p class="isp-help" id="note-help">Minimal 15 karakter. Jelaskan penyebab dan tindakan.</p>
                <p class="isp-help isp-num text-nowrap" data-isp-count aria-live="polite"></p>
            </div>
            @error('note')
                <p class="isp-error" id="note-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="isp-field-group">
            <div class="isp-switch">
                <x-isp.icon name="lock" class="mt-1" />
                <div class="isp-switch__text">
                    <label for="is_internal">Catatan internal</label>
                    <p id="internal-help">Jika aktif, laporan hanya terlihat oleh staf (NOC, Helpdesk, Admin).</p>
                </div>
                <input type="hidden" name="is_internal" value="0">
                <input class="isp-switch__control" type="checkbox" role="switch" id="is_internal" name="is_internal" value="1" aria-describedby="internal-help" @checked(old('is_internal'))>
            </div>
        </div>

        <div class="isp-field-group">
            <p class="isp-label" id="photos-label">Foto bukti</p>
            <div class="isp-photos" data-isp-photos>
                <input class="isp-sr-only isp-photo-input" type="file" id="photos" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple aria-describedby="photos-help">
                <label class="isp-photo-add" for="photos">
                    <x-isp.icon name="photo_camera" />
                    Ambil foto
                    <small>Kamera atau galeri</small>
                </label>
            </div>
            <p class="isp-help" id="photos-help">Paling banyak {{ $maxPhotos }} foto. Foto diperkecil di ponsel sebelum dikirim.</p>
            @foreach ($errors->get('photos*') as $messages)
                <p class="isp-error">{{ $messages[0] }}</p>
            @endforeach
        </div>
    </form>

    <x-slot:footer>
        <div class="isp-form-bar">
            <a class="isp-btn isp-btn--outline" href="{{ route('teknisi.tickets.show', $ticket->code) }}">Batal</a>
            <button class="isp-btn isp-btn--primary" type="submit" form="form-tindakan" data-busy-label="Menyimpan…"><x-isp.icon name="task_alt" /><span>Simpan tindakan</span></button>
        </div>
    </x-slot:footer>
</x-layouts.teknisi>
