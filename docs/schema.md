# Skema Basis Data

Sumber kolom: `docs/_sumber/lkp.md` bagian 4 (Model Relasional). Nama tabel, nama kolom, dan urutan kolom LKP dipertahankan, kecuali yang diubah oleh bagian Keputusan di akhir dokumen.

Pengelompokan modul mengikuti Laporan P12 (`docs/_sumber/arsitektur.md`, Tabel 4): Core, Customer, Billing, Wallet, Network, Device, Helpdesk, Gis, Reporting.

Penanda:
- **[TAMBAHAN]** = tabel atau kolom yang tidak ada di LKP bagian 4, ditambahkan lewat bagian Keputusan.

Konvensi tipe (PostgreSQL):
- PK `id` = `bigint` (auto increment), `*_id` = `bigint`.
- Uang = `decimal(15,2)`. Persentase = `decimal(5,2)`.
- Lokasi = `geography(Point,4326)`.
- Alamat IP = `inet`, MAC = `macaddr`, data bebas = `jsonb`.
- Tabel RADIUS memakai tipe dari skema PostgreSQL standar FreeRADIUS 3.2 (`raddb/mods-config/sql/main/postgresql/schema.sql`), ditambah `tenant_id`.
- `created_at`, `updated_at`, `deleted_at` = `timestamp`, ditulis dalam satu baris di akhir tabel.
- Setiap `tenant_id` adalah FK → `tenants.id`.
- Semua tabel punya `tenant_id`, kecuali:
  - `tenants` (tabel induk tenant);
  - `permissions` dan `role_has_permissions`, yang berlaku global sesuai struktur spatie/laravel-permission mode teams; tenant diisolasi lewat `roles.tenant_id` dan tabel `model_has_*`;
  - tabel framework Laravel (`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`), yang ditulis Laravel sendiri dan tidak menyimpan data bisnis tenant.
- `tenant_id` boleh NULL hanya di `roles` (role global), `radacct`, dan `radpostauth` (diisi trigger).
- Kolom kode bisnis (`code`, `invoice_number`) unik per tenant: indeks unik `(tenant_id, code)`. Username unik global.

## 1. Core

**tenants**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| name | varchar(255) | |
| domain | varchar(255) | |
| owner_name | varchar(255) | |
| owner_email | varchar(255) | |
| owner_phone | varchar(20) | |
| address | text | |
| city | varchar(100) | |
| province | varchar(100) | |
| postal_code | varchar(10) | |
| logo | varchar(255) | |
| favicon | varchar(255) | |
| plan | varchar(50) | |
| max_customers | integer | |
| max_routers | integer | |
| is_active | boolean | |
| expired_at | timestamp | |
| data | jsonb | |
| created_at, updated_at, deleted_at | timestamp | |

**branches**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| name | varchar(255) | |
| code | varchar(50) | unik per tenant |
| address | text | |
| city | varchar(100) | |
| phone | varchar(20) | |
| email | varchar(255) | |
| is_active | boolean | |
| is_main | boolean | |
| created_at, updated_at, deleted_at | timestamp | |

**areas**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| branch_id | bigint | FK → branches.id |
| parent_id | bigint | FK → areas.id |
| name | varchar(255) | |
| code | varchar(50) | unik per tenant |
| description | text | |
| is_active | boolean | |
| created_at, updated_at, deleted_at | timestamp | |

**users**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| branch_id | bigint | FK → branches.id |
| area_id | bigint | FK → areas.id |
| name | varchar(255) | |
| email | varchar(255) | |
| phone | varchar(20) | |
| avatar | varchar(255) | |
| address | text | |
| status | varchar(20) | |
| is_active | boolean | |
| email_verified_at | timestamp | |
| password | varchar(255) | |
| remember_token | varchar(100) | |
| last_login_at | timestamp | |
| last_login_ip | inet | |
| created_at, updated_at | timestamp | |

Definisi ini menggantikan tabel `users` dari migration bawaan Laravel (`0001_01_01_000000_create_users_table.php`) saat migration ditulis.

**settings**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| group | varchar(100) | |
| key | varchar(100) | |
| value | text | |
| type | varchar(20) | |
| is_public | boolean | |
| created_at, updated_at | timestamp | |

### RBAC [TAMBAHAN]

Struktur mengikuti `spatie/laravel-permission` dengan fitur teams aktif dan `team_foreign_key = tenant_id`.

**roles** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint, NULL | FK → tenants.id |
| name | varchar(255) | |
| guard_name | varchar(255) | |
| created_at, updated_at | timestamp | |

Indeks unik `(tenant_id, name, guard_name)`. `tenant_id` NULL = role global.

**permissions** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| name | varchar(255) | |
| guard_name | varchar(255) | |
| created_at, updated_at | timestamp | |

Indeks unik `(name, guard_name)`. Tanpa `tenant_id`, sesuai struktur spatie teams (lihat Q4, sudah diputuskan).

**model_has_roles** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| role_id | bigint | PK, FK → roles.id |
| model_type | varchar(255) | PK |
| model_id | bigint | PK |
| tenant_id | bigint | PK, FK → tenants.id |

**model_has_permissions** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| permission_id | bigint | PK, FK → permissions.id |
| model_type | varchar(255) | PK |
| model_id | bigint | PK |
| tenant_id | bigint | PK, FK → tenants.id |

**role_has_permissions** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| permission_id | bigint | PK, FK → permissions.id |
| role_id | bigint | PK, FK → roles.id |

Tenant sudah terikat lewat `roles.tenant_id`.

### Audit Trail [TAMBAHAN]

**audit_logs** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| user_id | bigint, NULL | FK → users.id |
| action | varchar(50) | |
| auditable_type | varchar(255) | |
| auditable_id | bigint | |
| old_values | jsonb | |
| new_values | jsonb | |
| ip_address | inet | |
| user_agent | text | |
| created_at | timestamp | |

