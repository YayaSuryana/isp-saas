{{--
    Table in a panel. Slots: head (th cells), default (tbody rows),
    actions (buttons next to the title), toolbar (search and filters).

    paginator: a LengthAwarePaginator; its count drives the empty state and
    the footer. Without a paginator, pass :empty to show the empty state.
--}}
@props([
    'title' => null,
    'description' => null,
    'paginator' => null,
    'empty' => null,
    'emptyTitle' => 'Belum ada data',
    'emptyText' => null,
    'ledger' => false,
])
@php($isEmpty = $empty ?? ($paginator !== null && $paginator->isEmpty()))
<section {{ $attributes->class(['isp-panel']) }}>
    @if ($title || isset($actions))
        <div class="isp-panel__head">
            <div>
                @if ($title)
                    <h2 class="isp-panel__title">{{ $title }}</h2>
                @endif
                @if ($description)
                    <p class="isp-panel__description">{{ $description }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="isp-page-header__actions">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    @isset($toolbar)
        <div class="isp-toolbar">{{ $toolbar }}</div>
    @endisset

    <div class="table-responsive">
        <table @class(['table', 'isp-table', 'isp-table--ledger' => $ledger])>
            <thead>
                <tr>{{ $head }}</tr>
            </thead>
            @unless ($isEmpty)
                <tbody>{{ $slot }}</tbody>
            @endunless
        </table>
    </div>

    @if ($isEmpty)
        <x-isp.empty-state :title="$emptyTitle">{{ $emptyText }}</x-isp.empty-state>
    @elseif ($paginator)
        <div class="isp-table__footer">
            <span>Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}</span>
            {{ $paginator->onEachSide(1)->links('pagination::bootstrap-4') }}
        </div>
    @endif
</section>
