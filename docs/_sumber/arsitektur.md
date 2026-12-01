## LKP Praktikum 12 RPLL

Arsitektur Perangkat Lunak

------------------------------------------------------------------------

# Tujuan Praktikum

Setelah menyelesaikan praktikum ini, mahasiswa diharapkan mampu:

> 1\. Memahami konsep fundamental arsitektur perangkat lunak Mengidentifikasi kebutuhan arsitektur (*architectural drivers*) seperti kebutuhan non-fungsional, batasan, dan kebutuhan bisnis/fungsional.
>
> 2\. Mendesain solusi arsitektural menggunakan *architecture patterns* (layered, microservices, event-driven, pipeline, dll.).
>
> 3\. Membuat artefak arsitektur: *architecture diagram*, *C4 model view*, dan *architecture decision record* (ADR).

# Instruksi Kerja

> 1\. Praktikum dapat dikerjakan kelompok
>
> 2\. Gunakan perangkat bantu diagram: draw.io, Lucidchart, Visual Paradigm, atau lainnya.
>
> 3\. Gunakan studi kasus sistem yang kelompok Anda akan kembangkan.

**Referensi:** Buku Head First Software Architecture (Chapter 9 Do It Yourself)

# Identitas Kelompok

<table style="width:97%;">
<colgroup>
<col style="width: 19%" />
<col style="width: 77%" />
</colgroup>
<thead>
<tr>
<th><strong>Nama kelompok</strong></th>
<th>Kelompok 6</th>
</tr>
</thead>
<tbody>
<tr>
<td><strong>Anggota (NIM)</strong></td>
<td>Ahmad Daud Juned (M0503261003)<br />
Muti'ah Khairunnisa (M0403231901)<br />
Yaya Suryana (M0503261018)</td>
</tr>
<tr>
<td><strong>Nama sistem / studi kasus</strong></td>
<td>Sistem Manajemen ISP Terpadu Berbasis SaaS, studi kasus PT Digital Jaringan Bersama</td>
</tr>
<tr>
<td><strong>Deskripsi singkat sistem</strong></td>
<td>Platform web terpusat untuk mengelola operasional ISP multi-cabang melalui 9 modul terintegrasi—mulai dari kontrol jaringan, manajemen pelanggan, hingga keuangan. Sistem ini mempermudah pengawasan jaringan, mengotomatiskan penagihan serta isolir pelanggan, sekaligus mengamankan saldo reseller.</td>
</tr>
</tbody>
</table>

**1. Identifikasi Karakteristik Arsitektur**

- Kualitas Non-Fungsional (performance, scalability, availability, security, traceability, dll.)

- Batasan Arsitektur (teknologi wajib, integrasi sistem, peraturan, standar)

- Kebutuhan Bisnis yang paling kritis

# Jawaban

**Tabel 1. Kualitas non-fungsional**

| **No** | **Karakteristik** | **Kategori** | **Target terukur** | **Alasan / dampak bisnis** |
|----|----|----|----|----|
| 1 | Reliability: integritas & konsistensi data | Operational | Saldo reseller tidak pernah negatif pada 100 transaksi konkuren; saldo sama dengan jumlah mutasi ledger. | Race condition membuat saldo minus, merusak ledger kas, dan menyebabkan kebocoran pendapatan. |
| 2 | Security & privacy: isolasi tenant, RBAC, audit trail | Cross-cutting | 0 kebocoran data antar-tenant pada uji otorisasi; 100% aksi mutasi tercatat (pengguna, IP, waktu). | Banyak ISP berbagi satu basis data; data identitas pelanggan dan kendali jaringan sangat sensitif (UU PDP). |
| 3 | Performance: autentikasi RADIUS dan responsivitas web | Operational | Query autentikasi p95 \< 100 ms; halaman web p95 \< 2 detik saat proses massal berjalan. | Autentikasi harus instan; proses massal (GAMAS, ekspor) tidak boleh membuat server timeout. |
| 4 | Scalability | Operational | Minimal 10.000 pelanggan aktif dan ratusan router; tenant baru tanpa ubah kode. | Pertumbuhan pelanggan dan ekspansi multi-ISP/cabang. |
| 5 | Availability & robustness | Operational | Uptime 99,5% per bulan; job gagal dicoba ulang otomatis dan tidak ada job hilang. | Gangguan sistem menghambat penagihan, isolir, dan kerja NOC. |
| 6 | Deployability & maintainability | Process / Structural | Deployment ke staging otomatis lewat CI/CD tanpa langkah manual pada tiap sprint. | Tim kecil dan jadwal 6 bulan menuntut rilis cepat dan minim kesalahan manusia. |