Append-only:
- Tidak ada `updated_at` dan `deleted_at`.
- Trigger `BEFORE UPDATE OR DELETE` menolak setiap perubahan.
- FK tanpa `ON DELETE CASCADE`.
- `user_id` NULL untuk aksi sistem (job, scheduler).

### Peringatan Sistem [TAMBAHAN]

**system_alerts** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| type | varchar(50) | |
| title | varchar(255) | |
| dedup_key | varchar(255) | unik per tenant selama terbuka |
| context | jsonb, NULL | |
| error | text, NULL | |
| failed_job_uuid | uuid, NULL | UUID di `failed_jobs` |
| occurrences | integer | |
| last_seen_at | timestamp | |
| resolved_at | timestamp, NULL | |
| resolved_by | bigint, NULL | FK → users.id |
| resolution | varchar(20), NULL | |
| created_at, updated_at | timestamp | |

- Peringatan untuk NOC di System Status (keputusan ISO-F): job yang gagal setelah semua percobaan. `type`: `router_disconnect`, `radius_sync`, `isolation`, `restoration`.
- Indeks unik parsial `(tenant_id, dedup_key) WHERE resolved_at IS NULL`: kegagalan berulang menambah `occurrences` dan memperbarui `failed_job_uuid` ke kegagalan terakhir.
- `resolution`: `retried` (job diantre ulang lewat `queue:retry`) atau `dismissed`.

### Tabel Framework Laravel [TAMBAHAN]

Diambil dari migration bawaan Laravel di `database/migrations`, tipe ditulis dalam padanan PostgreSQL. Tabel ini tidak memakai `tenant_id`.

**password_reset_tokens** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| email | varchar(255) | PK |
| token | varchar(255) | |
| created_at | timestamp, NULL | |

**sessions** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | varchar(255) | PK |
| user_id | bigint, NULL | FK → users.id |
| ip_address | varchar(45), NULL | |
| user_agent | text, NULL | |
| payload | text | |
| last_activity | integer | |

**cache** dan **cache_locks** [TAMBAHAN]

| Tabel | Kolom |
|---|---|
| cache | key varchar(255) PK, value text, expiration bigint |
| cache_locks | key varchar(255) PK, owner varchar(255), expiration bigint |

**jobs** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| queue | varchar(255) | |
| payload | text | |
| attempts | smallint | |
| reserved_at | integer, NULL | |
| available_at | integer | |
| created_at | integer | |

Queue utama memakai Redis (KAK Bab III). Tabel `jobs` hanya terpakai bila driver `database` dipakai, misalnya saat pengembangan lokal.

**job_batches** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | varchar(255) | PK |
| name | varchar(255) | |
| total_jobs | integer | |
| pending_jobs | integer | |
| failed_jobs | integer | |
| failed_job_ids | text | |
| options | text, NULL | |
| cancelled_at | integer, NULL | |
| created_at | integer | |
| finished_at | integer, NULL | |

Dipakai `Bus::batch()` untuk broadcast GAMAS bertahap.

**failed_jobs** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| uuid | varchar(255) | unik |
| connection | varchar(255) | |
| queue | varchar(255) | |
| payload | text | |
| exception | text | |
| failed_at | timestamp | |

## 2. Customer

**customers**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| code [TAMBAHAN] | varchar(50) | unik per tenant (CUST-xxxxx) |
| branch_id | bigint | FK → branches.id |
| area_id | bigint | FK → areas.id |
| name | varchar(255) | |
| email | varchar(255) | |
| phone | varchar(20) | |
| address | text | |
| identity_type | varchar(20) | |
| identity_number | varchar(50) | |
| status | varchar(20) | |
| created_at, updated_at, deleted_at | timestamp | |

**internet_services**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| code [TAMBAHAN] | varchar(50) | unik per tenant (SV-xx) |
| customer_id | bigint | FK → customers.id |
| router_id | bigint | FK → routers.id |
| profile_id | bigint | FK → router_profiles.id |
| billing_package_id | bigint | FK → billing_packages.id |
| service_type | varchar(20) | |
| username | varchar(64) | unik global |
| password | varchar(253) | |
| static_ip | inet | |
| mac_address | macaddr | |
| billing_cycle | varchar(20) | |
| status | varchar(20) | |
| installed_at | timestamp | |
| created_at, updated_at | timestamp | |

### Portal Pelanggan [TAMBAHAN]

**customer_accounts** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| customer_id | bigint | FK → customers.id; unik |
| password | varchar(255), NULL | hash; NULL sampai pelanggan mengatur kata sandi |
| remember_token | varchar(100), NULL | |
| last_login_at | timestamp, NULL | |
| last_login_ip | inet, NULL | |
| created_at, updated_at | timestamp | |

- Akun login portal, satu per pelanggan, guard `customer` terpisah dari `users` (PRT-A, PRT-B). Login di `/login` yang sama dengan staf memakai email atau ID pelanggan (`customers.code`). Pelanggan berstatus `terminated` tidak bisa masuk.
- Dibuat saat pelanggan pertama kali meminta tautan "Atur/Lupa kata sandi" (PRT-C), atau oleh DemoSeeder.

**customer_password_reset_tokens** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| customer_account_id | bigint | PK, FK → customer_accounts.id |
| tenant_id | bigint | FK → tenants.id |
| token | varchar(255) | hash token |
| created_at | timestamp | |

- Satu token aktif per akun, berlaku 60 menit, sekali pakai. Dikirim ke email pelanggan, atau WhatsApp bila email kosong; `notification_logs` mencatat isi pesan tanpa tautan.

## 3. Billing

**billing_packages**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| name | varchar(255) | |
| category [TAMBAHAN] | varchar(20) | |
| price | decimal(15,2) | |
| tax_percentage | decimal(5,2) | |
| created_at, updated_at, deleted_at | timestamp | |

