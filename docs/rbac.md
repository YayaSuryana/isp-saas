# Usulan Matriks RBAC

Status: **Usulan, menunggu persetujuan.** Belum ada kode.

Sumber: `docs/_sumber/arsitektur.md` (Tabel 4a aktor/aksi, Tabel 4b alur kerja, Tabel 4 komponen), `docs/_sumber/kak.md` (Bab II 2.2), `docs/scope.md`, screenshot `docs/ui/admin-*.png`. Layar `customer-*` dan `teknisi-*` termasuk Fase 2 (`docs/scope.md` bagian 5), jadi tidak dipakai sebagai dasar.

Sumber hanya menyebut aktor **utama** tiap komponen. Hampir semua izin baca lintas modul dan semua izin hapus tidak tertulis di sumber. Sel seperti itu ditandai `*` dan perlu dikonfirmasi.

## Cara membaca

| Kode | Arti |
|---|---|
| L | Lihat |
| B | Buat |
| U | Ubah |
| H | Hapus (soft delete; semua FK `RESTRICT`, lihat keputusan FK di PROGRESS.md) |
| — | Tidak ada akses |
| `*` | Usulan, tidak tertulis di sumber |
| ✓ | Punya izin khusus |
| ? | Belum bisa diusulkan, lihat Pertanyaan Terbuka |

Matriks ini adalah **konfigurasi bawaan**. KAK meminta RBAC dinamis, jadi Superadmin bisa mengubah izin per peran setelah sistem berjalan.

Tabel yang tidak boleh dihapus siapa pun, apa pun perannya: `audit_logs` dan `wallet_transactions` (append-only, dijaga trigger database).

## Matriks CRUD

| Peran | Core | Customer | Billing | Wallet | Network | Device | Helpdesk | Gis | Reporting |
|---|---|---|---|---|---|---|---|---|---|
| Superadmin | LBUH | LBUH* | LBU* (lihat R3) | LBU* | LBUH* | LBUH* | LBUH* | LBUH* | L* |
| Admin Cabang | LBU | LBU, H* | L* | L* | LBU | L* | L* | L* | L* |
| NOC | — | L* | — | — | LBU, H* | LBU, H* | LU | LBU, H* | L* |
| Keuangan | — | L* | LBU | L | — | — | — | — | L* |
| Teknisi | — | LBU | — | — | LBU | LBU | LU* | LBU | — |
| Helpdesk | — | L* | L* | — | L* | L* | LBU | L* | — |
| Reseller | — | — | — | LB (wallet sendiri) | — | — | — | — | — |
| Eksekutif | — | — | — | — | — | — | — | — | L |

Isi modul mengikuti `.ai/rules/modules.md`: Core (tenant, cabang, area, pengguna, peran, pengaturan, audit), Network (router, profil, IP pool, RADIUS), Device (ONT dan stok), Helpdesk (tiket, GAMAS, notifikasi).

## Izin khusus

| Peran | Isolir / buka isolir manual | Reboot ONT | Top-up wallet | Ekspor |
|---|---|---|---|---|
| Superadmin | ✓* | ✓* | ✓* | ✓* |
| Admin Cabang | ? | — | ? | ✓* |
| NOC | ? | ✓ | — | — |
| Keuangan | ? | — | ✓ | ✓ |
| Teknisi | — | ✓ | — | — |
| Helpdesk | — | ? | — | — |
| Reseller | — | — | — (lihat R4) | — |
| Eksekutif | — | — | — | ✓ |

Isolir dan buka isolir yang **otomatis** dijalankan sistem: jadwal harian dan webhook Payment Gateway (Tabel 4a baris "Sistem", KAK 2.2 Modul 6). Kolom isolir di atas hanya untuk tindakan manual.

## Dasar setiap peran

| Peran | Yang tertulis di sumber | Yang diusulkan (`*`) |
|---|---|---|
| Superadmin | Membuat tenant, mengatur pengguna, peran, hak akses (Tabel 4a; Tabel 4 komponen 1). KAK Bab V: akses Superadmin diserahkan "secara eksklusif" beserta hierarki divisi di bawahnya. | Akses penuh ke semua modul tenant. Akses lintas tenant hanya lewat `withoutTenantScope` (tercatat, keputusan T-B dan T-C di PROGRESS.md). |
| Admin Cabang | Mengatur pengguna, peran, hak akses (Tabel 4a, komponen 1). Mendaftarkan pelanggan, memilih paket, mengaktifkan layanan (Tabel 4a, komponen 2 dan 7). | Hapus pelanggan, baca modul lain, dasbor cabang, ekspor. |
| NOC | Memantau router dan sesi, mengelola ONT, memetakan ODP/ODC, mengelola stok (Tabel 4a; komponen 6, 7, 8, 11). Verifikasi gangguan sebelum GAMAS ditetapkan (Tabel 4b). | Hapus data jaringan, perangkat, dan peta; baca pelanggan. |
| Keuangan | Meninjau tagihan, mencatat pembayaran, mengelola kas (Tabel 4a, komponen 3). Screenshot: pengguna "Finance Operator" membuat tagihan manual, menerima kas, top-up saldo agen, ekspor laporan dan mutasi ledger (`admin-dashboard.png`, `admin-kasir.png`, `admin-wallet.png`). | Baca pelanggan dan dasbor. |
| Teknisi | Mendaftarkan pelanggan, mengaktifkan layanan (Tabel 4a). Memantau ONT, ubah SSID/password, reboot (KAK 2.2 Modul 5). Mengelola stok, memetakan ODP/ODC (Tabel 4a; komponen 8, 11). | Membalas dan memperbarui tiket yang ditugaskan (`tickets.assigned_to`). App Teknisi sendiri masuk Fase 2, jadi Teknisi memakai panel admin. |
| Helpdesk | Menangani tiket, menyiarkan gangguan massal (Tabel 4a; komponen 9, 10). | Baca pelanggan, tagihan, status sesi, perangkat, dan peta untuk menjawab keluhan. |
| Reseller | Deposit saldo, membuat dan menjual voucher (Tabel 4a, komponen 5). | Hanya wallet dan voucher miliknya sendiri (`reseller_wallets.user_id` unik). |
| Eksekutif | Melihat dasbor dan mengekspor laporan (Tabel 4a, komponen 12). | Tidak membuka modul lain di luar dasbor. |