**Tabel 2. Batasan arsitektur**

| **Jenis batasan** | **Batasan yang berlaku** |
|----|----|
| Teknologi | Docker Compose untuk seluruh layanan (Nginx, PostgreSQL, Redis, Web App) di VPS produksi; PostgreSQL dengan ekstensi PostGIS; ORM enterprise (Eloquent atau Sequelize); Redis sebagai broker antrean; FreeRADIUS native langsung ke PostgreSQL; Conventional Commits dan CI/CD GitHub Actions. |
| Integrasi sistem | API MikroTik RouterOS; TR-069 melalui GenieACS (ZTE, Huawei, Fiberhome); Payment Gateway (Midtrans/Xendit/Tripay) dengan webhook; WhatsApp API resmi dan Email; Google Maps dan PostGIS. |
| Peraturan & standar | UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (data identitas pelanggan); data kartu pembayaran tidak disimpan karena diproses Payment Gateway; perizinan ISP ke regulator di luar lingkup proyek; standar biaya INKINDO dan IFPUG FPA untuk RAB. |
| Organisasi & biaya | Pagu Rp252.000.000 dibayar dalam 5 termin; tim kecil (PM/System Analyst, Senior Backend & Network Expert, Frontend & QA); pengadaan hardware router/OLT/ONT di luar lingkup; sponsor Darwin dan PIC Robby Januar Ismarhayadi. |
| Waktu | 6 bulan kalender dengan metodologi Agile/Iterative, 5 milestone, sprint 2 minggu; perancangan arsitektur dan skema basis data harus selesai pada Termin 1 (bulan ke-1). |

**Tabel 3. Kebutuhan bisnis yang paling kritis**

| **No** | **Kebutuhan bisnis paling kritis** | **Alasan** |
|----|----|----|
| 1 | Otomatisasi penagihan, isolir, dan pembukaan blokir (zero revenue leakage) | Proses manual rentan human error dan keterlambatan sehingga terjadi kebocoran pendapatan dan arus kas terganggu. |
| 2 | Integritas saldo dan transaksi reseller | Saldo minus akibat race condition merusak kepercayaan agen dan integritas ledger kas. |
| 3 | Sentralisasi kontrol jaringan multi-tenant (MikroTik, RADIUS, ONT dalam satu dashboard) | Sistem terfragmentasi memperpanjang waktu penanganan gangguan dan membatasi ekspansi multi-ISP/cabang. |

<table style="width:97%;">
<colgroup>
<col style="width: 29%" />
<col style="width: 68%" />
</colgroup>
<thead>
<tr>
<th><strong>Tiga karakteristik penentu arsitektur (top 3)</strong></th>
<th>1) Reliability (integritas &amp; konsistensi data)<br />
2) Security &amp; privacy (isolasi multi-tenant)<br />
3) Performance (autentikasi RADIUS dan responsivitas proses massal)</th>
</tr>
</thead>
<tbody>
</tbody>
</table>

**2. Identifikasi Logical Component**

Komponen logis diturunkan dengan menggabungkan pendekatan *workflow* (Tabel 4b) dan *actor/action* (Tabel 4a), Setiap komponen berperan pada satu alur kerja dan tidak sekadar mengelola satu entitas (CRUD). Gambar 1 hanya memuat hal logis; Redis, PostgreSQL, dan FreeRADIUS sebagai bagian arsitektur fisik ditampilkan pada Gambar 2.

Kunci diagram: *component* (kotak biru), *data entity* (catatan hijau), *actor* (elips kuning), *integration point* (segi enam oranye), dan *information flow* (panah).

# Jawaban

**Gambar 1. Arsitektur logis**

<img src="media/image1.png" style="width:5.4in;height:7.17429in" />

**Tabel 4a. Pendekatan actor/action**

