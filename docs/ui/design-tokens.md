# Design Tokens: Panel Admin ISP Core

Sumber:
- `docs/ui/design-system.png`: font, empat warna inti, contoh tombol, input, navigasi, dan icon button.
- `docs/ui/admin-dashboard.png`, `admin-kasir.png`, `admin-wallet.png`: warna yang benar-benar dipakai di layar. Kode hex warna ini diambil dari piksel screenshot, jadi bisa meleset 1–2 digit dari nilai desain aslinya.

Dokumen ini hanya rencana. Belum ada kode CSS.

## 1. Font

| Peran | Font | Dipakai untuk |
|---|---|---|
| Headline | Plus Jakarta Sans | Judul halaman ("Dashboard", "Manajemen Deposit"), judul kartu dan modal, angka besar di kartu statistik |
| Body | Inter | Teks paragraf, isi tabel, isi form |
| Label | Inter | Label form, header tabel, label tombol, teks badge |

- Font di-host sendiri di `public/fonts/`, bukan dari Google Fonts, agar tidak ada permintaan ke pihak ketiga dari panel admin.
- Screenshot juga memakai font monospace untuk waktu, nomor invoice, ID transaksi, dan nominal (`10:42:18 WIB`, `INV-2024-09821`, `Rp 499.500`). Font ini **tidak ada di design system**. Lihat pertanyaan T3.

## 2. Warna

### Warna inti (dari `design-system.png`)

| Nama | Kode | Variabel CSS | Peran di layar admin |
|---|---|---|---|
| Primary | `#1E293B` | `--isp-primary` | Teks utama, tombol gelap ("Tutup Buku Bulanan"), ikon aktif di navigasi |
| Secondary | `#4338CA` | `--isp-secondary` | Aksi utama ("New Provisioning", "Buka Kasir Kas", "Top Up Saldo Agen"), link, menu aktif, grafik FTTH |
| Tertiary | `#0D9488` | `--isp-tertiary` | Belum dipakai di 3 layar admin. Di design system muncul di icon button edit |
| Neutral | `#64748B` | `--isp-neutral` | Teks sekunder, ikon, garis |

Design system menampilkan skala 10 tingkat untuk tiap warna, tetapi tanpa kode hex. Skala itu perlu diambil dari berkas desain sumber (Figma) sebelum ditulis ke CSS. Sampai saat itu, hanya tingkat yang terukur di screenshot yang dipakai (tabel berikut).

### Warna turunan (terukur dari screenshot admin)

| Variabel CSS | Kode | Dipakai untuk |
|---|---|---|
| `--isp-body-bg` | `#F8F9FF` | Latar halaman |
| `--isp-surface` | `#FFFFFF` | Kartu, tabel, modal |
| `--isp-border` | `#E2E8F0` | Garis kartu dan tabel |
| `--isp-border-strong` | `#C5C6CD` | Garis input dan tombol outline |
| `--isp-secondary-soft` | `#DCE9FF` | Latar menu sidebar aktif |
| `--isp-secondary-subtle` | `#EFF4FF` | Latar kotak ringkasan di modal kasir, filter aktif |
| `--isp-text` | `#0B1C30` | Teks utama (lebih gelap dari Primary, lihat T1) |
| `--isp-text-muted` | `#45474C` | Teks sekunder, deskripsi halaman |

### Warna status (terukur dari screenshot, tidak ada di design system)

| Status | Teks | Latar | Garis | Contoh di layar |
|---|---|---|---|---|
| Success | `--isp-success` `#047857` | `--isp-success-bg` `#ECFDF5` | `#6EE7B7` | Badge "Berhasil", "Settled", "Paid (Lunas)", "Aktif" |
| Danger | `--isp-danger` `#BA1A1A` | `--isp-danger-bg` `#FEF2F2` | `#FCA5A5` | "Overdue", kartu "Tagihan PENTING", "Saldo Rendah", nominal debit |
| Warning | `--isp-warning` `#F59E0B` | `--isp-warning-bg` `#FFFBEB` | `#FDE68A` | Aging "Grace 3–7 hari", badge "Kasir Kas Tunai" |
| Info | `--isp-info` `#0EA5E9` | `--isp-info-bg` `#EFF6FF` | | Grafik "Dedicated Corporate B2B", badge "Unpaid" |

