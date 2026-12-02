<x-layouts.admin title="Tetapkan GAMAS">
    <x-isp.page-header title="Tetapkan GAMAS" description="Gangguan massal di satu area. Pemberitahuan dikirim bertahap agar nomor WhatsApp tidak diblokir." />
    <x-isp.flash />

    <section class="isp-panel">
        <form method="POST" action="{{ route('tickets.gamas.store') }}" class="isp-form" novalidate>
            @csrf
            <section class="isp-form__section" aria-labelledby="section-gangguan">
                <div class="isp-form__intro">
                    <h2 class="isp-form__legend" id="section-gangguan">Gangguan</h2>
                    <p>Judul dan deskripsi ikut dikirim ke pelanggan, jadi tulis dengan bahasa yang mereka pahami.</p>
                </div>
                <div class="isp-form__fields">
                    <x-isp.form.select name="area_id" label="Area terdampak" :options="$areas" placeholder="Pilih area" required />
                    <x-isp.form.input name="title" label="Judul" required maxlength="255" placeholder="Kabel fiber putus di Jl. Sudirman" />
                    <x-isp.form.textarea name="description" label="Deskripsi" rows="3" maxlength="1000" />
                    <div class="form-row">
                        <div class="col-md-6"><x-isp.form.input name="start_time" type="datetime-local" label="Mulai" :value="$now" required /></div>
                        <div class="col-md-6"><x-isp.form.input name="estimated_resolve_time" type="datetime-local" label="Perkiraan pulih" /></div>
                    </div>
                </div>
            </section>

            <section class="isp-form__section" aria-labelledby="section-pemberitahuan">
                <div class="isp-form__intro">
                    <h2 class="isp-form__legend" id="section-pemberitahuan">Pemberitahuan</h2>
                    <p>Dikirim ke pelanggan area ini yang layanannya aktif.</p>
                </div>
                <div class="isp-form__fields">
                    <x-isp.form.checkbox name="notify" label="Kirim pemberitahuan WhatsApp ke pelanggan terdampak" :checked="true" />
                </div>
            </section>

            <x-isp.form.actions :cancel="route('tickets.gamas.index')" submit="Tetapkan GAMAS" />
        </form>
    </section>
</x-layouts.admin>
