# Design Tokens: Panel Admin ISP Core

Status: **berlaku sejak S2.6 (2026-12-02).** Menggantikan versi sebelumnya yang bersumber dari `design-system.png` dan screenshot `admin-*.png` (keputusan UI-H di PROGRESS.md).

Sumber:
- `template.html` di root proyek: dasbor contoh "MedCare" (Tailwind). Yang diambil hanya bahasa visualnya: warna, font, radius, bentuk kartu, sidebar, topbar, tombol, tabel, badge, dialog. Isi rumah sakitnya tidak dipakai.
- Diterjemahkan ke Bootstrap 4.6.2 dan kelas `isp-` (UI-I) di `resources/css/isp-theme.css`. Tailwind tidak dipasang.
- Screenshot `docs/ui/admin-*.png` tetap dipakai sebagai acuan **isi** layar (kolom tabel, kartu statistik, modal kasir), tidak lagi untuk warna atau bentuk.

## 1. Font

| Peran | Font | Dipakai untuk |
|---|---|---|
| Semua teks | DM Sans 400, 500, 600, 700 | Judul (700), menu dan label (500–600), isi tabel dan form (400) |

- Di-host sendiri lewat `@fontsource/dm-sans` (subset latin), dibundel Vite di `resources/css/app.css`. Tidak memakai Google Fonts CDN (UI-J).
- Angka sejajar memakai `font-variant-numeric: tabular-nums` (kelas `isp-num`), tanpa font monospace.

## 2. Warna

### Warna inti

| Token template | Kode | Variabel CSS | Peran |
|---|---|---|---|
| primary | `#FF7214` | `--isp-primary` | Kotak brand di sidebar, garis hover kartu dan tombol outline, cincin fokus input |
| primary/10 | `#FFF1E8` | `--isp-primary-soft` | Latar ikon, hover tombol ikon dan paginasi, avatar inisial |
| — | `#C2410C` | `--isp-primary-strong` | Tombol utama, teks tautan, halaman aktif paginasi, centang checkbox (UI-K) |
| alert-dark | `#9A3412` | `--isp-primary-strong-hover` | Hover tombol utama dan tautan |
| foreground | `#080C1A` | `--isp-text` | Teks utama, tab Settings aktif |
| secondary | `#6A7686` | `--isp-text-muted` | Teks sekunder, ikon menu, header tabel (4,6:1 di atas putih) |
| muted | `#EFF2F7` | `--isp-muted` | Menu aktif, kolom pencarian topbar, tombol Batal di dialog |
| muted/30 | `#FAFBFD` | `--isp-body-bg` | Latar area konten |
| border | `#F3F4F3` | `--isp-border` | Garis kartu, tabel, sidebar, topbar |
| gray-200 | `#E5E7EB` | `--isp-border-medium` | Garis tombol outline, kartu pintasan, paginasi |
| — | `#8B95A3` | `--isp-border-strong` | Garis input, select, checkbox |

Penyimpangan dari template, semuanya karena kontras:
- Teks putih di atas `#FF7214` hanya ±2,7:1. Tombol utama dan tautan memakai `#C2410C` (±5,2:1). `#FF7214` tetap dipakai untuk elemen tanpa teks.
- `--primary-hover` template bernilai biru `#0E4BD9`, dianggap salah ketik dan tidak dipakai.
- Garis input di template (`#F3F4F3`) hampir tidak terlihat (±1,1:1). Input memakai `#8B95A3` (3:1, WCAG 1.4.11).
- Tombol hapus memakai `#991B1B` (error-dark), bukan `#ED6B60` (error), agar teks putihnya terbaca.

### Warna status

| Status | Latar | Teks | Dipakai untuk |
|---|---|---|---|
| success | `#DCFCE7` (`--isp-success-bg`) | `#166534` (`--isp-success-text`) | Aktif, Berhasil, Lunas |
| danger | `#FEE2E2` (`--isp-danger-bg`) | `#991B1B` (`--isp-danger-text`) | Nonaktif tenant, Terlambat, galat validasi |
| warning | `#FEF9C3` (`--isp-warning-bg`) | `#854D0E` (`--isp-warning-text`) | Kedaluwarsa, Saldo Rendah |
| info | `#DBEAFE` (`--isp-info-bg`) | `#1E40AF` (`--isp-info-text`) | Cabang utama, informasi |
| netral | `#EFF2F7` (`--isp-muted`) | `#6A7686` | Nonaktif (cabang, area, pengguna) |

Warna penuh `#30B22D` (success), `#ED6B60` (danger), `#FED71F` (warning) hanya untuk garis atau elemen tanpa teks.

## 3. Bentuk

| Token | Nilai | Dipakai untuk |
|---|---|---|
| `--isp-radius-sm` | 8 px | Tombol ikon di baris tabel, paginasi |
| `--isp-radius` | 16 px | Input, select, menu sidebar, kotak ikon, alert |
| `--isp-radius-lg` | 20 px | Kartu statistik, kartu pintasan |
| `--isp-radius-xl` | 24 px | Panel tabel, form, modal, kartu login |
| `--isp-radius-pill` | 999 px | Tombol, badge, tab Settings |
| `--isp-shadow-sm` | bayangan tipis | Kartu dan panel |
| `--isp-shadow-lg` | bayangan lebar | Modal |

Ukuran kerangka: sidebar 280 px, topbar dan blok brand 90 px, padding konten 32 px (20 px di bawah 992 px). Target sentuh minimal 44 px.