`category`: `ftth` atau `dedicated`. Pendapatan hotspot tidak memakai paket ini; sumbernya penjualan voucher (`voucher_batches.total_price`).

**invoices**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| customer_id | bigint | FK → customers.id |
| internet_service_id | bigint | FK → internet_services.id |
| invoice_number | varchar(50) | unik per tenant (INV-...) |
| period_month | smallint | |
| period_year | smallint | |
| period_start [TAMBAHAN] | date | |
| period_end [TAMBAHAN] | date | |
| subtotal | decimal(15,2) | |
| tax | decimal(15,2) | |
| discount | decimal(15,2) | |
| penalty [TAMBAHAN] | decimal(15,2) | |
| total | decimal(15,2) | |
| status | varchar(20) | |
| due_date | date | |
| paid_at | timestamp | |
| created_at, updated_at, deleted_at | timestamp | |

- `total` = `subtotal` + `tax` + `penalty` − `discount`. Aturan denda disimpan di `settings`.
- `period_start` dan `period_end` menampilkan rentang tagihan prorate. Untuk tagihan bulan penuh, keduanya awal dan akhir bulan.
- Indeks unik `(internet_service_id, period_year, period_month)` [TAMBAHAN]: satu invoice per layanan per periode, sehingga job tagihan yang berjalan dua kali tidak menggandakan. Invoice dibatalkan lewat status, tidak dihapus.
- `status`: `unpaid`, `paid`, `cancelled`. "Terlambat" tidak disimpan; dihitung dari `due_date`.
- Aturan tagihan per tenant di `settings` grup `billing` (dibaca `App\Modules\Billing\Services\BillingSettings`; nilai tidak valid memakai bawaan dan dicatat di log):

| Key | Bawaan | Arti |
|---|---|---|
| `timezone` | `Asia/Jakarta` | Zona waktu tanggal periode, jatuh tempo, dan keterlambatan |
| `due_day` | `10` | Tanggal jatuh tempo invoice bulan penuh (1–28) |
| `first_invoice_due_days` | `7` | Jatuh tempo paling cepat sekian hari setelah terbit (invoice prorate pertama) |
| `penalty_type` | `fixed` | `fixed` (sekali), `per_day` (per hari setelah tenggang), `percent` (persen subtotal, sekali) |
| `penalty_amount` | `0` | Rupiah bulat tanpa titik (`15000`), atau persen 0–100 untuk `percent` (`2.5`). `0` = tanpa denda |
| `penalty_max` | `0` | Batas denda, rupiah bulat. `0` = tanpa batas |
| `penalty_grace_days` | `3` | Hari setelah jatuh tempo tanpa denda |

**payments**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| invoice_id | bigint | FK → invoices.id |
| cash_account_id [TAMBAHAN] | bigint, NULL | FK → cash_accounts.id |
| received_by [TAMBAHAN] | bigint, NULL | FK → users.id |
| amount | decimal(15,2) | |
| payment_method | varchar(50) | |
| gateway [TAMBAHAN] | varchar(50) | |
| reference_number | varchar(100) | |
| status | varchar(20) | |
| paid_at | timestamp | |
| gateway_response | jsonb | |
| notes [TAMBAHAN] | text | |
| created_at, updated_at | timestamp | |

- Indeks unik `(tenant_id, gateway, reference_number)` mencegah webhook ganda tercatat dua kali.
- `gateway` berisi nama payment gateway, atau `manual` untuk pembayaran di kasir, sehingga tidak pernah NULL dan indeks unik tetap berlaku.
- `received_by` NULL untuk pembayaran dari webhook.
- `status`: `success` (hanya pembayaran yang benar-benar diterima yang dicatat). Satu invoice boleh punya beberapa pembayaran (cicilan); invoice menjadi `paid` saat jumlahnya mencapai `total`.
- Kasir: `amount` = yang dibukukan (paling banyak sisa tagihan); uang yang diserahkan dan kembalian di `gateway_response.kasir` (`tendered`, `change`); `payment_method` `tunai` atau `transfer` menurut akun kas. Gateway: `amount` = uang yang masuk; kelebihan ditandai di `notes`.
- `gateway_response` tidak pernah memuat data kartu (dibersihkan `CardDataRedactor`).

**payment_webhook_logs** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| gateway | varchar(50) | |
| reference_number | varchar(100), NULL | indeks `(tenant_id, gateway, reference_number)` |
| signature_valid | boolean | |
| http_status | smallint | |
| payload | text | |
| headers | jsonb, NULL | |
| result | varchar(20) | |
| payment_id | bigint, NULL | FK → payments.id |
| error | text, NULL | |
| created_at | timestamp | |

- Setiap webhook payment gateway yang diterima, apa pun hasilnya. Append-only (trigger menolak UPDATE dan DELETE), seperti `audit_logs`.
- `payload` adalah body mentah tanpa field kartu (kunci `*card*`, `cvv`, `expiry`, dan sejenisnya dibuang; deret 13–19 angka disamarkan). `headers` tanpa `Authorization` dan cookie.
- `result`: `recorded`, `duplicate`, `ignored` (status bukan `paid`), `rejected` (tanda tangan salah, 401), `error` (isi tak terbaca atau invoice tidak dikenal, 422).

**payment_charges** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| invoice_id | bigint | FK → invoices.id; indeks `(invoice_id, status)` |
| gateway | varchar(50) | |
| reference | varchar(100) | unik `(tenant_id, gateway, reference)` |
| amount | decimal(15,2) | |
| payment_url | varchar(2048) | |
| status | varchar(20) | `pending`, `paid`, `expired` |
| expires_at | timestamp | |
| created_at, updated_at | timestamp | |

- Tagihan yang dibuat di payment gateway saat pelanggan menekan Bayar di portal (PRT-E). Satu tagihan `pending` per invoice: dipakai ulang selama nominal sama dan masih berlaku lebih dari 10 menit, selain itu yang lama ditandai `expired` dan dibuat yang baru (berlaku 24 jam).
- Menjadi `paid` saat webhook yang sama dicatat `PaymentService::recordGateway`. Invoice tetap lunas lewat `payments`, bukan lewat tabel ini.

