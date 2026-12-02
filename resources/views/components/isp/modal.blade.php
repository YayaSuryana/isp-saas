{{-- Bootstrap 4 modal. Slots: default (body), footer. Open with data-toggle="modal" data-target="#id"; data-isp-autoshow opens it on load (e.g. after a validation error). --}}
@props(['id', 'title', 'subtitle' => null, 'icon' => null, 'size' => null])
<div {{ $attributes->class(['modal', 'fade', 'isp-modal']) }} id="{{ $id }}" tabindex="-1" role="dialog" aria-labelledby="{{ $id }}-title" aria-hidden="true">
    <div @class(['modal-dialog', 'modal-dialog-centered', 'modal-'.$size => $size]) role="document">
        <div class="modal-content">
            <div class="modal-header">
                @if ($icon)
                    <span class="isp-tile isp-modal__icon"><x-isp.icon :name="$icon" /></span>
                @endif
                <div class="mr-auto">
                    <h2 class="modal-title" id="{{ $id }}-title">{{ $title }}</h2>
                    @if ($subtitle)
                        <p class="isp-modal__subtitle">{{ $subtitle }}</p>
                    @endif
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                {{ $slot }}
            </div>
            @isset($footer)
                <div class="modal-footer">{{ $footer }}</div>
            @endisset
        </div>
    </div>
</div>
