**UJIAN TENGAH SEMESTER**

**KOM1531 - REKAYASA PERANGKAT LUNAK LANJUT**

**SISTEM MANAJEMEN ISP TERPADU BERBASIS SAAS**

# Identitas *Project*

<table style="width:97%;">
<colgroup>
<col style="width: 33%" />
<col style="width: 63%" />
</colgroup>
<thead>
<tr>
<th style="text-align: center;"><p><strong>Keterangan</strong></p></th>
<th style="text-align: center;"><p><strong>Informasi</strong></p></th>
</tr>
</thead>
<tbody>
<tr>
<td style="text-align: left;"><p>Nama kelompok dan anggota</p></td>
<td style="text-align: left;"><table style="width:60%;">
<colgroup>
<col style="width: 16%" />
<col style="width: 24%" />
<col style="width: 20%" />
</colgroup>
<tbody>
<tr>
<td style="text-align: left;">Kelompok 6:</td>
<td style="text-align: left;">Ahmad Daud Juned</td>
<td style="text-align: left;">M0503261003</td>
</tr>
<tr>
<td style="text-align: left;"></td>
<td style="text-align: left;">Muti’ah Khairunnisa</td>
<td style="text-align: left;">M0403231901</td>
</tr>
<tr>
<td style="text-align: left;"></td>
<td style="text-align: left;">Yaya Suryana</td>
<td style="text-align: left;">M0503261018</td>
</tr>
</tbody>
</table></td>
</tr>
<tr>
<td style="text-align: left;"><p>Nama organisasi/bisnis pada kasus</p></td>
<td style="text-align: left;"><p>PT Digital Jaringan Bersama</p></td>
</tr>
<tr>
<td style="text-align: left;"><p>Bidang usaha organisasi</p></td>
<td style="text-align: left;"><p>Penyedia Layanan Internet (ISP), pengelolaan infrastruktur fiber optik, dan manajemen otentikasi klien.</p></td>
</tr>
<tr>
<td style="text-align: left;"><p>Nama sistem yang dikembangkan</p></td>
<td style="text-align: left;"><p>SISTEM MANAJEMEN ISP TERPADU BERBASIS SAAS</p></td>
</tr>
<tr>
<td style="text-align: left;"><p>Masalah/peluang utama yang ingin diselesaikan</p></td>
<td style="text-align: left;"><p>Sentralisasi operasional (<em>dashboard</em> terpadu), otomatisasi penagihan/isolir (mencegah kebocoran pendapatan), pengamanan sistem saldo <em>reseller</em> (<em>race condition</em>), akselerasi SLA perbaikan via GIS, dan proteksi nomor <em>broadcast</em> notifikasi.</p></td>
</tr>
<tr>
<td style="text-align: left;"><p>Pengguna utama sistem</p></td>
<td style="text-align: left;"><p>Manajemen Eksekutif, Network Operation Center (NOC), Tim Keuangan, Teknisi Lapangan, Helpdesk, dan Agen/Reseller.</p></td>
</tr>
</tbody>
</table>

# A. Project Initiation

## 1. Pembentukan tim inisiasi proyek

Langkah pertama dalam proyek ini adalah menyusun tim inti yang akan mengarahkan jalannya pengembangan sistem. Tim ini bertugas merumuskan kebutuhan awal dan mempersiapkan fase eksekusi. Nama pejabat atau penanggung jawab definitif dari pihak klien akan ditetapkan secara resmi setelah proyek ini disetujui.

Berikut adalah rencana pembagian peran dalam tim:

| **Pihak/peran** | **Tanggung jawab inisiasi** |
|----|:---|
| Sponsor proyek | Memberikan mandat pelaksanaan, menyetujui *project charter* dan anggaran, serta menentukan arah tujuan dan eskalasi tingkat atas. |
| *Product Owner* / PIC | Menentukan prioritas modul (seperti *billing*, Radius, atau manajemen MikroTik) dan menetapkan kriteria keberhasilan sistem. |
| Perwakilan Pengguna (NOC, *Finance, Reseller*) | Memetakan alur operasional teknis, prosedur penagihan otomatis, eksekusi isolir, dan kendala transaksi di lapangan. |
| *Project Manager* | Mengendalikan ruang lingkup, jadwal, anggaran, risiko, serta bertindak sebagai penghubung antara klien dan tim pengembang. |
| *System Analyst* | Menggali kebutuhan integrasi (API MikroTik, TR-069, *Payment Gateway*), alur basis data relasional, dan merancang spesifikasi sistem (SRS). |
| Tim Teknis (*Lead, QA, Security*) | Merancang arsitektur kontainer, skema basis data spasial (GIS), menguji *load* transaksi, dan menyusun skenario *deployment*. |

Pada tahap ini, *Project Manager* bertindak sebagai penghubung antara tim teknis dan perwakilan PT Digital Jaringan Bersama. Tim operasional (NOC) dan divisi keuangan perlu dilibatkan sejak awal karena sistem yang dibangun akan mengotomatisasi kontrol jaringan dan siklus penagihan, sehingga setiap alur transaksi dan integrasi perangkat harus memiliki aturan validasi serta batasan hak akses yang jelas.

## 2. Membangun hubungan dengan pelanggan/pengguna

Hubungan dengan tim internal PT Digital Jaringan Bersama dibangun melalui pertemuan awal untuk membedah alur operasional. Setiap pengguna, mulai dari tim NOC, divisi keuangan, teknisi lapangan, agen *reseller*, hingga manajemen eksekutif memiliki kebutuhan fungsional dan tingkat akses (RBAC) yang berbeda. Pemetaan ini wajib diselesaikan sebelum arsitektur sistem dirancang.

Sebagai contoh, dalam pembahasan alur penagihan bulanan. Divisi keuangan membutuhkan otomatisasi pembuatan *invoice* dan eksekusi isolir yang tepat waktu, sementara tim NOC perlu memastikan eksekusi pemutusan akses (*disconnect*) tersinkronisasi ke perangkat MikroTik dan Radius secara instan tanpa mengganggu jaringan pelanggan lain. Dari diskusi ini, tim dapat menyepakati prioritas alur integrasi *payment gateway*, logika eksekusi API, dan batasan hak akses masing-masing divisi.

Langkah-langkah yang dilakukan pada tahap ini meliputi:

- Melakukan *kick-off meeting* untuk menyamakan tujuan bisnis, target waktu, dan batasan ruang lingkup pekerjaan.

- Mengumpulkan spesifikasi kebutuhan melalui wawancara, diskusi teknis, dan peninjauan alur kerja yang saat ini berjalan (seperti pencatatan penagihan manual atau penanganan komplain lapangan).

- Meninjau kembali *draf* rancangan sistem bersama perwakilan tiap divisi dan mendokumentasikan setiap kesepakatan teknis ke dalam Berita Acara Rapat (BAR).

Komunikasi Berkelanjutan Selama Masa Pengembangan Mengingat proyek ini menggunakan metodologi *Agile/Iterative*, pola komunikasi yang transparan dan proaktif akan terus dipertahankan selama fase pengembangan berlangsung (6 bulan). Mekanisme komunikasi yang diterapkan meliputi:

- Pembentukan saluran komunikasi cepat (misalnya via grup *WhatsApp*/Telegram) antara tim pengembang, PIC Lapangan, dan divisi terkait untuk koordinasi harian dan penyelesaian kendala teknis yang mendesak.

- Demonstrasi Modul (*Sprint Review/Showcase*) Sesi pertemuan rutin di setiap akhir iterasi/termin (*milestone*) untuk mendemonstrasikan fungsionalitas modul yang telah selesai (misalnya modul Radius atau modul *Billing*), sekaligus mengumpulkan umpan balik langsung dari pengguna.

- Laporan Kemajuan Berkala Penyampaian pembaruan status proyek (*progress report*) secara mingguan atau dua mingguan yang mencakup realisasi pekerjaan, daftar fitur yang sedang dikerjakan, dan mitigasi risiko.

- *Platform* Pelacakan Isu (*Issue Tracking*) Penggunaan papan kerja kolaboratif (seperti Trello, Jira, atau *GitHub Projects*) untuk memfasilitasi pengguna dalam melaporkan bug, memantau perbaikan, dan melihat transparansi status pengerjaan tugas secara *real-time*.

## 3. Penyusunan rencana inisiasi proyek

Rencana inisiasi disusun untuk memandu aktivitas operasional pada tahap awal sebelum pengembangan teknis dimulai. Tujuan utama fase ini adalah menyelaraskan pemahaman antara tim pengembang dan PT Digital Jaringan Bersama.

Hasil akhir dari inisiasi ini mencakup daftar pemangku kepentingan (*stakeholder*), spesifikasi kebutuhan awal, identifikasi risiko, serta *Project Charter* sebagai dokumen persetujuan resmi dimulainya proyek.

