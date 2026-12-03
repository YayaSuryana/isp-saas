# Backlog

Fitur yang terlihat di screenshot UI atau disebut sebagian di KAK, tetapi ditunda. Tidak ada tabel atau kolom untuk butir di bawah di `docs/schema.md`. Mengerjakannya butuh keputusan baru, dan bila di luar 9 modul KAK, Change Request.

## Ditunda dari layar admin

| # | Fitur | Layar | Kebutuhan data | Alasan ditunda |
|---|---|---|---|---|
| C2 | Tutup Buku Bulanan | Finance Dashboard | Tabel `accounting_periods` (periode, status open/closed, ditutup oleh, waktu) dan aturan yang menolak transaksi di periode tertutup | Tidak ada di KAK. |
| C4 | Sumber invoice (Online Payment / Manual Billing) | Manajemen Invoices | `invoices.source` | Bisa diturunkan dari `payments.payment_method` dan `payments.gateway` tanpa kolom baru. |
| C5 | Loket pembayaran RT/RW Net: reseller membayar tagihan pelanggan dari wallet | Reseller Wallet | `wallet_transactions` dengan referensi ke `invoices`, plus aturan siapa yang boleh membayar tagihan siapa | P12 Tabel 4a hanya menyebut deposit dan penjualan voucher untuk reseller. |
| C6 | Profil reseller: kode RSL, nama penanggung jawab, cluster, IP pool hotspot | Reseller Wallet | `users.contact_name`, relasi reseller ke router/IP pool | Tidak disebut di KAK. Kode RSL sudah tercakup oleh `reseller_wallets.code`. |
| C7 | Rekonsiliasi bank otomatis | Finance Dashboard | Tabel mutasi rekening bank dan pencocokan ke `payments` | Tidak ada di KAK. |
| C7 | Hash ledger SHA-256 ("Running Balance Integrity Verified") | Reseller Wallet | `wallet_transactions.hash` berantai (hash baris sebelumnya + isi baris) dan job verifikasi | Tidak ada di KAK. **Hash ledger dan klaim "integrity verified" tidak boleh ditampilkan di UI sebelum benar-benar diimplementasikan.** Integritas saat ini dijamin append-only trigger, `balance_after`, dan rekonsiliasi saldo. |

## Fase 2

| Fitur | Kebutuhan data | Alasan ditunda |
|---|---|---|
| Pelacakan teknisi langsung dan rute | Log lokasi teknisi dan layanan rute peta | Di luar scope menurut `docs/scope.md` bagian 5; antarmuka Teknisi S4.7 tidak mencakupnya. |
| Portal Pelanggan dan App Teknisi | Lihat `docs/scope.md` bagian 5 | Tidak ada di 9 modul KAK. |

## Ditolak

| Fitur | Alasan |
|---|---|
| C1 Limit kredit reseller ("Atur Limit Kredit") | KAK Modul 4 melarang saldo negatif. Layar Reseller Wallet perlu diubah: tombol dan kolom "Limit Kredit" dihapus. |