Teks warning `#F59E0B` di atas latar terang kontrasnya di bawah 3:1. Untuk teks badge warning perlu tingkat yang lebih gelap dari skala amber; nilainya ditetapkan bersama skala warna (lihat T2).

## 3. Rencana `public/css/isp-theme.css`

Satu berkas, dimuat **setelah** `bootstrap.min.css`. File Bootstrap tidak diubah.

**Batasan Bootstrap 4 yang menentukan rencana ini:** Bootstrap 4 menyediakan variabel CSS (`--primary`, `--success`, dan seterusnya) hanya untuk dibaca. Komponen seperti `.btn-primary` dan `.badge-success` sudah dikompilasi dengan kode hex dari Sass. Mengganti `--primary` saja tidak mengubah warna tombol. Karena itu berkas tema harus menulis ulang selector komponen yang dipakai.

Isi berkas, berurutan:

1. **Font**: `@font-face` untuk Plus Jakarta Sans dan Inter dari `public/fonts/`.
2. **Token**: semua variabel `--isp-*` di `:root` (bagian 2).
3. **Variabel Bootstrap**: `--primary`, `--secondary`, `--success`, `--danger`, `--warning`, `--info`, `--dark`, `--font-family-sans-serif` di `:root` diarahkan ke `--isp-*`, untuk kode yang membaca variabel tersebut.
4. **Timpa komponen Bootstrap** yang dipakai di layar admin, memakai `var(--isp-*)`:
   - `body`, `h1`–`h6` (font dan warna teks);
   - `.btn-primary`, `.btn-dark`, `.btn-outline-secondary`, `.btn-danger`, termasuk `:hover`, `:focus`, `:active`, `:disabled`;
   - `.badge-success`, `.badge-danger`, `.badge-warning`, `.badge-info`;
   - `.text-*`, `.bg-*`, `.border-*` untuk warna di atas;
   - `.form-control:focus`, `.custom-select`, `.custom-control-input:checked`;
   - `.table`, `.modal-content`, `.card`, `.page-link`, `.nav-link.active`.
5. **Kelas khusus `isp-`** untuk komponen yang tidak ada di Bootstrap (bagian 4).

Pemetaan warna ke Bootstrap 4:

| Bootstrap 4 | Token | Alasan |
|---|---|---|
| `primary` | `--isp-secondary` (indigo) | Di semua screenshot, tombol aksi utama berwarna indigo |
| `dark` | `--isp-primary` (slate) | Tombol gelap dan teks utama |
| `secondary` | `--isp-neutral` | Di Bootstrap, `secondary` berarti tombol abu-abu netral, bukan warna merek |
| `success`, `danger`, `warning`, `info` | `--isp-success`, `--isp-danger`, `--isp-warning`, `--isp-info` | Dari tabel warna status |
| `light` | `--isp-body-bg` | Latar halaman |

Nama "Primary" di design system dan `primary` di Bootstrap menunjuk warna berbeda. Di kode, selalu pakai nama token `--isp-*`; nama Bootstrap hanya dipakai lewat kelas bawaannya.

## 4. Komponen Berulang di Layar Admin

