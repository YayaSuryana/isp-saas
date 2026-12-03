@use('App\Modules\Customer\Services\CustomerStatus')
@php($customerStatus = CustomerStatus::from($customer->status))
<x-layouts.admin :title="$customer->name">
    <x-isp.page-header :title="$customer->name" :description="$customer->code.' · '.$branchName.' · '.$areaName">
        <x-slot:actions>
            <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary"><x-isp.icon name="arrow_back" />Daftar</a>
            @can('customer.update')
                <a href="{{ route('customers.edit', $customer) }}" class="btn btn-outline-secondary"><x-isp.icon name="edit" />Ubah data</a>
            @endcan
            @can('customer.create')
                <a href="{{ route('customers.services.create', $customer) }}" class="btn btn-primary"><x-isp.icon name="add" />Tambah layanan</a>
            @endcan
        </x-slot:actions>
    </x-isp.page-header>
    <x-isp.flash />

    <div class="isp-detail">
        <section class="isp-panel" aria-labelledby="customer-data-heading">
            <div class="isp-panel__head">
                <div>
                    <h2 class="isp-panel__title" id="customer-data-heading">Data pelanggan</h2>
                </div>
                <x-isp.badge :status="$customerStatus->tone()" :dot="true">{{ $customerStatus->label() }}</x-isp.badge>
            </div>
            <dl class="isp-facts">
                <div><dt>Kode</dt><dd class="isp-num">{{ $customer->code }}</dd></div>
                <div><dt>Telepon</dt><dd class="isp-num">{{ $customer->phone ?? '–' }}</dd></div>
                <div><dt>Email</dt><dd>{{ $customer->email ?? '–' }}</dd></div>
                <div><dt>Alamat</dt><dd>{{ $customer->address ?? '–' }}</dd></div>
                <div><dt>Identitas</dt><dd>{{ $customer->identity_type ? $customer->identity_type.' · '.$customer->identity_number : '–' }}</dd></div>
                <div><dt>Cabang / area</dt><dd>{{ $branchName }} · {{ $areaName }}</dd></div>
                <div>
                    <dt>Lokasi / ODP</dt>
                    <dd class="isp-num">
                        @if ($location === null)
                            Belum dipetakan
                        @else
                            {{ $location['odpCode'] ? $location['odpCode'].' · '.number_format(round($location['distance']), 0, ',', '.').' m' : 'Belum disambungkan ke ODP' }}
                            @can('gis.view')
                                <a href="{{ route('network-gis.index', ['lat' => $location['latitude'], 'lng' => $location['longitude']]) }}" class="d-block small">Lihat di peta</a>
                            @endcan
                        @endif
                    </dd>
                </div>
                <div><dt>Terdaftar</dt><dd class="isp-num">{{ $customer->created_at->translatedFormat('j M Y') }}</dd></div>
            </dl>
            @can('customer.delete')
                <div class="isp-form__actions justify-content-start">
                    <x-isp.confirm-delete :id="'delete-customer-'.$customer->id" :name="$customer->name.' ('.$customer->code.')'" label="Hapus pelanggan"
                        :action="route('customers.destroy', $customer)" title="Hapus pelanggan?"
                        text="Hanya bisa bila semua layanannya sudah berhenti. Data tetap tersimpan dan kodenya tidak dipakai ulang." />
                    <span class="text-muted small">Hapus pelanggan (hanya bila semua layanan berhenti)</span>
                </div>
            @endcan
        </section>

        <x-isp.table title="Layanan internet" :description="$services->count().' layanan PPPoE'" :empty="$services->isEmpty()"
            empty-title="Belum ada layanan" empty-text="Tambahkan layanan PPPoE. Layanan baru berstatus Menunggu sampai diaktifkan setelah pemasangan.">
            <x-slot:head>
                <th scope="col">Layanan</th>
                <th scope="col">Paket</th>
                <th scope="col">Router / profil</th>
                <th scope="col">IP statis</th>
                <th scope="col">Status</th>
                <th scope="col"><span class="sr-only">Aksi</span></th>
            </x-slot:head>
            @foreach ($services as $service)
                @php($serviceStatus = CustomerStatus::from($service->status))
                <tr>
                    <td>
                        <span class="isp-table__name isp-num">{{ $service->username }}</span>
                        <span class="isp-table__sub isp-num">{{ $service->code }} · {{ $service->installed_at ? 'terpasang '.$service->installed_at->translatedFormat('j M Y') : 'belum terpasang' }}</span>
                    </td>
                    <td>{{ $packageNames[$service->billing_package_id] ?? '–' }}</td>
                    <td>
                        {{ $routerNames[$service->router_id] ?? '–' }}
                        <span class="isp-table__sub">{{ $profileNames[$service->profile_id] ?? '–' }}</span>
                    </td>
                    <td class="isp-num">{{ $service->static_ip ?? '–' }}</td>
                    <td><x-isp.badge :status="$serviceStatus->tone()" :dot="true">{{ $serviceStatus->label() }}</x-isp.badge></td>
                    <td class="text-right">
                        <div class="isp-row-actions">
                            @can('customer.update')
                                @if ($serviceStatus === CustomerStatus::Pending)
                                    <form method="POST" action="{{ route('customers.services.activate', [$customer, $service]) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="isp-icon-btn isp-icon-btn--success" title="Aktifkan"><x-isp.icon name="how_to_reg" /><span class="sr-only">Aktifkan {{ $service->username }}</span></button>
                                    </form>
                                @endif
                            @endcan
                            @can('billing.isolate')
                                @if (in_array($serviceStatus, [CustomerStatus::Active, CustomerStatus::Isolated], true))
                                    @php($isolated = $serviceStatus === CustomerStatus::Isolated)
                                    <form method="POST" action="{{ route($isolated ? 'customers.services.restore' : 'customers.services.isolate', [$customer, $service]) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" @class(['isp-icon-btn', 'isp-icon-btn--success' => $isolated, 'isp-icon-btn--danger' => ! $isolated]) title="{{ $isolated ? 'Buka isolir' : 'Isolir' }}">
                                            <x-isp.icon :name="$isolated ? 'how_to_reg' : 'warning'" />
                                            <span class="sr-only">{{ $isolated ? 'Buka isolir' : 'Isolir' }} {{ $service->username }}</span>
                                        </button>
                                    </form>
                                @endif
                            @endcan
                            @can('customer.update')
                                @if ($serviceStatus !== CustomerStatus::Terminated)
                                    <x-isp.icon-link :href="route('customers.services.edit', [$customer, $service])" icon="edit" :label="'Ubah '.$service->username" />
                                    <button type="button" class="isp-icon-btn isp-icon-btn--danger" data-toggle="modal" data-target="#terminate-{{ $service->id }}" title="Hentikan">
                                        <x-isp.icon name="person_off" /><span class="sr-only">Hentikan {{ $service->username }}</span>
                                    </button>
                                    <div class="modal fade isp-modal isp-confirm" id="terminate-{{ $service->id }}" tabindex="-1" role="dialog" aria-labelledby="terminate-{{ $service->id }}-title" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered" role="document">
                                            <div class="modal-content">
                                                <div><span class="isp-confirm__icon"><x-isp.icon name="person_off" /></span></div>
                                                <h2 class="isp-confirm__title" id="terminate-{{ $service->id }}-title">Hentikan layanan?</h2>
                                                <p class="isp-confirm__name">{{ $service->username }} · {{ $service->code }}</p>
                                                <p class="isp-confirm__text">Login PPPoE ditolak dan sesi yang berjalan diputus. Layanan berhenti tidak bisa diaktifkan lagi; buat layanan baru bila pelanggan kembali.</p>
                                                <div class="isp-confirm__actions">
                                                    <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
                                                    <form method="POST" action="{{ route('customers.services.terminate', [$customer, $service]) }}">
                                                        @csrf @method('PATCH')
                                                        <button type="submit" class="btn btn-danger">Ya, hentikan</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-isp.table>
    </div>
</x-layouts.admin>