| **Aktor** | **Aksi utama** | **Komponen** |
|----|----|----|
| Superadmin / Admin Cabang | Membuat tenant, mengatur pengguna, peran, dan hak akses | 1 |
| Admin Cabang / Teknisi | Mendaftarkan pelanggan, memilih paket, mengaktifkan layanan | 2, 7 |
| Keuangan | Meninjau tagihan, mencatat pembayaran, mengelola kas | 3 |
| Sistem (jadwal harian) | Membuat tagihan berulang, memeriksa jatuh tempo, memicu isolir | 3, 4 |
| Reseller / Agen | Deposit saldo, membuat dan menjual voucher | 5 |
| Pelanggan | Membayar tagihan, membuat tiket, terhubung ke internet | 3, 9, 6 |
| Helpdesk | Menangani tiket, menyiarkan gangguan massal | 9, 10 |
| NOC / Teknisi | Memantau router dan sesi, mengelola ONT, memetakan ODP/ODC, mengelola stok perangkat | 6, 7, 8, 11 |
| Manajemen Eksekutif | Melihat dasbor dan mengekspor laporan | 12 |

**Tabel 4b. Pendekatan workflow**

| **Alur kerja utama** | **Urutan langkah** | **Komponen yang terlibat** |
|----|----|----|
| Aktivasi pelanggan baru | Pendaftaran, pilih paket, penyiapan akun dan profil di router, penentuan ODP dan pemasangan perangkat, layanan aktif, tagihan pertama | 2, 7, 6, 11, 8, 3 |
| Siklus tagihan dan isolir | Tagihan dibuat, pengingat dikirim, pembayaran masuk, melewati jatuh tempo, isolir, pelunasan, akses dibuka kembali | 3, 10, 4, 6 |
| Penjualan voucher reseller | Deposit saldo, saldo dikunci dan dipotong, voucher aktif, pelanggan hotspot terautentikasi | 5, 6 |
| Penanganan gangguan massal | Tiket masuk, verifikasi NOC, gangguan massal ditetapkan, notifikasi dikirim, layanan pulih | 9, 10 |

**Tabel 4. Daftar komponen logis**

| **No** | **Komponen** | **Tanggung jawab** | **Entitas domain** | **Aktor / integrasi** | **Modul (Gambar 2)** |
|----|----|----|----|----|----|
| 1 | Tenant & Access Control | Isolasi tenant, pengelolaan pengguna, peran, dan hak akses, pencatatan jejak audit. | Tenant, pengguna, peran | Superadmin, Admin Cabang | Tenant & RBAC |
| 2 | Subscriber Onboarding | Registrasi pelanggan dan aktivasi layanan internet (PPPoE atau IP statis). | Pelanggan, layanan internet | Admin Cabang, Teknisi | Customer & Service |
| 3 | Invoicing & Payment Collection | Tagihan berulang, prorate, denda, pencatatan pembayaran, buku kas. | Tagihan, pembayaran, paket | Keuangan; Payment Gateway | Billing & Payment |
| 4 | Service Suspension & Reactivation | Menerapkan aturan jatuh tempo: isolir otomatis dan pembukaan kembali setelah pelunasan. | Status layanan, aturan jatuh tempo | Sistem (jadwal harian) | Billing & Payment |
| 5 | Reseller Sales & Balance Control | Deposit dan pemotongan saldo yang konsisten, pembuatan dan penjualan voucher. | Saldo reseller, mutasi, voucher | Reseller / Agen | Wallet & Voucher |
| 6 | Subscriber Authentication & Usage Accounting | Menyediakan data autentikasi dan otorisasi akses, mencatat sesi dan pemakaian. | Kredensial akses, sesi dan pemakaian | NOC; perangkat akses (NAS) | Network (+ FreeRADIUS) |
| 7 | Network Provisioning | Menyelaraskan profil, bandwidth, dan IP pool ke router; memutus sesi. | Router, profil bandwidth, IP pool | NOC, Teknisi; router MikroTik | Network |
| 8 | Device & Equipment Management | Memantau dan mengonfigurasi ONT dari jarak jauh; mengelola stok dan penugasan perangkat. | Perangkat ONT, stok perangkat | Teknisi; ACS (TR-069) | ONT & Inventory |
| 9 | Ticket & Incident Handling | Menangani tiket dan menetapkan gangguan massal per area. | Tiket, balasan, gangguan massal | Helpdesk, Pelanggan | Helpdesk & CRM |
| 10 | Notification Dispatch | Mengirim pengingat tagihan dan pemberitahuan gangguan secara bertahap. | Pesan, jadwal notifikasi | WhatsApp dan Email | Helpdesk & CRM |
| 11 | Infrastructure Mapping | Memetakan ODC, ODP, dan lokasi pelanggan; mencari ODP terdekat. | ODC, ODP, lokasi pelanggan | Teknisi, NOC; layanan peta | GIS Mapping |
| 12 | Reporting & Export | Dasbor analitik sesuai hierarki pengguna dan ekspor laporan. | Membaca seluruh entitas | Manajemen Eksekutif | Reporting & Export |

