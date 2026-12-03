{{-- Nearest ODP with a free port ($results, $radius). $selectable: radio choices for the customer form
     (name odp_id); $selected: the ODP to check, 0 for "not connected", null for the nearest;
     $current: the customer's ODP now, listed first and marked. --}}
@php
    $selectable ??= false;
    $selected ??= null;
    $current ??= null;
    $distance = fn (float $metres): string => $metres < 1000
        ? number_format(round($metres), 0, ',', '.').' m'
        : number_format($metres / 1000, 2, ',', '.').' km';
@endphp
@if ($results === [])
    <p class="isp-nearest__empty">Tidak ada ODP dengan port kosong dalam radius {{ number_format($radius, 0, ',', '.') }} m dari titik ini.</p>
    @if ($selectable)
        <input type="hidden" name="odp_id" value="">
    @endif
@else
    <ol class="isp-nearest" aria-label="ODP terdekat dengan port kosong">
        @foreach ($results as $result)
            <li class="isp-nearest__item" data-odp-id="{{ $result->id }}">
                @if ($selectable)
                    <input type="radio" class="isp-nearest__radio" name="odp_id" value="{{ $result->id }}" id="odp-{{ $result->id }}" @checked($selected === $result->id || ($selected === null && $loop->first))>
                    <label for="odp-{{ $result->id }}" class="isp-nearest__body">
                @else
                    <div class="isp-nearest__body">
                @endif
                    <span class="isp-nearest__rank isp-num" aria-hidden="true">{{ $loop->iteration }}</span>
                    <span class="isp-nearest__main">
                        <span class="isp-nearest__code isp-num">{{ $result->code }}@if ($current === $result->id) <x-isp.badge status="info">Saat ini</x-isp.badge>@endif</span>
                        <span class="isp-nearest__name">{{ $result->name }} · {{ $result->odcCode }}</span>
                        <span class="isp-nearest__ports isp-num">{{ $result->freePorts }} dari {{ $result->totalPorts }} port kosong</span>
                    </span>
                    <strong class="isp-nearest__distance isp-num">{{ $distance($result->distance) }}</strong>
                @if ($selectable)
                    </label>
                @else
                    </div>
                @endif
            </li>
        @endforeach
        @if ($selectable)
            <li class="isp-nearest__item">
                <input type="radio" class="isp-nearest__radio" name="odp_id" value="" id="odp-none" @checked($selected === 0)>
                <label for="odp-none" class="isp-nearest__body">
                    <span class="isp-nearest__main"><span class="isp-nearest__name">Belum disambungkan ke ODP</span></span>
                </label>
            </li>
        @endif
    </ol>
    <p class="isp-nearest__note">Jarak garis lurus dari titik, belum mengikuti jalur kabel. Radius {{ number_format($radius, 0, ',', '.') }} m; ODP penuh tidak ditampilkan.</p>
@endif