| **Waktu** | **Aktivitas** | **Keluaran** |
|----|:---|:---|
| Minggu 1 | Pelaksanaan *kick-off meeting* bersama Sponsor Proyek (Bpk. Darwin) dan PIC Lapangan (Robby Januar), identifikasi kendala operasional (sistem *silo*, *revenue leakage*, anomali *race condition*), serta peninjauan topologi jaringan *existing* (MikroTik, Radius, ODP/ODC). | Daftar *stakeholder* proyek, dokumen identifikasi masalah utama, dan peta awal infrastruktur jaringan saat ini. |
| Minggu 1–2 | Pengumpulan kebutuhan melalui wawancara dengan perwakilan NOC, Keuangan, dan Teknisi. Diskusi rancangan arsitektur basis data *Multi-tenancy*, skema integrasi (API MikroTik, *FreeRADIUS*), serta kesiapan infrastruktur (VPS, Nginx, Docker Compose). | Draf ruang lingkup pekerjaan (9 Modul Utama), *backlog* prioritas awal, dan daftar risiko teknis (misalnya: beban migrasi sesi Radius atau proteksi *banned* *WhatsApp*). |
| Minggu 2 | Penetapan tata kelola proyek, finalisasi estimasi durasi pelaksanaan (6 bulan) beserta rancangan 5 termin pembayaran dengan pagu Rp252.000.000, serta penyusunan dokumen *Project Charter*. | *Project workbook*, SOP komunikasi selama pengerjaan, dan *Project Charter* final untuk disetujui dan ditandatangani oleh Sponsor Proyek. |

## 4. Penetapan prosedur manajemen proyek

Pengembangan Sistem Manajemen ISP Terpadu ini secara penuh mengadopsi metodologi *Agile/Iterative* untuk memastikan setiap kompleksitas teknis dapat diurai, dikembangkan, dan divalidasi secara bertahap. Seluruh daftar pekerjaan (WBS) dipecah menjadi *product backlog* yang terstruktur berdasarkan 9 modul utama. Prioritas pengerjaan diselaraskan langsung dengan kelima tahapan *milestone* proyek—mulai dari persiapan arsitektur dasar, integrasi *Network* (API MikroTik & *Native FreeRADIUS*), hingga orkestrasi asinkron (Notifikasi GAMAS & Auto-Isolir). Eksekusi dilakukan dalam siklus *sprint* terukur berdurasi dua minggu. Pada setiap akhir *sprint*, tim pengembang akan menggelar *Sprint Review* bersama PIC Lapangan untuk mendemonstrasikan fitur fungsional, melakukan *User Acceptance Test* (UAT) parsial, serta mengakomodasi umpan balik operasional dari PT Digital Jaringan Bersama sebelum modul didistribusikan (*deploy*) secara otomatis ke *staging server* melalui *GitHub Actions*.

Selama siklus pengembangan berlangsung, *Project Manager* memegang kendali penuh atas tata kelola jadwal target 6 bulan, serapan pagu anggaran berdasarkan persentase bobot kerja, serta mitigasi risiko teknis. Mengingat platform ini menuntut integritas data yang *absolut* terutama pada sistem dompet *reseller* dan sinkronisasi *billing* pengendalian mutu difokuskan pada pengujian beban (*load testing*) dan validasi *Pessimistic Locking* pada setiap iterasi. Transparansi progres dijaga melalui penyampaian laporan kemajuan mingguan yang menyoroti status *backlog*, metrik pencapaian, serta mitigasi hambatan teknis (*blockers*).

Untuk menjaga presisi dan fokus pekerjaan, mekanisme tata kelola perubahan (*Change Management*) diterapkan secara ketat. Apabila muncul permintaan penyesuaian logika bisnis atau penambahan fitur baru di luar ruang lingkup awal, instruksi tersebut wajib diajukan melalui prosedur *Change Request* (CR) formal. Tim pengembang (konsultan) akan melakukan Analisis Dampak (*Impact Analysis*) untuk memetakan konsekuensi perubahan tersebut terhadap kestabilan arsitektur *multi-tenancy*, kapasitas infrastruktur (VPS dan kontainer), serta penyesuaian tenggat waktu dan biaya. Permintaan ini hanya dapat dieksekusi setelah mendapatkan persetujuan dan tanda tangan resmi dari Sponsor Proyek. Prosedur berlapis ini dirancang secara mutlak untuk mencegah pembengkakan ruang lingkup (*scope creep*), memastikan kelancaran *deployment* final, dan menjamin bahwa sistem yang diserahterimakan tetap tangguh dan tepat waktu.

## 5. Pembentukan lingkungan manajemen proyek dan buku kerja proyek (*project workbook*)

Lingkungan kerja tim dikonfigurasi untuk mendukung kolaborasi intensif dan siklus pengiriman kode secara terisolasi. Infrastruktur ini mencakup ruang koordinasi digital, tata kelola repositori kode sumber, hingga pemisahan lingkungan pengembangan (*development*), pengujian (*staging*), dan produksi.

Sesuai dengan arsitektur teknis yang disepakati, tata kelola kode sumber dipusatkan pada repositori berstandar *Conventional Commits*. Pembuatan lingkungan pengembangan dilakukan memanfaatkan orkestrasi *Docker Compose* agar konfigurasi layanan (*Nginx*, *PostgreSQL*, Redis, dan aplikasi *web*) tetap identik dan terisolasi. Hak akses dikelola secara berlapis berdasarkan peran; *deployment* ke VPS produksi tidak dilakukan secara manual, melainkan diotomatisasi penuh melalui *pipeline* CI/CD (seperti *GitHub Actions*) guna meminimalkan *human error*.

*Project workbook* disusun sebagai pusat kendali dokumentasi (*single source of truth*) yang diperbarui secara berkelanjutan sepanjang siklus proyek. Dokumen ini dirancang agar setiap keputusan strategis, perubahan teknis, dan serapan anggaran tetap terukur dan dapat ditelusuri (*traceable*).

Isi dari buku kerja proyek ini meliputi:

- *Project Charter* dan daftar pemangku kepentingan (*stakeholder*).

- Berita Acara Rapat (BAR) dan rekaman keputusan krusial.

- Spesifikasi teknis (SRS) untuk 9 modul utama, *product backlog*, dan *Work Breakdown Structure* (WBS).

- Jadwal pengerjaan berdasarkan 5 *milestones* beserta rincian alokasi anggaran keseluruhan sebesar Rp252.000.000.

- Register risiko proyek (misalnya pencatatan mitigasi *race condition* dompet digital atau batas beban *queue worker* Redis) dan *log Change Request*.

- Dokumen pengesahan *User Acceptance Test* (UAT) dan Berita Acara Serah Terima (BAST) akhir.

Setiap berkas di dalam *workbook* dilengkapi dengan sistem penomoran versi (*versioning*) dan penetapan penanggung jawab dokumen, sehingga seluruh perubahan spesifikasi dapat diaudit kapan pun dibutuhkan.

## 6. Penyusunan piagam proyek (*project charter*)

*Project Charter* berikut memuat tujuan, ruang lingkup, hasil yang harus diserahkan, kebutuhan utama, perkiraan durasi, dan anggaran awal proyek. Dokumen ini menjadi acuan persetujuan untuk melanjutkan ke perencanaan dan pelaksanaan.