### Isolir Otomatis [TAMBAHAN]

**isolation_runs** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| run_date | date | unik `(tenant_id, run_date)` |
| isolations_queued | integer | |
| restorations_queued | integer | |
| created_at, updated_at | timestamp | |

- Satu putaran isolir harian per tenant per tanggal lokal (zona tagihan tenant), keputusan ISO-C.

**reminder_runs** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| run_date | date | unik `(tenant_id, run_date)` |
| created_at, updated_at | timestamp | |

- Satu putaran pengingat tagihan harian per tenant per tanggal lokal (NTF-F).

**service_isolations** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| internet_service_id | bigint | FK → internet_services.id |
| customer_id | bigint | FK → customers.id |
| invoice_ids | jsonb | invoice yang menunggak saat diisolir |
| isolated_at | timestamp | |
| restored_at | timestamp, NULL | |
| restore_reason | varchar(20), NULL | `paid`, `reconcile`, `manual` |
| created_at, updated_at | timestamp | |

- Isolir yang dibuat sistem (keputusan ISO-D). Isolir manual tidak punya baris, jadi pembayaran tidak membukanya.
- Indeks unik parsial `(internet_service_id) WHERE restored_at IS NULL`: paling banyak satu isolir terbuka per layanan.
- Sumber kebenaran status tetap `internet_services.status` (ISO-A).

### Buku Kas [TAMBAHAN]

Kolom diambil dari form LKP bagian 2 (View Akun Kas, View Transaksi Kas, daftar Kategori).

**finance_categories** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| name | varchar(255) | |
| type | varchar(20) | |
| is_system | boolean | |
| created_at, updated_at | timestamp | |

`type`: `income` (Pemasukan) atau `expense` (Pengeluaran).

**cash_accounts** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| branch_id | bigint | FK → branches.id |
| name | varchar(255) | |
| bank_name | varchar(100) | |
| account_number | varchar(50) | |
| balance | decimal(15,2) | |
| is_default | boolean | |
| is_active | boolean | |
| created_at, updated_at | timestamp | |

**cash_transactions** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| cash_account_id | bigint | FK → cash_accounts.id |
| finance_category_id | bigint | FK → finance_categories.id |
| type | varchar(20) | |
| amount | decimal(15,2) | |
| description | text | |
| reference_type [TAMBAHAN] | varchar(255), NULL | |
| reference_id [TAMBAHAN] | bigint, NULL | |
| created_by [TAMBAHAN] | bigint, NULL | FK → users.id |
| created_at, updated_at | timestamp | |

`reference_type` + `reference_id` menunjuk sumber transaksi (`payments`, `wallet_transactions`), agar pemasukan kas bisa direkonsiliasi dengan tagihan dan top-up.

## 4. Wallet

**hotspot_profiles**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| router_id | bigint | FK → routers.id |
| name | varchar(255) | |
| price | decimal(15,2) | |
| reseller_price | decimal(15,2) | |
| shared_users | integer | |
| rate_limit | varchar(100) | |
| validity_minutes | integer | |
| created_at, updated_at | timestamp | |

**reseller_wallets**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| code [TAMBAHAN] | varchar(50) | unik per tenant (RSL-xxx) |
| user_id | bigint | FK → users.id, unik |
| balance | decimal(15,2) | |
| created_at, updated_at | timestamp | |

- Satu wallet per reseller (`user_id` unik), sehingga mengunci satu baris wallet dengan `lockForUpdate()` cukup untuk menahan pemotongan bersamaan.
- `balance` tidak boleh negatif (`CHECK (balance >= 0)`). Tidak ada limit kredit.

**wallet_transactions**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| code [TAMBAHAN] | varchar(50) | unik per tenant (TRX-WLT-xxxx) |
| wallet_id | bigint | FK → reseller_wallets.id |
| type | varchar(20) | |
| amount | decimal(15,2) | |
| balance_after [TAMBAHAN] | decimal(15,2) | |
| description | text | |
| reference_type [TAMBAHAN] | varchar(255), NULL | |
| reference_id [TAMBAHAN] | bigint, NULL | |
| idempotency_key [TAMBAHAN] | varchar(100) | unik |
| created_by [TAMBAHAN] | bigint, NULL | FK → users.id |
| created_at, updated_at | timestamp | |

Append-only, sama seperti `audit_logs`:
- Baris hanya ditulis saat transaksi berhasil, dalam DB transaction yang sama dengan perubahan `reseller_wallets.balance`. Tidak ada kolom status.
- Trigger `BEFORE UPDATE OR DELETE` menolak setiap perubahan. Koreksi ditulis sebagai baris baru berlawanan arah.
- `balance_after` = saldo wallet setelah baris ini. Rekonsiliasi: `reseller_wallets.balance` = `balance_after` baris terakhir = jumlah seluruh mutasi.
- `idempotency_key` mencegah permintaan yang sama (klik ganda, retry) memotong saldo dua kali.
- `reference_type` + `reference_id` menunjuk sumber: `voucher_batches` untuk debit, `cash_transactions` atau `payments` untuk top-up.

**voucher_batches**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| user_id | bigint | FK → users.id |
| hotspot_profile_id | bigint | FK → hotspot_profiles.id |
| qty | integer | |
| total_price | decimal(15,2) | |
| created_at, updated_at | timestamp | |

**vouchers**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| batch_id | bigint | FK → voucher_batches.id |
| username | varchar(64) | unik global |
| password | varchar(253) | |
| status | varchar(20) | |
| used_at [TAMBAHAN] | timestamp, NULL | |
| created_at, updated_at | timestamp | |

`used_at` diisi job terjadwal dari `acctstarttime` sesi pertama voucher di `radacct`.

