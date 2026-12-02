# Akun Demo

Data demo untuk UAT (sesi S2.7). Dua ISP fiktif dengan cabang, area, paket Home Fiber, 50 pelanggan, router demo, dan satu akun untuk setiap peran di `docs/rbac.md`.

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
- Setiap pelanggan punya satu layanan PPPoE (`SV-xxxxx`, username `nus00001`, `pri00001`) di router cabangnya. Router demo tidak terhubung ke MikroTik mana pun.
