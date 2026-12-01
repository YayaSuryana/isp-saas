**KERANGKA ACUAN KERJA (KAK)**

**PENGEMBANGAN SISTEM MANAJEMEN ISP TERPADU BERBASIS SAAS**

**PT DIGITAL JARINGAN BERSAMA**

**Kantor Pusat Operasional, Kuningan, Jawa Barat**

## **BAB I: PENDAHULUAN**

### **1.1. Latar Belakang**

Pertumbuhan masif jumlah pelanggan dan perluasan infrastruktur jaringan PT Digital Jaringan Bersama secara langsung menuntut adanya modernisasi operasional yang terukur. Saat ini, laju proses bisnis terhambat secara signifikan oleh ekosistem sistem yang terfragmentasi. Tim operasional dipaksa bekerja secara tidak efisien karena manajemen ratusan *router* Mikrotik, konfigurasi perangkat ONT/CPE di rumah pelanggan, hingga pemantauan sesi infrastruktur Radius (PPPoE/Hotspot) masih dieksekusi melalui berbagai *platform* dan jendela *login* yang berbeda. Kondisi silo ini tidak hanya memicu latensi operasional yang tinggi, tetapi juga memperpanjang *lead time* resolusi keluhan pelanggan di tingkat *Helpdesk* dan NOC (*Network Operation Center*).

Dari sisi manajerial, kelemahan paling krusial terletak pada sektor finansial dan penagihan yang berdampak langsung pada arus kas (*cash flow*) perusahaan. Proses *billing* bulanan, kalkulasi denda keterlambatan, eksekusi isolir bagi pelanggan yang menunggak, hingga pembukaan blokir pascabayar masih bergantung pada intervensi dan validasi manual. Rantai proses ini sangat rentan terhadap *human error* dan penundaan waktu (*delay*), yang secara akumulatif bermuara pada kebocoran pendapatan perusahaan (*revenue leakage*). Ekosistem kemitraan juga turut terdampak; transaksi serentak oleh agen *reseller voucher* sering mengalami eksploitasi celah *race condition* saat beban *server* tinggi, yang memicu anomali saldo minus pada sistem dompet digital dan merusak integritas buku besar (*ledger*) kas.

Permasalahan operasional ini merambat hingga ke eksekusi lapangan dan manajemen hubungan pelanggan. Ketiadaan visualisasi pemetaan spasial (GIS) membuat teknisi kesulitan mengidentifikasi titik presisi dari gangguan infrastruktur fisik, seperti letak ODP (*Optical Distribution Point*) dan ODC (*Optical Distribution Cabinet*), sehingga memperpanjang *downtime* jaringan. Di saat yang sama, prosedur mitigasi komunikasi Gangguan Massal (GAMAS) masih dilakukan secara manual tanpa mekanisme antrean asinkron (*queueing*). Praktik ini membebani sumber daya dan sangat berisiko memicu pemblokiran nomor WhatsApp resmi operasional oleh penyedia layanan akibat terdeteksi sebagai *spam*, yang pada akhirnya melumpuhkan jalur komunikasi utama antara perusahaan dan pelanggan.

### **1.2. Maksud dan Tujuan**

**Maksud:** Maksud dari pengadaan pekerjaan ini adalah membangun dan mengimplementasikan sebuah platform Sistem Manajemen ISP Terpadu berbasis SaaS (*Software as a Service*) yang modern, skalabel, dan tangguh. Pengembangan ini difokuskan pada pemanfaatan arsitektur *multi-tenancy*, yang memungkinkan perusahaan untuk mengelola seluruh entitas operasional (Multi-ISP, Multi-Cabang, dan Multi-POP) secara terisolasi namun tetap terintegrasi di dalam satu ekosistem basis data terpusat. Ekosistem tersentralisasi ini dirancang untuk menghapus batasan operasional antar-sistem (*silo*), menyederhanakan proses pemeliharaan server, mempermudah perluasan wilayah bisnis di masa depan, serta memberikan visibilitas data secara *real-time* bagi manajemen eksekutif untuk mengambil keputusan strategis.

**Tujuan:**

1.  **Sentralisasi Kontrol Jaringan dan Infrastruktur (Single Pane of Glass):** Mengintegrasikan seluruh instrumen kendali jaringan—mulai dari manajemen puluhan *router* secara *remote* (API Mikrotik), otentikasi sesi pelanggan tanpa jeda (*Native FreeRADIUS*), hingga konfigurasi perangkat ONT pelanggan dari jarak jauh (TR-069)—ke dalam satu *dashboard* analitik terpadu. Hal ini bertujuan untuk meminimalkan *context-switching* dan menekan beban kerja tim *Network Operation Center* (NOC).

