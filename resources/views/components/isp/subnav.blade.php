{{-- Tabs between pages of one menu, e.g. Billing: Tagihan & Kasir | Wallet & Voucher.
     items: list of ['label' => ..., 'icon' => ..., 'href' => ..., 'active' => bool]. aria-current="true" (the sidebar owns "page"). --}}
@props(['items', 'label'])
@if (count($items) > 1)
    <nav aria-label="{{ $label }}">
        <ul class="isp-subnav">
            @foreach ($items as $item)
                <li>
                    <a href="{{ $item['href'] }}" @class(['isp-subnav__link', 'is-active' => $item['active']]) @if ($item['active']) aria-current="true" @endif>
                        <x-isp.icon :name="$item['icon']" />{{ $item['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif
