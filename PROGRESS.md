# Progress

Diperbarui: 2026-12-01

## Status Saat Ini

**Fase: S2.4 selesai. Panel admin punya form login, layout Bootstrap 4 bertema ISP Core, sidebar menurut izin peran, dan halaman placeholder per menu.**

- Kerangka Laravel 13.44.1 dengan Laravel Boost sudah di-commit (`f896527`). Isinya masih bawaan: migrasi `users`, `cache`, `jobs` dan `ExampleTest`. Belum ada modul, migrasi proyek, atau tes proyek.
- S1.1 dikerjakan di branch `sesi/s1-1-lingkungan-lokal`: `.env`/`.env.example` ke pgsql `isp_saas`, cache dan antrean ke Redis, tes memakai `isp_saas_test`, migration ekstensi PostGIS, endpoint `GET /health`.
- S1.2 dikerjakan di branch `sesi/s1-2-kerangka-modul`: `app/Shared` (shared kernel), 9 modul di `app/Modules` dengan service provider yang terdaftar otomatis (migration dan route modul ikut dimuat), `routes/api.php`, route contoh `GET /api/{modul}/ping`, Deptrac (`deptrac.yaml`) + `ArchitectureTest`, aturan modul di `.ai/rules/`.
- S1.3 dikerjakan di branch `sesi/s1-3-skema-database`: satu migration per tabel di `app/Modules/<Modul>/Database/Migrations` (urut FK lewat timestamp), 45 model di `app/Modules/<Modul>/Models`, factory di `database/factories/<Modul>/` (dihubungkan dengan `#[UseFactory]`), 9 tes di `tests/Feature/Schema/`. Migration bawaan Laravel dipecah per tabel ke modul Core; `App\Models\User` pindah ke `App\Modules\Core\Models\User`.
- S1.4 dikerjakan di branch `sesi/s1-4-docker-compose`: `docker-compose.yml` (nginx, app php-fpm 8.4, postgres 18 + PostGIS 3 buatan sendiri, redis; worker dan scheduler di profile `queue`), `docker/` (Dockerfile app dan postgres, skrip init database, konfigurasi Nginx HTTP/HTTPS), `.env.docker.example`, `Makefile`, README Mulai cepat, perintah di `CLAUDE.md` lewat `docker compose exec app`.
- S2 dikerjakan di branch `sesi/s2-isolasi-tenant`: `app/Shared/Tenancy` (`TenantContext`, `TenantScope`, trait `BelongsToTenant`, middleware `SetTenantContext`, `TenantAwareUserProvider`, recorder bypass), `TenancyServiceProvider`, trait di 44 model (semua kecuali `Tenant`), recorder `audit_logs` di `Core\Services`, tes `tests/Feature/Tenancy/` dan aturan arsitektur bypass scope.
- S2.3 dikerjakan di branch `sesi/s2-3-rbac`: `spatie/laravel-permission` 7.4.2 (teams, `tenant_id`, team id dari `TenantTeamResolver` = tenant aktif), model `Role`/`Permission` di Core, `RoleMatrix` + `SystemRole`, `RbacProvisioner` dan `RbacSeeder`, alias middleware `permission:`/`role:`, Gate `tenant.bypass`, login/logout sesi (`POST /login`, `POST /logout`) dengan `last_login_at`/`last_login_ip`, `BelongsToBranch` di 7 model ber-`branch_id`, `Routes/web.php` per modul.
- S2.4 dikerjakan di branch `sesi/s2-4-ui-layout`: Tailwind dibuang; Bootstrap 4.6.2 + jQuery + Popper 1 lewat npm/Vite; font Inter dan Plus Jakarta Sans di-host sendiri (fontsource); ikon Material Symbols Outlined sebagai SVG di `resources/icons/`; satu berkas tema `resources/css/isp-theme.css`; layout `x-layouts.admin`/`x-layouts.guest`; komponen `x-isp.*` (stat-card, badge, table, modal, page-header, empty-state, icon); menu di `config/admin-menu.php`; view modul di `app/Modules/<Modul>/Resources/views` (namespace `{slug}::`); route placeholder di `Routes/web.php` tiap modul.
- Sesi berikutnya: belum ditetapkan di Rencana Sesi.

