# Matriks RBAC

Status: **Disetujui (2026-12-01).** Diterapkan di S2.3: `App\Modules\Core\Rbac\RoleMatrix`, diuji terhadap dokumen ini oleh `tests/Feature/Rbac/RolePermissionMatrixTest.php`.

Sumber: `docs/_sumber/arsitektur.md` (Tabel 4a aktor/aksi, Tabel 4b alur kerja, Tabel 4 komponen), `docs/_sumber/kak.md` (Bab II 2.2), `docs/scope.md`, screenshot `docs/ui/admin-*.png`. Layar `customer-*` dan `teknisi-*` tidak dipakai sebagai dasar matriks: teknisi memakai peran Teknisi, dan pelanggan bukan pengguna panel (lihat bagian Akses Portal Pelanggan).

## Prinsip: luwes secara bawaan

Arahan pemilik proyek: sistem luwes dan tidak terlalu ketat. Penerapannya:

1. **Akses bawaan longgar.** Semua peran internal (selain Reseller) minimal bisa melihat semua modul operasional. Izin ubah diberikan ke peran yang bekerja di modul itu.
2. **Pengetatan lewat konfigurasi, bukan kode.** RBAC dinamis (KAK 2.2 Modul 1): Superadmin bisa mencabut atau menambah izin per peran kapan saja. Matriks ini hanya isi awal.
3. **Cakupan cabang per pengguna.** Pengguna dengan `users.branch_id` kosong melihat seluruh tenant. Pengguna dengan `branch_id` terisi hanya melihat data cabangnya. Tenant yang memutuskan per orang, bukan per peran.

Batas yang **tetap keras**, apa pun konfigurasinya (aturan wajib KAK dan `CLAUDE.md`):

- Isolasi tenant. Akses lintas tenant hanya lewat `withoutTenantScope` dan selalu tercatat (keputusan T-B di PROGRESS.md).
- `audit_logs` dan `wallet_transactions` append-only. Tidak ada peran yang bisa mengubah atau menghapusnya.
- Saldo wallet tidak boleh di bawah nol dan tidak ada limit kredit (`docs/schema.md` keputusan 21). Tombol "Atur Limit Kredit" di `admin-wallet.png` tidak dibuat.
- Setiap aksi mutasi tercatat di audit trail (pengguna, IP, waktu).
- Reseller hanya melihat wallet dan voucher miliknya sendiri (data pelanggan dilindungi UU PDP, arsitektur.md Tabel 2).
- Tagihan dan pembayaran tidak dihapus. Pembatalan lewat status, tetap tercatat (driver Reliability dan "Zero Revenue Leakage" di KAK).

## Cara membaca

| Kode | Arti |
|---|---|
| L | Lihat |
| B | Buat |
| U | Ubah |
| H | Hapus (soft delete; semua FK `RESTRICT`) |
| — | Tidak ada akses |
| ✓ | Punya izin khusus |

## Matriks CRUD

| Peran | Core | Customer | Billing | Wallet | Network | Device | Helpdesk | Gis | Reporting |
|---|---|---|---|---|---|---|---|---|---|
| Superadmin | LBUH | LBUH | LBU¹ | LBU | LBUH | LBUH | LBUH | LBUH | L |
| Admin Cabang | LBU² | LBUH | LBU¹ | LBU | LBUH | LBUH | LBUH | LBUH | L |
| NOC | — | LU | L | L | LBUH | LBUH | LBU | LBUH | L |
| Keuangan | — | LU | LBU¹ | LBU | L | L | LB | L | L |
| Teknisi | — | LBU | L | L | LBU | LBU | LBU | LBU | L |
| Helpdesk | — | LBU | L | L | L | LU | LBUH | L | L |
| Reseller | — | — | — | LB³ | — | — | — | — | — |
| Eksekutif | L | L | L | L | L | L | L | L | L |

¹ Hapus hanya untuk data master Billing (paket, kategori keuangan, akun kas). Tagihan dan pembayaran dibatalkan lewat status.
² Admin Cabang mengelola pengguna dan peran, tetapi tidak bisa memberi izin yang tidak ia miliki sendiri dan tidak bisa mengubah akun Superadmin.
³ Hanya wallet dan voucher miliknya (`reseller_wallets.user_id`). "Buat" berarti membuat batch voucher.

Isi modul mengikuti `.ai/rules/modules.md`: Core (tenant, cabang, area, pengguna, peran, pengaturan, audit), Network (router, profil, IP pool, RADIUS), Device (ONT dan stok), Helpdesk (tiket, GAMAS, notifikasi).

## Izin khusus

| Peran | Isolir / buka isolir manual | Reboot ONT | Top-up wallet | Ekspor |
|---|---|---|---|---|
| Superadmin | ✓ | ✓ | ✓ | ✓ |
| Admin Cabang | ✓ | ✓ | ✓ | ✓ |
| NOC | ✓ | ✓ | — | ✓ |
| Keuangan | ✓ | — | ✓ | ✓ |
| Teknisi | — | ✓ | — | ✓ |
| Helpdesk | — | ✓ | — | ✓ |
| Reseller | — | — | — | — |
| Eksekutif | — | — | — | ✓ |