## 5. Network

**routers**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| branch_id | bigint | FK → branches.id |
| area_id | bigint | FK → areas.id |
| name | varchar(255) | |
| ip_address | inet | |
| api_port | integer | |
| api_user | varchar(100) | |
| api_password | text | |
| status | varchar(20) | |
| last_sync_at | timestamp | |
| last_ping_at | timestamp | |
| stats | jsonb | |
| created_at, updated_at, deleted_at | timestamp | |

**router_profiles**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| router_id | bigint | FK → routers.id |
| mikrotik_id | varchar(50) | |
| name | varchar(255) | |
| type | varchar(20) | |
| local_address | varchar(100) | |
| remote_address | varchar(100) | |
| rate_limit | varchar(100) | |
| is_active | boolean | |
| raw_data | jsonb | |
| created_at, updated_at | timestamp | |

**ip_pools**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| router_id | bigint | FK → routers.id |
| mikrotik_id | varchar(50) | |
| name | varchar(255) | |
| ranges | text | |
| next_pool | varchar(100) | |
| created_at, updated_at | timestamp | |

### FreeRADIUS (Native)

Tidak ada FK dari tabel RADIUS ke `internet_services` atau `vouchers`. FreeRADIUS menghubungkan lewat `username`. Query bawaan FreeRADIUS (`queries.conf`) tidak diubah.

Pengisian `tenant_id`:
- `radcheck`, `radreply`, `radgroupcheck`, `radgroupreply`, `radusergroup`, `nas`: diisi Laravel saat provisioning.
- `radacct` dan `radpostauth`: diisi trigger `BEFORE INSERT` (lihat di bawah `radacct`).

**radcheck** dan **radreply** (struktur sama)

| Kolom | Tipe | Kunci |
|---|---|---|
| id | serial | PK |
| tenant_id | bigint | FK → tenants.id |
| username | text | |
| attribute | text | |
| op | varchar(2) | |
| value | text | |

**radgroupcheck** [TAMBAHAN] dan **radgroupreply** (struktur sama)

| Kolom | Tipe | Kunci |
|---|---|---|
| id | serial | PK |
| tenant_id | bigint | FK → tenants.id |
| groupname | text | |
| attribute | text | |
| op | varchar(2) | |
| value | text | |

`radgroupcheck` dibaca query bawaan FreeRADIUS begitu user masuk grup, jadi tabelnya harus ada walaupun kosong.

**radusergroup**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | serial | PK |
| tenant_id | bigint | FK → tenants.id |
| username | text | |
| groupname | text | |
| priority | integer | |

**radacct** (skema standar FreeRADIUS penuh)

| Kolom | Tipe | Kunci |
|---|---|---|
| radacctid | bigserial | PK |
| tenant_id | bigint, NULL | FK → tenants.id |
| acctsessionid | text | |
| acctuniqueid | text | unik (bawaan FreeRADIUS) |
| username | text | |
| realm | text | |
| nasipaddress | inet | |
| nasportid | text | |
| nasporttype | text | |
| acctstarttime | timestamptz | |
| acctupdatetime | timestamptz | |
| acctstoptime | timestamptz | |
| acctinterval | bigint | |
| acctsessiontime | bigint | |
| acctauthentic | text | |
| connectinfo_start | text | |
| connectinfo_stop | text | |
| acctinputoctets | bigint | |
| acctoutputoctets | bigint | |
| calledstationid | text | |
| callingstationid | text | |
| acctterminatecause | text | |
| servicetype | text | |
| framedprotocol | text | |
| framedipaddress | inet | |
| framedipv6address [TAMBAHAN] | inet | |
| framedipv6prefix [TAMBAHAN] | inet | |
| framedinterfaceid [TAMBAHAN] | text | |
| delegatedipv6prefix [TAMBAHAN] | inet | |
| class [TAMBAHAN] | text | |

Trigger `BEFORE INSERT` mengisi `tenant_id` dari `internet_services.tenant_id` dengan mencocokkan `username`. Bila username tidak ditemukan, `tenant_id` tetap NULL dan baris tetap tersimpan. Indeks bawaan skema FreeRADIUS dipakai apa adanya. Daftar kolom perlu dicocokkan dengan `schema.sql` dari versi FreeRADIUS yang terpasang.

**radpostauth** [TAMBAHAN] (skema standar FreeRADIUS)

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigserial | PK |
| tenant_id | bigint, NULL | FK → tenants.id |
| username | text | |
| pass | text | |
| reply | text | |
| calledstationid | text | |
| callingstationid | text | |
| authdate | timestamptz | |
| class | text | |

Konfigurasi bawaan FreeRADIUS menulis setiap percobaan login ke tabel ini. `tenant_id` diisi trigger yang sama dengan `radacct`.

**nas** [TAMBAHAN] (skema standar FreeRADIUS)

| Kolom | Tipe | Kunci |
|---|---|---|
| id | serial | PK |
| tenant_id | bigint | FK → tenants.id |
| router_id [TAMBAHAN] | bigint | FK → routers.id, unik |
| nasname | text | |
| shortname | text | |
| type | text | |
| ports | integer | |
| secret | text | |
| server | text | |
| community | text | |
| description | text | |
| require_ma | text | |
| limit_proxy_state | text | |

- Router didaftarkan sebagai RADIUS client dari database (`read_clients = yes`). Sumbernya `routers`: Laravel menulis atau memperbarui baris `nas` setiap router ditambah atau diubah; `nasname` = `routers.ip_address`.
- `secret` dibuat Laravel dan disimpan sebagai teks biasa, karena FreeRADIUS membacanya langsung.
- `require_ma` dan `limit_proxy_state` ada di FreeRADIUS 3.2.5 ke atas.
- **Rencana operasional:** FreeRADIUS hanya membaca tabel `nas` saat start. Setiap router baru ditambahkan atau secret diubah, FreeRADIUS perlu di-reload (misalnya job yang menjalankan `docker compose restart freeradius` atau mengirim HUP). Tanpa reload, router baru ditolak.