## Dokumen yang Sudah Ada

| Dokumen | Isi | Status |
|---|---|---|
| `docs/scope.md` | Tujuan, 9 modul KAK, 5 termin, aturan teknis MUST, di luar scope | Selesai, sudah di-commit |
| `docs/decisions.md` | 10 keputusan arsitektur dan pertanyaan terbuka P1–P3 | Selesai, sudah di-commit |
| `docs/schema.md` | Semua tabel per modul (pengelompokan P12), tambahan bertanda [TAMBAHAN], keputusan 1–22 | Selesai, sudah di-commit |
| `docs/ui/design-tokens.md` | Font, warna, variabel `--isp-*`, rencana berkas tema (diterapkan di `resources/css/isp-theme.css`, S2.4), 12 komponen admin | Selesai, sudah di-commit |
| `BACKLOG.md` | Fitur ditunda (C2, C4–C7), Fase 2, dan yang ditolak (C1) | Selesai, sudah di-commit |
| `docs/rbac.md` | Usulan matriks RBAC: 8 peran × 9 modul, izin khusus, nama permission, prinsip luwes, R1–R8 diputuskan | Disetujui |
| `docs/performa.md` | Target performa terukur | Belum dibuat |

## Rencana Sesi

| Sesi | Isi | Status |
|---|---|---|
| S1.1 | Lingkungan lokal: PostgreSQL 18 + PostGIS, Redis, `isp_saas_test` untuk tes, `GET /health` | Selesai |
| S1.2 | Kerangka modular monolith: `app/Shared`, 9 modul di `app/Modules`, provider otomatis, `/api/{modul}/ping`, Deptrac untuk batas modul, `.ai/rules/` | Selesai |
| S1.3 | Skema database: migration, model, factory untuk 9 kelompok `docs/schema.md`, tes per kelompok | Selesai |
| S1.4 | Docker Compose mulai dipakai, PostgreSQL 18 + PostGIS (dari `docs/decisions.md`); nilai Docker di `.env.docker.example` | Selesai |
| S2 | Isolasi tenant otomatis: `BelongsToTenant`, `TenantContext` dari middleware, `withoutTenantScope` tercatat, tes lintas tenant semua model, rekomendasi RLS | Selesai |
| S2.3 | Login sesi + `last_login_*`, RBAC spatie teams, seeder 8 peran dari `docs/rbac.md`, middleware izin, cakupan cabang per pengguna, tes matriks dari dokumen | Selesai |
| S2.4 | UI login dan layout: Bootstrap 4 + tema `isp-`, form login, sidebar menurut izin, komponen Blade, placeholder per menu | Selesai |

## Pertanyaan Terbuka

Harus dijawab sebelum sesi yang membutuhkannya.