2.  **Otomatisasi Finansial dan Pengamanan Pendapatan (Zero Revenue Leakage):** Menghilangkan risiko kebocoran kas perusahaan akibat *human error* dengan mengotomatisasi siklus penagihan dari hulu ke hilir. Sistem akan menangani pembuatan *invoice* berkala, kalkulasi denda, eksekusi *auto-isolir* secara presisi pada detik jatuh tempo, hingga pembukaan blokir instan yang divalidasi langsung oleh sistem *Payment Gateway* secara *real-time*.

3.  **Proteksi Integritas Transaksi Ekosistem Kemitraan:** Membangun kepercayaan agen dan *reseller* dengan menjamin keakuratan sistem dompet digital (Buku Kas/Ledger). Sistem ini diwajibkan menerapkan protokol keamanan level basis data (*Pessimistic Locking* dan *Database Transaction*) untuk mencegah transaksi ganda atau eksploitasi celah *race condition* yang kerap memicu anomali saldo minus saat *generate voucher* secara massal.

4.  **Akselerasi SLA Penanganan Gangguan Lapangan Terintegrasi GIS:** Memangkas waktu tunggu (*lead time*) perbaikan jaringan guna memenuhi target *Service Level Agreement* (SLA) melalui kombinasi sistem tiket dan visualisasi pemetaan infrastruktur. Berbekal fitur *Spatial Query* (GIS), sistem mampu menyajikan kordinat presisi dan mengkalkulasi jarak terdekat teknisi ke ODP, ODC, maupun tiang distribusi, sehingga respons lapangan menjadi jauh lebih akurat dan terukur.

5.  **Mitigasi Komunikasi Asinkron dan Siaran GAMAS Aman:** Mengotomatisasi distribusi notifikasi tagihan dan pengumuman Gangguan Massal (GAMAS) secara terukur menggunakan infrastruktur *background job queue*. Mekanisme penundaan pengiriman berjenjang (*delay batching*) ini diimplementasikan untuk menyalurkan ribuan pesan secara stabil, menjaga tingkat keterkiriman (*deliverability*), dan secara absolut melindungi nomor kontak WhatsApp operasional dari risiko pemblokiran limitasi API pihak ketiga (*anti-banned*).

## **BAB II: RUANG LINGKUP PEKERJAAN & MODUL SISTEM**

### **2.1. Manajemen Proyek & Analisis Arsitektur**

Pekerjaan mencakup seluruh siklus pengembangan (SDLC), mulai dari penyusunan Dokumen Kebutuhan Sistem (SRS), perancangan UI/UX, hingga perakitan *backend* relasional. Pengembang wajib melakukan audit keamanan jaringan, pengujian fungsional, dan mengimplementasikan *pipeline CI/CD* (misalnya via GitHub Actions) untuk otomatisasi *deployment* langsung ke Virtual Private Server (VPS) produksi.

### **2.2. Spesifikasi Fungsional 9 Modul Utama**

1.  **Modul Core & Multi-Tenancy:** Sistem berbasis isolasi tenant_id dalam satu basis data terpusat. Menggunakan *Role-Based Access Control* (RBAC) dinamis untuk membatasi hak akses secara granular, dilengkapi *Audit Trail* persisten yang merekam IP dan aktivitas sistem.

2.  **Modul Network & Mikrotik Management:** Integrasi API Mikrotik untuk mengontrol puluhan *router* secara *remote*. Mencakup otomatisasi *Bandwidth Management* (*Queue*), pemantauan CPU/RAM, dan pemutusan sesi pelanggan (*disconnect*) langsung dari dasbor.

3.  **Modul Radius & Internet Access:** Integrasi *Native FreeRADIUS* langsung ke PostgreSQL (radcheck, radreply, radacct) tanpa API perantara guna menjamin otentikasi berkecepatan tinggi. Mendukung pemantauan sesi *real-time* dan *generate voucher* Hotspot secara massal.

4.  **Modul Ekosistem Reseller & Wallet:** Pengelolaan buku besar agen dengan pemotongan saldo otomatis. Secara absolut wajib mengimplementasikan penguncian transaksi basis data (*Pessimistic Locking / lockForUpdate()*) untuk mengeliminasi eksploitasi *race condition* (saldo minus).

5.  **Modul TR-069 & GenieACS (Manajemen ONT):** Dukungan vendor universal (ZTE, Huawei, Fiberhome) untuk *remote provisioning*. Teknisi dapat memantau status perangkat, mengubah SSID/Password, hingga mengeksekusi *Reboot* jarak jauh.

