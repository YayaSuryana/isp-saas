# Progress

Diperbarui: 2026-12-01

## Status Saat Ini

**Fase: S1.2 selesai. Kerangka modular monolith (9 modul + shared kernel) terpasang dengan cek batas modul Deptrac.**

- Kerangka Laravel 13.44.1 dengan Laravel Boost sudah di-commit (`f896527`). Isinya masih bawaan: migrasi `users`, `cache`, `jobs` dan `ExampleTest`. Belum ada modul, migrasi proyek, atau tes proyek.
- S1.1 dikerjakan di branch `sesi/s1-1-lingkungan-lokal`: `.env`/`.env.example` ke pgsql `isp_saas`, cache dan antrean ke Redis, tes memakai `isp_saas_test`, migration ekstensi PostGIS, endpoint `GET /health`.
- S1.2 dikerjakan di branch `sesi/s1-2-kerangka-modul`: `app/Shared` (shared kernel), 9 modul di `app/Modules` dengan service provider yang terdaftar otomatis (migration dan route modul ikut dimuat), `routes/api.php`, route contoh `GET /api/{modul}/ping`, Deptrac (`deptrac.yaml`) + `ArchitectureTest`, aturan modul di `.ai/rules/`.
- Sesi berikutnya: **S1.3**. Isinya belum ditetapkan di docs.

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
| S1.3 | Belum ditetapkan | Belum mulai |
| S1.4 | Docker Compose mulai dipakai, PostgreSQL 18 + PostGIS (dari `docs/decisions.md`); isi nilai Docker di `.env.example` | Belum mulai |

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
| M1 | Relasi Eloquent antar modul (misalnya model Customer `belongsTo` Tenant di Core) dilarang Deptrac. Model Tenant dipindah ke `app/Shared`, atau relasi lintas modul diganti panggilan Service? | `.ai/rules/modules.md`, `deptrac.yaml` | Migrasi dan model pertama yang merujuk tabel modul lain |
| Q4 | Permission global (spatie teams) cukup, atau tenant boleh membuat permission sendiri? | `docs/schema.md` | Migrasi RBAC |

## Dokumen yang Belum Sinkron

- `docs/decisions.md`: P3 (username layanan) masih tertulis Terbuka, padahal sudah diputuskan di `docs/schema.md` keputusan 6 (unik global, tanpa realm).

## Log

| Tanggal | Sesi | Hasil |
|---|---|---|
| 2026-12-01 | Perencanaan | `scope.md`, `decisions.md`, `schema.md`, `BACKLOG.md`, `design-tokens.md` dibuat. Belum ada kode dan belum ada tes. |
| 2026-12-01 | Perencanaan | Semua dokumen perencanaan, `CLAUDE.md`, dan konfigurasi Boost di-commit. Kerangka Laravel 13 di-commit. Branch `sesi/s1-1-lingkungan-lokal` dibuat. |
| 2026-12-01 | S1.1 | PostgreSQL 18 (Homebrew) + PostGIS 3.7.0 dan Redis berjalan. Database `isp_saas` dan `isp_saas_test` dibuat. `php artisan migrate` berhasil, `php artisan test` 4 lulus, `curl /health` 200 `{"database":"ok","postgis_version":"3.7.0","redis":"ok"}`. Log bersih. |
| 2026-12-01 | S1.2 | `deptrac/deptrac` 4.7.2 ditambahkan (dev). `php artisan route:list --path=api` menampilkan 9 route ping. Pelanggaran sengaja (Billing memakai `Customer\Models\ProbeModel`) membuat `ArchitectureTest` merah; lewat `Customer\Services` hijau; pelanggaran dihapus. `php artisan test` 16 lulus. Log bersih. |