| Komponen | Kelas | Layar | Isi |
|---|---|---|---|
| Kerangka aplikasi | `isp-sidebar`, `isp-topbar` | Ketiganya | Sidebar: logo, tombol "New Provisioning", menu (Dashboard, Customers, Services, Billing, Tickets, Network GIS, Settings), menu bawah (Help Desk, System Status). Topbar: pencarian, notifikasi, avatar dan peran pengguna |
| Header halaman | `isp-page-header` | Ketiganya | Judul, deskripsi satu baris, tombol aksi di kanan (periode, ekspor, aksi utama) |
| Kartu statistik | `isp-stat-card` | Dashboard, Kasir, Wallet | Label, ikon, angka besar, teks kecil di bawah. Varian `isp-stat-card--alert` (garis dan latar merah, badge "PENTING"). Baris "vs bulan lalu" opsional |
| Tabel transaksi | `isp-table` | Dashboard, Kasir, Wallet | Header huruf kapital kecil; kolom waktu dan ID memakai font angka; nama pelanggan dengan kode (`CUST-xxxxx`) di bawahnya; nominal rata kanan; badge status; aksi teks ("Kwitansi", "Bayar di Kasir"). Footer: ringkasan jumlah dan paginasi |
| Tabel ledger | `isp-table isp-table--ledger` | Wallet | Turunan tabel transaksi: ikon arah masuk/keluar, nominal +hijau / −merah, kolom running balance (`wallet_transactions.balance_after`) |
| Badge status | `isp-badge` + `isp-badge--success`, `--danger`, `--warning`, `--info` | Ketiganya | Berhasil, Settled, Paid, Aktif, Overdue, Unpaid, Saldo Rendah, PENTING |
| Badge metode bayar | `isp-badge isp-badge--method` | Dashboard | BCA Virtual Account, QRIS, Mandiri Auto-Debit, Kasir Kas Tunai |
| Modal kasir | `isp-modal-kasir` | Kasir | Header: ikon, judul, nomor invoice dan pelanggan. Kotak ringkasan: total belum dibayar, badge terlambat, jatuh tempo. Input nominal dengan prefix "Rp" dan tombol nominal cepat. Pilihan metode bayar. Nomor referensi kasir. Catatan kasir. Kotak centang kirim kwitansi WhatsApp. Footer: operator bertugas, tombol Batal dan "Proses & Cetak Struk" |
| Input nominal | `isp-input-money` | Kasir | Prefix "Rp" dan angka rata kanan. Juga dipakai di form Top Up Saldo |
| Filter segmen | `isp-segmented` | Dashboard, Wallet | Bulanan / Kuartalan / YoY; Semua / Saldo Rendah / Cluster; Semua Mutasi / Kredit / Debit |
| Pemilih periode | `isp-date-range` | Ketiganya | Tombol dengan ikon kalender dan rentang tanggal |
| Kartu agen | `isp-agent-card` | Wallet | Kode RSL, nama, penanggung jawab, saldo dompet, tombol Top-Up. Varian saldo rendah (merah) |

### Elemen layar yang tidak dibangun

Elemen ini ada di screenshot, tetapi ditolak atau ditunda (lihat `BACKLOG.md`):

- "Atur Limit Kredit" dan kolom "Limit Kredit" di kartu agen: ditolak (C1).
- "Tutup Buku Bulanan": ditunda (C2).
- "Cek Rekonsiliasi Bank": ditunda (C7).
- Footer "SHA-256 Block Hash … Integrity Verified": tidak boleh tampil sebelum hash ledger benar-benar dibuat (C7).
- "Cluster" dan "PJ" di kartu agen: ditunda (C6).

### Catatan isi layar

- Angka di screenshot adalah data contoh. Kartu statistik dan tabel hanya menampilkan data dari database. Teks perbandingan ("+8.4% vs bulan lalu") hanya tampil bila periode pembandingnya ada di data.
- Titik hijau di samping judul "Aktivitas Transaksi Masuk Terkini" hanya dipakai bila daftar benar-benar diperbarui otomatis. Bila tidak, titik dihapus.
- Setiap tabel butuh tampilan kosong, memuat, dan gagal yang menjelaskan sebabnya, misalnya "Belum ada pembayaran bulan ini".

## Pertanyaan Terbuka

**T1. Warna teks utama.** Design system memberi Primary `#1E293B`, tetapi teks di screenshot terukur `#0B1C30`. Pakai yang mana untuk `--isp-text`?

**T2. Skala warna dan warna status.** Skala 10 tingkat tiap warna tidak punya kode hex. Warna success/danger/warning/info juga tidak ada di design system dan diambil dari screenshot. Apakah ada berkas desain sumber untuk nilai resminya? Teks badge warning juga butuh tingkat amber yang lebih gelap agar terbaca.

**T3. Font angka.** Screenshot memakai font monospace untuk waktu, ID, dan nominal, tetapi design system tidak menyebutnya. Pilihannya: tetapkan satu font monospace, atau pakai Inter dengan `font-variant-numeric: tabular-nums` agar angka tetap sejajar tanpa font tambahan.

**T4. Bootstrap belum terpasang.** Rencana ini mengikuti keputusan Frontend (Bootstrap 4). Pertanyaan P1 di `docs/decisions.md` masih terbuka: proyek saat ini berisi Tailwind CSS 4, bukan Bootstrap.

**T5. Warna tema (P2 di `docs/decisions.md`).** Design system menjawab sebagian: indigo `#4338CA` adalah Secondary, dan dipakai sebagai warna aksi utama (`primary` Bootstrap). Indigo di screenshot sedikit lebih terang (`#4E45D5`); dokumen ini memakai nilai design system. Bila disetujui, P2 dapat ditutup dengan keputusan ini.
