# Scope Proyek: Sistem Manajemen ISP Terpadu Berbasis SaaS

Sumber: `docs/_sumber/kak.md` (KAK PT Digital Jaringan Bersama). Dokumen ini hanya merangkum isi KAK, tanpa fitur tambahan.

## 1. Tujuan Sistem

Satu platform SaaS multi-tenant (Multi-ISP, Multi-Cabang, Multi-POP) dengan satu basis data terpusat yang:
- menyatukan kontrol Mikrotik, FreeRADIUS, dan ONT (TR-069) dalam satu dasbor NOC;
- mengotomatiskan invoice, denda, auto-isolir, dan buka blokir via Payment Gateway;
- menjaga saldo wallet reseller dari race condition, mempercepat SLA gangguan lewat tiket + GIS, dan mengirim notifikasi/GAMAS lewat antrean.

## 2. Modul (9 Modul KAK Bab II 2.2)

| # | Modul | Fungsi inti | Termin |
|---|-------|-------------|--------|
| 1 | Core & Multi-Tenancy | Isolasi `tenant_id` dalam satu DB, RBAC dinamis granular, Audit Trail (IP + aktivitas) | T2 |
| 2 | Network & Mikrotik Management | API Mikrotik untuk banyak router: bandwidth (Queue), monitor CPU/RAM, disconnect sesi | T3 |
| 3 | Radius & Internet Access | Native FreeRADIUS ke PostgreSQL (`radcheck`, `radreply`, `radacct`), sesi real-time, generate voucher Hotspot massal | T3 |
| 4 | Ekosistem Reseller & Wallet | Buku besar agen, potong saldo otomatis dengan Pessimistic Locking | T3 |
| 5 | TR-069 & GenieACS (ONT) | Remote provisioning ZTE/Huawei/Fiberhome: status perangkat, ubah SSID/Password, reboot | T3 |
| 6 | Billing, Payment & Keuangan | Recurring invoice, prorate, denda, auto-isolir harian, webhook Payment Gateway untuk buka blokir | T4 |
| 7 | CRM, Ticketing & Notifications | Helpdesk eskalasi gangguan, notifikasi omnichannel, broadcast GAMAS via queue batching | T4 * |
| 8 | Pemetaan Infrastruktur (GIS) | Google Maps + PostGIS untuk Tiang/ODP/ODC/Pelanggan, Spatial Query jarak ke ODP terdekat | T4 |
| 9 | Reporting & Export | Dasbor analitik per hierarki pengguna, ekspor Excel/CSV/PDF di background worker | T2 / T4 * |

\* Tabel termin KAK (6.3) tidak menyebut modul ini secara eksplisit:
- Modul 7: T4 hanya menyebut "notifikasi GAMAS & isolir". Helpdesk/tiket tidak punya termin sendiri, jadi ditaruh di T4 bersama notifikasi.
- Modul 9: "dasbor dasar" ada di Bulan Ke-2 (T2). Ekspor massal butuh queue worker Redis, yang baru disetel di T4.

Penempatan ini perlu dikonfirmasi ke PIC sebelum T2 dimulai.

## 3. Termin Pembayaran (KAK 6.3)

| Termin | Fokus | Bulan | Bobot | Nilai |
|--------|-------|-------|-------|-------|
| T1 | Requirement, arsitektur, infrastruktur dasar: VPS, Docker Compose, Nginx reverse proxy, skema PostgreSQL | 1 | 12% | Rp30.240.000 |
| T2 | Core System & UI/UX: UI, RBAC, hierarki `tenant_id`, Audit Trail | 2 | 15% | Rp37.800.000 |
| T3 | Network & Core Logic: API Mikrotik, tabel Native FreeRADIUS, TR-069, Pessimistic Locking wallet | 3–4 | 38% | Rp95.760.000 |
| T4 | Financial, GIS & Async: billing otomatis, PostGIS, queue worker Redis untuk GAMAS & isolir | 5 | 22% | Rp55.440.000 |
| T5 | Deployment, Security & Handover: CI/CD GitHub Actions, uji beban, perbaikan bug UAT, serah source code, pelatihan | 6 | 13% | Rp32.760.000 |
| **Total** | | **6 bulan** | **100%** | **Rp252.000.000** |

## 4. Aturan Teknis Wajib