| Kode | Pertanyaan | Sumber | Menghambat |
|---|---|---|---|
| T2 | Nilai resmi skala 10 tingkat dan warna status dari berkas desain sumber (Figma). Sementara dipakai nilai terukur dari screenshot (UI-C) | `docs/ui/design-tokens.md` | Tidak menghambat; ganti nilai di `isp-theme.css` bila ada |
| Q1 | Trigger `tenant_id` di `radacct`/`radpostauth` juga mencari di `vouchers`? | `docs/schema.md` | Migrasi RADIUS |
| Q2 | Cegah username layanan sama dengan username voucher | `docs/schema.md` | Migrasi Customer dan Wallet |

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
| T-A | Tanpa tenant aktif, query model ber-trait melempar `MissingTenantContextException` (gagal tertutup). Console, queue, dan seeder memakai `TenantContext::run()` atau `withoutTenantScope()`. Membuat baris tanpa tenant aktif tetap boleh bila `tenant_id` diisi (factory, seeder). | S2 |
| T-B | `withoutTenantScope(alasan, closure)` adalah satu-satunya jalur lintas tenant. Dicatat di `audit_logs` (`action = tenant_scope_bypass`, `tenant_id` pengguna, alasan di `new_values`); tanpa pengguna dicatat ke log aplikasi. `withoutGlobalScope(s)` di luar `app/Shared/Tenancy` dilarang `ArchitectureTest`. | S2 |
| T-C | Siapa yang boleh memanggil `withoutTenantScope` (hanya superadmin) ditambahkan lewat Gate di sesi RBAC. Belum ada kolom penanda superadmin. | S2 |
| T-D | `RadAcct` dan `RadPostAuth` memakai scope baca. `tenant_id` diisi trigger database (`tenantIdFilledByDatabase()`), bukan dari tenant aktif. | S2 |
| T-E | Login dan pemulihan sesi memakai provider `tenant-eloquent` (`TenantAwareUserProvider`) yang mencari `User` tanpa scope, karena tenant baru diketahui dari pengguna itu. | S2 |
| T-F | Mengubah atau menghapus instance milik tenant lain melempar `TenantMismatchException` (turunan `AuthorizationException`, HTTP 403). Route model binding ke baris tenant lain menghasilkan 404 karena barisnya tidak terlihat. | S2 |
| R-A | Q4: permission global, ditentukan kode (`RoleMatrix`). Tenant tidak membuat permission. | S2.3 |
| R-B | Nama peran berupa slug (`superadmin`, `admin_cabang`, `noc`, `keuangan`, `teknisi`, `helpdesk`, `reseller`, `eksekutif`); label tampilan di `SystemRole::label()`. Superadmin global (`roles.tenant_id` NULL), peran lain per tenant. | S2.3 |
| R-C | Superadmin tidak memakai `Gate::before`; izinnya mengikuti matriks (tanpa hapus wallet, Reporting hanya L). | S2.3 |
| R-D | `billing.delete` diberikan ke peran bertanda ¹ (Superadmin, Admin Cabang, Keuangan). Pembatasan ke data master ditegakkan modul Billing. | S2.3 |
| R-E | Seeder idempoten: peran yang sudah ada tidak diubah, agar izin yang dikonfigurasi tenant tidak tertimpa. Tenant baru memakai `RbacProvisioner::provisionTenant()`. | S2.3 |
| R-F | `withoutTenantScope` oleh pengguna login selain Superadmin melempar `TenantBypassDeniedException` (403). Tanpa pengguna (console, queue, webhook) tetap boleh dan tercatat di log (T-C). | S2.3 |
| R-G | Cakupan cabang (R1): `BranchContext` diisi `SetTenantContext` dari `users.branch_id`. `BelongsToBranch` menyaring baca, mengisi `branch_id` baris baru, dan menolak ubah/hapus baris cabang lain (`BranchMismatchException`, 403). Dilewati di dalam `withoutTenantScope`. | S2.3 |
| R-H | Route ping `/api/{modul}/ping` tetap publik (probe modul; grup `api` belum punya autentikasi). Tes matriks memakai route uji per izin di grup `web` dengan `auth` + `permission:`. | S2.3 |
| R-I | Login: email + password, pengguna `is_active = false` ditolak dengan pesan yang sama, maksimal 5 percobaan per email+IP. Respons JSON 204, selain itu redirect. `POST /login` bernama `login` sampai S2.4 menambah form GET. | S2.3 |
| UI-A | P1: Bootstrap 4.6.2 dipasang lewat npm dan Vite, Tailwind dibuang dari `package.json` dan `vite.config.js`. CSS Bootstrap terkompilasi diimpor apa adanya, lalu ditimpa `resources/css/isp-theme.css` (bukan `public/css/`, karena di-bundle Vite). | S2.4 |
| UI-B | P2/T5: indigo `#4338CA` menjadi `primary` Bootstrap. T1: teks utama `#0B1C30`. T3: angka memakai Inter `tabular-nums` (kelas `isp-num`), tanpa font monospace. | S2.4 |
| UI-C | T2: teks badge warning memakai amber-700 `#B45309`. Teks badge info juga memakai tingkat lebih gelap `#0369A1` (sky-700), karena `#0EA5E9` di atas `#EFF6FF` kontrasnya sekitar 2,6:1. Warna status lain tetap nilai terukur. | S2.4 |
| UI-D | Ikon: Material Symbols Outlined. Bukan font ikon (4 MB, teks ligatur tampil saat memuat), melainkan SVG dari `@material-symbols/svg-400` yang disalin ke `resources/icons/` dan di-inline lewat `x-isp.icon`. Ikon baru disalin dari paket itu. | S2.4 |
| UI-E | Menu menurut izin (`config/admin-menu.php`, item tampil bila punya salah satu izin): Dashboard, Help Desk, System Status untuk semua pengguna login; Customers `customer.view`; Services `network.view`; Billing `billing.view` atau `wallet.view` (Reseller); Tickets `helpdesk.view`; Network GIS `gis.view`; Settings `core.view`. Route memakai izin yang sama, jadi menu tersembunyi juga 403. | S2.4 |
| UI-F | Aset: wordmark teks "ISP Core" dengan nama tenant (tanpa logo dan tanpa "v4.2"), avatar inisial, tanpa lonceng notifikasi dan tanpa tombol "New Provisioning" sampai fiturnya ada. Pencarian topbar menuju halaman "Pencarian belum tersedia". | S2.4 |
| UI-G | Route form login: `GET /login` bernama `login`, `POST /login` bernama `login.store`. Login berhasil ke `/dashboard`, logout ke `/login`, `/` dialihkan ke `/dashboard`. | S2.4 |
| D7 | HTTPS Nginx lewat `NGINX_HTTPS=true` dan sertifikat di `docker/nginx/certs/` (tidak di-commit). Tanpa sertifikat, nginx berhenti dengan pesan jelas. | S1.4 |

