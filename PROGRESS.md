# Progress

Diperbarui: 2026-12-01

## Status Saat Ini

**Fase: S1.4 selesai. Docker Compose menjadi lingkungan standar tim.**

- Kerangka Laravel 13.44.1 dengan Laravel Boost sudah di-commit (`f896527`). Isinya masih bawaan: migrasi `users`, `cache`, `jobs` dan `ExampleTest`. Belum ada modul, migrasi proyek, atau tes proyek.
- S1.1 dikerjakan di branch `sesi/s1-1-lingkungan-lokal`: `.env`/`.env.example` ke pgsql `isp_saas`, cache dan antrean ke Redis, tes memakai `isp_saas_test`, migration ekstensi PostGIS, endpoint `GET /health`.
- S1.2 dikerjakan di branch `sesi/s1-2-kerangka-modul`: `app/Shared` (shared kernel), 9 modul di `app/Modules` dengan service provider yang terdaftar otomatis (migration dan route modul ikut dimuat), `routes/api.php`, route contoh `GET /api/{modul}/ping`, Deptrac (`deptrac.yaml`) + `ArchitectureTest`, aturan modul di `.ai/rules/`.
- S1.3 dikerjakan di branch `sesi/s1-3-skema-database`: satu migration per tabel di `app/Modules/<Modul>/Database/Migrations` (urut FK lewat timestamp), 45 model di `app/Modules/<Modul>/Models`, factory di `database/factories/<Modul>/` (dihubungkan dengan `#[UseFactory]`), 9 tes di `tests/Feature/Schema/`. Migration bawaan Laravel dipecah per tabel ke modul Core; `App\Models\User` pindah ke `App\Modules\Core\Models\User`.
- S1.4 dikerjakan di branch `sesi/s1-4-docker-compose`: `docker-compose.yml` (nginx, app php-fpm 8.4, postgres 18 + PostGIS 3 buatan sendiri, redis; worker dan scheduler di profile `queue`), `docker/` (Dockerfile app dan postgres, skrip init database, konfigurasi Nginx HTTP/HTTPS), `.env.docker.example`, `Makefile`, README Mulai cepat, perintah di `CLAUDE.md` lewat `docker compose exec app`.
- Sesi berikutnya: lihat Rencana Sesi (Termin 1 berikutnya belum dirinci di tabel ini).

## Dokumen yang Sudah Ada

| Dokumen | Isi | Status |
|---|---|---|
| `docs/scope.md` | Tujuan, 9 modul KAK, 5 termin, aturan teknis MUST, di luar scope | Selesai, sudah di-commit |
| `docs/decisions.md` | 10 keputusan arsitektur dan pertanyaan terbuka P1–P3 | Selesai, sudah di-commit |
| `docs/schema.md` | Semua tabel per modul (pengelompokan P12), tambahan bertanda [TAMBAHAN], keputusan 1–22 | Selesai, sudah di-commit |
| `docs/ui/design-tokens.md` | Font, warna, variabel `--isp-*`, rencana `public/css/isp-theme.css`, 12 komponen admin | Selesai, sudah di-commit |
| `BACKLOG.md` | Fitur ditunda (C2, C4–C7), Fase 2, dan yang ditolak (C1) | Selesai, sudah di-commit |
| `docs/performa.md` | Target performa terukur | Belum dibuat |

## Rencana Sesi

| Sesi | Isi | Status |
|---|---|---|
| S1.1 | Lingkungan lokal: PostgreSQL 18 + PostGIS, Redis, `isp_saas_test` untuk tes, `GET /health` | Selesai |
| S1.2 | Kerangka modular monolith: `app/Shared`, 9 modul di `app/Modules`, provider otomatis, `/api/{modul}/ping`, Deptrac untuk batas modul, `.ai/rules/` | Selesai |
| S1.3 | Skema database: migration, model, factory untuk 9 kelompok `docs/schema.md`, tes per kelompok | Selesai |
| S1.4 | Docker Compose mulai dipakai, PostgreSQL 18 + PostGIS (dari `docs/decisions.md`); nilai Docker di `.env.docker.example` | Selesai |

## Pertanyaan Terbuka

Harus dijawab sebelum sesi yang membutuhkannya.