<table style="width:97%;">
<colgroup>
<col style="width: 26%" />
<col style="width: 70%" />
</colgroup>
<thead>
<tr>
<th style="text-align: center;"><p><strong>Unsur charter</strong></p></th>
<th style="text-align: center;"><p><strong>Pernyataan dan kesepakatan awal (usulan)</strong></p></th>
</tr>
</thead>
<tbody>
<tr>
<td><p>Nama dan justifikasi</p></td>
<td style="text-align: left;"><p>Pengembangan Sistem Manajemen ISP Terpadu Berbasis SaaS untuk PT Digital Jaringan Bersama guna menyentralisasi operasional, mengotomatisasi penagihan, mengamankan <em>ledger reseller</em>, dan mempercepat SLA perbaikan.</p></td>
</tr>
<tr>
<td><p>Sponsor / pengguna utama</p></td>
<td style="text-align: left;"><p>Sponsor Darwin (Direktur PT Digital Jaringan Bersama).</p>
<p>PIC Lapangan Robby Januar Ismarhayadi.</p>
<p>Pengguna Utama NOC, Teknisi Lapangan, Keuangan, <em>Helpdesk</em>, Manajemen, dan Agen/<em>Reseller</em>.</p></td>
</tr>
<tr>
<td><p>Tujuan terukur (usulan)</p></td>
<td style="text-align: left;"><p>Implementasi 9 modul fungsional selesai dalam 6 bulan; keberhasilan integrasi Radius/MikroTik tanpa <em>delay</em>; validasi dompet digital 100% bebas anomali saldo minus; dan seluruh <em>use case</em> lolos UAT.</p></td>
</tr>
<tr>
<td><p>Ruang lingkup tinggi</p></td>
<td style="text-align: left;"><p>Pembuatan 9 Modul (<em>Multi-Tenancy</em>, MikroTik, Radius, <em>Wallet</em>, TR-069, <em>Billing</em>, CRM/GAMAS, GIS, <em>Reporting</em>), diotomatisasi menggunakan <em>background job</em> (Redis) dan arsitektur basis data relasional.</p></td>
</tr>
<tr>
<td><p>Di luar lingkup</p></td>
<td style="text-align: left;"><p>Pengadaan perangkat keras (<em>hardware</em> Router/OLT/ONT), perizinan legalitas ISP ke regulator, penarikan kabel fiber optik lapangan, dan penyediaan saldo awal dompet pihak ketiga.</p></td>
</tr>
<tr>
<td><p>Deliverable utama</p></td>
<td style="text-align: left;"><p>Aplikasi <em>web</em> SaaS (terpasang di VPS), <em>repository source code</em> (Docker/Nginx), dokumentasi API &amp; <em>Database</em>, kredensial <em>Superadmin</em>, panduan pengguna (Manual &amp; Video), dan BAST/UAT.</p></td>
</tr>
<tr>
<td><p>Durasi dan pendekatan</p></td>
<td style="text-align: left;"><p>Perkiraan pelaksanaan 6 bulan kalender menggunakan metodologi <em>Agile/Iterative</em> (terbagi dalam 5 <em>milestones</em> / termin pembayaran), diakhiri dengan UAT dan serah terima.</p></td>
</tr>
<tr>
<td><p>Biaya baseline awal</p></td>
<td style="text-align: left;"><p>Pagu anggaran keseluruhan sebesar Rp252.000.000 (Dua Ratus Lima Puluh Dua Juta Rupiah).</p></td>
</tr>
<tr>
<td><p>Keterbatasan / ketergantungan</p></td>
<td style="text-align: left;"><p>Ketersediaan API <em>Payment Gateway</em> pihak ketiga, akses <em>remote</em> ke router <em>existing</em>, serta batasan lisensi/API dari penyedia pemetaan (Google Maps).</p></td>
</tr>
<tr>
<td><p>Risiko utama</p></td>
<td style="text-align: left;"><p><em>Scope creep</em> fitur di luar 9 modul, <em>timeout</em> saat migrasi sesi Radius, kegagalan penguncian transaksi dompet digital, dan risiko nomor <em>WhatsApp</em> terblokir akibat limitasi API pihak ketiga.</p></td>
</tr>
<tr>
<td><p>Otorisasi</p></td>
<td style="text-align: left;"><p>Dokumen <em>charter</em> disetujui, ditandatangani, dan disahkan oleh Sponsor Proyek (Direktur) dan <em>Project Manager</em> pasca-<em>kick-off</em>.</p></td>
</tr>
</tbody>
</table>

# B. *Project Planning*

## 1. Penjelasan ruang lingkup proyek, alternatif, dan kelayakan

Ruang lingkup proyek mencakup pengembangan *platform web* Sistem Manajemen ISP Terpadu berbasis SaaS untuk menyentralisasi kontrol operasional dan finansial perusahaan. Pengembangan difokuskan pada 9 modul utama: Core & *Multi-Tenancy*, Manajemen MikroTik, *Native FreeRADIUS*, Ekosistem *Reseller* & *Wallet*, Manajemen ONT (TR-069), *Billing* & Keuangan, CRM & Notifikasi GAMAS, Pemetaan Infrastruktur (GIS), serta *Reporting*.

Sistem dirancang dengan hierarki *Role-Based Access Control* (RBAC) yang membedakan hak akses secara granular. Tim NOC dan teknisi bertugas mengendalikan infrastruktur jaringan secara *remote* dan memantau pemetaan GIS, divisi Keuangan memonitor siklus penagihan otomatis, sementara mitra agen/*reseller* mengakses dompet digital untuk transaksi *voucher*. Seluruh rekam jejak perubahan data dan riwayat eksekusi sistem diawasi secara ketat melalui log *Audit Trail* yang persisten.

| **Alternatif** | **Penilaian singkat** | **Keputusan** |
|:---|:---|:---|
| Operasional Manual & Terfragmentasi (*Spreadsheet, Winbox*, WA Manual) | Investasi awal nihil; namun *silo* operasional, kebocoran penagihan (*revenue leakage*), dan risiko nomor WhatsApp terblokir tetap terjadi. | Tidak dipilih. |
| Aplikasi Radius / Penagihan Stand-alone (Parsial) | Implementasi lebih cepat dan murah; namun tidak mengotomatisasi integrasi MikroTik, pemetaan GIS, manajemen TR-069, dan keamanan transaksi *reseller*. | Kurang memenuhi tujuan. |
| Sistem Manajemen ISP Terpadu Berbasis SaaS (9 Modul) | Cakupan terfokus menyelesaikan *silo* operasional, otomatisasi finansial, dan proteksi transaksi; durasi dan risiko proyek terkontrol dalam 6 bulan. | Dipilih sebagai *baseline*. |
| Sistem ERP Telekomunikasi Skala Penuh | Menjangkau manajemen aset fisik/gudang, armada kendaraan, dan modul akuntansi tingkat lanjut; memicu pembengkakan lingkup (*scope creep*), jadwal, dan pagu anggaran. | Di luar *baseline* proyek. |

Secara teknis, fungsionalitas Sistem Manajemen ISP Terpadu akan dibangun menggunakan aplikasi web berbasis SaaS, basis data relasional dan spasial (*PostgreSQL/PostGIS*), serta *queue worker* (Redis) untuk penanganan tugas asinkron. Tantangan teknis utama terletak pada isolasi data arsitektur *multi-tenancy*, sinkronisasi API *real-time* dengan infrastruktur perangkat keras (MikroTik, *Native FreeRADIUS*, TR-069), serta penerapan *Pessimistic Locking* untuk menjamin integritas transaksi saldo *reseller*. Dari sisi operasional, implementasi sistem ini perlu didukung oleh penyesuaian SOP operasional bagi tim NOC dan divisi Keuangan, ketersediaan dokumentasi panduan yang komprehensif, serta pelatihan pengguna yang berjenjang. Kelayakan ekonominya dihitung pada bagian C.

## 2. Pembagian proyek menjadi tugas-tugas yang dapat dikelola (*Work Breakdown Structure*/WBS)

Pekerjaan pengembangan Sistem Manajemen ISP Terpadu ini dipecah ke dalam struktur paket kerja (*Work Breakdown Structure*) berdasarkan target keluaran pada 5 tahap *milestone* (termin) yang telah disepakati.

Melalui pembagian spesifik per modul—mulai dari penyiapan arsitektur dasar, integrasi kendali jaringan (MikroTik/Radius), hingga otomatisasi penagihan dan pemetaan GIS—kemajuan setiap iterasi *sprint* dapat dipantau secara presisi. Pendekatan ini memastikan alokasi beban kerja teknis lebih terarah, tanggung jawab pengembang menjadi jelas, dan fungsionalitas setiap paket dapat divalidasi langsung oleh tim PT Digital Jaringan Bersama.

| **WBS** | **Paket kerja** | **Aktivitas yang dikelola** | **Output** |
|----|----|:---|:---|
| 1.0 | Inisiasi | *Kick-off*, identifikasi masalah operasional, kesepakatan ruang lingkup, dan penetapan tata kelola proyek. | *Project Charter* & *Stakeholder Register* |
| 2.0 | Analisis & Arsitektur | Penyusunan SRS, perancangan skema basis data PostgreSQL, setup VPS, *Docker Compose*, dan *Nginx*. | Dokumen SRS & Desain Arsitektur |
| 3.0 | Desain UI/UX & *Core* | Pembuatan antarmuka, inisialisasi *Multi-Tenancy*, RBAC dinamis, dan log *Audit Trail*. | Modul *Core* & UI (*Termin 2*) |
| 4.1 | Network Management | Integrasi API MikroTik (manajemen *bandwidth/disconnect*) dan manajemen ONT (TR-069/GenieACS). | Modul *Network* |
| 4.2 | Radius & Akses | Integrasi tabel *Native FreeRADIUS* untuk otentikasi *real-time* berkecepatan tinggi. | Modul Akses Radius |
| 4.3 | Finansial & *Wallet* | Implementasi *Pessimistic Locking* pada dompet agen, *recurring billing*, dan integrasi *Payment Gateway*. | Modul Finansial & Dompet |
| 4.4 | GIS & Tugas Asinkron | Pemetaan spasial PostGIS, antrean Redis untuk Notifikasi GAMAS, Auto-Isolir, dan *Reporting* latar belakang. | Modul Spasial & CRM |
| 5.0 | Pengujian & UAT | *Load testing*, audit keamanan (mencegah eksploitasi *race condition*), dan validasi fungsional (UAT). | *Test Report* & BA UAT |
| 6.0 | *Deployment* & Adopsi | Eksekusi *pipeline* CI/CD via GitHub Actions ke VPS, pembuatan panduan (*manual/video*), dan pelatihan pengguna. | Aplikasi *Live* & Panduan |
| 7.0 | Penutupan | Serah terima hak akses *Superadmin*, repositori *source code*, dan penandatanganan penyelesaian proyek. | BAST & *Source Code* |

## 3. Estimasi sumber daya dan penyusunan rencana sumber daya