## 6. Device

**brands** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| name | varchar(255) | |
| created_at, updated_at, deleted_at | timestamp | |

**products**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| brand_id | bigint | FK → brands.id |
| name | varchar(255) | |
| type | varchar(50) | |
| has_serial_number | boolean | |
| created_at, updated_at, deleted_at | timestamp | |

**inventory_items**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| branch_id | bigint | FK → branches.id |
| product_id | bigint | FK → products.id |
| serial_number | varchar(100) | |
| mac_address | macaddr | |
| status | varchar(20) | |
| qty | integer | |
| created_at, updated_at, deleted_at | timestamp | |

**item_assignments**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| inventory_item_id | bigint | FK → inventory_items.id |
| internet_service_id | bigint | FK → internet_services.id |
| assigned_at | timestamp | |
| returned_at | timestamp | |
| notes | text | |
| created_at, updated_at | timestamp | |

**acs_devices**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| customer_id | bigint | FK → customers.id |
| internet_service_id [TAMBAHAN] | bigint, NULL | FK → internet_services.id |
| genieacs_id [TAMBAHAN] | varchar(255) | unik global |
| serial_number | varchar(100) | |
| mac_address | macaddr | |
| vendor | varchar(100) | |
| product_class | varchar(100) | |
| software_version | varchar(100) | |
| last_inform_at [TAMBAHAN] | timestamp, NULL | |
| created_at, updated_at | timestamp | |

- `genieacs_id` = ID perangkat di GenieACS (`_id`), dipakai untuk ubah SSID/password dan reboot. Unik global karena satu instance GenieACS melayani semua tenant.
- `last_inform_at` = waktu terakhir perangkat menghubungi ACS, dasar status online/offline.

## 7. Helpdesk

Notifikasi (pengingat tagihan, kwitansi, broadcast GAMAS) dijalankan lewat queue job dan dicatat di `notification_logs`.

**ticket_categories**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| name | varchar(255) | |
| description | text | |
| created_at, updated_at, deleted_at | timestamp | |

**tickets**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| code [TAMBAHAN] | varchar(50) | unik per tenant |
| branch_id | bigint | FK → branches.id |
| customer_id | bigint | FK → customers.id |
| category_id | bigint | FK → ticket_categories.id |
| assigned_to | bigint | FK → users.id |
| subject | varchar(255) | |
| description | text | |
| priority | varchar(20) | |
| status | varchar(20) | |
| field_status [TAMBAHAN] | varchar(20), NULL | status lapangan teknisi (S4.7) |
| due_at [TAMBAHAN] | timestamp, NULL | batas SLA |
| gamas_id [TAMBAHAN] | bigint, NULL | FK → gamas.id |
| resolved_at [TAMBAHAN] | timestamp, NULL | |
| created_at, updated_at, deleted_at | timestamp | |

`resolved_at` − `created_at` = waktu penyelesaian untuk pengukuran SLA.
- Kode `TIK-00001` per tenant. `priority`: `critical`, `high`, `normal`; `status`: `open`, `in_progress`, `resolved` (TKT-A, TKT-C).
- `due_at` = `created_at` + jam SLA prioritas (`helpdesk.sla_hours_*`), dihitung ulang saat prioritas berubah (TKT-B). Indeks `(tenant_id, status, due_at)`.
- `gamas_id`: tiket bagian dari gangguan massal; selesai otomatis saat GAMAS pulih (GMS-C).
- `field_status` (S4.7-A): `en_route` (Berangkat), `on_site` (Tiba), `working` (Mengerjakan), `done` (Selesai), diisi teknisi dari form lapangan. Tiga yang pertama membuat `status` = `in_progress`; `done` membuat `status` = `resolved` dan mengisi `resolved_at`.

**ticket_replies**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| ticket_id | bigint | FK → tickets.id |
| user_id | bigint, NULL [TAMBAHAN] | FK → users.id |
| customer_id [TAMBAHAN] | bigint, NULL | FK → customers.id |
| message | text | |
| is_internal | boolean | |
| submission_key [TAMBAHAN] | uuid, NULL | kunci form lapangan; unik `(tenant_id, submission_key)` |
| created_at, updated_at | timestamp | |

`submission_key` (S4.7-C): form lapangan yang terkirim dua kali (koneksi buruk) tercatat sekali.

`customer_id` (PRT-G): balasan pelanggan dari portal. Tepat satu penulis per balasan, dijaga `CHECK ((user_id IS NULL) <> (customer_id IS NULL))`. Balasan pelanggan selalu `is_internal = false`.

**ticket_attachments** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| ticket_id | bigint | FK → tickets.id |
| ticket_reply_id | bigint, NULL | FK → ticket_replies.id |
| user_id | bigint | FK → users.id |
| path | varchar(255) | |
| mime | varchar(50) | |
| size | integer | byte |
| width | integer, NULL | piksel |
| height | integer, NULL | piksel |
| created_at, updated_at | timestamp | |

Foto bukti lapangan (S4.7-B): disk privat `local` (`ticket-attachments/{tenant}/{ticket}/`), dibuka lewat rute yang memeriksa akses ke tiket. JPEG/PNG/WebP, maks. 4 per simpan dan 3 MB per foto setelah dikompres di ponsel.

**gamas**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| area_id | bigint | FK → areas.id |
| title | varchar(255) | |
| description | text | |
| status | varchar(20) | |
| start_time | timestamp | |
| estimated_resolve_time | timestamp | |
| resolved_at | timestamp | |
| created_at, updated_at | timestamp | |

- `status`: `active` (berlangsung) atau `resolved` (pulih). Waktu diisi dalam zona tagihan tenant dan disimpan UTC (GMS-A).