| Kode | Pertanyaan | Sumber | Menghambat |
|---|---|---|---|
| P1 | Bootstrap 4 belum terpasang; proyek berisi Tailwind CSS 4. Pasang Bootstrap 4 dan buang Tailwind? `CLAUDE.md` sudah menulis Bootstrap 4.x, tetapi `decisions.md` masih Terbuka | `docs/decisions.md` | Semua pekerjaan UI |
| P2 / T5 | Warna aksi utama: indigo `#4338CA` (Secondary di design system) sebagai `primary` Bootstrap? | `docs/decisions.md`, `docs/ui/design-tokens.md` | Berkas tema |
| T1 | Teks utama `#1E293B` (design system) atau `#0B1C30` (screenshot)? | `docs/ui/design-tokens.md` | Berkas tema |
| T2 | Nilai resmi skala warna dan warna status; amber lebih gelap untuk teks badge warning | `docs/ui/design-tokens.md` | Berkas tema |
| T3 | Font angka: monospace tersendiri atau Inter `tabular-nums` | `docs/ui/design-tokens.md` | Berkas tema |
| Q1 | Trigger `tenant_id` di `radacct`/`radpostauth` juga mencari di `vouchers`? | `docs/schema.md` | Migrasi RADIUS |
| Q2 | Cegah username layanan sama dengan username voucher | `docs/schema.md` | Migrasi Customer dan Wallet |
| Q4 | Permission global (spatie teams) cukup, atau tenant boleh membuat permission sendiri? | `docs/schema.md` | Migrasi RBAC |

## Keputusan Sesi

| Kode | Keputusan | Sesi |
|---|---|---|
| M1 | Relasi Eloquent hanya di dalam satu modul. FK lintas modul tetap ada di database tanpa method relasi. `tenant()` untuk modul selain Core menyusul lewat trait di `app/Shared` (S2.1). Deptrac tidak dilonggarkan. | S1.3 |
| NULL | Wajib: PK, FK, `name`, `code`, `username`, uang, `status`, boolean (dengan default). Boleh NULL: kolom keterangan/kontak, waktu kejadian, dan data hasil sinkronisasi. Default `balance` 0, `attempts` 0, `is_active` true. | S1.3 |
| RBAC | Tabel spatie (mode teams, `tenant_id`) ditulis manual. Paket `spatie/laravel-permission` dan model Role/Permission menyusul di sesi RBAC. | S1.3 |
| Rahasia | `routers.api_password` cast `encrypted`. Password layanan/voucher dan `nas.secret` teks biasa (dibaca FreeRADIUS). | S1.3 |
| FK | Semua FK `RESTRICT` (tanpa cascade). Penghapusan memakai soft delete. | S1.3 |
| S1 | Pengecualian aturan NULL: `users.branch_id`, `users.area_id`, `tickets.assigned_to`, `customer_maps.odp_id` boleh NULL (admin tanpa cabang, tiket belum ditugaskan, pelanggan belum punya ODP). | S1.3 |
| S2 | `settings` diberi indeks unik `(tenant_id, group, key)`. | S1.3 |
| D1 | Nginx meneruskan `/` dan `/api/` ke aplikasi (php-fpm), masing-masing dengan blok `location` sendiri. Subpath lain (mis. GenieACS) ditambahkan di sesinya sendiri. | S1.4 (diputuskan saat S1.3) |
| D2 | `.env.docker.example` berisi APP_KEY khusus pengembangan, ditandai tidak boleh dipakai di produksi, agar mulai cepat cukup 5 perintah. | S1.4 (diputuskan saat S1.3) |
| D3 | Image PostGIS: `postgres:18` + `postgresql-18-postgis-3` dari repo `trixie-pgdg` (versi 3.7.0, tersedia arm64 dan amd64, sama dengan Homebrew lokal). | S1.4 (diputuskan saat S1.3) |
| D4 | Image app memuat `pcntl` (di luar daftar awal) agar `queue:work --timeout` dan penghentian worker berjalan rapi. | S1.4 |
| D5 | Healthcheck app memeriksa php-fpm (`/ping` lewat `cgi-fcgi`), bukan `/health`, agar nginx tetap menyala di clone baru sebelum `composer install` dan `migrate`. | S1.4 |
| D6 | Port host postgres (5433) dan redis (6380) hanya diikat ke `127.0.0.1`, karena keduanya tanpa password di lingkungan pengembangan. | S1.4 |
| D7 | HTTPS Nginx lewat `NGINX_HTTPS=true` dan sertifikat di `docker/nginx/certs/` (tidak di-commit). Tanpa sertifikat, nginx berhenti dengan pesan jelas. | S1.4 |