Karena anggaran proyek dihitung berdasarkan nilai fungsionalitas modul (FPA), perencanaan Karena anggaran proyek dihitung berdasarkan nilai fungsionalitas modul (*Function Point Analysis*), perencanaan sumber daya pada proyek ini difokuskan pada identifikasi kompetensi teknis, alokasi peran, serta kebutuhan infrastruktur fisik dan perangkat lunak untuk memastikan 9 modul Sistem Manajemen ISP dapat dirilis tepat waktu.

1.  **Sumber Daya Manusia (Kompetensi & Peran)**

Pengembangan tidak diukur dari *man-hours*, melainkan kapabilitas tim pengembang dalam mengeksekusi modul sesuai jadwal *sprint*. Tim inti terdiri dari:

- Project Manager & System Analyst bertanggung jawab atas analisis proses bisnis ISP, pengendalian jadwal (6 bulan), mitigasi risiko, dan penjagaan ruang lingkup.

- Senior Backend Developer & Network Expert merupakan sumber daya paling krusial. Bertugas menangani logika *Pessimistic Locking* pada *wallet*, integrasi *Native FreeRADIUS*, dan sinkronisasi API MikroTik.

- Frontend Developer & QA Engineer fokus pada antarmuka (UI/UX) berbasis RBAC dan pengujian beban (*load testing*) untuk transaksi asinkron (Redis).

2.  **Sumber Daya Infrastruktur dan Teknologi**

Selain sumber daya manusia, keberhasilan sistem ini sangat bergantung pada sumber daya komputasi dan infrastruktur *cloud* yang disiapkan selama fase pengembangan hingga produksi, meliputi:

- Server & Orkestrasi *Virtual Private Server* (VPS) berspesifikasi tinggi, dikelola menggunakan *Docker Compose* untuk isolasi layanan.

- Basis Data & Asinkron PostgreSQL dipadukan dengan PostGIS (untuk data relasional dan GIS), serta Redis (sebagai *queue worker* untuk eksekusi notifikasi GAMAS & isolir).

- Akses Perangkat Eksternal Konfigurasi *routing* Nginx sebagai *API Gateway*, akses *remote* ke perangkat MikroTik (*testing router*), dan penyetelan TR-069 *provisioning*.

- Layanan Pihak Ketiga (API) Kredensial *Payment Gateway*, langganan WhatsApp API resmi (*anti-banned*), dan lisensi Google Maps API.

3.  **Matriks Pembagian Tanggung Jawab (RACI)**

Tata kelola SDM dipetakan menggunakan matriks RACI (*Responsible, Accountable, Consulted, Informed*) bersama pihak PT Digital Jaringan Bersama guna memastikan setiap keputusan dan validasi dilakukan oleh pihak yang tepat.

<table>
<tbody>
<tr>
<td style="text-align: left;"><p><strong>Kegiatan</strong></p></td>
<td style="text-align: left;"><p><strong>Sponsor</strong></p></td>
<td style="text-align: left;"><p><strong>PIC Lapangan</strong></p></td>
<td style="text-align: left;"><p><strong>PM</strong></p></td>
<td style="text-align: left;"><p><strong>DEV</strong></p></td>
<td style="text-align: left;"><p><strong>QA</strong></p></td>
<td style="text-align: left;"><p><strong>Pengguna (NOC/Finance)</strong></p></td>
</tr>
<tr>
<td style="text-align: left;"><p>Persetujuan Charter &amp;</p>
<p>Anggaran</p></td>
<td style="text-align: center;"><p>A</p></td>
<td style="text-align: center;"><p>C</p></td>
<td style="text-align: center;"><p>R</p></td>
<td style="text-align: center;"><p>I</p></td>
<td style="text-align: center;"><p>I</p></td>
<td style="text-align: center;"><p>I</p></td>
</tr>
<tr>
<td style="text-align: left;"><p>Setuju Kebutuhan &amp;</p>
<p>Prioritas Modul</p></td>
<td style="text-align: center;"><p>I</p></td>
<td style="text-align: center;"><p>A</p></td>
<td style="text-align: center;"><p>R</p></td>
<td style="text-align: center;"><p>C</p></td>
<td style="text-align: center;"><p>C</p></td>
<td style="text-align: center;"><p>C</p></td>
</tr>
<tr>
<td style="text-align: left;"><p>Pengembangan 9 Modul ISP</p></td>
<td style="text-align: center;"><p>I</p></td>
<td style="text-align: center;"><p>C</p></td>
<td style="text-align: center;"><p>A</p></td>
<td style="text-align: center;"><p>R</p></td>
<td style="text-align: center;"><p>C</p></td>
<td style="text-align: center;"><p>C</p></td>
</tr>
<tr>
<td style="text-align: left;"><p>Validasi Logika &amp; Integrasi Jaringan</p></td>
<td style="text-align: center;"><p>I</p></td>
<td style="text-align: center;"><p>A</p></td>
<td style="text-align: center;"><p>I</p></td>
<td style="text-align: center;"><p>C</p></td>
<td style="text-align: center;"><p>R</p></td>
<td style="text-align: center;"><p>C</p></td>
</tr>
<tr>
<td style="text-align: left;"><p>Pelaksanaan UAT &amp; Load</p>
<p>Testing</p></td>
<td style="text-align: center;"><p>I</p></td>
<td style="text-align: center;"><p>A</p></td>
<td style="text-align: center;"><p>R</p></td>
<td style="text-align: center;"><p>C</p></td>
<td style="text-align: center;"><p>R</p></td>
<td style="text-align: center;"><p>C</p></td>
</tr>
<tr>
<td style="text-align: left;"><p>Serah Terima Sistem (BAST)</p></td>
<td style="text-align: center;"><p>A</p></td>
<td style="text-align: center;"><p>C</p></td>
<td style="text-align: center;"><p>R</p></td>
<td style="text-align: center;"><p>C</p></td>
<td style="text-align: center;"><p>C</p></td>
<td style="text-align: center;"><p>I</p></td>
</tr>
</tbody>
</table>

Keterangan Peran:

Sponsor: Bpk. Darwin (Direktur)

PIC: Lapangan: Robby Januar Ismarhayadi

PM: *Project Manager* (Tim Pengembang)

DEV: Tim Teknis (*Backend, Frontend, Network*)

QA: *Quality Assurance Engineer*

Pengguna Staf lapangan dan internal (Tim NOC, Teknisi, Divisi Keuangan)

## 4. Penyusunan jadwal awal (misalnya dengan Gantt chart)

Pelaksanaan pengembangan direncanakan selama 6 (enam) bulan kalender dengan pekerjaan yang sebagian berjalan beriringan berdasarkan siklus *sprint* dan target *milestone*. Penetapan durasi 6 bulan ini dirancang untuk mengakomodasi kompleksitas integrasi jaringan dan pengujian beban (*load testing*). Tanda X menunjukkan bulan pelaksanaan kegiatan.

<table>
<colgroup>
<col style="width: 34%" />
<col style="width: 10%" />
<col style="width: 10%" />
<col style="width: 10%" />
<col style="width: 11%" />
<col style="width: 11%" />
<col style="width: 10%" />
</colgroup>
<tbody>
<tr>
<td style="text-align: center;"><p>Kegiatan</p></td>
<td style="text-align: left;"><p>Bulan 1</p></td>
<td style="text-align: left;"><p>Bulan 2</p></td>
<td style="text-align: left;"><p>Bulan 3</p></td>
<td style="text-align: left;"><p>Bulan 4</p></td>
<td style="text-align: left;"><p>Bulan 5</p></td>
<td style="text-align: left;"><p>Bulan 6</p></td>
</tr>
<tr>
<td style="text-align: center;"><p>1. Inisiasi, Kebutuhan &amp;</p>
<p>Desain Arsitektur</p></td>
<td style="text-align: left;"><p>X</p></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
</tr>
<tr>
<td style="text-align: center;"><p>2. Setup Infrastruktur (VPS,</p>
<p>Docker, Nginx)</p></td>
<td style="text-align: left;"><p>X</p></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
</tr>
<tr>
<td style="text-align: center;"><p>3. Desain UI/UX &amp; Modul Core (RBAC)</p></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"><p>X</p></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
</tr>
<tr>
<td style="text-align: center;"><p>4. Integrasi MikroTik &amp; TR-069</p></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"><p>X</p></td>
<td style="text-align: left;"><p>X</p></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
</tr>
<tr>
<td style="text-align: center;"><p>5. Integrasi Native</p>
<p>FreeRADIUS</p></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"><p>X</p></td>
<td style="text-align: left;"><p>X</p></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
</tr>
<tr>
<td style="text-align: center;"><p>6. Ekosistem Wallet (Pessimistic Locking)</p></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"><p>X</p></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
</tr>
<tr>
<td style="text-align: center;"><p>7. Modul Billing, Payment Gateway &amp; GIS</p></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"><p>X</p></td>
<td style="text-align: left;"></td>
</tr>
<tr>
<td style="text-align: center;"><p>8. Modul CRM (GAMAS) &amp;</p>
<p>Asinkron (Redis)</p></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"><p>X</p></td>
<td style="text-align: left;"></td>
</tr>
<tr>
<td style="text-align: center;"><p>9. QA, Load Testing &amp; Keamanan</p></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"><p>X</p></td>
<td style="text-align: left;"><p>X</p></td>
<td style="text-align: left;"><p>X</p></td>
</tr>
<tr>
<td style="text-align: center;"><p>10. UAT, Pelatihan &amp; Deployment (CI/CD)</p></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"></td>
<td style="text-align: left;"><p>X</p></td>
</tr>
<tr>
<td style="text-align: center;"><p>11. Manajemen Proyek &amp; Pelaporan Rutin</p></td>
<td style="text-align: left;"><p>X</p></td>
<td style="text-align: left;"><p>X</p></td>
<td style="text-align: left;"><p>X</p></td>
<td style="text-align: left;"><p>X</p></td>
<td style="text-align: left;"><p>X</p></td>
<td style="text-align: left;"><p>X</p></td>
</tr>
</tbody>
</table>