## Kandidat izin khusus tambahan

Aksi berikut ada di sumber atau screenshot dan berdampak besar. Usul saya, aksi ini dijadikan izin tersendiri, bukan ikut di bawah "ubah". Perlu persetujuan.

| Aksi | Sumber | Peran yang diusulkan |
|---|---|---|
| Siaran GAMAS | Tabel 4a (Helpdesk), KAK Modul 7 | Helpdesk, Superadmin |
| Putus sesi PPPoE/Hotspot (disconnect) | KAK Modul 2 | NOC, Superadmin |
| Ubah SSID/password ONT | KAK Modul 5 | Teknisi, NOC, Superadmin |
| Generate voucher massal | KAK Modul 3, Tabel 4a (Reseller) | Reseller, Superadmin |
| Tutup buku bulanan | `admin-dashboard.png` | Keuangan, Superadmin |
| Kirim pengingat tagihan massal (WhatsApp) | `admin-kasir.png` | Keuangan, Superadmin |
| Kelola peran dan izin | Tabel 4a (Superadmin / Admin Cabang) | Superadmin; Admin Cabang terbatas di cabangnya (lihat R1) |

Tombol "Atur Limit Kredit" di `admin-wallet.png` tidak dijadikan izin. Limit kredit sudah ditolak (`docs/schema.md` keputusan 21).

## Usulan nama permission

Format `<modul>.<aksi>`, ditentukan oleh kode aplikasi (cocok dengan permission global spatie teams; lihat Q4 di `docs/schema.md`).

- CRUD: `customer.view`, `customer.create`, `customer.update`, `customer.delete`, dan pola yang sama untuk 9 modul.
- Izin khusus: `billing.isolate`, `device.ont.reboot`, `wallet.topup`, `reporting.export`.
- Kandidat tambahan: `helpdesk.gamas.broadcast`, `network.session.disconnect`, `device.ont.configure`, `wallet.voucher.generate`, `billing.period.close`, `billing.reminder.send`, `core.role.manage`.

Kalau satu modul perlu dibagi lebih halus (misalnya Billing dipecah menjadi tagihan, pembayaran, dan kas), itu diputuskan saat modulnya dikerjakan.

## Pertanyaan Terbuka

| Kode | Pertanyaan | Menghambat |
|---|---|---|
| R1 | Cakupan cabang. Apakah Admin Cabang hanya melihat data cabangnya sendiri (`branch_id` ada di `users`, `customers`, `cash_accounts`, dan tabel lain)? Apakah NOC, Keuangan, Teknisi, dan Helpdesk juga dibatasi per cabang atau per area, atau melihat seluruh tenant? | Filter data per peran |
| R2 | Isolir dan buka isolir manual. Sumber hanya menyebut yang otomatis. Perlukah tindakan manual, dan siapa yang boleh: Keuangan (buka isolir setelah bayar tunai), NOC (isolir karena alasan teknis), Admin Cabang? | Izin `billing.isolate` |
| R3 | Hapus data keuangan. Usul saya, tagihan dan pembayaran tidak dihapus siapa pun (dibatalkan lewat status) dan hapus hanya berlaku untuk data master (paket, kategori keuangan). Setuju? | Billing kolom H |
| R4 | Reseller dan top-up. "Deposit saldo" di Tabel 4a berarti reseller mengajukan deposit yang dicatat Keuangan (sesuai screenshot), atau reseller bisa menambah saldo sendiri lewat Payment Gateway? Apakah reseller masuk ke panel admin yang sama? | Wallet, izin `wallet.topup` |
| R5 | Admin Cabang dan top-up. Screenshot memperlihatkan setoran tunai di "Kasir Kas Tunai" cabang. Apakah Admin Cabang juga boleh top-up wallet, atau hanya Keuangan? | Izin `wallet.topup` |
| R6 | Superadmin. Tabel 4a menyebut Superadmin membuat tenant, jadi perannya di tingkat platform. Apakah setiap tenant (ISP) juga butuh admin tertinggi sendiri, atau peran itu dipegang Admin Cabang? | Struktur peran, `roles.tenant_id` NULL untuk peran global |
| R7 | Helpdesk dan reboot ONT. Apakah Helpdesk boleh reboot ONT dari jarak jauh saat menangani keluhan, atau harus diteruskan ke NOC/Teknisi? | Izin `device.ont.reboot` |
| R8 | Eksekutif. Cukup dasbor dan ekspor, atau boleh membuka rincian modul (baca saja)? | Kolom L Eksekutif |
