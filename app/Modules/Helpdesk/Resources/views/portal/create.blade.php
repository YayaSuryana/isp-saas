<x-layouts.portal title="Tiket baru" heading="Tiket baru" :back="route('portal.tickets.index')" back-label="Kembali ke daftar tiket" nav="help">
    <section class="isp-card isp-portal-tips" aria-labelledby="coba-dulu">
        <h2 class="isp-card__title" id="coba-dulu">Coba dulu sebelum melapor</h2>
        <ul>
            <li>Matikan modem (ONT) 30 detik, lalu nyalakan lagi. Bisa juga lewat menu <a href="{{ route('portal.devices.index') }}">Perangkat</a>.</li>
            <li>Pastikan kabel fiber kuning tidak tertekuk atau terjepit pintu.</li>
            <li>Lampu LOS merah berkedip berarti sinyal dari jaringan terputus. Laporkan, tim kami perlu memeriksa.</li>
        </ul>
    </section>

    <form class="isp-card" method="POST" action="{{ route('portal.tickets.store') }}" data-isp-busy-form novalidate>
        @csrf
        <div class="isp-field-group">
            <label class="isp-label" for="category_id">Jenis masalah <span class="isp-required" aria-hidden="true">*</span></label>
            <select class="custom-select isp-input @error('category_id') is-invalid @enderror" id="category_id" name="category_id" required @error('category_id') aria-describedby="category_id-error" aria-invalid="true" @enderror>
                <option value="">Pilih jenis masalah</option>
                @foreach ($categories as $id => $name)
                    <option value="{{ $id }}" @selected((int) old('category_id') === $id)>{{ $name }}</option>
                @endforeach
            </select>
            @error('category_id')
                <p class="isp-error" id="category_id-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="isp-field-group">
            <label class="isp-label" for="subject">Judul <span class="isp-required" aria-hidden="true">*</span></label>
            <input class="form-control isp-input @error('subject') is-invalid @enderror" id="subject" name="subject" maxlength="150" value="{{ old('subject') }}" required placeholder="Contoh: Internet mati sejak pagi"
                @error('subject') aria-describedby="subject-error" aria-invalid="true" @enderror>
            @error('subject')
                <p class="isp-error" id="subject-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="isp-field-group">
            <label class="isp-label" for="description">Ceritakan masalahnya <span class="isp-required" aria-hidden="true">*</span></label>
            <textarea class="form-control isp-input @error('description') is-invalid @enderror" id="description" name="description" rows="5" maxlength="2000" required
                aria-describedby="description-help @error('description') description-error @enderror" @error('description') aria-invalid="true" @enderror>{{ old('description') }}</textarea>
            <p class="isp-help" id="description-help">Sejak kapan, lampu apa yang menyala di modem, dan apa yang sudah dicoba.</p>
            @error('description')
                <p class="isp-error" id="description-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="isp-actions">
            <button class="isp-btn isp-btn--primary isp-btn--grow" type="submit" data-busy-label="Mengirim…">Kirim tiket</button>
        </div>
    </form>
</x-layouts.portal>
