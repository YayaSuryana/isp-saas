# Target dan Hasil Performa

Sumber target: `docs/_sumber/arsitektur.md` Tabel 2 (driver Performance) dan Tabel 5 (Kinerja autentikasi RADIUS).

## Target

| Kode | Area | Target | Cara ukur | Status |
|---|---|---|---|---|
| PERF-1 | Autentikasi RADIUS | p95 < 100 ms pada beban puncak | `scripts/radius/load-test.php` (Access-Request PAP lewat UDP, seperti radclient) | Terukur S3.4: lulus |
| PERF-2 | Halaman web | p95 < 2 detik saat proses massal berjalan | `scripts/perf/web-during-broadcast.php` (siaran WhatsApp 1.000 penerima lewat worker + permintaan HTTP paralel ke 6 halaman admin) | Terukur sebagian (Tiket & GAMAS): lulus sampai 3 klien paralel; 10 klien paralel gagal, juga tanpa siaran (kapasitas lingkungan pengembangan) |
| PERF-3 | Saldo reseller | Tidak negatif pada 100 transaksi konkuren (Reliability, Tabel 5 Integritas) | `tests/Feature/Wallet/WalletConcurrencyTest.php` | Diuji di setiap `php artisan test` (S2.9) |

## PERF-1: Autentikasi RADIUS

### Hasil (S3.4, 2026-12-02)

1000 Access-Request per putaran, semua `Access-Accept`, tanpa timeout.

| Putaran | Paralel | Throughput | p50 | p95 | p99 | Maks |
|---|---|---|---|---|---|---|
| 1 | 20 | 4.215 req/s | 3,13 ms | **9,39 ms** | 49,76 ms | 77,63 ms |
| 2 | 20 | 6.116 req/s | 3,03 ms | **5,41 ms** | 7,74 ms | 12,85 ms |
| 3 | 20 | 5.499 req/s | 3,17 ms | **6,59 ms** | 12,69 ms | 49,71 ms |
| 4 | 50 | 5.231 req/s | 7,75 ms | **20,84 ms** | 31,57 ms | 107,56 ms |

p95 terburuk 20,84 ms (paralel 50), seperlima target. Putaran pertama lebih lambat di ekor (p99) karena koneksi PostgreSQL FreeRADIUS masih dibuka.

### Lingkungan

- Mac arm64, Docker Desktop (VM ±2 GB), Docker Compose proyek ini.
- FreeRADIUS 3.2.11 (`freeradius/freeradius-server:latest-3.2`, arm64), `mem_limit` 128m; pemakaian 69 MiB setelah uji.
- PostgreSQL 18 + PostGIS, `mem_limit` 512m, `max_connections` 150.
- Data: demo S2.7 setelah `radius:sync`, 40 pengguna RADIUS (34 aktif di grup paket, 6 isolir); uji memakai 34 pengguna aktif bergiliran.
- Klien di kontainer app ke `freeradius:1812` lewat jaringan Docker. Latensi diukur dari kirim sampai jawaban diterima, termasuk query `radcheck`, `radusergroup`, `radgroupcheck`, `radgroupreply`, `radreply`, dan penulisan `radpostauth`.

### Mengulang

```bash
docker compose --profile radius up -d
docker compose exec app php artisan radius:sync
docker compose exec app php scripts/radius/load-test.php --requests=1000 --concurrency=20
```

Opsi: `--requests`, `--concurrency` (1–255), `--timeout` (detik), `--json`. Skrip keluar dengan kode 1 bila ada permintaan yang tidak diterima.

### Batas pengukuran

- Data demo kecil (40 pengguna). Dengan ribuan pengguna, query tetap memakai indeks `username` (`radcheck_username`, `radreply_username`, `radusergroup_username`) dan `groupname`, jadi waktunya tidak diharapkan naik berarti; perlu diulang dengan data produksi sebelum go-live.
- Satu klien, satu mesin. Beban dari banyak NAS dan jaringan nyata menambah latensi jaringan, bukan waktu query.
- `radpostauth` bertambah satu baris per autentikasi; perlu kebijakan pembersihan berkala sebelum produksi.

## PERF-2: Halaman web saat siaran berjalan

### Hasil (sesi Tiket & GAMAS, 2026-12-03)

Siaran 1.000 penerima (batch 50, jeda 10 detik, FakeMessageDriver) dijalankan worker Redis selama pengukuran. Halaman: `/dashboard`, `/tickets`, `/tickets/gamas`, `/billing`, `/customers`, `/system-status` bergiliran, login NOC demo. `php artisan optimize` aktif selama pengukuran, php-fpm dimuat ulang sebelum mulai.

| Klien paralel | Permintaan | Tanpa siaran p95 | Saat siaran p95 | Saat siaran maks |
|---|---|---|---|---|
| 1 | 120 | 242 ms / 252 ms | **307 ms / 237 ms** | 1.038 ms |
| 3 | 150 | 849 ms | **671 ms** | 13.450 ms |
| 10 | 300 | 3.585 ms | **19.425 ms** (10 permintaan habis waktu 30 detik) | 46.251 ms |

- Sampai 3 klien paralel, p95 di bawah 2 detik dengan atau tanpa siaran; siaran tidak menambah p95 secara berarti.
- 10 klien paralel melampaui target **juga tanpa siaran**: 2 vCPU Docker Desktop, `pm.max_children = 6` (log php-fpm: "server reached pm.max_children"), kode di bind mount volume eksternal, `APP_DEBUG=true`. Saat siaran, worker ikut memakai 2 CPU yang sama, sehingga antrean php-fpm makin panjang.
- Temuan: php-fpm yang berjalan berjam-jam selama pengembangan (opcache dengan banyak berkas berubah) membuat lonjakan 7–24 detik bahkan pada 2 klien; setelah `kill -USR2 1` (muat ulang php-fpm) lonjakan hilang. Ukur ulang selalu setelah php-fpm dimuat ulang.
- Tes otomatis `GamasBroadcastTest`: menetapkan GAMAS untuk 1.000 pelanggan dan membuka halaman GAMAS, daftar tiket, dan daftar GAMAS saat siaran berjalan, masing-masing < 2 detik, karena request web hanya mengantre pekerjaan.
- Belum lulus untuk beban paralel tinggi. Perlu diukur ulang di server T5 (CPU sendiri, `APP_DEBUG=false`, `opcache.validate_timestamps=0`, `pm.max_children` sesuai memori).

### Mengulang

```bash
docker compose --profile queue up -d
docker compose exec -u root app kill -USR2 1
docker compose exec app php artisan optimize
docker compose exec app php scripts/perf/web-during-broadcast.php --email=noc@demo-nusantara.test --requests=300 --concurrency=10
docker compose exec app php scripts/perf/web-during-broadcast.php --email=noc@demo-nusantara.test --recipients=0 --requests=300 --concurrency=10
docker compose exec app php artisan optimize:clear
```

Opsi: `--recipients` (0 = tanpa siaran), `--batch-size`, `--batch-delay`, `--requests`, `--concurrency`, `--base` (bawaan `http://nginx`), `--json`. Siaran dibatalkan di akhir; baris uji tetap di `notification_logs` dengan kunci `perf:{run}:{n}`. Keluar dengan kode 1 bila ada respons bukan 200 atau p95 ≥ 2 detik.