## Dokumen yang Belum Sinkron

- Keputusan M1 menyebut relasi `tenant()` "lewat trait di app/Shared (S2.1)". Tidak dibuat di S2: `deptrac.yaml` (`Shared: ~`) melarang `app/Shared` memakai `Core\Models\Tenant`, dan batas modul tidak dilonggarkan. Perlu keputusan bila relasi itu masih dibutuhkan.
- Queue job belum membawa tenant aktif. Job yang memuat model ber-trait akan gagal tertutup sampai propagasi tenant dibuat di sesi job pertama.
- Turunan cabang belum disaring: tabel tanpa `branch_id` (mis. `invoices`, `payments` lewat `customers`) masih terlihat se-tenant oleh pengguna cabang. Ditangani di sesi modul masing-masing.
- Catatan ² `docs/rbac.md` (Admin Cabang tidak memberi izin yang tidak ia miliki dan tidak mengubah akun Superadmin) dan larangan membuat peran tenant bernama `superadmin` belum ditegakkan; dibuat bersama endpoint kelola peran.
- Akun Superadmin seeder: `test@example.com` / `password` (dari factory, hanya pengembangan).
- `.env` lokal berisi nilai Homebrew (`DB_HOST=127.0.0.1`), sehingga `docker compose exec app php artisan test` tidak tersambung ke postgres kontainer. Tes S2 dijalankan di kontainer dengan `-e DB_HOST=postgres -e DB_PASSWORD=secret -e REDIS_HOST=redis -e REDIS_PASSWORD=null`. Akibat yang sama: `http://localhost:8080` memberi 500 (php-fpm tidak tersambung ke postgres). Cek visual S2.4 memakai `php -S` di host dengan `DB_PORT=5433 DB_PASSWORD=secret REDIS_PORT=6380`.
- Aset frontend: `npm run build` dijalankan di host (kontainer app tidak punya Node). `public/build` tidak di-commit.

