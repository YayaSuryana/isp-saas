# Sistem Manajemen ISP Terpadu (SaaS)

Aplikasi Laravel multi-tenant untuk ISP: pelanggan, tagihan, wallet reseller, jaringan, perangkat, helpdesk, GIS, dan laporan.

## Mulai cepat pengembang baru

Butuh Docker dengan Compose v2. Semua layanan berjalan di container.

```bash
git clone https://github.com/YayaSuryana/isp-saas.git && cd isp-saas
cp .env.docker.example .env
docker compose up -d
docker compose exec app composer install
docker compose exec app php artisan migrate
```

Untuk mengecek hasilnya:

```bash
docker compose exec app php artisan test
curl localhost:8080/health   # 200: {"database":"ok","postgis_version":"3.7.0","redis":"ok"}
```

`APP_KEY` di `.env.docker.example` hanya untuk pengembangan. Jangan dipakai di produksi.

## Layanan

| Layanan | Isi | Port host |
|---|---|---|
| nginx | Reverse proxy dan subpath routing (`/`, `/api/`) | 8080 (`WEB_PORT`), HTTPS 8443 (`WEB_HTTPS_PORT`) |
| app | php-fpm 8.4, kode di-bind-mount | tidak dibuka |
| postgres | PostgreSQL 18 + PostGIS 3, database `isp_saas` dan `isp_saas_test` | 127.0.0.1:5433 |
| redis | Cache dan antrean | 127.0.0.1:6380 |
| worker, scheduler | `queue:work` dan `schedule:work`, profile `queue` | tidak dibuka |

Worker dan scheduler ikut menyala dengan `docker compose --profile queue up -d`.

Untuk HTTPS, taruh `fullchain.pem` dan `privkey.pem` di `docker/nginx/certs/`, set `NGINX_HTTPS=true` di `.env`, lalu jalankan `docker compose up -d nginx`.

## Perintah

| Perintah | Make |
|---|---|
| `docker compose up -d` | `make up` |
| `docker compose down` | `make down` |
| `docker compose exec app bash` | `make shell` |
| `docker compose exec app php artisan migrate` | `make migrate` |
| `docker compose exec app php artisan test` | `make test` |

Tes memakai database `isp_saas_test` (diatur di `phpunit.xml`).

## Dokumen

Lingkup ada di `docs/scope.md`, keputusan di `docs/decisions.md`, skema di `docs/schema.md`, dan status pekerjaan di `PROGRESS.md`.