## Dokumen yang Belum Sinkron

- `docs/schema.md` tabel `nas`: `schema.sql` PostgreSQL resmi FreeRADIUS v3.2.x belum memuat `require_ma` dan `limit_proxy_state`. Kedua kolom tetap dibuat (nullable) sesuai `schema.md`. Tabel `nasreload` dari `schema.sql` tidak dibuat karena tidak ada di `schema.md`. Cocokkan lagi saat FreeRADIUS dipasang (S3.4).
- `users.email` unik global, dibawa dari migration bawaan Laravel; `schema.md` tidak menyebutnya.
- `docs/decisions.md`: P3 (username layanan) masih tertulis Terbuka, padahal sudah diputuskan di `docs/schema.md` keputusan 6 (unik global, tanpa realm).

## Log

| Tanggal | Sesi | Hasil |
|---|---|---|
| 2026-12-01 | Perencanaan | `scope.md`, `decisions.md`, `schema.md`, `BACKLOG.md`, `design-tokens.md` dibuat. Belum ada kode dan belum ada tes. |
| 2026-12-01 | Perencanaan | Semua dokumen perencanaan, `CLAUDE.md`, dan konfigurasi Boost di-commit. Kerangka Laravel 13 di-commit. Branch `sesi/s1-1-lingkungan-lokal` dibuat. |
| 2026-12-01 | S1.1 | PostgreSQL 18 (Homebrew) + PostGIS 3.7.0 dan Redis berjalan. Database `isp_saas` dan `isp_saas_test` dibuat. `php artisan migrate` berhasil, `php artisan test` 4 lulus, `curl /health` 200 `{"database":"ok","postgis_version":"3.7.0","redis":"ok"}`. Log bersih. |
| 2026-12-01 | S1.2 | `deptrac/deptrac` 4.7.2 ditambahkan (dev). `php artisan route:list --path=api` menampilkan 9 route ping. Pelanggaran sengaja (Billing memakai `Customer\Models\ProbeModel`) membuat `ArchitectureTest` merah; lewat `Customer\Services` hijau; pelanggaran dihapus. `php artisan test` 16 lulus. Log bersih. |
| 2026-12-01 | S1.3 | 57 migration (50 tabel proyek + 7 tabel framework yang dipecah dari migration bawaan), 45 model, 45 factory. Trigger append-only `audit_logs` dan `wallet_transactions`, `CHECK (balance >= 0)`, trigger `tenant_id` di `radacct`/`radpostauth`, `geography(Point,4326)` + GIST. Kolom RADIUS dicocokkan dengan `schema.sql` FreeRADIUS v3.2.x. `migrate:fresh`, `migrate:reset` + `migrate`, dan `db:seed` berhasil. `php artisan test` 45 lulus. Log bersih. |
| 2026-12-01 | S1.3 | Keputusan S1 dan S2 diterapkan di migration. Tes baru untuk keempat kolom nullable dan indeks unik `settings`. `migrate:fresh` berhasil, `php artisan test` 49 lulus. Log bersih. |
| 2026-12-01 | S1.4 | Dari clone baru (image dibangun ulang): `docker compose up -d`, `composer install`, `migrate`, `php artisan test` 49 lulus di container (memakai `isp_saas_test`), `curl localhost:8080/health` 200 dengan PostGIS 3.7.0. Image app dan postgres arm64 native. Profile `queue` menyalakan worker dan scheduler. HTTPS diuji dengan sertifikat self-signed: HTTP 301 ke 8443, `/health` 200. Memori terpakai sekitar 255 MB (semua layanan). Log Laravel kosong; error di log postgres hanya dari tes constraint yang sengaja melanggar. Tes Homebrew tetap 49 lulus. |