**notification_logs** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| customer_id | bigint, NULL | FK → customers.id |
| gamas_id | bigint, NULL | FK → gamas.id |
| invoice_id | bigint, NULL | FK → invoices.id |
| channel | varchar(20) | |
| template | varchar(100) | |
| payload | jsonb | |
| status | varchar(20) | |
| attempts | integer | |
| sent_at | timestamp, NULL | |
| error | text, NULL | |
| created_at, updated_at | timestamp | |

- Satu baris per pesan per penerima. Dipakai untuk melihat siapa yang sudah menerima broadcast GAMAS dan mengapa pengiriman gagal.
- Kolom tambahan [TAMBAHAN]: `broadcast_id` (bigint, NULL, FK → notification_broadcasts.id; indeks `(broadcast_id, status)`) dan `dedup_key` (varchar, NULL). Indeks unik parsial `(tenant_id, dedup_key) WHERE dedup_key IS NOT NULL`: pesan yang sama tidak pernah dibuat dua kali (NTF-C). Contoh kunci: `gamas:{id}:down:{customer}`, `gamas:{id}:recovered:{customer}`, `reminder:{invoice}:due`, `reminder:{invoice}:manual:{Ymd}`, `payment:{id}`.
- `status`: `pending`, `sending`, `sent`, `failed`, `uncertain` (timeout atau worker mati saat mengirim; tidak dikirim ulang), `skipped` (tanpa nomor), `cancelled`. `template` = jenis siaran (`gamas_down`, `gamas_recovered`, `billing_reminder`) atau `payment_receipt`. `payload` = `recipient`, `body`, `provider_message_id`.

**notification_broadcasts** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| kind | varchar(30) | `gamas_down`, `gamas_recovered`, `billing_reminder` |
| gamas_id | bigint, NULL | FK → gamas.id |
| status | varchar(20) | `preparing`, `sending`, `completed`, `cancelled` |
| batch_size | integer | |
| batch_delay | integer | detik |
| jitter | integer | detik |
| max_attempts | smallint | |
| batches_sent | integer | |
| next_batch_at | timestamp, NULL | indeks `(status, next_batch_at)` |
| started_at, finished_at, cancelled_at | timestamp, NULL | |
| created_by, cancelled_by | bigint, NULL | FK → users.id |
| created_at, updated_at | timestamp | |

- Siaran bertahap (NTF-A, NTF-B). Pengaturan batch disalin dari pengaturan tenant saat siaran dibuat. Penerimanya baris `notification_logs`.
- Diberi nama `notification_logs` karena Laravel punya tabel `notifications` bawaan dengan skema berbeda.

## 8. Gis

**poles** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| code | varchar(50) | unik per tenant |
| name | varchar(255) | |
| location | geography(Point,4326) | |
| created_at, updated_at | timestamp | |

Tiang distribusi, disebut KAK Modul 8 bersama ODP, ODC, dan pelanggan.

**odcs**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| code | varchar(50) | unik per tenant |
| name | varchar(255) | |
| total_ports | integer | |
| location | geography(Point,4326) | |
| created_at, updated_at | timestamp | |

**odps**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| odc_id | bigint | FK → odcs.id |
| code | varchar(50) | unik per tenant |
| name | varchar(255) | |
| total_ports | integer | |
| location | geography(Point,4326) | |
| created_at, updated_at | timestamp | |

**customer_maps**

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| customer_id | bigint | FK → customers.id, unik per tenant `(tenant_id, customer_id)` [TAMBAHAN] |
| odp_id | bigint, NULL | FK → odps.id, berindeks |
| location | geography(Point,4326) | |
| created_at, updated_at | timestamp | |

- Satu lokasi per pelanggan (GIS-E), diisi dari bagian "Lokasi & ODP" di formulir pelanggan. `odp_id` kosong = sudah dipetakan, belum disambungkan.
- Port terpakai sebuah ODP = baris `customer_maps` yang menunjuknya, milik pelanggan yang tidak `terminated` dan tidak terhapus (GIS-D). Tidak disimpan sebagai kolom.
- Semua kolom `location` (`poles`, `odcs`, `odps`, `customer_maps`) berindeks GIST sejak S1.3. Pencarian ODP terdekat memakai `ST_DWithin` (radius, lewat indeks) lalu `ST_Distance` (meter di elipsoid WGS 84); bukti EXPLAIN di `docs/performa.md`.
- Pengaturan grup `gis` di `settings`: `search_radius_m` (bawaan 500, 50–5000), radius pencarian ODP (GIS-C).

## 9. Reporting

Dasbor membaca tabel modul lain. Satu-satunya tabel milik modul ini adalah `exports`.

**exports** [TAMBAHAN]

| Kolom | Tipe | Kunci |
|---|---|---|
| id | bigint | PK |
| tenant_id | bigint | FK → tenants.id |
| user_id | bigint | FK → users.id |
| type | varchar(50) | `invoices`, `payments`, `finance_summary` |
| format | varchar(10) | `csv`, `xlsx`, `pdf` [TAMBAHAN] |
| filters | jsonb | `period`, `status`, `q`, `branch` |
| status | varchar(20) | `queued`, `running`, `done`, `failed`, `expired`; indeks `(status, finished_at)` |
| file_path | varchar(255), NULL | relatif ke disk `local` (privat): `exports/{tenant}/{id}.{format}` |
| row_count | integer, NULL | baris data yang ditulis [TAMBAHAN] |
| error | text, NULL | pesan percobaan terakhir yang gagal [TAMBAHAN] |
| started_at | timestamp, NULL | worker mulai [TAMBAHAN] |
| finished_at | timestamp, NULL | |
| created_at, updated_at | timestamp | indeks `(tenant_id, user_id, created_at)` |