Penjelasan Jadwal:

- Bulan Pertama (Termin 1) Difokuskan pada kesepakatan kebutuhan (SRS), perancangan skema basis data PostgreSQL, dan penyiapan fondasi infrastruktur (VPS, Docker Compose, Nginx).

- Bulan Kedua (Termin 2) Diarahkan pada pembuatan antarmuka sistem (UI), inisialisasi isolasi data *multi-tenancy*, pengaturan hak akses (RBAC), dan log *Audit Trail*.

- Bulan Ketiga & Keempat (Termin 3) Merupakan fase pengembangan logika teknis paling berat (*core logic*). Meliputi integrasi *remote* MikroTik, otentikasi *Native FreeRADIUS*, manajemen ONT, serta proteksi keamanan transaksi dompet *reseller*.

- Bulan Kelima (Termin 4) Berfokus pada otomatisasi finansial (*recurring billing*), pemetaan infrastruktur (PostGIS), dan implementasi antrean asinkron (Redis) untuk eksekusi isolir serta siaran GAMAS.

- Bulan Keenam (Termin 5) Diarahkan secara penuh pada *User Acceptance Test* (UAT), pengujian performa tinggi, *deployment* otomatis ke *server* produksi, pelatihan operasional, hingga serah terima akhir sistem (BAST). Kegiatan manajemen proyek (koordinasi dan pelaporan) berjalan secara berkesinambungan dari bulan pertama hingga proyek selesai.

## 5. Penyusunan rencana komunikasi

Komunikasi diperlukan agar masalah dan perubahan kebutuhan tidak baru diketahui menjelang akhir pekerjaan. Tim pengembang melakukan koordinasi rutin, sedangkan keputusan terkait lingkup, jadwal, dan biaya dibahas dengan pihak yang berwenang.

| **Forum** | **Peserta** | **Frekuensi & media** | **Keluaran** |
|----|----|----|----|
| Daily Internal (Stand-up) | PM, DEV (*Backend/Frontend*), QA | Harian; grup *chat* instan (WhatsApp) / *stand-up meeting* 15 menit | Laporan progres harian dan identifikasi *blocker* (hambatan teknis) segera. |
| Sprint Planning & Review | PIC Lapangan (Sdr. Robby), PM, Tim DEV | Setiap 2 minggu; rapat *hybrid* / *demo* langsung | Penentuan target *backlog sprint*, *review/demo* modul yang telah selesai, dan persetujuan revisi UI/UX. |
| Steering / Sponsor Meeting | Sponsor Proyek (Bpk. Darwin), PIC Lapangan, PM | Bulanan atau saat ada eskalasi isu (*Change Request*); rapat tatap muka / *Zoom* | Laporan pencapaian *milestone* (*scope, time, cost, risk*) dan persetujuan pencairan termin pembayaran. |
| Koordinasi Teknis & Integrasi Jaringan | *Network Expert*, *Senior Backend*, Tim NOC PT DJB | Tentu (*Ad-hoc*); sesuai jadwal integrasi modul (MikroTik, Radius, TR-069) | Kesepakatan parameter API perangkat, topologi *routing* uji coba, dan validasi konektivitas server. |
| UAT & Go-Live Decision | Sponsor, PIC Lapangan, Pengguna (NOC/Finance), QA, PM | Bulan ke-6 (Fase Akhir Termin 5); *Test session* / simulasi langsung | Dokumen Berita Acara UAT, catatan perbaikan (*bug fixing*), keputusan *go-live*, dan Tanda Tangan BAST. |

## 6. Penentuan standar dan prosedur proyek

Standar kerja yang direncanakan pada Sistem Manajemen ISP Terpadu mengutamakan dokumentasi kebutuhan yang terukur, kedisiplinan pengelolaan kode sumber, keamanan transaksi tinggi, dan pemeriksaan hasil pengembangan secara ketat. Prosedurnya meliputi:

- Setiap kebutuhan fitur operasional dicatat dalam *product backlog* (berdasarkan 9 modul utama) beserta kriteria penerimaannya (*Acceptance Criteria*) untuk mempermudah validasi.

- Pengelolaan kode sumber wajib menerapkan tata aturan *Conventional Commits*. Setiap perubahan kode diperiksa dan harus melewati *pipeline* CI/CD otomatis (GitHub Actions) sebelum digabungkan ke server *staging* maupun *deployment* ke VPS produksi.

- Data dan aksi krusial—seperti mutasi saldo dompet *reseller*, kalkulasi *billing*, dan eksekusi modifikasi jaringan—hanya dapat dibuat, diubah, atau disetujui oleh peran yang berwenang berdasarkan hierarki *Role-Based Access Control* (RBAC) dan *multi-tenancy*.

- Setiap transaksi finansial (penagihan/dompet) dan eksekusi *remote* infrastruktur wajib memiliki rekam jejak sistem (*Audit Trail* persisten yang mencatat IP, waktu, dan aksi pengguna), serta dilindungi oleh mekanisme basis data seperti *Pessimistic Locking* untuk mencegah eksploitasi *race condition*.

- Pengujian beban (*load testing* pada *queue worker* Redis dan *Native FreeRADIUS*), integrasi API eksternal (MikroTik, TR-069, Payment Gateway), audit keamanan akses, serta *User Acceptance Test* (UAT) dilakukan sebelum penerapan (*go-live*).

- Setiap usulan perubahan fitur di luar ruang lingkup yang disepakati, serta dampaknya terhadap jadwal atau biaya, wajib dicatat melalui mekanisme *Change Request* dan disetujui secara resmi oleh Sponsor Proyek guna mencegah *scope creep*.

## 7. Identifikasi dan penilaian risiko

Risiko dinilai berdasarkan kemungkinan terjadi (K) dan besarnya dampak (D), masing-masing menggunakan skala 1–5. Skor risiko diperoleh dari K × D. Risiko dengan nilai tinggi perlu ditangani lebih dahulu dan dievaluasi secara berkala.

<table style="width:96%;">
<colgroup>
<col style="width: 31%" />
<col style="width: 14%" />
<col style="width: 20%" />
<col style="width: 29%" />
</colgroup>
<tbody>
<tr>
<td style="text-align: center;"><p>Risiko</p></td>
<td style="text-align: center;"><p>K × D</p></td>
<td style="text-align: center;"><p>Level</p></td>
<td style="text-align: center;"><p>Mitigasi / Pemilik</p></td>
</tr>
<tr>
<td style="text-align: center;"><p>Pembengkakan ruang lingkup (Scope Creep)</p></td>
<td style="text-align: center;"><p>4 × 5 = 20</p></td>
<td style="text-align: center;"><p>Tinggi</p></td>
<td style="text-align: center;"><p>Batasan 9 modul tertulis tegas, penerapan prosedur Change Request yang</p>
<p>ketat; Sponsor &amp; PM.</p></td>
</tr>
<tr>
<td style="text-align: center;"><p>Nomor WhatsApp terblokir akibat Broadcast GAMAS</p></td>
<td style="text-align: center;"><p>4 × 4 = 16</p></td>
<td style="text-align: center;"><p>Tinggi</p></td>
<td style="text-align: center;"><p>Penggunaan layanan WA API Resmi, antrean</p>
<p>asinkron (delay batching) via</p>
<p>Redis; Senior Backend.</p></td>
</tr>
<tr>
<td style="text-align: center;"><p>Eksploitasi race condition dompet reseller (Saldo Minus)</p></td>
<td style="text-align: center;"><p>3 × 5 = 15</p></td>
<td style="text-align: center;"><p>Tinggi</p></td>
<td style="text-align: center;"><p>Implementasi perlindungan level basis data (Pessimistic Locking &amp; DB Transaction); Backend &amp; QA.</p></td>
</tr>
<tr>
<td style="text-align: center;"><p>Kegagalan integrasi remote MikroTik / TR-069</p></td>
<td style="text-align: center;"><p>3 × 4 = 12</p></td>
<td style="text-align: center;"><p>Tinggi</p></td>
<td style="text-align: center;"><p>Pembuatan skema uji coba (mock router) pada awal fase, penggunaan VPN aman; Network Expert.</p></td>
</tr>
<tr>
<td style="text-align: center;"><p>Beban server tinggi pada Native FreeRADIUS</p></td>
<td style="text-align: center;"><p>3 × 4 = 12</p></td>
<td style="text-align: center;"><p>Tinggi</p></td>
<td style="text-align: center;"><p>Optimasi indeks PostgreSQL, pemisahan beban</p>
<p>menggunakan kontainer Docker,</p>
<p>dan Load Testing; DEV &amp; QA.</p></td>
</tr>
<tr>
<td style="text-align: center;"><p>Timeout saat eksekusi auto-isolir / penagihan massal</p></td>
<td style="text-align: center;"><p>3 × 4 = 12</p></td>
<td style="text-align: center;"><p>Tinggi</p></td>
<td style="text-align: center;"><p>Mendelegasikan proses berat murni pada Queue Worker (Redis) alih-alih thread utama web; DEV.</p></td>
</tr>
<tr>
<td style="text-align: center;"><p>Adopsi rendah dari Teknisi Lapangan / Agen</p></td>
<td style="text-align: center;"><p>3 × 3 = 9</p></td>
<td style="text-align: center;"><p>Sedang</p></td>
<td style="text-align: center;"><p>Pembuatan User Interface yang intuitif, penyediaan video tutorial lengkap, pendampingan awal; PIC Lapangan &amp; PM.</p></td>
</tr>
<tr>
<td style="text-align: center;"><p>Keterlambatan pembukaan blokir Payment Gateway</p></td>
<td style="text-align: center;"><p>2 × 4 = 8</p></td>
<td style="text-align: center;"><p>Sedang</p></td>
<td style="text-align: center;"><p>Validasi dan retry mechanism pada Webhook API pembayaran pihak ketiga; Senior Backend.</p></td>
</tr>
</tbody>
</table>

