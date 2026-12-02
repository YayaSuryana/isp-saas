# Progress

Diperbarui: 2026-12-02

## Status Saat Ini

**Fase: S2.6 selesai. Panel admin memakai tampilan baru mengikuti `template.html` (DM Sans, oranye, kartu bersudut besar) di atas Bootstrap 4; dasbor menampilkan pintasan data Core.**

- Kerangka Laravel 13.44.1 dengan Laravel Boost sudah di-commit (`f896527`). Isinya masih bawaan: migrasi `users`, `cache`, `jobs` dan `ExampleTest`. Belum ada modul, migrasi proyek, atau tes proyek.
- S1.1 dikerjakan di branch `sesi/s1-1-lingkungan-lokal`: `.env`/`.env.example` ke pgsql `isp_saas`, cache dan antrean ke Redis, tes memakai `isp_saas_test`, migration ekstensi PostGIS, endpoint `GET /health`.
- S1.2 dikerjakan di branch `sesi/s1-2-kerangka-modul`: `app/Shared` (shared kernel), 9 modul di `app/Modules` dengan service provider yang terdaftar otomatis (migration dan route modul ikut dimuat), `routes/api.php`, route contoh `GET /api/{modul}/ping`, Deptrac (`deptrac.yaml`) + `ArchitectureTest`, aturan modul di `.ai/rules/`.
- S1.3 dikerjakan di branch `sesi/s1-3-skema-database`: satu migration per tabel di `app/Modules/<Modul>/Database/Migrations` (urut FK lewat timestamp), 45 model di `app/Modules/<Modul>/Models`, factory di `database/factories/<Modul>/` (dihubungkan dengan `#[UseFactory]`), 9 tes di `tests/Feature/Schema/`. Migration bawaan Laravel dipecah per tabel ke modul Core; `App\Models\User` pindah ke `App\Modules\Core\Models\User`.
- S1.4 dikerjakan di branch `sesi/s1-4-docker-compose`: `docker-compose.yml` (nginx, app php-fpm 8.4, postgres 18 + PostGIS 3 buatan sendiri, redis; worker dan scheduler di profile `queue`), `docker/` (Dockerfile app dan postgres, skrip init database, konfigurasi Nginx HTTP/HTTPS), `.env.docker.example`, `Makefile`, README Mulai cepat, perintah di `CLAUDE.md` lewat `docker compose exec app`.
- S2 dikerjakan di branch `sesi/s2-isolasi-tenant`: `app/Shared/Tenancy` (`TenantContext`, `TenantScope`, trait `BelongsToTenant`, middleware `SetTenantContext`, `TenantAwareUserProvider`, recorder bypass), `TenancyServiceProvider`, trait di 44 model (semua kecuali `Tenant`), recorder `audit_logs` di `Core\Services`, tes `tests/Feature/Tenancy/` dan aturan arsitektur bypass scope.
- S2.3 dikerjakan di branch `sesi/s2-3-rbac`: `spatie/laravel-permission` 7.4.2 (teams, `tenant_id`, team id dari `TenantTeamResolver` = tenant aktif), model `Role`/`Permission` di Core, `RoleMatrix` + `SystemRole`, `RbacProvisioner` dan `RbacSeeder`, alias middleware `permission:`/`role:`, Gate `tenant.bypass`, login/logout sesi (`POST /login`, `POST /logout`) dengan `last_login_at`/`last_login_ip`, `BelongsToBranch` di 7 model ber-`branch_id`, `Routes/web.php` per modul.
- S2.4 dikerjakan di branch `sesi/s2-4-ui-layout`: Tailwind dibuang; Bootstrap 4.6.2 + jQuery + Popper 1 lewat npm/Vite; font Inter dan Plus Jakarta Sans di-host sendiri (fontsource); ikon Material Symbols Outlined sebagai SVG di `resources/icons/`; satu berkas tema `resources/css/isp-theme.css`; layout `x-layouts.admin`/`x-layouts.guest`; komponen `x-isp.*` (stat-card, badge, table, modal, page-header, empty-state, icon); menu di `config/admin-menu.php`; view modul di `app/Modules/<Modul>/Resources/views` (namespace `{slug}::`); route placeholder di `Routes/web.php` tiap modul.
- S2.5 dikerjakan di branch `sesi/s2-5-core-admin`: route `settings.*` di `Core/Routes/web.php` (Ringkasan, Cabang, Area, Pengguna, Parameter, Tenant), controller di `Core/Http/Controllers/Settings/`, Form Request dengan pesan Indonesia (`AdminFormRequest`), Policy `TenantPolicy`/`BranchPolicy`/`UserPolicy`, `RoleAssignment` (catatan ² rbac.md), servis `AuditTrail`, `TenantPlanLimits` + `PlanResource` + `PlanLimitExceededException`, `TenantAccess` + middleware `EnsureTenantIsAccessible`, komponen `x-isp.form.*`, `x-isp.flash`, `x-isp.confirm-delete`, slot `toolbar` di `x-isp.table`, tes `tests/Feature/Core/`.
- S2.6 dikerjakan di branch `sesi/s2-6-tema-template` (di percakapan yang sama dengan S2.5, atas permintaan pemilik proyek): `isp-theme.css` ditulis ulang dengan token template, `@fontsource/dm-sans` menggantikan Inter dan Plus Jakarta Sans, layout admin dan login, komponen `x-isp.stat-card` (`tone`), `x-isp.shortcut`, `x-isp.icon-link`, `x-isp.confirm-delete` (dialog terpusat), servis `Core\Services\CoreSummary`, `Reporting\Http\Controllers\DashboardController`, `docs/ui/design-tokens.md` ditulis ulang, dua baris tampilan di `CLAUDE.md` diperbarui.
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
| S2.5 | Layar Core: CRUD tenant (Superadmin) dengan plan dan batas yang ditegakkan, cabang, area bertingkat, pengguna, parameter; Form Request, soft delete, audit, tes per peran | Selesai |
| S2.6 | Tema ulang UI mengikuti `template.html`: tetap Bootstrap 4 + kelas `isp-`, ubah `isp-theme.css` dan komponen Blade (warna, font, radius, kartu, sidebar, topbar), tulis ulang `docs/ui/design-tokens.md` | Selesai |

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
| K1 | `tenants.plan` teks bebas (nama plan). `max_customers` dan `max_routers` diisi per tenant (bilangan bulat ≥ 0). Tidak ada katalog plan. | S2.5 |
| K2 | Batas plan: `Core\Services\TenantPlanLimits::createWithinLimit(PlanResource, hitung, buat)` mengunci baris tenant (`lockForUpdate`), menghitung lewat callback modul pemanggil, lalu menolak dengan `PlanLimitExceededException` (422, pesan di kunci `plan`). Modul Customer dan Network wajib membuat pelanggan dan router lewat servis ini. Menurunkan batas di bawah jumlah terpakai tetap boleh; hanya penambahan yang ditolak. | S2.5 |
| K3 | Tenant nonaktif, kedaluwarsa (`expired_at` lewat), atau terhapus: pengguna ditolak saat login (setelah password cocok, dengan alasan) dan sesinya diakhiri lewat `EnsureTenantIsAccessible` di grup `web` (JSON: 403). Pengguna `is_active = false` juga diakhiri sesinya. Superadmin tidak terpengaruh. Layanan pelanggan (RADIUS) tidak disentuh. | S2.5 |
| K4 | Pengguna tidak dihapus (tabel `users` tanpa `deleted_at`); diganti Nonaktifkan/Aktifkan (`is_active`). Tidak ada yang bisa menonaktifkan akunnya sendiri. Kolom `status` diisi `active` saat dibuat dan tidak diubah layar ini. | S2.5 |
| K5 | Parameter = editor key-value `settings` per `group`; `type` ∈ `string`, `integer`, `boolean` (nilai 0/1), `json`, nilai divalidasi sesuai tipe; grup dan kunci huruf kecil. Hapus permanen (tanpa `deleted_at`), hanya `core.delete`. | S2.5 |
| K6 | Pengguna bercabang hanya melihat dan mengubah cabangnya, tidak bisa membuat atau menghapus cabang. Area dan pengguna baru otomatis ke cabangnya. | S2.5 |
| K7 | Tenant baru dibuat dalam satu transaksi bersama 7 peran (`RbacProvisioner::provisionTenant`) dan admin pertama (Admin Cabang tanpa cabang). Pembuatan admin lewat `withoutTenantScope` (tercatat). Cabang utama tidak dibuat otomatis. | S2.5 |
| K8 | Superadmin mengelola tabel tenant global; cabang, area, pengguna, parameter hanya untuk tenant asalnya (tanpa pindah tenant). Layar ubah izin per peran (`core.role.manage`) belum dibuat; peran dipilih di form pengguna. | S2.5 |
| K9 | Catatan ² diterapkan apa adanya: peran hanya bisa diberikan bila semua izinnya dimiliki pemberi. Akibatnya Admin Cabang tidak bisa memberi peran Keuangan (memuat `billing.period.close`) maupun Superadmin. Peran target yang tidak boleh disentuh pemberi tetap dipertahankan saat diubah. | S2.5 |
| K10 | Kode cabang dan area disimpan huruf besar, unik per tenant termasuk baris yang sudah di-soft delete (mengikuti indeks database). Hapus cabang/area ditolak bila masih punya area, sub-area, atau pengguna, karena FK `RESTRICT` tidak berlaku untuk soft delete. Hanya satu cabang utama per tenant. Area induk harus di cabang yang sama dan tidak boleh membentuk siklus. | S2.5 |
| K11 | Setiap buat/ubah/hapus di layar Settings dicatat ke `audit_logs` lewat `AuditTrail` (hanya kolom yang berubah; `password`, `remember_token`, `api_password` tidak disalin). Baris audit milik tenant pemilik data (untuk tenant: tenant itu sendiri). | S2.5 |
| UI-H | `template.html` (di root proyek, dasbor contoh "MedCare") menggantikan `docs/ui/design-tokens.md` dan screenshot `docs/ui/admin-*.png` sebagai sumber tampilan admin. Yang diambil hanya bahasa visualnya (warna, font, radius, bentuk kartu, sidebar, topbar, tombol), bukan isi rumah sakitnya. `design-tokens.md` ditulis ulang di S2.6. Menggantikan UI-B untuk warna dan font. | 2026-12-02 (untuk S2.6) |
| UI-I | Tetap Bootstrap 4.6.2 dan kelas `isp-` (UI-A berlaku). Tailwind dari template tidak dipasang; tampilannya diterjemahkan ke `resources/css/isp-theme.css` dan komponen `x-isp.*`. | 2026-12-02 (untuk S2.6) |
| UI-J | Font DM Sans di-host sendiri lewat fontsource (bukan Google Fonts CDN), menggantikan Inter dan Plus Jakarta Sans. | 2026-12-02 (untuk S2.6) |
| UI-K | Warna utama template `#FF7214` dipakai untuk aksen, ikon, dan latar lembut. Tombol utama dan teks tautan memakai oranye gelap (sekitar `#C2410C`, kontras ±5,2:1 dengan putih), karena teks putih di atas `#FF7214` hanya ±2,7:1. `--primary-hover` biru `#0e4bd9` di template dianggap salah ketik, tidak dipakai. | 2026-12-02 (untuk S2.6) |
| UI-L | Elemen template tanpa fitur di aplikasi tetap tidak dibuat (UI-F): lonceng notifikasi, foto profil (tetap avatar inisial), kartu "Butuh Bantuan", grafik dan angka tren contoh. Tata letak mobile template yang terpotong tidak ditiru. | 2026-12-02 (untuk S2.6) |
| UI-M | Blok brand sidebar dan login memakai kotak oranye berikon Material `lan` seperti kotak logo template, dengan wordmark "ISP Core" dan nama tenant. Bukan logo ISP (UI-F tetap: logo tenant belum ada). | S2.6 |
| UI-N | Garis input `#8B95A3` (3:1) dan tombol hapus `#991B1B`, menyimpang dari template demi kontras. Pencarian topbar tetap berlatar abu-abu seperti template. Aksi baris tabel menjadi tombol ikon (ubah, nonaktifkan/aktifkan, hapus) dengan `title` dan teks `sr-only`. Tab Settings berbentuk pil, aktif berlatar gelap. | S2.6 |
| UI-O | Baris "Quick Insights" template diisi "Data ISP" di dasbor: jumlah cabang, area, dan pengguna aktif dari `CoreSummary` (data nyata, mengikuti cakupan cabang), hanya untuk pengguna dengan `core.view`. Kartu statistik Billing/Wallet tetap "Belum ada data"; grafik tidak dibuat (UI-L). | S2.6 |
| D7 | HTTPS Nginx lewat `NGINX_HTTPS=true` dan sertifikat di `docker/nginx/certs/` (tidak di-commit). Tanpa sertifikat, nginx berhenti dengan pesan jelas. | S1.4 |