**Tabel 4c. Pemetaan karakteristik ke komponen**

| **Karakteristik** | **Komponen yang dibentuk atau dipengaruhi** | **Dampak struktural** |
|----|----|----|
| Reliability (integritas) | 5 Reseller Sales & Balance Control, 3 Invoicing & Payment Collection | Komponen ini memakai transaksi atomik dan catatan mutasi yang tidak dihapus; tidak boleh dipecah ke basis data terpisah. |
| Security & privacy | 1 Tenant & Access Control (berlaku lintas seluruh komponen) | Konteks tenant dan hak akses diterapkan di semua komponen, bukan di satu komponen saja. |
| Performance | 6 Subscriber Authentication, 10 Notification Dispatch | Autentikasi membaca data akses langsung dan ringan; pengiriman notifikasi dibatasi dan dijalankan terpisah dari antarmuka web. |
| Scalability | 4 Service Suspension, 10 Notification Dispatch, 12 Reporting | Pemrosesan massal terpisah dari proses web sehingga dapat ditambah sendiri. |
| Availability & robustness | 4 Service Suspension, 10 Notification Dispatch | Proses gagal dicoba ulang dan tidak boleh hilang; aturan isolir tidak boleh terlewat. |
| Deployability & maintainability | Seluruh komponen | Batas komponen jelas agar dapat diuji dan dirilis per sprint. |

# 3. Pilih Architectural Pattern

| **Pola arsitektur yang dipilih** | **Modular Monolith**: partisi berdasarkan domain, deployment monolitik, dengan Queue Worker untuk proses asinkron |
|----|----|

Dua dimensi pemilihan gaya arsitektur: (1) **partitioning**, yaitu kode dipisah menurut domain (mengikuti komponen logis pada Gambar 1) dan bukan menurut lapisan teknis; (2) **deployment**, yaitu seluruh komponen dirilis sebagai satu unit (monolitik), sedangkan Queue Worker dan FreeRADIUS berjalan sebagai proses terpisah dari basis kode atau konfigurasi yang sama.

**Tabel 5a. Perbandingan alternatif gaya arsitektur**

| **Gaya** | **Kelebihan** | **Kekurangan terhadap driver dan batasan** | **Keputusan** |
|----|----|----|----|
| Layered (partisi teknis, monolitik) | Sederhana dan murah. | Perubahan satu fitur domain menembus semua lapisan; batas domain tidak tegas sehingga sulit dipisah dan dirilis per modul. | Tidak dipilih |
| Modular Monolith (partisi domain, monolitik) | Transaksi atomik antar modul mudah (mendukung Reliability); biaya dan operasional rendah; batas domain tegas; dapat diekstrak kelak. | Skala tidak independen per modul; batas modul bisa terkikis; basis data tunggal menjadi titik beban. | Dipilih |
| Microservices (partisi domain, terdistribusi) | Skalabilitas dan kelincahan tinggi; deploy per layanan. | Transaksi saldo dan tagihan lintas layanan memerlukan saga dan eventual consistency sehingga melemahkan Reliability; biaya operasional dan kompleksitas tinggi untuk tim kecil, 6 bulan, pagu Rp252 juta. | Tidak dipilih |
| Event-driven | Skalabilitas dan responsivitas tinggi. | Eventual consistency, penelusuran alur sulit, kompleksitas tinggi; manfaatnya sebagian sudah diperoleh dari antrean untuk proses massal. | Hanya dipakai terbatas (antrean) |

## 1. Mengapa pola tersebut paling cocok?

- **Transaksi lintas modul.** Billing, wallet, layanan pelanggan, dan RADIUS berbagi satu basis data PostgreSQL. Dalam satu aplikasi, transaksi ACID dan pessimistic locking (lockForUpdate) dapat dipakai langsung tanpa transaksi terdistribusi atau saga.

- **Tim kecil, 6 bulan, pagu Rp252 juta.** Satu deployable lewat Docker Compose dan satu pipeline CI/CD jauh lebih murah dioperasikan dibanding banyak layanan terpisah.