## 8. Penyusunan anggaran awal

Penyusunan Rencana Anggaran Biaya (RAB) untuk pengembangan Sistem Manajemen ISP Terpadu Berbasis SaaS menggunakan metode pengukuran ukuran perangkat lunak baku internasional, yaitu *Function Point Analysis (FPA)* yang direkomendasikan oleh *International Function Point Users Group* (IFPUG). Metodologi ini dipilih karena mampu mengukur beban teknis dan skala perangkat lunak secara objektif berdasarkan fungsionalitas yang dirasakan langsung oleh pengguna (*user-viewed functionality*).

<img src="media/image1.png" style="width:6.35451in;height:3.62373in" />

Penetapan tarif dasar sebesar Rp600.000 per *Adjusted Function Point* (AFP) diturunkan dari implementasi struktur biaya personil bulanan (*Billing Rate*) berdasarkan standar nasional Buku Pedoman Standar Minimal Tahun 2026 Remunerasi/Biaya Personil (*Billing Rate*) dan Biaya Langsung (*Direct Cost*) Badan Usaha Jasa Konsultansi oleh INKINDO. Nilai *Value Adjustment Factor* (VAF) digunakan untuk menyesuaikan ukuran fungsi mentah (UFP) terhadap tingkat kompleksitas teknis operasional sistem berdasarkan 14 Karakteristik Sistem Umum (*General System Characteristics*/GSC) standar IFPUG. Dengan rumus baku perhitungan VAF sebagai berikut.

$`VAF = (0.01 \times TDI) + 0.65`$

*(TDI atau Total Degree of Influence merupakan akumulasi bobot dari ke-14 karakteristik sistem dengan skala penilaian 0 hingga 5).*

Penilaian karakteristik teknis Sistem Manajemen ISP Terpadu ini meliputi:

1.  Data Communications (Nilai: 4)

2.  Distributed Data Processing (Nilai: 4)

3.  Performance Objectives (Nilai: 5)

4.  Heavily Used Configuration (Nilai: 3)

5.  Transaction Rate (Nilai: 4)

6.  Online Data Entry (Nilai: 4)

7.  End-User Efficiency (Nilai: 3)

8.  Online Update (Nilai: 4)

9.  Complex Processing (Nilai: 4)

10. Reusability (Nilai: 2)

11. Installation Ease (Nilai: 3)

12. Operational Ease (Nilai: 3)

13. Multiple Sites (Nilai: 3)

14. Facilitate Change (Nilai: 3)

Akumulasi TDI:

$`4 + 4 + 5 + 3 + 4 + 4 + 3 + 4 + 4 + 2 + 3 + 3 + 3 + 3 = 47`$

Hasil Perhitungan VAF:

$`VAF = (0.01 \times 47) + 0.65 = 0.47 + 0.65 = 1.120`$

Ukuran fungsional mentah (*Unadjusted Function Point*) dihitung dengan menganalisis 9 modul utama sistem ke dalam 5 tipe komponen standar FPA: EI (*External Inputs*), EO (*External Outputs*), EQ (*External Inquiries*), ILF (*Internal Logical Files*), dan EIF (*External Interface Files*). Dengan rumus perhitungan total biaya per modul sebagai berikut.

$`Total\ Biaya\ Modul = (Estimasi\ UFP \times VAF) \times Biaya\ per\ AFP`$

Rincian teknis dan alokasi biaya per modul fungsional:

1.  Modul Core & Multi-Tenancy (45.00 UFP \| 50.40 AFP \| Rp30.240.000)

    *Tipe Komponen Utama:* ILF & EI.

    *Rincian Fungsional:* Kerangka isolasi data mutlak antar cabang/ISP (tenant_id), *Role-Based Access Control* (RBAC) dinamis untuk pembatasan hak akses granular, dan pencatatan *Audit Trail* persisten.

2.  Modul Network & Mikrotik Management (50.00 UFP \| 56.00 AFP \| Rp33.600.000)

    *Tipe Komponen Utama:* EIF & EQ.

    *Rincian Fungsional:* Komunikasi dua arah via API Mikrotik untuk kendali *router* jarak jauh, manajemen *bandwidth* (*Queue*), dan pemantauan utilisasi *real-time* (CPU/RAM).

3.  Modul Radius & Internet Access (40.00 UFP \| 44.80 AFP \| Rp26.880.000)

    *Tipe Komponen Utama:* ILF & EI.

    *Rincian Fungsional:* Integrasi Native FreeRADIUS langsung ke tabel PostgreSQL (radcheck, radacct, radreply) untuk otentikasi kecepatan tinggi serta generator *voucher hotspot* massal.

4.  Modul Ekosistem Reseller & Wallet (45.00 UFP \| 50.40 AFP \| Rp30.240.000)

    *Tipe Komponen Utama:* ILF & EI.

    *Rincian Fungsional:* Pengelolaan buku besar dompet digital (*ledger*) dengan penerapan ketat *Pessimistic Locking* pada transaksi basis data guna mencegah anomali saldo akibat *race condition*.

5.  Modul TR-069 & GenieACS/Manajemen ONT (30.00 UFP \| 33.60 AFP \| Rp20.160.000)

    *Tipe Komponen Utama:* EIF.

    *Rincian Fungsional:* Integrasi protokol TR-069 via GenieACS untuk konfigurasi jarak jauh perangkat ONT lintas vendor (ZTE, Huawei, Fiberhome).

6.  Modul Billing, Payment & Keuangan (55.00 UFP \| 61.60 AFP \| Rp36.960.000)

    *Tipe Komponen Utama:* EO & EIF.

    *Rincian Fungsional:* Kalkulasi tagihan berulang (*recurring invoice*), *prorate*, denda, *webhook payment gateway*, serta penjadwalan *auto-isolir* via *background worker*.

7.  Modul CRM, Ticketing & Notifications (40.00 UFP \| 44.80 AFP \| Rp26.880.000)

    *Tipe Komponen Utama:* EI & EIF.

    *Rincian Fungsional:* Sistem *helpdesk* tiket pelanggan dan pengiriman siaran pesan Gangguan Massal (GAMAS) menggunakan antrean asinkron (*delayed batching*).

8.  Modul Pemetaan Infrastruktur/GIS (45.00 UFP \| 50.40 AFP \| Rp30.240.000)

    *Tipe Komponen Utama:* EQ & ILF.

    *Rincian Fungsional:* Integrasi ekstensi spasial PostGIS untuk visualisasi titik ODP, ODC, tiang, dan kalkulasi jarak tarik kabel otomatis.

9.  Modul Reporting & Export (25.00 UFP \| 28.00 AFP \| Rp16.800.000)

    *Tipe Komponen Utama:* EO.

    *Rincian Fungsional:* Dasbor analitik berlapis dan pengalihan ekspor data masif (Excel/CSV/PDF) ke sistem latar belakang (*background processing*).

Maka, akumulasi Total UFP: 375.00 UFP

Dengan demikian, total *Adjusted Function Point* (AFP) akhir sistem adalah:

$`AFP = UFP \times VAF = 375.00 \times 1.120 = 420.00\ AFP`$

Maka, akumulasi total nilai anggaran proyek pengembangan secara keseluruhan adalah:

$`Total\ Anggaran = Total\ AFP \times Tarif\ per\ AFP`$

$`Total\ Anggaran = 420.00\ AFP \times Rp600.000 = Rp252.000.000`$