- Ekspor hanya mencakup modul yang bisa dilihat peran itu, dan selalu berjalan di background worker (KAK 2.2 Modul 9).
- Isolir dan buka isolir otomatis tetap dijalankan sistem (jadwal harian dan webhook Payment Gateway). Kolom isolir di atas untuk tindakan manual, misalnya buka isolir setelah bayar tunai atau isolir karena alasan teknis.
- Top-up wallet dicatat oleh petugas (Superadmin, Admin Cabang, Keuangan), sesuai screenshot setoran tunai dan top-up bank di `admin-wallet.png`. Reseller tidak menambah saldonya sendiri.

## Izin khusus tambahan

Aksi berdampak besar dijadikan izin tersendiri, supaya bisa dicabut tanpa mencabut izin "ubah" modulnya.

| Permission | Aksi | Sumber | Peran bawaan |
|---|---|---|---|
| `helpdesk.gamas.broadcast` | Siaran GAMAS | Tabel 4a, KAK Modul 7 | Superadmin, Admin Cabang, NOC, Helpdesk |
| `network.session.disconnect` | Putus sesi PPPoE/Hotspot | KAK Modul 2 | Superadmin, Admin Cabang, NOC, Teknisi |
| `device.ont.configure` | Ubah SSID/password ONT | KAK Modul 5 | Superadmin, Admin Cabang, NOC, Teknisi, Helpdesk |
| `wallet.voucher.generate` | Generate voucher massal | KAK Modul 3, Tabel 4a | Superadmin, Admin Cabang, Keuangan, Reseller (wallet sendiri) |
| `billing.period.close` | Tutup buku bulanan | `admin-dashboard.png` | Superadmin, Keuangan |
| `billing.reminder.send` | Kirim pengingat tagihan massal | `admin-kasir.png` | Superadmin, Admin Cabang, Keuangan |
| `billing.cashier` | Mencatat pembayaran di kasir loket (modal Kasir Pembayaran Tagihan Manual) | `admin-kasir.png` | Keuangan |
| `core.alerts.manage` | Melihat peringatan sistem (job antrean gagal permanen) dan menindaklanjutinya: coba lagi atau tandai selesai, di System Status | Brief isolir otomatis (ISO-F) | Superadmin, Admin Cabang, NOC |
| `core.role.manage` | Kelola peran dan izin | Tabel 4a | Superadmin, Admin Cabang (dengan batas catatan ²) |

## Nama permission

Format `<modul>.<aksi>`, ditentukan oleh kode aplikasi (cocok dengan permission global spatie teams; lihat Q4 di `docs/schema.md`).

- CRUD: `customer.view`, `customer.create`, `customer.update`, `customer.delete`, dan pola yang sama untuk 9 modul.
- Izin khusus: `billing.isolate`, `device.ont.reboot`, `wallet.topup`, `reporting.export`, ditambah tabel di atas.

## Keputusan dari prinsip luwes

| Kode | Pertanyaan | Keputusan |
|---|---|---|
| R1 | Cakupan cabang | Per pengguna: `users.branch_id` kosong berarti seluruh tenant, terisi berarti cabangnya saja. Berlaku untuk semua peran. |
| R2 | Isolir manual | Boleh untuk Superadmin, Admin Cabang, NOC, Keuangan. |
| R3 | Hapus data keuangan | Tagihan dan pembayaran dibatalkan lewat status, tidak dihapus. Data master Billing boleh dihapus. |
| R4 | Reseller dan top-up | Top-up dicatat petugas. Reseller masuk ke panel yang sama dengan menu terbatas: wallet dan voucher miliknya. |
| R5 | Admin Cabang top-up | Boleh. |
| R7 | Helpdesk reboot ONT | Boleh. |
| R8 | Eksekutif | Lihat semua modul (baca saja) dan ekspor. |
| R6 | Admin tertinggi | Hanya satu: Superadmin, di tingkat platform (lintas tenant, membuat tenant). Tidak ada peran admin tertinggi per tenant. Admin tertinggi di dalam satu ISP adalah Admin Cabang dengan `users.branch_id` kosong. |

## Konsekuensi R6

- Peran Superadmin bersifat global (`roles.tenant_id` NULL). Peran lain dibuat per tenant.
- Akun Superadmin tetap punya `tenant_id` (kolom wajib di `users`, lihat S2) sebagai tenant asal. Akses ke tenant lain hanya lewat `withoutTenantScope` yang tercatat.
- Hanya Superadmin yang bisa membuat tenant dan memberi peran Superadmin. Admin Cabang tidak bisa memberi peran Superadmin (catatan ²).

## Akses Portal Pelanggan

Pelanggan tidak punya peran atau permission. Akunnya di `customer_accounts` (guard `customer`), terpisah dari `users`.

- Login di `/login` yang sama dengan staf. Kredensial dicek sebagai staf dulu, lalu sebagai pelanggan (email atau ID pelanggan). Staf diarahkan ke panel, pelanggan ke `/portal`.
- Pelanggan hanya melihat dan mengubah data dengan `customer_id` miliknya di tenantnya. Data lain dijawab 404.
- Aksi pelanggan (ubah Wi-Fi, restart ONT, buat dan balas tiket, ganti kata sandi) tercatat di `audit_logs` dengan `user_id` NULL dan `new_values.via = portal` + `customer_id`.
- Batas frekuensi: restart ONT 3 kali per 30 menit per perangkat, ubah Wi-Fi 5 kali per jam per pelanggan, tiket baru 5 per jam per pelanggan.

## Pertanyaan Terbuka

Tidak ada.
