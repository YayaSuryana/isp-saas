# Keputusan Arsitektur

Ringkasan keputusan proyek Sistem Manajemen ISP Terpadu. Ruang lingkup ada di `docs/scope.md`.

| Keputusan | Pilihan | Alasan | Status |
|-----------|---------|--------|--------|
| Multi-tenancy | Satu database, kolom `tenant_id` di semua tabel (termasuk tabel RADIUS), global scope ORM dan middleware. Row-Level Security PostgreSQL opsional sebagai lapisan tambahan. Kolom `database` dihapus dari tabel `tenants`. | ADR 002 di Laporan P12 dan KAK | Final |
| Pola arsitektur | Modular monolith: satu codebase dan satu deployable, 9 modul berbatas jelas, shared kernel, Queue Worker terpisah | ADR 001: transaksi atomik tanpa saga, cocok untuk tim kecil dan pagu Rp252 juta | Final |
| Framework | Laravel (Eloquent) | KAK menyebut `lockForUpdate()`; Laravel sudah terpasang | Final |
| Frontend | Blade + Bootstrap 4.x (4.6.2 lewat npm dan Vite, Tailwind dibuang), kelas khusus berawalan `isp-`, tema di `resources/css/isp-theme.css` | Tidak bentrok dengan style yang sudah ada; satu berkas tema | Final (P1, S2.4) |
| Warna tema | Indigo `#4338CA` dari design system sebagai `primary` Bootstrap | Screenshot memakai indigo | Final (P2, S2.4) |
| Username layanan | Unik secara global, atau memakai realm (`user@isp-a`) | FreeRADIUS standar mencari username tanpa `tenant_id`, sehingga username kembar antar-ISP bisa tertukar | Terbuka (lihat P3) |
| Integrasi eksternal | Interface + FakeDriver untuk MikroTik, GenieACS, WhatsApp, payment gateway | Claude bisa membangun dan menguji tanpa perangkat asli | Final |
| Database lokal (Mac RAM 8 GB) | Sejak S1.4 Docker Compose menjadi lingkungan standar tim, dengan PostgreSQL 18 + PostGIS dari image buatan sendiri (`postgres:18` + `postgresql-18-postgis-3`) dan `mem_limit` per layanan. Homebrew tetap boleh dipakai sebagai alternatif | Hemat RAM. Image resmi `postgis/postgis` dilaporkan masih amd64-only; `imresamu/postgis` menyediakan arm64 tetapi berstatus eksperimental. Image sendiri jalan native di arm64 dan amd64 | Final |
| GenieACS | Baru dipasang di Termin 3; sebelum itu FakeDriver | GenieACS membutuhkan MongoDB selain Node.js; MongoDB tidak ada di stack KAK dan menambah beban RAM | Final |
| Portal Pelanggan | Masuk scope sebagai versi dasar: mobile-first di aplikasi web yang sama, login di `/login` yang sama dengan staf (akun pelanggan terpisah di `customer_accounts`, guard `customer`). Uji kecepatan, live chat, redaman optik, dan pelacakan teknisi tetap di luar scope | Keputusan pemilik proyek (2026-12-04), menggantikan "Fase 2 / Change Request" | Final |
| Antarmuka Teknisi | Masuk Termin 4 sebagai sesi S4.7: mobile-first, berbasis Blade + Bootstrap 4 dan PWA ringan di aplikasi web yang sama. Pelacakan lokasi langsung, rute, dan aplikasi native tetap di luar scope | Keputusan pemilik proyek | Final |
| Peta GIS | Leaflet 1.9 + leaflet.markercluster (npm, dibundel Vite), bukan Google Maps seperti tertulis di KAK Modul 8 (`docs/scope.md`). Alamat tile diatur di `MAP_TILE_URL`/`MAP_TILE_ATTRIBUTION` (`config/gis.php`); OpenStreetMap hanya untuk pengembangan dan demo, produksi memakai penyedia tile komersial atau server sendiri. Perhitungan jarak tetap PostGIS | Tanpa kunci API dan tanpa biaya per muat peta; bisa diuji penuh tanpa akun Google; penyedia tile bisa diganti lewat konfigurasi. Penyimpangan dari teks KAK perlu disampaikan ke pemberi kerja sebelum penerimaan Termin 4 | Final (GIS-A, 2026-12-03) |

## Pertanyaan Terbuka

**P1. Versi Bootstrap.** *Diputuskan S2.4: pasang Bootstrap 4.x dan buang Tailwind.* Keputusan Frontend menulis "periksa versi yang terpasang". Hasil pemeriksaan: Bootstrap belum terpasang. `package.json` berisi Tailwind CSS 4 (`tailwindcss`, `@tailwindcss/vite`) dari skeleton Laravel 13. Pilihannya:
- pasang Bootstrap 4.x dan buang Tailwind dari `package.json` dan `vite.config.js`; atau
- tinjau ulang pilihan Bootstrap 4.

**P2. Warna tema.** *Diputuskan S2.4: indigo `#4338CA`.* Pakai warna info Bootstrap 4 atau indigo `#4338CA`? Jawaban ini mengisi satu variabel di berkas tema.

**P3. Username layanan.** Pakai username unik secara global, atau format realm (`user@isp-a`)? Jawaban ini menentukan constraint unik di tabel pelanggan dan tabel RADIUS (`radcheck`, `radreply`), serta konfigurasi FreeRADIUS. Harus dijawab sebelum skema Modul 3 dibuat.

## Rekomendasi: Row-Level Security PostgreSQL (belum diimplementasikan)

Ditulis di S2. Isolasi tenant saat ini ada di aplikasi: `BelongsToTenant` + `TenantScope` (gagal tertutup tanpa tenant aktif) dan middleware `SetTenantContext`. RLS menjadi lapisan kedua bila query lolos dari ORM (`DB::table`, SQL mentah, bug scope).

Rekomendasi bila diterapkan (paling lambat audit keamanan Termin 5):

1. Aktifkan `ENABLE ROW LEVEL SECURITY` dan `FORCE ROW LEVEL SECURITY` di tabel bisnis ber-`tenant_id`. Kebijakan: `USING (tenant_id = current_setting('app.tenant_id', true)::bigint)` dengan `WITH CHECK` yang sama. Tanpa setting, tidak ada baris yang terlihat (gagal tertutup, sama dengan aplikasi).
2. Aplikasi menulis `SET LOCAL app.tenant_id = ?` di awal setiap transaksi, dari `TenantContext`. Pakai `SET LOCAL`, bukan `SET`, agar nilai tidak terbawa ke request lain pada koneksi persisten atau PgBouncer mode transaction.
3. Pisahkan peran database: peran aplikasi (terkena RLS), peran migrasi/pemilik tabel, peran FreeRADIUS (hanya tabel RADIUS, dikecualikan dengan kebijakan sendiri karena FreeRADIUS tidak tahu tenant), dan peran pelaporan lintas tenant dengan `BYPASSRLS` yang hanya dipakai `withoutTenantScope`.
4. Biaya: setiap request membutuhkan transaksi atau `SET LOCAL`, ada sedikit overhead per query, dan indeks `tenant_id` yang sudah ada tetap dipakai planner. Ukur dampaknya terhadap target p95 di `docs/performa.md` sebelum diaktifkan.