Ekspor massal berjalan di background worker (KAK Modul 9). Baris ini memberi tahu pengguna kapan file siap dan di mana mengunduhnya. Unduhan lewat tautan bertanda tangan 30 menit, hanya untuk `user_id`; berkas dihapus setelah 7 hari (`reporting:prune-exports`, status menjadi `expired`). Keputusan EXP-A sampai EXP-E di PROGRESS.md.

## Keputusan (Resolved)

| # | Konflik LKP | Keputusan |
|---|---|---|
| 1 | `tenants.database` masih ada di LKP | Dihapus. Multi-tenancy memakai satu database dengan kolom `tenant_id`. |
| 2 | `products.brand_id` tanpa tabel tujuan | Tabel `brands` ditambahkan [TAMBAHAN]. |
| 3 | `cash_account`, `cash_transaction`, `finance_categories` ada di form LKP tetapi tidak di Model Relasional | Ditambahkan sebagai `cash_accounts`, `cash_transactions`, `finance_categories` [TAMBAHAN]. Dipakai layar Kasir Pembayaran dan Dasbor Keuangan. Kolom mengikuti form LKP bagian 2. |
| 4 | RBAC dan Audit Trail wajib di KAK, tidak ada di LKP | Ditambahkan `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` (spatie teams, `tenant_id`) dan `audit_logs` (append-only) [TAMBAHAN]. |
| 5 | `radacct` LKP hanya sebagian kolom FreeRADIUS | Memakai skema standar FreeRADIUS penuh, query bawaan tidak diubah. `tenant_id` boleh NULL, diisi trigger `BEFORE INSERT` dari `internet_services`. |
| 6 | Username RADIUS bisa kembar antar-tenant (P3 di `docs/decisions.md`) | `internet_services.username` dan `vouchers.username` unik global, tanpa realm. `tenant_id` di tabel RADIUS lain diisi Laravel saat provisioning. |
| 7 | Data contoh LKP memakai ID string (`SV-01`, `00-99aa88ac`) | PK tetap `bigint`. ID bisnis disimpan di kolom kode terpisah, unik per tenant: `customers.code`, `internet_services.code`, `tickets.code`, `reseller_wallets.code`, `wallet_transactions.code`, dan `invoice_number` yang sudah ada. Username tetap unik global. |

### Hasil perbandingan dengan scope dan layar admin

| # | Kebutuhan | Keputusan |
|---|---|---|
| 8 | Query bawaan FreeRADIUS membaca `radgroupcheck` dan menulis `radpostauth`; router perlu terdaftar sebagai RADIUS client | Ditambahkan `radgroupcheck`, `radpostauth`, dan `nas` (sumber dari `routers`, reload FreeRADIUS saat router baru). |
| 9 | KAK Modul 8 menyebut tiang | Ditambahkan `poles`. |
| 10 | Ubah SSID/reboot ONT butuh ID GenieACS | `acs_devices.internet_service_id`, `genieacs_id`, `last_inform_at`. |
| 11 | KAK mewajibkan denda dan prorate | `invoices.penalty`, `period_start`, `period_end`. |
| 12 | Webhook payment gateway bisa terkirim dua kali | `payments.gateway` + indeks unik `(tenant_id, gateway, reference_number)`. |
| 13 | P12 Notification Dispatch menyebut entitas pesan | `notification_logs` (bukan `notifications`, yang bentrok dengan tabel bawaan Laravel). |
| 14 | Ekspor massal di background | `exports`. |
| 15 | Ledger wallet harus bisa direkonsiliasi dan tidak boleh dihapus | `wallet_transactions` append-only dengan `balance_after`, referensi sumber, `idempotency_key`, `created_by`, `code`; `reseller_wallets.user_id` unik. Tanpa kolom status: baris hanya ditulis saat berhasil. |
| 16 | SLA tiket | `tickets.resolved_at`. |
| 17 | Tabel bawaan Laravel | Ditambahkan; `users` bawaan diganti definisi di dokumen ini. `personal_access_tokens` belum ditambahkan. |
| 18 | Layar Kasir Pembayaran dan rekonsiliasi kas | `payments.cash_account_id`, `received_by`, `notes`; `cash_transactions.reference_type`, `reference_id`, `created_by`. |
| 19 | Sisa voucher dan voucher terjual | `vouchers.used_at`, diisi job dari sesi pertama di `radacct`. |
| 20 | Distribusi pendapatan FTTH, Dedicated, Hotspot | `billing_packages.category` (`ftth`, `dedicated`); hotspot dari penjualan voucher. |
| 21 | Limit kredit reseller di layar Wallet | Ditolak. KAK melarang saldo negatif; `reseller_wallets.balance` dijaga `CHECK (balance >= 0)`. |
| 22 | Tutup buku, sumber invoice, loket RT/RW, profil reseller, rekonsiliasi bank, hash ledger, jarak teknisi | Ditunda ke `BACKLOG.md`. |

## Pertanyaan Terbuka

**Q1. Sesi voucher hotspot di `radacct` dan `radpostauth`.** Trigger hanya mencari username di `internet_services`. Sesi voucher hotspot juga lewat RADIUS, jadi `tenant_id`-nya akan NULL. Apakah trigger juga perlu mencari di `vouchers`?

**Q2. Username kembar antara layanan dan voucher.** Dua indeks unik terpisah tidak mencegah `internet_services.username` sama dengan `vouchers.username`. RADIUS akan mencampur kredensial keduanya. Perlu aturan bersama, misalnya prefix berbeda untuk voucher, atau satu tabel/indeks gabungan.

**Q4. Permission per tenant.** *Diputuskan (S2.3): permission global, ditentukan oleh kode aplikasi (`docs/rbac.md` bagian Nama permission). Tenant tidak membuat permission sendiri.* Dengan spatie teams, `permissions` dan `role_has_permissions` berlaku global; isolasi tenant ada di `roles` dan tabel `model_has_*`. Ini cukup bila daftar permission ditentukan oleh kode aplikasi. Bila tenant harus bisa membuat permission sendiri, strukturnya perlu diubah.
