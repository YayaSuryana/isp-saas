@use('App\Modules\Customer\Services\CustomerStatus')
<x-layouts.admin title="Pelanggan">
    <x-isp.page-header title="Pelanggan" description="Pelanggan ISP beserta layanan PPPoE-nya. Status pelanggan mengikuti layanannya.">
        @can('customer.create')
            <x-slot:actions>
                <a href="{{ route('customers.create') }}" class="btn btn-primary"><x-isp.icon name="add" />Tambah pelanggan</a>
            </x-slot:actions>
        @endcan
    </x-isp.page-header>
    <x-isp.flash />

    <div class="row">
        @foreach (CustomerStatus::cases() as $case)
            <div class="col-sm-6 col-xl-3 mb-4">
                <a href="{{ route('customers.index', array_filter(['status' => $status === $case ? null : $case->value, 'branch' => $branchId, 'q' => $search ?: null])) }}"
                    @class(['isp-stat-link', 'is-active' => $status === $case]) @if ($status === $case) aria-current="true" @endif>
                    <x-isp.stat-card :label="$case->label()" :icon="['pending' => 'construction', 'active' => 'how_to_reg', 'isolated' => 'warning', 'terminated' => 'person_off'][$case->value]"
                        :tone="$case->tone() ?? 'danger'" :value="number_format($counts[$case->value], 0, ',', '.')" />
                </a>
            </div>
        @endforeach
    </div>

    <x-isp.table title="Daftar pelanggan" :description="$customers->total().' pelanggan'.($status ? ' · '.$status->label() : '')" :paginator="$customers"
        empty-title="Tidak ada pelanggan" :empty-text="$search !== '' || $status || $branchId ? 'Tidak ada pelanggan yang cocok dengan pencarian atau saringan ini.' : 'Tambahkan pelanggan pertama.'">
        <x-slot:actions>
            <form method="GET" action="{{ route('customers.index') }}" class="isp-table-filter" role="search">
                @if ($status)
                    <input type="hidden" name="status" value="{{ $status->value }}">
                @endif
                @if (count($branches) > 1)
                    <label for="customer-branch" class="sr-only">Cabang</label>
                    <select id="customer-branch" name="branch" class="custom-select" data-isp-autosubmit>
                        <option value="">Semua cabang</option>
                        @foreach ($branches as $id => $name)
                            <option value="{{ $id }}" @selected($branchId === $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                @endif
                <div class="isp-table-search">
                    <label for="customer-search" class="sr-only">Cari pelanggan</label>
                    <x-isp.icon name="search" />
                    <input type="search" id="customer-search" name="q" value="{{ $search }}" class="form-control" placeholder="Nama, kode, atau telepon">
                </div>
            </form>
        </x-slot:actions>
        <x-slot:head>
            <th scope="col">Pelanggan</th>
            <th scope="col">Cabang / area</th>
            <th scope="col">Kontak</th>
            <th scope="col">Layanan</th>
            <th scope="col">Status</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
        </x-slot:head>

        @foreach ($customers as $customer)
            @php($customerStatus = CustomerStatus::from($customer->status))
            <tr>
                <td>
                    <div class="isp-cell-identity">
                        <x-isp.avatar :name="$customer->name" size="sm" />
                        <div>
                            <a href="{{ route('customers.show', $customer) }}" class="isp-table__name">{{ $customer->name }}</a>
                            <span class="isp-table__sub isp-num">{{ $customer->code }}</span>
                        </div>
                    </div>
                </td>
                <td>
                    {{ $branches[$customer->branch_id] ?? '–' }}
                    <span class="isp-table__sub">{{ $areas[$customer->area_id] ?? '–' }}</span>
                </td>
                <td>
                    <span class="isp-num">{{ $customer->phone ?? '–' }}</span>
                    @if ($customer->email)
                        <span class="isp-table__sub">{{ $customer->email }}</span>
                    @endif
                </td>
                <td>
                    @forelse ($customer->internetServices as $service)
                        <span class="d-block">{{ $packageNames[$service->billing_package_id] ?? '–' }}</span>
                    @empty
                        <span class="text-muted">Belum ada</span>
                    @endforelse
                </td>
                <td><x-isp.badge :status="$customerStatus->tone()" :dot="true">{{ $customerStatus->label() }}</x-isp.badge></td>
                <td class="text-right">
                    <div class="isp-row-actions">
                        <x-isp.icon-link :href="route('customers.show', $customer)" icon="group" :label="'Lihat '.$customer->name" />
                        @can('customer.update')
                            <x-isp.icon-link :href="route('customers.edit', $customer)" icon="edit" :label="'Ubah '.$customer->name" />
                        @endcan
                    </div>
                </td>
            </tr>
        @endforeach
    </x-isp.table>
</x-layouts.admin>
