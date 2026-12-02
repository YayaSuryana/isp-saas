{{--
    Delete action: an icon button that opens a centred confirmation dialog.
    One dialog per button keeps it working without extra JavaScript;
    Bootstrap moves focus into it.
--}}
@props(['action', 'name', 'id', 'label' => 'Hapus', 'title' => 'Hapus data?', 'text' => null])
<button type="button" class="isp-icon-btn isp-icon-btn--danger" data-toggle="modal" data-target="#{{ $id }}" title="{{ $label }}">
    <x-isp.icon name="delete" />
    <span class="sr-only">{{ $label }} {{ $name }}</span>
</button>
<div class="modal fade isp-modal isp-confirm" id="{{ $id }}" tabindex="-1" role="dialog" aria-labelledby="{{ $id }}-title" aria-describedby="{{ $id }}-text" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div><span class="isp-confirm__icon"><x-isp.icon name="delete" /></span></div>
            <h2 class="isp-confirm__title" id="{{ $id }}-title">{{ $title }}</h2>
            <p class="isp-confirm__name">{{ $name }}</p>
            <p class="isp-confirm__text" id="{{ $id }}-text">{{ $text ?? 'Data ini disembunyikan dari daftar dan tidak bisa dipakai lagi. Kodenya tetap tersimpan, jadi tidak bisa dipakai ulang.' }}</p>
            <div class="isp-confirm__actions">
                <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                <form method="POST" action="{{ $action }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Ya, {{ mb_strtolower($label) }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