6.  **Modul Billing, Payment & Keuangan:** Mesin pembuat *Recurring Invoice* otomatis beserta kalkulasi harga *prorate* dan denda. Didukung eksekusi *Auto-Isolir* harian berbasis *Cron Job / Redis Queue* dan integrasi *Webhook Payment Gateway* untuk pembukaan blokir *real-time*.

7.  **Modul CRM, Ticketing & Notifications:** Sistem *helpdesk* untuk eskalasi kendala lapangan dan pengiriman notifikasi *omnichannel*. Fitur *Broadcast* GAMAS wajib menggunakan *Asynchronous Job Queue* (*Queue Batching*) dengan *delay* terstruktur agar nomor operasional terlindungi dari pemblokiran API WhatsApp.

8.  **Modul Pemetaan Infrastruktur (GIS):** Sinkronisasi Google Maps dan PostGIS untuk memetakan koordinat aset (Tiang, ODP, ODC, Pelanggan). Dilengkapi *Spatial Query* untuk menghitung jarak presisi antara calon pelanggan ke ODP terdekat.

9.  **Modul Reporting & Export:** Dasbor analitik multi-lapis yang disesuaikan dengan hierarki pengguna. Seluruh tugas ekspor data masif (Excel/CSV/PDF) dialihkan ke *backgroundworker* untuk mencegah *server timeout*.

## **BAB III: SPESIFIKASI TEKNOLOGI & INFRASTRUKTUR**

Untuk menjamin keandalan sistem dalam menangani trafik jaringan tinggi dan kelancaran proses asinkron, pengembangan wajib mengacu pada standar arsitektur dan teknologi berikut:

1.  **Infrastruktur & Orkestrasi:** Penggunaan **Docker Compose** untuk membungkus seluruh layanan secara terisolasi (termasuk Nginx, PostgreSQL, Redis, dan Web App) ke dalam satu ekosistem kontainer yang solid.

2.  **Reverse Proxy & Routing:** Konfigurasi **Nginx** sebagai *web server* sekaligus *API Gateway* untuk menangani *subpath routing bindings* dan mendistribusikan beban trafik secara efisien ke aplikasi lokal.

3.  **Database Management:** **PostgreSQL** bertindak sebagai basis data transaksional utama, dipadukan secara terintegrasi dengan ekstensi **PostGIS** untuk kebutuhan pemetaan spasial. Relasi dan integritas penguncian data wajib dikelola menggunakan ORM standar *enterprise* (seperti Sequelize atau Eloquent).

4.  **Cache & Queue Worker:** **Redis** diimplementasikan sebagai *broker* antrean (*queue*) tangguh untuk mengeksekusi tugas-tugas latar belakang yang berat (notifikasi GAMAS, cetak laporan massal, *auto-isolir*) guna mencegah beban berlebih pada *thread* utama aplikasi.

5.  **Version Control & Deployment:** Tata kelola *source code* wajib menerapkan kedisiplinan standar **Conventional Commits**. Proses pembaruan sistem (*deployment*) diotomatisasi sepenuhnya melalui *pipeline* CI/CD **GitHub Actions**, yang diarahkan langsung ke *Virtual Private Server* (VPS) produksi memanfaatkan *SSH connection variables*.

## **BAB IV: JANGKA WAKTU & METODOLOGI PELAKSANAAN**

Pekerjaan ini ditargetkan selesai dalam waktu 6 (enam) bulan kalender dengan menggunakan metodologi pengembangan Agile/Iterative guna memastikan setiap modul fungsional dapat dibangun dan divalidasi secara berkala:

|  |  |  |
|----|----|----|
| **No** | **Fase & Aktivitas** | **Durasi Pelaksanaan** |
| **1** | **Requirement & Architecture Setup:** Analisis proses bisnis komprehensif, perancangan skema relasional PostgreSQL, dan inisialisasi lingkungan infrastruktur (Docker Compose & Nginx). | Bulan Ke-1 |
| **2** | **UI/UX & Core System:** Desain purwarupa antarmuka, inisialisasi sistem *Role-Based Access Control* (RBAC), konfigurasi hierarki isolasi data (*tenant_id mapping*), dan perakitan dasbor dasar. | Bulan Ke-2 |
| **3** | **Network Integration & Logic:** Pengembangan skema *Native FreeRADIUS*, sinkronisasi API Mikrotik untuk manajemen *bandwidth*, integrasi arsitektur TR-069 (GenieACS), serta implementasi *Pessimistic Locking* untuk dompet *reseller*. | Bulan Ke-3 & Ke-4 |
| **4** | **Payment & GIS Integration:** Pemasangan *Webhook Payment Gateway*, pembuatan mesin *Recurring Billing*, pengaktifan pustaka pemetaan PostGIS, serta perakitan arsitektur Redis Queue untuk GAMAS dan *Auto-Isolir*. | Bulan Ke-5 |
| **5** | **Security, Deployment, & Handover:** Audit kerentanan basis data, inisiasi *pipeline* CI/CD, *deployment* ke server VPS produksi, pelaksanaan *User Acceptance Test* (UAT), perbaikan *bug*, pelatihan operator, dan serah terima sistem. | Bulan Ke-6 |
|  | **TOTAL DURASI PELAKSANAAN** | **6 Bulan** |