- `docs/schema.md` tabel `nas`: `schema.sql` PostgreSQL resmi FreeRADIUS v3.2.x belum memuat `require_ma` dan `limit_proxy_state`. Kedua kolom tetap dibuat (nullable) sesuai `schema.md`. Tabel `nasreload` dari `schema.sql` tidak dibuat karena tidak ada di `schema.md`. Cocokkan lagi saat FreeRADIUS dipasang (S3.4).
- `users.email` unik global, dibawa dari migration bawaan Laravel; `schema.md` tidak menyebutnya.
- `docs/decisions.md`: P3 (username layanan) masih tertulis Terbuka, padahal sudah diputuskan di `docs/schema.md` keputusan 6 (unik global, tanpa realm).
- `docs/ui/design-tokens.md` masih menulis rencana `public/css/isp-theme.css` dan pertanyaan T1–T5 sebagai terbuka; keputusannya ada di UI-A sampai UI-C.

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
| 2026-12-01 | S2 | Trait `BelongsToTenant` di 44 model. `TenantIsolationTest` (satu kasus per model, ditemukan otomatis dari `app/Modules/*/Models`): baca, ubah, hapus lewat query dan instance, serta buat baris untuk tenant lain, semuanya kosong/0 baris/ditolak. Trait sengaja dilepas dari `Invoice`: tes merah tepat di Invoice (`find() membaca baris tenant lain`), lalu dipasang kembali. Tes HTTP: daftar hanya tenant sendiri, binding tenant lain 404, ubah tenant lain 403, login tanpa tenant aktif berhasil. `php artisan test` 105 lulus di kontainer. `migrate:fresh --seed` berhasil. Pint dan Deptrac bersih. Log Laravel kosong. |
| 2026-12-01 | RBAC tahap 1 | `docs/rbac.md` dibuat dari Tabel 4a/4b/4, KAK 2.2, dan screenshot admin. Sel tanpa dasar sumber ditandai `*`. Pertanyaan R1–R8 menunggu jawaban. Tanpa kode. |
| 2026-12-01 | RBAC tahap 1 | Arahan "luwes, tidak terlalu ketat" diterapkan: semua peran internal minimal lihat semua modul, cakupan cabang per pengguna lewat `users.branch_id`, R1–R5, R7, R8 diputuskan dari prinsip itu. Batas keras (isolasi tenant, append-only, saldo ≥ 0, audit, tagihan tidak dihapus) tetap. R6 masih terbuka. |
| 2026-12-01 | RBAC tahap 1 | R6 diputuskan: admin tertinggi hanya satu, Superadmin tingkat platform (peran global). Admin tertinggi di dalam ISP = Admin Cabang dengan `branch_id` kosong. |
| 2026-12-01 | RBAC tahap 1 | Matriks RBAC di `docs/rbac.md` disetujui pemilik proyek. |
| 2026-12-01 | S2.3 | `RolePermissionMatrixTest` membaca tabel `docs/rbac.md` langsung (8 peran × 47 izin, tamu 401, tanpa peran 403). NOC dicabut dari `billing.isolate` di `RoleMatrix`: tes merah tepat di `billing.isolate`, lalu dikembalikan. `BranchScopeTest` untuk 7 model + HTTP. Login diuji lewat HTTP sungguhan (CSRF aktif): salah 422, benar 204, `last_login_*` terisi, logout 204. `migrate:fresh --seed` dan `RbacSeeder` dua kali: 47 permission, 1 peran global, 7 per tenant. `php artisan test` 135 lulus di kontainer. Pint dan Deptrac bersih. Log Laravel kosong. |
| 2026-12-01 | S2.4 | Bootstrap 4.6.2 terpasang (`package.json` `^4.6.2`), Tailwind dibuang. Tes baru `tests/Feature/Ui/`: `AdminMenuTest` (8 peran: label sidebar persis sama dengan peta UI-E dan tiap route menu 200/403; tanpa peran; menu aktif; tamu dialihkan ke login), `LoginPageTest` (form, login lewat form ke dasbor, salah password, pesan Indonesia, logout), `BladeComponentsTest`. Izin Settings sengaja dikosongkan di `config/admin-menu.php`: `AdminMenuTest` merah untuk peran tanpa `core.view`, lalu dikembalikan. Login lewat form diuji di aplikasi sungguhan (CSRF, 302 ke `/dashboard`, sidebar 9 menu untuk Superadmin). Screenshot Chrome headless 1280 dan 390 px: tanpa overflow horizontal setelah perbaikan `.sr-only` di tabel; menu mobile membuka dengan fokus ke sidebar dan Escape menutup dengan fokus kembali ke tombol. `php artisan test` 160 lulus di kontainer, Pint dan Deptrac bersih. Log Laravel: satu error koneksi dari `curl localhost:8080` (masalah `.env` di atas), tidak ada error lain. |