- **Sesuai ketentuan KAK.** KAK sudah menetapkan Nginx, Web App, PostgreSQL, dan Redis dalam satu ekosistem Docker Compose.

- **Batas domain jelas.** Sembilan modul memiliki entitas sendiri, sehingga dapat dipisah sebagai modul dengan batas yang tegas dan diekstrak menjadi layanan bila kelak dibutuhkan.

- **Beban berat tidak memblokir web.** Isolir, GAMAS, dan ekspor dijalankan Queue Worker dari kode yang sama tanpa harus memecah sistem menjadi microservices.

## 2. Trade-off negatif

- Skala tidak independen per modul; seluruh Web App diskalakan bersama (worker tetap dapat ditambah terpisah).

- Batas modul bisa terkikis seiring waktu bila tidak disiplin; perlu aturan dependensi antar modul yang diperiksa di CI.

- Basis data tunggal menjadi titik beban dan titik kegagalan; membutuhkan indeks yang tepat, backup, dan rencana replikasi.

- Satu unit deployment: kesalahan pada satu modul dapat memengaruhi rilis dan ketersediaan seluruh aplikasi.

## 3. Pemenuhan architectural drivers

Pola ini memenuhi driver utama melalui transaksi database tunggal untuk integritas, tenant scope dan RBAC di shared kernel untuk keamanan, FreeRADIUS yang membaca PostgreSQL langsung untuk kinerja, serta Queue Worker Redis untuk ketahanan proses asinkron. Rincian ada pada Tabel 5.

**Tabel 5. Pemenuhan architectural drivers**

| **Driver** | **Mekanisme arsitektural** | **Cara verifikasi** |
|----|----|----|
| Integritas & konsistensi data | Satu basis data terpusat sehingga transaksi atomik lintas modul (keputusan arsitektural). Penguncian baris saldo dan ledger mutasi yang tidak dihapus adalah mekanisme desain untuk menjalankannya. | Load test 100 permintaan pemotongan konkuren: saldo tidak negatif. Rekonsiliasi otomatis: saldo = jumlah mutasi ledger. |
| Keamanan & isolasi tenant | Kolom tenant_id pada seluruh tabel dengan global scope ORM; middleware RBAC; audit trail (pengguna, IP, waktu, aksi); HTTPS di Nginx. | Uji otorisasi otomatis lintas tenant (harus 403 atau kosong); audit keamanan basis data pada Termin 5. |
| Kinerja autentikasi RADIUS | FreeRADIUS native membaca radcheck/radreply langsung dari PostgreSQL tanpa API perantara; indeks pada username dan tenant_id. | Load test autentikasi (radclient): p95 \< 100 ms pada beban puncak. |
| Responsivitas & ketahanan proses asinkron | Redis queue dan Queue Worker terpisah dari proses web; delay batching GAMAS; job idempoten dengan retry; scheduler untuk auto-isolir. | Ukur latensi web saat 1.000 pesan GAMAS dikirim; uji job gagal harus dicoba ulang dan tidak ada job hilang. |
| Skalabilitas & ketersediaan | Web App stateless di belakang Nginx; Worker dapat direplikasi; kontainer di-restart otomatis oleh Docker; backup basis data terjadwal. | Load test jumlah pelanggan dan router; pemantauan uptime bulanan terhadap target 99,5%. |

*Catatan strategis vs taktis: ADR hanya memuat keputusan yang sulit diubah dan punya trade-off signifikan (pola arsitektur dan multi-tenancy). Hal seperti lockForUpdate, indeks, atau jumlah retry adalah keputusan desain yang mudah diubah sehingga tidak dibuat ADR.*

# 4. Dokumentasikan Architecture Decisions

- Buat Architecture Decision Record (ADR)

**Tabel 6. Architecture Decision Record 001**