Alokasi anggaran didistribusikan secara proporsional mengikuti siklus hidup pengembangan sistem (*Software Development Life Cycle/SDLC*) selama 6 bulan berdasarkan pencapaian *milestones*:

| Termin | Bulan | Fokus Pekerjaan Utama (*Milestones*) | Bobot FP (%) | Nilai Termin (Rp) |
|:---|:---|:---|:---|:---|
| Termin 1 | Bulan 1 | Requirement & Architecture: Analisis proses bisnis ISP, perancangan arsitektur sistem, konfigurasi VPS, orkestrasi Docker Compose, dan pemodelan skema relasional PostgreSQL. | 12% | Rp30.240.000 |
| Termin 2 | Bulan 2 | Core System & UI/UX: Pengembangan antarmuka pengguna (UI/UX), implementasi modul Core, pengaturan hierarki *tenant_id*, dan *Role-Based Access Control* (RBAC). | 15% | Rp37.800.000 |
| Termin 3 | Bulan 3–4 | Network & Core Logic: Integrasi API Mikrotik, setup Native FreeRADIUS, konfigurasi TR-069/GenieACS, dan pengamanan transaksi dompet digital (*Pessimistic Locking*). | 38% | Rp95.760.000 |
| Termin 4 | Bulan 5 | Financial, GIS & Queue Tasks: Implementasi mesin penagihan otomatis (*billing*), pemetaan spasial PostGIS, dan *queue worker* Redis untuk notifikasi GAMAS/isolir. | 22% | Rp55.440.000 |
| Termin 5 | Bulan 6 | Deployment, Security & Handover: Pengujian beban & UAT, perbaikan *bug*, penerapan *pipeline* CI/CD GitHub Actions ke produksi, serah terima kode sumber (*handover*). | 13% | Rp32.760.000 |
| Total | 6 Bulan | Serah Terima Sistem Manajemen ISP Terpadu Berbasis SaaS | 100% | Rp252.000.000 |

## 9. Penyusunan pernyataan ruang lingkup proyek (*Project Scope Statement*) dan rencana proyek dasar (*Baseline Project Plan*)

1.  ***Project Scope Statement***

Proyek ini menghasilkan platform Sistem Manajemen ISP Terpadu berbasis SaaS untuk menyentralisasi kontrol infrastruktur jaringan, mengotomatisasi siklus penagihan, mengamankan transaksi dompet agen (*reseller*), dan mempercepat penanganan gangguan melalui pemetaan spasial (GIS). Sistem berfokus pada eksekusi 9 modul fungsional utama, yang didukung oleh integrasi perangkat keras (MikroTik, Radius, TR-069) serta pemrosesan data asinkron (Redis). Hasil akhir pekerjaan mencakup aplikasi web yang terpasang di VPS produksi, repositori *source code*, desain arsitektur/basis data, dokumen API, dokumen hasil pengujian (UAT & *Load Testing*), panduan penggunaan (*manual/video*), dan pelaksanaan pelatihan awal.

Pekerjaan tidak mencakup pengadaan perangkat keras fisik infrastruktur (Router, OLT, ONT, Tiang), pengurusan izin legalitas operasional ISP ke regulator, penarikan kabel *fiber optic* di lapangan, penyediaan saldo awal dompet pihak ketiga, atau manajemen gudang inventaris tingkat lanjut. Setiap permintaan pengembangan fitur operasional di luar 9 modul utama yang telah ditetapkan akan dikategorikan sebagai perubahan ruang lingkup dan wajib dibahas melalui prosedur *Change Request*.

2.  ***Baseline Project Plan***

Menetapkan acuan patokan awal (*baseline*) untuk memantau batasan ruang lingkup, jadwal, serapan biaya, kualitas mutu, dan risiko. Selama fase pengembangan berjalan, setiap bentuk perubahan terhadap acuan ini harus terdokumentasi secara tertulis dan disetujui.

<table style="width:97%;">
<colgroup>
<col style="width: 30%" />
<col style="width: 67%" />
</colgroup>
<tbody>
<tr>
<td style="text-align: center;"><p>Kategori <em>Baseline</em></p></td>
<td style="text-align: center;"><p>Kesepakatan Awal yang Perlu Dikendalikan</p></td>
</tr>
<tr>
<td style="text-align: left;"><p><em>Scope baseline</em></p></td>
<td style="text-align: left;"><p>Pengembangan 9 modul utama sistem ISP SaaS,</p>
<p>integrasi server/router, pengujian UAT, penyerahan source code, pembuatan dokumentasi, dan pelatihan operasional; di luar pengadaan perangkat keras dan perizinan.</p></td>
</tr>
<tr>
<td style="text-align: left;"><p><em>Schedule baseline</em></p></td>
<td style="text-align: left;"><p>Durasi pengerjaan mutlak 6 bulan kalender, yang dieksekusi melalui 5 tahapan milestones termin pembayaran, dengan evaluasi sprint review iteratif setiap dua minggu bersama PIC Lapangan.</p></td>
</tr>
<tr>
<td style="text-align: left;"><p><em>Cost baseline</em></p></td>
<td style="text-align: left;"><p>Pagu anggaran one-time cost yang ditetapkan sebesar Rp252.000.000 (Dua Ratus Lima Puluh Dua Juta Rupiah), dihitung berdasarkan skala Function Point Analysis untuk keseluruhan modul yang diserahkan.</p></td>
</tr>
<tr>
<td style="text-align: left;"><p><em>Quality baseline</em></p></td>
<td style="text-align: left;"><p>Seluruh use case fungsional lolos validasi UAT; transaksi wallet 100% aman dari race condition (wajib <em>Pessimistic Locking</em>); tidak terdapat delay sesi otentikasi pada integrasi <em>Native FreeRADIUS</em>; dan pengiriman siaran GAMAS via antrean asinkron (Redis) berjalan tanpa pemblokiran nomor WA.</p></td>
</tr>
<tr>
<td style="text-align: left;"><p>Risk baseline</p></td>
<td style="text-align: left;"><p>Daftar register risiko operasional (pemblokiran</p>
<p>API, limitasi server, kebocoran data) ditinjau ulang pada setiap akhir siklus sprint dan dipantau</p>
<p>mitigasinya secara berkesinambungan oleh Project Manager.</p></td>
</tr>
<tr>
<td style="text-align: left;"><p>Approval / Change control</p></td>
<td style="text-align: left;"><p>Setiap perubahan terhadap baseline (khususnya penambahan fitur atau pergeseran jadwal) wajib</p>
<p>ditandatangani dan disetujui oleh Sponsor Proyek (Bpk. Darwin) dan PM sebelum dieksekusi; seluruh catatan persetujuan diarsipkan dalam Project Workbook.</p></td>
</tr>
</tbody>
</table>

# C. *Economic Feasibility Analysis*

Analisis kelayakan ekonomi dilakukan untuk menilai apakah proyek Sistem Manajemen ISP Terpadu memberikan manfaat finansial yang sepadan dibandingkan dengan biaya yang dikeluarkan selama masa investasi 5 tahun. Perhitungan ini menggunakan tingkat suku bunga acuan (Discount Rate/BI-Rate) sebesar 5,75%.

