# Target dan Hasil Performa

Sumber target: `docs/_sumber/arsitektur.md` Tabel 2 (driver Performance) dan Tabel 5 (Kinerja autentikasi RADIUS).

## Target

| Kode | Area | Target | Cara ukur | Status |
|---|---|---|---|---|
| PERF-1 | Autentikasi RADIUS | p95 < 100 ms pada beban puncak | `scripts/radius/load-test.php` (Access-Request PAP lewat UDP, seperti radclient) | Terukur S3.4: lulus |
| PERF-2 | Halaman web | p95 < 2 detik saat proses massal berjalan | `scripts/perf/web-during-broadcast.php` (siaran WhatsApp 1.000 penerima) dan `scripts/perf/web-during-export.php` (ekspor 50.000 tagihan), keduanya lewat worker + permintaan HTTP paralel ke halaman admin | Siaran: terukur sebagian (lulus sampai 3 klien paralel). Ekspor 50.000 baris (sesi Dasbor & Ekspor): lulus, p95 372 ms (3 paralel) dan 801 ms (10 paralel) |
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


## Indeks GIST: pencarian ODP terdekat (sesi GIS)

Bukan target PERF tersendiri. KAK Modul 8 meminta Spatial Query PostGIS untuk jarak calon pelanggan ke ODP terdekat; bagian ini menunjukkan query itu memakai indeks GIST `odps_location_spatialindex` (dibuat S1.3), bukan membaca seluruh tabel.

Diukur oleh `tests/Feature/Gis/NearestOdpTest.php` (`test_the_query_uses_the_gist_index_on_odps_location`), dijalankan di setiap `php artisan test`: 10.000 ODP sintetis + 3 fixture dalam satu tenant, `ANALYZE`, lalu `EXPLAIN` atas query yang benar-benar dikirim `OdpSearch::nearest()` (titik -6,9147, 107,6098; radius 500 m). Dengan hanya 3 baris PostgreSQL memilih Seq Scan karena lebih murah, jadi tes memakai data yang cukup banyak dan tidak mematikan `enable_seqscan`. Rencana pada PostgreSQL 18 + PostGIS 3 (lingkungan pengembangan, 2026-12-03):

```
Limit  (cost=130.07..130.07 rows=1 width=187)
  ->  Sort  (cost=130.07..130.07 rows=1 width=187)
        Sort Key: (st_distance(odps.location, '0101…'::geography, true)), odps.code
        ->  Nested Loop Left Join  (cost=13.71..130.06 rows=1 width=187)
              Join Filter: (customer_maps.odp_id = odps.id)
              Filter: ((odps.total_ports - COALESCE((count(*)), '0'::bigint)) > 0)
              ->  Nested Loop  (cost=4.46..108.26 rows=1 width=187)
                    ->  Bitmap Heap Scan on odps  (cost=4.32..99.95 rows=1 width=77)
                          Filter: ((tenant_id = '1'::bigint) AND st_dwithin(location, '0101…'::geography, '500'::double precision, true))
                          ->  Bitmap Index Scan on odps_location_spatialindex  (cost=0.00..4.32 rows=6 width=0)
                                Index Cond: (location && _st_expand('0101…'::geography, '500'::double precision))
                    ->  Index Scan using odcs_pkey on odcs  (cost=0.14..8.16 rows=1 width=126)
                          Index Cond: (id = odps.odc_id)
              ->  GroupAggregate  (cost=9.24..9.26 rows=1 width=16)
                    ...  (port terpakai per ODP dari customer_maps)
```

- `Bitmap Index Scan on odps_location_spatialindex` dengan `Index Cond: location && _st_expand(titik, 500)`: indeks GIST mengambil hanya ODP di kotak sekitar radius (perkiraan 6 dari 10.003 baris).
- `st_dwithin(...)` di `Filter` memeriksa jarak tepat pada baris hasil indeks; ODP penuh dibuang oleh `Filter` port, lalu hasil diurutkan menurut `st_distance`.
- Tes gagal bila rencana tidak memuat pemindaian indeks itu atau memuat `Seq Scan on odps`.
- Akurasi jarak: tes membandingkan `ST_Distance` (elipsoid WGS 84) dengan rumus haversine (bola, R = 6.371.008,8 m) dalam toleransi 0,5% atau 2 m, mana yang lebih besar. Hasil terukur:

| ODP fixture | Haversine | ST_Distance | Selisih |
|---|---|---|---|
| ODP-C (penuh) | 59,821 m | 59,549 m | −0,27 m (−0,45%) |
| ODP-A, 0,001° ke utara | 111,195 m | 110,590 m | −0,61 m (−0,54%) |
| ODP-B, 0,0032° ke timur | 353,236 m | 353,649 m | +0,41 m (+0,12%) |

  Dekat khatulistiwa busur meridian di elipsoid sekitar 0,5% lebih pendek dari bola, sehingga ODP-A sedikit melewati 0,5% dan lolos lewat batas 2 m. Pada jarak ratusan meter selisih ini di bawah 1 m.

## PERF-2: Halaman web saat ekspor 50.000 baris (sesi Dasbor & Ekspor)

Brief: ekspor 50.000 baris tidak membuat request web melewati 2 detik. Request ekspor hanya menyimpan baris `exports` dan mengantre `RunExport`; worker membaca tagihan per 5.000 baris (`lazyById`) dan menulis CSV/XLSX lewat OpenSpout (streaming).

**Tes otomatis** (`tests/Feature/Reporting/ExportPerformanceTest.php`, setiap `php artisan test`): 50.000 tagihan Desember dibuat lewat `generate_series`, antrean database, worker `queue:work` sungguhan dalam proses tes. Gagal bila request ≥ 2 detik, baris ≠ 50.000, atau tambahan memori puncak worker ≥ 128 MB. Hasil 2026-12-03:

| Langkah | CSV | XLSX |
|---|---|---|
| POST ekspor | 0,44 s | 0,05 s |
| GET `/exports`, `/billing`, `/dashboard` (50.000 tagihan, ekspor antre) | 0,33 / 0,44 / 0,14 s | 0,22 / 0,49 / 0,32 s |
| Worker (dalam proses tes) | 21,5 s, +7,1 MB, berkas 7,3 MB | 17,5 s, +6,8 MB, berkas 2,5 MB |

Query baca per chunk 15 ms (EXPLAIN ANALYZE, indeks `invoices_pkey` + `customers_pkey`); sisa waktu worker adalah biaya PHP per baris di dalam proses tes.

**Aplikasi sungguhan** (`scripts/perf/web-during-export.php --email=keuangan@demo-nusantara.test`): 50.000 tagihan uji ditambahkan ke tenant demo, ekspor dijalankan lewat HTTP dan worker kontainer, halaman `/dashboard`, `/billing`, `/exports`, `/customers` diminta paralel sampai ekspor selesai, lalu data uji, ekspor, dan berkasnya dihapus. Docker Desktop di Mac (2 vCPU, `pm.max_children` 6), 2026-12-03:

| Ukuran | Ekspor | Worker | Permintaan | p50 | p95 | Maks |
|---|---|---|---|---|---|---|
| Tanpa ekspor (pembanding, `--baseline=32`), 3 paralel | – | – | 32 | 90 ms | 320 ms | 341 ms |
| 3 paralel | CSV | 3 s | 100 | 116 ms | 372 ms | 498 ms |
| 3 paralel | XLSX | 4 s | 84 | 135 ms | 285 ms | 404 ms |
| 10 paralel | CSV | 4 s | 156 | 365 ms | 801 ms | 1.320 ms |

Pengukuran pertama, sebelum php-fpm dimuat ulang (`kill -USR2 1`), memberi p95 2.599 ms dengan 3 paralel. Pada saat itu pembuatan data uji juga butuh 22,5 detik, dibanding 2,4 detik pada pengukuran sesudahnya, jadi mesin sedang sibuk dan opcache php-fpm sudah lama berjalan (gejala yang sama dengan PERF-2 siaran). Semua pengukuran sesudah php-fpm dimuat ulang lulus. Perlu diukur ulang di server produksi.