## **BAB V: KELUARAN (DELIVERABLES)**

## Pihak konsultan atau pengembang diwajibkan menyerahkan hasil akhir pekerjaan kepada perusahaan berupa:

## Aplikasi Sistem Manajemen ISP Terpadu: Platform berbasis *web* yang terintegrasi, telah terpasang penuh, dan berjalan lancar di *server* produksi (VPS).

## Repository *Source Code* Utama: Kode sumber aplikasi (*source code*) secara utuh beserta dokumentasi arsitektur kontainer, termasuk berkas konfigurasi Docker dan Nginx.

## Dokumentasi Teknis Sistem: Cetak biru struktur basis data (*Database Schema*) dan dokumentasi rute *Endpoint API* secara komprehensif.

## Kredensial Akses Terpusat: Penyerahan hak akses *Superadmin* secara eksklusif beserta konfigurasi bawaan untuk hierarki divisi di bawahnya.

## Panduan Penggunaan Operasional: *Manual Book* (*User Guide*) dalam format cetak maupun digital, serta Video Tutorial interaktif untuk mempermudah transfer pengetahuan ke tim internal.

## Dokumen Legal & Validasi: Berita Acara Serah Terima (BAST) pekerjaan dan dokumen pengesahan tanda lulus *User Acceptance Testing* (UAT).

## **BAB VI: ANGGARAN & ORGANISASI PELAKSANA**

### **6.1. Pagu Anggaran**

## Pagu anggaran keseluruhan untuk kegiatan Pengembangan Sistem Manajemen ISP Terpadu berbasis SaaS ini adalah sebesar Rp252.000.000 (Dua Ratus Lima Puluh Dua Juta Rupiah).

### **6.2. Struktur Organisasi Proyek**

- **Sponsor Proyek:** Darwin (Direktur PT Digital Jaringan Bersama)

- **Liaison/PIC Lapangan:** Robby Januar Ismarhayadi (Teknisi - Telp: 0819-0211-6798)

- **Tim Pengembang (Konsultan):** Mengingat kompleksitas logika sistem seperti penanganan *Pessimistic Locking*, skema Radius radcheck/radacct, dan pembagian trafik *reverse proxy*, penyelesaian proyek sangat bertumpu pada kompetensi ahli *Backend Developer* yang memiliki pengalaman kuat dalam arsitektur basis data relasional, manajemen server kontainer, serta pemrosesan data asinkron.

### **6.3. Jadwal Milestones dan Termin Pembayaran**

|  |  |  |  |
|----|----|----|----|
| **Termin** | **Fokus Pengerjaan Teknis (Milestones)** | **Bobot FP** | **Nilai Termin Pembayaran** |
| Termin 1 | Requirement, Architecture & Infrastruktur Dasar: Konfigurasi VPS, orkestrasi Docker Compose, routing reverse proxy Nginx, dan desain skema relasional PostgreSQL. | 12% | Rp30.240.000 |
| Termin 2 | Core System & UI/UX: Rilis antarmuka pengguna (UI), modul Role-Based Access Control (RBAC), hierarki tenant_id, dan rekam jejak (Audit Trail). | 15% | Rp37.800.000 |
| Termin 3 | Network & Core Logic: Integrasi API MikroTik, implementasi tabel Native FreeRADIUS, setup sistem TR-069, dan penguncian transaksi dompet (Pessimistic Locking). | 38% | Rp95.760.000 |
| Termin 4 | Financial, GIS & Asynchronous Tasks: Kalkulasi billing otomatis, pemetaan spasial PostGIS, dan penyetelan queue worker Redis untuk notifikasi GAMAS & isolir. | 22% | Rp55.440.000 |
| Termin 5 | Deployment, Security & Handover: Pipeline CI/CD via GitHub Actions, pengujian performa beban tinggi, perbaikan bug (UAT), penyerahan source code, dan pelatihan operasional. | 13% | Rp32.760.000 |
| Total | Serah Terima Sistem Manajemen ISP Terpadu Berbasis SaaS | 100% | Rp252.000.000 |