[<img src="media/image4.png" style="width:6.39758in;height:2.25in" />](https://docs.google.com/spreadsheets/d/1R_F7gO70uOIMHZBNA50nbeeFOADIOSHTrVi6OccYzNY/edit?usp=sharing)

3.  **Biaya dan Manfaat (Costs and Benefits)**

- One-time Costs (Biaya Awal/Investasi): Sebesar Rp252.000.000,00 yang dikeluarkan pada Tahun 0 (Year 0) untuk pengembangan awal sistem.

- Recurring Costs (Biaya Operasional Tahunan): Sebesar Rp35.000.000,00 per tahun dari Year 1 hingga Year 5. Total biaya operasional yang didiskonto (NPV of All Costs) selama 5 tahun adalah Rp400.438.500,00.

- Net Economic Benefit (Manfaat Ekonomis Tahunan): Sistem diproyeksikan memberikan penghematan/manfaat sebesar Rp150.000.000,00 per tahun. Nilai bersih seluruh manfaat kumulatif setelah didiskonto (NPV of All Benefits) selama 5 tahun mencapai Rp636.165.000,00.

4.  **Parameter Kelayakan Utama**

- Net Present Value (Overall NPV):

  $`OverallNPV = NPVofAllBenefits - NPVofAllCosts`$

  $`OverallNPV = Rp636.165.000,00 - Rp400.438.500,00 = Rp235.726.500,00`$

  Interpretasi: Nilai Overall NPV bernilai positif (\> 0), yang menandakan bahwa proyek ini layak secara finansial dan memberikan keuntungan ekonomis bagi organisasi selama periode 5 tahun.

- Return on Investment (Overall ROI):

  $`Overall\ ROI\  = (Overall\ NPV/NPV\ of\ All\ Costs)*\ 100\%`$

  $`OverallNPV = (Rp235.726.500,00/Rp400.438.500,00)*\ 100\%`$

  Interpretasi: Proyek ini menghasilkan pengembalian investasi (ROI) sebesar 58,87% dari total pengeluaran biaya selama 5 tahun.

- Break-Even Point (Analisis Titik Impas):

  Berdasarkan aliran arus kas kumulatif (Overall NPV Cash Flow), nilainya masih negatif di Tahun ke-2 (-Rp40.423.000,00) dan berbalik positif di Tahun ke-3 (+Rp56.821.000,00).

  Titik impas (Actual Break-Even) tercapai pada 2,41 tahun (sekitar 2 tahun 5 bulan).

<img src="media/image2.png" style="width:6.39758in;height:2.29167in" />

<img src="media/image3.png" style="width:6.39758in;height:1.61111in" />

## 1. Hitung nilai sekarang bersih (Net Present Value/NPV) dari biaya dan manfaat tersebut.

> Net Present Value (NPV) dari Tahun 0 hingga Tahun 5 menggunakan tingkat suku bunga acuan *Discount Rate* = 5,75% atau $`0,0575`$.
>
> Rumus Discount Factor untuk tahun ke-$`t`$:
>
> $`Discount\ Factor = \frac{1}{(1 + i)^{t}} = \frac{1}{(1 + 0,0575)^{t}}`$

1.  **Rincian Perhitungan NPV Biaya (NPV of All Costs)**

    Tahun 0:

    $`Rp252.000.000 \times \frac{1}{(1,0575)^{0}} = Rp252.000.000 \times 1,000 = Rp252.000.000,00`$

    Tahun 1:

    $`Rp35.000.000 \times \frac{1}{(1,0575)^{1}} = Rp35.000.000 \times 0,946 = Rp33.096.000,00`$

    Tahun 2:

    $`Rp35.000.000 \times \frac{1}{(1,0575)^{2}} = Rp35.000.000 \times 0,894 = Rp31.297.000,00`$

    Tahun 3:

    $`Rp35.000.000 \times \frac{1}{(1,0575)^{3}} = Rp35.000.000 \times 0,846 = Rp29.596.000,00`$

    Tahun 4:

    $`Rp35.000.000 \times \frac{1}{(1,0575)^{4}} = Rp35.000.000 \times 0,800 = Rp27.986.000,00`$

    Tahun 5:

    $`Rp35.000.000 \times \frac{1}{(1,0575)^{5}} = Rp35.000.000 \times 0,756 = Rp26.463.500,00`$

    $`NPV\ of\ All\ Costs = 252.000.000 + 33.096.000 + 31.297.000`$

    $`+ 29.596.000 + 27.986.000 + 26.463.500 = Rp400.438.500,00`$

2.  **Rincian Perhitungan NPV Manfaat (NPV of All Benefits)**

    Tahun 0:

    $`Rp0 \times 1,000 = Rp0,00`$

    Tahun 1:

    $`Rp150.000.000 \times \frac{1}{(1,0575)^{1}} = Rp150.000.000 \times 0,946 = Rp141.840.000,00`$

    Tahun 2:

    $`Rp150.000.000 \times \frac{1}{(1,0575)^{2}} = Rp150.000.000 \times 0,894 = Rp134.130.000,00`$

    Tahun 3:

    $`Rp150.000.000 \times \frac{1}{(1,0575)^{3}} = Rp150.000.000 \times 0,846 = Rp126.840.000,00`$

    Tahun 4:

    $`Rp150.000.000 \times \frac{1}{(1,0575)^{4}} = Rp150.000.000 \times 0,800 = Rp119.940.000,00`$

    Tahun 5:

    $`Rp150.000.000 \times \frac{1}{(1,0575)^{5}} = Rp150.000.000 \times 0,756 = Rp113.415.000,00`$

    $`NPV\ of\ All\ Benefits = 141.840.000 + 134.130.000 + 126.840.000`$

    $`+ 119.940.000 + 113.415.000 = Rp636.165.000,00`$

3.  **Perhitungan Arus Kas Didiskonto Per Tahun & Kumulatif**

    Arus kas bersih didiskonto per tahun dihitung dengan rumus:

    $`Yearly\ NPV\ CashFlow = PV\ Benefit - PV\ Cost`$

    Tahun 0:

    $`Rp0 - Rp252.000.000 = - Rp252.000.000,00`$

    (Kumulatif: $`- Rp252.000.000,00`$)

    Tahun 1:

    $`Rp141.840.000 - Rp33.096.000 = + Rp108.744.000,00`$

    (Kumulatif: $`- 252.000.000 + 108.744.000 = - Rp143.256.000,00`$)

    Tahun 2:

    $`Rp134.130.000 - Rp31.297.000 = + Rp102.833.000,00`$

    (Kumulatif: $`- 143.256.000 + 102.833.000 = - Rp40.423.000,00`$)

    Tahun 3:

    $`Rp126.840.000 - Rp29.596.000 = + Rp97.244.000,00`$

    (Kumulatif: $`- 40.423.000 + 97.244.000 = + Rp56.821.000,00`$)

    Tahun 4:

    $`Rp119.940.000 - Rp27.986.000 = + Rp91.954.000,00`$

    (Kumulatif: $`56.821.000 + 91.954.000 = + Rp148.775.000,00`$)

    Tahun 5:

    $`Rp113.415.000 - Rp26.463.500 = + Rp86.951.500,00`$

    (Kumulatif: $`148.775.000 + 86.951.500 = + Rp235.726.500,00`$)

4.  **Overall NPV Proyek**

$`Overall\ NPV = NPV\ of\ All\ Benefits - NPV\ of\ All\ Costs`$

$`Overall\ NPV = Rp636.165.000,00 - Rp400.438.500,00 = Rp235.726.500,00`$

## 2. Hitung pengembalian investasi secara keseluruhan (Return on Investment/ROI).

> Perhitungan pengembalian investasi secara keseluruhan (Overall ROI) digunakan untuk mengukur efisiensi dan persentase keuntungan bersih yang dihasilkan dari total seluruh biaya yang dikeluarkan selama masa investasi 5 tahun.
>
> Rumus:
>
> $`Overall\ ROI = (Overall\ NPV/NPV\ of\ All\ Costs)*100\%`$
>
> NPV of All Costs: Rp400.438.500,00
>
> Overall NPV: $`Rp235.726.500,00`$
>
> Substitusi Nilai ke Rumus:
>
> $`Overall\ ROI = (Rp235.726.500,00/Rp400.438.500,00)*100\%`$
>
> $`Overall\ ROI = 0,58867 = 58,87\%`$
>
> Proyek pengembangan Sistem Manajemen ISP Terpadu ini menghasilkan Return on Investment (ROI) sebesar 58,87% selama periode 5 tahun. Nilai ROI bernilai positif dan tergolong tinggi, yang mengindikasikan bahwa investasi ini sangat menguntungkan serta layak secara finansial karena mampu memberikan pengembalian keuntungan bersih melebihi total biaya operasional dan investasi yang dikeluarkan.

## 3. Buat analisis titik impas (break-even analysis), Tentukan kapan titik impas (break-even) terjadi.

> Data Arus Kas Bersih Kumulatif Didiskonto (Overall NPV Cash Flow)
>
> Berdasarkan perhitungan arus kas yang didiskonto dengan Discount Rate 5,75%:

- Tahun 0: −Rp252.000.000,00

- Tahun 1: −Rp143.256.000,00

- Tahun 2: −Rp40.423.000,00

- Tahun 3: +Rp56.821.000,00

- Tahun 4: +Rp148.775.000,00

- Tahun 5: +Rp235.726.500,00

> Rumus Perhitungan Titik Impas (Actual Break-Even)
>
> $`Break\ Even\ Point = Tahun\ Terakhir\ Negatif\  +`$$`(|Nilai\ Akumulasi\ Kas\ Negatif\ Terakhir|\ /\ Arus\ Kas\ Bersih\ Didiskonto\ di\ Tahun\ Berikutnya)`$

- Tahun Terakhir Negatif: Tahun 2

- Nilai Akumulasi Kas Negatif Terakhir: Rp40.423.000,00

- Arus Kas Bersih Didiskonto Tahun ke-3 (Year 3 NPV Cash Flow): Rp97.244.000,00

> Perhitungan Langkah demi Langkah
>
> $`Break\ Even\ Point = 2\  + (|Rp40.423.000,00|\ /\ Rp97.244.000,00)`$
>
> $`Break\ Even\ Point = 2\  + 0,4156\  = \ 2,4156`$
>
> Konversi Proporsi Tahun ke Bulan:
>
> 0,4156×12 Bulan ≈ 4,98 Bulan ≈ 5 Bulan
>
> Titik impas (Break-Even Point) untuk investasi pengembangan Sistem Manajemen ISP Terpadu terjadi pada 2,41 tahun atau 2 tahun 5 bulan. Artinya, seluruh biaya investasi awal sebesar Rp252.000.000,00 terbayar penuh oleh penghematan/manfaat ekonomis yang dihasilkan sistem pada bulan ke-5 di Tahun ke-2. Setelah melewati titik ini, seluruh manfaat operasional yang diterima merupakan keuntungan bersih bagi organisasi.