## Dokumen yang Belum Sinkron

- Keputusan M1 menyebut relasi `tenant()` "lewat trait di app/Shared (S2.1)". Tidak dibuat di S2: `deptrac.yaml` (`Shared: ~`) melarang `app/Shared` memakai `Core\Models\Tenant`, dan batas modul tidak dilonggarkan. Perlu keputusan bila relasi itu masih dibutuhkan.
- Queue job belum membawa tenant aktif. Job yang memuat model ber-trait akan gagal tertutup sampai propagasi tenant dibuat di sesi job pertama.
- Turunan cabang belum disaring: tabel tanpa `branch_id` (mis. `invoices`, `payments` lewat `customers`) masih terlihat se-tenant oleh pengguna cabang. Ditangani di sesi modul masing-masing.
- Catatan ² `docs/rbac.md` sudah ditegakkan untuk penugasan peran dan akun Superadmin di layar Pengguna (S2.5, K9). Yang belum: batas yang sama saat mengubah izin peran dan larangan membuat peran tenant bernama `superadmin`; dibuat bersama layar kelola peran.
- Batas plan (K2) baru berupa servis. Modul Customer dan Network belum memanggilnya karena alur pembuatan pelanggan dan router belum ada. Hapus cabang/area juga belum memeriksa pemakaian oleh modul lain (mis. `customers.branch_id`).
- Locale aplikasi masih `en`. Pesan validasi Indonesia untuk form admin ada di `AdminFormRequest`; layar modul lain perlu memakai kelas itu atau berkas bahasa `lang/id` (belum diputuskan).
- Akun Superadmin seeder: `test@example.com` / `password` (dari factory, hanya pengembangan).
- `.env` lokal memakai nilai Docker sejak 2026-12-01 setelah S2.4 (`DB_HOST=postgres`, `DB_PASSWORD=secret`, `REDIS_HOST=redis`, `APP_URL=http://localhost:8080`), sehingga `http://localhost:8080` dan `docker compose exec app php artisan test` berjalan tanpa flag `-e`. Untuk kembali ke Homebrew, pakai nilai `.env.example`.
- Aset frontend: `npm run build` dijalankan di host (kontainer app tidak punya Node). `public/build` tidak di-commit.