Data & multi-tenancy
- MUST mengisolasi data tiap tenant dengan `tenant_id` di satu basis data terpusat.
- MUST menerapkan RBAC dinamis dengan hak akses granular.
- MUST mencatat Audit Trail persisten berisi IP dan aktivitas pengguna.
- MUST memakai PostgreSQL sebagai DB transaksional utama, dengan ekstensi PostGIS untuk data spasial.
- MUST mengelola relasi dan penguncian data lewat ORM (Eloquent).

Wallet & transaksi
- MUST membungkus setiap mutasi saldo wallet dalam Database Transaction dengan Pessimistic Locking (`lockForUpdate()`).
- MUST menolak transaksi yang membuat saldo minus, termasuk saat generate voucher massal.

Jaringan
- MUST mengintegrasikan FreeRADIUS secara native ke PostgreSQL (`radcheck`, `radreply`, `radacct`) tanpa API perantara.
- MUST mengontrol router Mikrotik lewat API Mikrotik (queue bandwidth, monitor CPU/RAM, disconnect).
- MUST mengelola ONT lewat TR-069 dengan GenieACS.

Billing & antrean
- MUST menjalankan auto-isolir harian lewat Cron Job / Redis Queue.
- MUST membuka blokir secara real-time dari Webhook Payment Gateway.
- MUST mengirim broadcast GAMAS lewat Asynchronous Job Queue dengan batching dan delay bertingkat untuk melindungi nomor WhatsApp dari blokir.
- MUST memindahkan ekspor data massal (Excel/CSV/PDF) ke background worker.
- MUST memakai Redis sebagai broker queue untuk GAMAS, laporan massal, dan auto-isolir.

GIS
- MUST memakai Spatial Query PostGIS untuk menghitung jarak calon pelanggan ke ODP terdekat.

Infrastruktur & delivery
- MUST membungkus Nginx, PostgreSQL, Redis, dan Web App dalam Docker Compose.
- MUST memakai Nginx sebagai web server dan API Gateway dengan subpath routing.
- MUST menulis commit dengan format Conventional Commits.
- MUST men-deploy otomatis via GitHub Actions ke VPS produksi memakai SSH connection variables.
- MUST melakukan audit keamanan, pengujian fungsional, dan uji beban sebelum UAT.

Deliverables (KAK Bab V)
- MUST menyerahkan aplikasi berjalan di VPS, source code beserta konfigurasi Docker/Nginx, skema DB, dokumentasi endpoint API, akun Superadmin, manual book (cetak + digital), video tutorial, BAST, dan dokumen lulus UAT.

## 5. Di Luar Scope

Layar berikut ada di `docs/ui/`, tetapi tidak termasuk 9 modul KAK. Status: **Fase 2 / Change Request**. Pengerjaannya butuh addendum biaya dan waktu di luar Rp252.000.000.

| Item | Layar di `docs/ui/` | Status |
|------|---------------------|--------|
| Pelacakan lokasi teknisi secara langsung, rute ke lokasi, dan aplikasi native (Android/iOS) | – | Fase 2 / Change Request |

| Uji kecepatan, live chat, dan redaman optik (RX Power) di layar pelanggan | Beranda & Status Internet; Profil & Perangkat; Pusat Bantuan & Tiket Chat | Fase 2 / Change Request |

Antarmuka Teknisi (layar Taskboard & List Tugas; Detail Tiket & Field View; Form Eksekusi Tindakan) **masuk scope** di Termin 4 sebagai sesi S4.7: mobile-first di aplikasi web yang sama, bukan aplikasi native. Untuk teknisi, yang tetap di luar scope adalah baris pelacakan lokasi pada tabel di atas.

Portal Pelanggan versi dasar **masuk scope** (keputusan pemilik proyek, 2026-12-04): mobile-first di aplikasi web yang sama, login di `/login` yang sama dengan staf. Isinya beranda (paket, status layanan, tagihan terdekat), tagihan dan pembayaran lewat Payment Gateway, perangkat ONT (lihat, ubah Wi-Fi, restart), dan tiket (buat, daftar, balas). Yang tetap di luar scope adalah baris ketiga tabel di atas.

Batasnya:
- Tiket, tagihan, dan status perangkat tetap dikelola dari panel admin/NOC (Modul 5, 6, 7). Portal Pelanggan hanya menampilkan dan menjalankan aksi atas data milik pelanggan itu sendiri.
- Fitur di layar Fase 2 yang tidak punya padanan di 9 modul tidak dikerjakan pada kontrak ini.