## 4. Komponen

| Komponen | Kelas / Blade | Bentuk |
|---|---|---|
| Kerangka aplikasi | `x-layouts.admin`: `isp-sidebar`, `isp-topbar` | Sidebar putih, blok brand (kotak oranye berikon + "ISP Core" + nama tenant), judul "Menu Utama", menu dengan ikon; menu aktif berlatar `--isp-muted` dan teks tebal. Menu bawah (Help Desk, System Status) dipisah garis. Topbar: pencarian berlatar abu-abu, profil (nama, peran, avatar inisial, chevron menu) dipisah garis kiri |
| Header halaman | `x-isp.page-header` | Judul 30 px tebal, deskripsi abu-abu, tombol aksi berbentuk pil di kanan |
| Kartu statistik | `x-isp.stat-card` (`tone`: primary, success, warning, danger, info) | Kotak ikon berwarna dan label dalam satu baris, angka 32 px di bawah. Tanpa nilai: "Belum ada data". Varian `--alert` |
| Kartu pintasan | `x-isp.shortcut` | Seluruh kartu adalah tautan: ikon bulat berwarna, label, angka, chevron. Hanya untuk angka yang ada di database |
| Tabel | `x-isp.table` (`toolbar`, `actions`, `head`) | Panel radius 24 px; kepala (judul, deskripsi, tombol) dan toolbar dipisah garis; header kolom huruf kapital kecil abu-abu; baris berubah warna saat hover; footer ringkasan dan paginasi |
| Aksi baris | `x-isp.icon-link`, `isp-icon-btn` | Tombol ikon 36 px (ubah, nonaktifkan, hapus) dengan `title` dan teks `sr-only`; hover berwarna sesuai aksi |
| Dialog hapus | `x-isp.confirm-delete` | Ikon tong sampah dalam lingkaran merah muda, judul, nama data, penjelasan, tombol "Batal" (abu-abu) dan "Ya, hapus" (merah) sama lebar |
| Modal | `x-isp.modal` | Radius 24 px, header dengan kotak ikon, footer berlatar abu-abu tipis |
| Badge | `x-isp.badge` | Pil, latar terang, teks gelap tebal |
| Form | `x-isp.form.input`, `.select`, `.textarea`, `.checkbox`, `.actions` | Dibagi `isp-form__section`: di ≥ 992 px judul bagian dan catatan singkat di kolom kiri (15rem), isian di kanan (maks. 40rem); di bawahnya satu kolom. Label tebal, input radius 16 px, bantuan dan galat di bawah. Tombol Batal (outline) dan Simpan (utama) di footer panel berlatar abu-abu tipis |
| Pilihan ganda | `isp-choice-grid`, `isp-choice` | Checkbox dalam kotak bergaris (grid minimal 11rem); tercentang berlatar `--isp-primary-soft` dan bergaris `--isp-primary-strong`; terkunci berteks abu-abu |
| Avatar | `x-isp.avatar` (`size`: md 44 px, sm 36 px) | Inisial dua huruf di lingkaran oranye muda; dipakai di topbar dan tabel pengguna |
| Tab Settings | `isp-subnav` | Pil bergaris berikon; tab aktif berlatar `--isp-text` dan teks putih. Di bawah 576 px membungkus ke baris berikutnya |
| Halaman Settings | `core::settings.*` | Header halaman memuat nama bagian, deskripsi, dan tombol tambah. Tabel berjudul "Daftar …" dengan jumlah data; kolom cari (`isp-table-search`) atau filter (`isp-table-filter`, kirim otomatis saat berubah) di kanan kepala tabel. Kolom pertama: kotak ikon atau avatar di samping nama (`isp-cell-identity`). Ringkasan: kartu statistik langganan dan kartu pintasan data inti |
| Login | `core::auth.login` | Kartu putih radius 24 px dengan blok brand |

Komponen dari screenshot yang belum dibangun mengikuti bentuk di atas saat modulnya dibuat: modal kasir (`isp-modal-kasir`), input nominal (`isp-input-money`), filter segmen (`isp-segmented`), pemilih periode (`isp-date-range`), kartu agen (`isp-agent-card`), tabel ledger (`isp-table--ledger`). Isinya tetap mengikuti `admin-kasir.png` dan `admin-wallet.png`.

### Elemen yang tidak dibangun

- Dari template (UI-L): lonceng notifikasi, foto profil (diganti avatar inisial), kartu "Butuh Bantuan" di sidebar, grafik dan angka tren contoh, tata letak mobile yang terpotong.
- Dari screenshot (lihat `BACKLOG.md`): "Atur Limit Kredit" (ditolak, C1), "Tutup Buku Bulanan" (C2), "Cek Rekonsiliasi Bank" (C7), footer hash ledger (C7), "Cluster" dan "PJ" di kartu agen (C6).

### Catatan isi layar

- Angka di template dan screenshot adalah data contoh. Kartu statistik, kartu pintasan, dan tabel hanya menampilkan data dari database. Teks perbandingan ("+5.2%") hanya tampil bila periode pembandingnya ada di data.
- Setiap tabel butuh tampilan kosong yang menjelaskan sebabnya, misalnya "Belum ada pembayaran".
- Ikon tetap Material Symbols Outlined sebagai SVG di `resources/icons/` (UI-D), bukan Lucide seperti di template.