- `docs/schema.md` tabel `nas`: `schema.sql` PostgreSQL resmi FreeRADIUS v3.2.x belum memuat `require_ma` dan `limit_proxy_state`. Kedua kolom tetap dibuat (nullable) sesuai `schema.md`. Tabel `nasreload` dari `schema.sql` tidak dibuat karena tidak ada di `schema.md`. Cocokkan lagi saat FreeRADIUS dipasang (S3.4).
- `users.email` unik global, dibawa dari migration bawaan Laravel; `schema.md` tidak menyebutnya.
- `docs/decisions.md`: P3 (username layanan) masih tertulis Terbuka, padahal sudah diputuskan di `docs/schema.md` keputusan 6 (unik global, tanpa realm).
- `docs/ui/design-tokens.md` ditulis ulang di S2.6 dari `template.html`; keputusan UI-B dan UI-C (indigo, Inter/Plus Jakarta Sans, warna badge lama) tidak berlaku lagi. `docs/decisions.md` P2 (warna tema) belum diperbarui ke oranye.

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
| 2026-12-02 | S2.5 | Rencana disetujui pemilik proyek dengan K1–K8. Tes baru `tests/Feature/Core/` (Tenant, TenantAccess, PlanLimit, Branch, Area, User, Setting) dengan Superadmin, Admin Cabang tanpa dan dengan cabang, Eksekutif, NOC, dan tamu; ditambah tes komponen form di `BladeComponentsTest`. Syarat Superadmin di `TenantPolicy::viewAny` sengaja dihapus: 3 tes merah, lalu dikembalikan. Temuan saat kerja: `pushMiddlewareToGroup` di router tertimpa sinkronisasi Kernel, jadi middleware didaftarkan lewat `HttpKernel::appendMiddlewareToGroup`; pesan aturan ukuran (`min`/`max`) harus berupa array per tipe. Aplikasi sungguhan: login, 11 halaman Settings 200, buat cabang/area/sub-area/pengguna/parameter lewat form dengan CSRF tercatat di `audit_logs`, hapus cabang terpakai ditolak dengan pesan. Screenshot Chrome headless (CDP) 1280 dan 390 px tanpa overflow horizontal dan tanpa error konsol; diperbaiki: legend fieldset, ukuran tombol Hapus, teks modal di dalam sel tabel, subnav membungkus di ponsel. `php artisan test` 230 lulus di kontainer, Pint dan Deptrac bersih, log Laravel kosong. |
| 2026-12-02 | S2.6 (rencana) | Pemilik proyek meminta tampilan diubah mengikuti `template.html` (Tailwind, DM Sans, oranye `#FF7214`). Konflik dengan UI-A, UI-B, dan `design-tokens.md` diajukan; diputuskan UI-H sampai UI-L. Pengerjaan di percakapan baru sesuai aturan satu sesi per percakapan. `template.html` di-commit sebagai sumber. Tanpa perubahan kode. |
| 2026-12-02 | S2.6 | Pemilik proyek meminta S2.6 dikerjakan di percakapan ini. Tema ulang selesai tanpa mengubah nama kelas `isp-` yang dipakai tes. Tes baru: `tests/Feature/Reporting/DashboardTest.php` (hitungan pintasan, cakupan cabang, NOC tanpa pintasan) dan tiga tes komponen di `BladeComponentsTest`. Screenshot Chrome headless (CDP) 1440 dan 390 px untuk dasbor, daftar dan form Settings, dialog hapus, login: tanpa overflow horizontal, tanpa error konsol; diperbaiki: tombol menu menyusut di ponsel. Kontras dihitung: `#C2410C` 5,2:1, `#6A7686` 4,6:1, `#8B95A3` 3,0:1 di atas putih. Catatan: audit mencatat Rina Wulandari (data dev) dinonaktifkan pukul 05:00 oleh Test User, bukan oleh skrip pemeriksaan (skrip hanya GET). `php artisan test` 236 lulus di kontainer, Pint dan Deptrac bersih, log Laravel kosong. |
| 2026-12-02 | S2.6 (lanjutan) | Atas permintaan "halaman setting lebih bagus": Ringkasan menjadi kartu statistik langganan (plan, batas, masa berlaku dengan sisa hari) dan kartu pintasan data inti (cabang, area, pengguna aktif, parameter; `CoreSummary` menghitung parameter). Tiap tab: header memuat nama bagian dan tombol tambah, tabel "Daftar …" dengan jumlah data dan kolom cari/filter di kepala tabel, kotak ikon atau avatar inisial (`x-isp.avatar`) di kolom pertama, badge peran dan status bertitik. Tab berikon. Form dua kolom per bagian dengan footer aksi; peran dipilih lewat grid kotak (`isp-choice`). Screenshot 1440 dan 390 px tanpa overflow dan tanpa error konsol. `php artisan test` 236 lulus, Pint bersih, log kosong. |