| **Title** | Menggunakan Modular Monolith dengan Queue Worker untuk Sistem Manajemen ISP Terpadu |
|----|----|
| **Status** | Proposed |
| **Context** | Tiga driver utama: Reliability (integritas saldo dan tagihan), Security & privacy (multi-tenant), dan Performance. Sembilan modul berbagi data pelanggan, layanan, tagihan, dan saldo sehingga membutuhkan transaksi atomik. Tim kecil, jadwal 6 bulan, pagu Rp252 juta, dan KAK menetapkan Docker Compose dengan Nginx, PostgreSQL, Redis, dan satu Web App. Proses berat (isolir, GAMAS, ekspor) tidak boleh memblokir proses web. |
| **Decision** | Memilih gaya Modular Monolith (partisi domain, deployment monolitik): satu aplikasi web modular (satu codebase, satu deployable) dengan 9 modul berbatas jelas dan shared kernel. Proses berat dijalankan Queue Worker (Redis) dari codebase yang sama. FreeRADIUS berjalan sebagai kontainer terpisah dan membaca PostgreSQL langsung. Modul hanya berinteraksi lewat service/antarmuka publik, bukan menulis tabel modul lain. |
| **Consequences** | Positif: transaksi ACID dan locking sederhana, deployment mudah, biaya dan kompleksitas operasional rendah, pengembangan cepat. Negatif: skala tidak independen per modul, perlu disiplin batas modul (cek dependensi di CI), basis data tunggal menjadi titik beban. Alternatif yang dipertimbangkan dan ditolak: Layered, Microservices, dan Event-driven (Tabel 5a). Jalur evolusi: modul seperti Network atau notifikasi dapat diekstrak menjadi layanan bila beban menuntut. |

**Tabel 7. Architecture Decision Record 002 (opsional)**

| **Title** | Isolasi multi-tenant dengan kolom tenant_id pada satu basis data terpusat |
|----|----|
| **Status** | Proposed |
| **Context** | KAK mensyaratkan arsitektur multi-tenancy dalam satu basis data terpusat. Data antar ISP/cabang harus terisolasi, namun superadmin tetap membutuhkan visibilitas lintas tenant dan pelaporan terpadu. |
| **Decision** | Seluruh tabel bisnis, termasuk tabel RADIUS, memiliki kolom tenant_id. Filter tenant diterapkan otomatis melalui global scope ORM dan middleware, dikombinasikan dengan RBAC. Row-Level Security PostgreSQL dipertimbangkan sebagai lapisan pengaman tambahan. |
| **Consequences** | Positif: sederhana, murah, satu migrasi skema, mudah untuk pelaporan lintas tenant. Negatif: risiko kebocoran data bila filter terlewat (dimitigasi uji otorisasi otomatis), kemungkinan noisy neighbor, serta backup/restore per tenant lebih sulit. |

# 5. Diagram Arsitektur Software dan Penjelasan Singkat

**Gambar 2. Diagram arsitektur software (C4 container view)**

<img src="media/image2.png" style="width:6.2in;height:6.73143in" />

## Alur utama

- **Akses pengguna:** browser mengakses Nginx lewat HTTPS, Nginx meneruskan ke Web App, lalu Web App membaca dan menulis PostgreSQL dalam transaksi.

- **Penagihan:** Scheduler memicu job harian ke Redis. Queue Worker membuat invoice, menghitung denda, menjalankan isolir ke MikroTik, dan mengirim notifikasi WhatsApp/Email dengan delay batching.

- **Pembayaran:** Payment Gateway mengirim webhook ke Web App. Sistem memvalidasi, mencatat pembayaran, menandai invoice lunas, lalu memicu pembukaan blokir.

- **Wallet reseller:** setiap pemotongan saldo berjalan dalam database transaction dengan lockForUpdate sehingga saldo tidak bisa negatif.

- **Autentikasi pelanggan:** NAS MikroTik melakukan autentikasi RADIUS ke FreeRADIUS yang membaca tabel radcheck/radreply dan menulis radacct langsung ke PostgreSQL, tanpa melewati Web App.

## Batas modul

Web App berisi 9 modul dalam satu proses. Shared kernel (autentikasi, RBAC, tenant scope, audit trail, ORM) dipakai semua modul. Setiap modul hanya menulis tabel miliknya dan berinteraksi dengan modul lain lewat service publik. Queue Worker memakai codebase yang sama tetapi berjalan sebagai proses terpisah, sedangkan FreeRADIUS dan basis data berada di kontainer sendiri.

## Komponen penting

- **Nginx:** reverse proxy dan API gateway.

- **Web App (Modular Monolith):** logika bisnis 9 modul dan REST API.

- **PostgreSQL + PostGIS:** penyimpanan transaksional dan spasial dengan tenant_id.

- **Redis + Queue Worker + Scheduler:** pemrosesan asinkron (isolir, GAMAS, ekspor).

- **FreeRADIUS:** autentikasi dan akuntansi PPPoE/Hotspot.

- **GitHub Actions:** pipeline CI/CD ke VPS lewat SSH.
