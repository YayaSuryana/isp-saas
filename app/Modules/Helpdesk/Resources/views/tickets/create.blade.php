@use('App\Modules\Helpdesk\Services\TicketPriority')
<x-layouts.admin title="Buat tiket">
    <x-isp.page-header title="Buat tiket" description="Keluhan pelanggan. Batas SLA dihitung dari prioritas sejak tiket dibuat." />
    <x-isp.flash />

    <section class="isp-panel">
        <form method="POST" action="{{ route('tickets.store') }}" class="isp-form" novalidate>
            @csrf
            <section class="isp-form__section" aria-labelledby="section-pelanggan">
                <div class="isp-form__intro">
                    <h2 class="isp-form__legend" id="section-pelanggan">Pelanggan dan keluhan</h2>
                    <p>Tiket ikut cabang pelanggan.</p>
                </div>
                <div class="isp-form__fields">
                    <x-isp.form.select name="customer_id" label="Pelanggan" :options="$customers" :value="$selectedCustomer" placeholder="Pilih pelanggan" required />
                    <x-isp.form.input name="subject" label="Subjek" required maxlength="255" placeholder="Lampu LOS modem merah" />
                    <x-isp.form.textarea name="description" label="Deskripsi" rows="4" maxlength="5000" help="Gejala, sejak kapan, dan yang sudah dicoba pelanggan." />
                </div>
            </section>

            <section class="isp-form__section" aria-labelledby="section-penanganan">
                <div class="isp-form__intro">
                    <h2 class="isp-form__legend" id="section-penanganan">Penanganan</h2>
                    <p>Critical {{ $sla['critical'] }} jam, High {{ $sla['high'] }} jam, Normal {{ $sla['normal'] }} jam.</p>
                </div>
                <div class="isp-form__fields">
                    <div class="form-row">
                        <div class="col-md-6"><x-isp.form.select name="category_id" label="Kategori" :options="$categories" placeholder="Pilih kategori" required /></div>
                        <div class="col-md-6">
                            <x-isp.form.select name="priority" label="Prioritas" :options="collect(TicketPriority::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all()" value="normal" required />
                        </div>
                    </div>
                    <x-isp.form.select name="assigned_to" label="Teknisi" :options="$technicians" placeholder="Belum ditugaskan" help="Hanya teknisi di cabang pelanggan yang bisa dipilih." />
                </div>
            </section>

            <x-isp.form.actions :cancel="route('tickets.index')" submit="Buat tiket" />
        </form>
    </section>
</x-layouts.admin>
