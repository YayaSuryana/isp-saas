# Akun Demo

Data demo untuk UAT (sesi S2.7). Dua ISP fiktif dengan cabang, area, paket Home Fiber, 50 pelanggan, router demo, satu akun untuk setiap peran di `docs/rbac.md`, serta wallet reseller dan voucher hotspot (S3.7).

## Menjalankan

```bash
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed --class=DemoSeeder
```

- Hanya untuk lingkungan non-produksi. Di `APP_ENV=production` seeder berhenti dengan galat.
- Kata sandi semua akun demo diambil dari `DEMO_PASSWORD`. Nilainya ada di `.env.example` (dan `.env.docker.example`); salin ke `.env`. Tanpa nilai itu seeder berhenti.
- Aman dijalankan ulang: tenant demo yang sudah ada (dikenali dari domainnya) dilewati.
- Data pelanggan memakai Faker `id_ID` dengan seed tetap, jadi nama, alamat, dan telepon selalu sama. Nomor KTP berawalan `SIMULASI-` dan email memakai domain `.test`; semuanya fiktif.

## Akun

| Email | Peran | Tenant | Cabang |
|---|---|---|---|
| superadmin@demo-nusantara.test | Superadmin | ISP Demo Nusantara | Semua cabang |
| admin@demo-nusantara.test | Admin Cabang | ISP Demo Nusantara | Semua cabang |
| admin.cimahi@demo-nusantara.test | Admin Cabang | ISP Demo Nusantara | Cabang Cimahi |
| noc@demo-nusantara.test | NOC | ISP Demo Nusantara | Semua cabang |
| keuangan@demo-nusantara.test | Keuangan | ISP Demo Nusantara | Semua cabang |
| teknisi@demo-nusantara.test | Teknisi | ISP Demo Nusantara | Semua cabang |
| helpdesk@demo-nusantara.test | Helpdesk | ISP Demo Nusantara | Semua cabang |
| reseller@demo-nusantara.test | Reseller | ISP Demo Nusantara | Semua cabang |
| reseller2@demo-nusantara.test | Reseller | ISP Demo Nusantara | Semua cabang |
| reseller3@demo-nusantara.test | Reseller | ISP Demo Nusantara | Semua cabang |
| eksekutif@demo-nusantara.test | Eksekutif | ISP Demo Nusantara | Semua cabang |
| admin@demo-priangan.test | Admin Cabang | ISP Demo Priangan | Semua cabang |
| noc@demo-priangan.test | NOC | ISP Demo Priangan | Semua cabang |
| keuangan@demo-priangan.test | Keuangan | ISP Demo Priangan | Semua cabang |
| teknisi@demo-priangan.test | Teknisi | ISP Demo Priangan | Semua cabang |
| helpdesk@demo-priangan.test | Helpdesk | ISP Demo Priangan | Semua cabang |
| reseller@demo-priangan.test | Reseller | ISP Demo Priangan | Semua cabang |
| eksekutif@demo-priangan.test | Eksekutif | ISP Demo Priangan | Semua cabang |

"Semua cabang" berarti `users.branch_id` kosong: akun melihat seluruh tenant. `admin.cimahi@…` dipakai untuk menguji cakupan cabang (docs/rbac.md R1).

## Isi data

| | ISP Demo Nusantara | ISP Demo Priangan |
|---|---|---|
| Cabang | Cabang Bandung (utama), Cabang Cimahi | Cabang Garut (utama) |
| Area | Coblong, Antapani, Cimahi Tengah, Cimahi Utara | Tarogong Kidul, Garut Kota |
| Pelanggan | 35 (Bandung 20, Cimahi 15) | 15 |
| Router demo | RTR-BDG-01, RTR-CMH-01 | RTR-GRT-01 |
| Plan | Demo: maks. 500 pelanggan, 10 router, berlaku 1 tahun sejak seeder dijalankan | sama |

- Paket per tenant (harga dari contoh LKP, pajak 11%, kategori `ftth`): Home Fiber 20 Mbps Rp120.000, Home Fiber 50 Mbps Rp142.500, Home Fiber 100 Mbps Rp150.000. Pelanggan terbagi 5:3:2 ke ketiga paket.
- Status pelanggan dan layanannya, dari setiap 10 pelanggan di satu cabang: 7 Aktif, 1 Menunggu, 1 Isolir, 1 Berhenti.
- Di setiap tenant, `CUST-00006` (layanan `SV-00006`) diisolir oleh isolir otomatis karena satu invoice bulan lalu lewat jatuh tempo (lihat Portal pelanggan).
- Profil voucher hotspot per tenant (router cabang utama): Voucher 1 Hari (harga Rp5.000, harga reseller Rp4.000, 5M/5M) dan Voucher 7 Hari (Rp25.000, reseller Rp20.000, 10M/10M).
- Wallet reseller (top-up dicatat akun Keuangan, voucher lewat `VoucherBatchService`, sehingga `wallet:reconcile` bersih):

  | Akun | Wallet | Top-up | Batch voucher | Saldo akhir |
  |---|---|---|---|---|
  | reseller@demo-nusantara.test | RSL-001 | Rp500.000 | 20 × Voucher 1 Hari | Rp420.000 |
  | reseller2@demo-nusantara.test | RSL-002 | Rp60.000 | – | Rp60.000 (saldo rendah) |
  | reseller3@demo-nusantara.test | RSL-003 | Rp1.250.000 | 50 × Voucher 7 Hari | Rp250.000 |
  | reseller@demo-priangan.test | RSL-001 | Rp300.000 | 10 × Voucher 1 Hari | Rp260.000 |

- Setiap pelanggan punya satu layanan PPPoE (`SV-xxxxx`, username `nus00001`, `pri00001`) di router cabangnya. Router demo tidak terhubung ke MikroTik mana pun.

## Portal pelanggan

Pelanggan masuk di `/login` yang sama dengan staf, memakai email atau ID pelanggan, lalu diarahkan ke `/portal`. Setiap pelanggan yang tidak berstatus Berhenti punya akun portal dengan kata sandi `DEMO_PASSWORD`.

- Kedua tenant memakai kode `CUST-00001` sampai `CUST-00015` dan kata sandi yang sama, jadi login dengan ID itu ditolak sebagai "terdaftar di lebih dari satu ISP". Pakai email pelanggan (di menu Pelanggan), atau ID `CUST-00016` ke atas (hanya ada di ISP Demo Nusantara).
- Invoice bulan berjalan dibuat lewat `BillingService` saat seeder berjalan.
- Perangkat ONT muncul setelah `acs:sync` (docs/integrasi.md bagian 8); seeder tidak membuat `acs_devices`.

Alur bayar sampai buka isolir (perlu worker: `docker compose --profile queue up -d`):

1. Masuk dengan `dian.nasyidah6@mail.test` (`CUST-00006` ISP Demo Nusantara; di ISP Demo Priangan `irma.nasyidah6@mail.test`). Beranda menampilkan "Layanan Anda sedang diisolir" dan invoice bulan lalu.
2. Tekan Bayar sekarang. Halaman simulasi payment gateway terbuka (hanya driver `fake`, bukan production).
3. Tekan "Bayar (simulasi berhasil)". Invoice menjadi Lunas, dan setelah worker memproses job buka isolir, Beranda menampilkan "Layanan aktif".
