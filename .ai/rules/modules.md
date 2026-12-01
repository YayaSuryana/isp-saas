# Aturan Modul

Sumber: `docs/_sumber/arsitektur.md` (Tabel 4 dan bagian Batas modul), `docs/decisions.md` (pola arsitektur).

## Struktur

- Shared kernel di `app/Shared`: kelas yang dipakai semua modul. `app/Shared` tidak boleh bergantung pada modul mana pun.
- 9 modul di `app/Modules/<Modul>`: Core (Tenant dan RBAC), Customer, Billing, Wallet, Network (termasuk RADIUS), Device (ONT dan Inventory), Helpdesk (termasuk notifikasi), Gis, Reporting.
- Isi tiap modul:
  - `Models/`: model Eloquent milik modul. Hanya dipakai di dalam modul itu.
  - `Services/`: satu-satunya API publik modul untuk modul lain.
  - `Http/`: controller dan request modul.
  - `Database/Migrations/`: migration tabel milik modul. Dimuat otomatis.
  - `Providers/<Modul>ServiceProvider.php`: turunan `App\Shared\Providers\ModuleServiceProvider`. Terdaftar otomatis lewat `ModulesServiceProvider`, tidak perlu ditulis di `bootstrap/providers.php`.
  - `Routes/api.php`: route modul, otomatis di bawah `/api/{slug}` dengan nama `{slug}.*`.
  - `Routes/web.php` (opsional): route web modul dengan middleware `web`, tanpa prefix dan tanpa awalan nama.
- Route fitur dilindungi middleware `permission:<modul>.<aksi>` (nama dari `App\Modules\Core\Rbac\RoleMatrix`, lihat `docs/rbac.md`). Model dengan kolom `branch_id` memakai `BelongsToBranch` di samping `BelongsToTenant`.
- `routes/api.php` hanya untuk route API yang bukan milik satu modul.

## Batas modul

- Setiap modul hanya menulis tabel miliknya.
- Modul lain hanya boleh dipakai lewat `App\Modules\<Modul>\Services\*`. Memakai `Models`, `Http`, atau bagian lain modul lain dilarang.
- Aturan ini diperiksa Deptrac (`deptrac.yaml`) lewat `tests/Feature/ArchitectureTest.php`. Jangan melonggarkan `deptrac.yaml` untuk meloloskan pelanggaran.
- Modul baru harus ditambahkan ke `deptrac.yaml` (tiga layer: `<Modul>Models`, `<Modul>Services`, `<Modul>Internal`) dan ke daftar modul di `tests/Feature/ModulePingTest.php` serta `tests/Feature/ModuleRegistrationTest.php`.
