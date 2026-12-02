# fitur.md — Fitur Konsulaw (sesuai Jira)

Sprint 1: 28 Okt - 24 Nov (18 work item). Status dan SP dari screenshot Backlog terakhir, perbarui sesuai Jira.
PIC dibaca dari inisial avatar (inferensi, cek di Jira): Z = Zuhdi, DN = Dylan, MF = Faris, FI = Febriyan. Avatar foto tidak terbaca.
Nama epic terpotong di screenshot (perkiraan).

| Key | Fitur | Status | SP | PIC |
|---|---|---|---|---|
| LAW-1 | Setup Repositori & Struktur Awal | Done | 2 | Z |
| LAW-2 | Migration Database & Seeder | Done | 3 | Z |
| LAW-18 | Layout Utama & Navigasi Responsif | Done | 3 | DN |
| LAW-3 | Autentikasi & Middleware Role | Done | 8 | Z |
| LAW-4 | Pengelolaan Profil Masyarakat | In Progress | 3 | (foto) |
| LAW-5 | Pengelolaan Profil Profesional Advokat | In Progress | 5 | (foto) |
| LAW-6 | Pengaturan Ketersediaan & Kuota Pro Bono | In Progress | 5 | (foto) |
| LAW-7 | Upload Dokumen Legalitas Advokat | In Progress | 5 | (foto) |
| LAW-8 | Dashboard Admin Verifikasi Advokat | In Progress | 5 | (foto) |
| LAW-9 | Notifikasi Hasil Verifikasi Advokat | In Progress | 3 | (foto) |
| LAW-10 | Pengajuan Status Pro Bono oleh Masyarakat | Done | 5 | MF |
| LAW-11 | Pemeriksaan Dokumen Ekonomi oleh Admin | In Progress | 5 | MF |
| LAW-12 | Notifikasi Perubahan Status Ekonomi | In Progress | 3 | MF |
| LAW-13 | Halaman Beranda Responsif | In Progress | 3 | FI |
| LAW-14 | Direktori Advokat Terverifikasi | In Progress | 5 | FI |
| LAW-15 | Pencarian, Filter, & Detail Profil Advokat | In Progress | 5 | FI |
| LAW-16 | Halaman Kamus Hukum & Direktori Peraturan | In Progress | 5 | DN |
| LAW-17 | CRUD Konten Edukasi oleh Admin | In Progress | 5 | DN |

Total 83 SP. Done 21 SP (LAW-1, 2, 3, 10, 18). Sisa 62 SP (13 item).

## Fondasi Aplikasi
- **LAW-1:** repo, Laravel + Tailwind, struktur MVC + Service Layer, `.env`, aturan branch. Terkait: TR-02, TR-08.
- **LAW-2:** migration sesuai `erd.md`, relasi FK, seeder (admin, wilayah, bidang hukum). Tambah: tabel `pembayaran`, `kamus_hukum`, `peraturan`; kolom `konsultasi.tarif`, `profil_advokat.tersedia`. Terkait: TR-03.
- **LAW-18:** layout master Blade sesuai `baselineui.md`. Tiga layout: `warga`, `advokat`, `admin`, dengan penanda peran. Terkait: NFR-04, NFR-06.
- **LAW-3:** registrasi warga dan advokat, login, logout, reset sandi, middleware role, hashing sandi. Redirect login per peran (`/`, `/advokat`, `/admin`). Terkait: FR-01, FR-16, NFR-01.

## Profil dan Verifikasi Advokat
- **LAW-5:** bio, pengalaman, tarif, KTA, BAS, bidang, wilayah, toggle ketersediaan. Terkait: FR-02.
- **LAW-7:** upload Ijazah, BAS, KTA. Validasi tipe dan ukuran. Storage privat. Status awal pending. Terkait: FR-03, TR-04.
- **LAW-8:** menu admin **Verifikasi Advokat**. Antrean, preview dokumen, Setujui atau Tolak (alasan wajib), status Terverifikasi. Terkait: FR-03, UC-25.
- **LAW-9:** notifikasi ke advokat saat disetujui atau ditolak (+ alasan). Terkait: TR-06.

## Layanan Bantuan (Pro Bono)
- **LAW-6:** menu advokat **Kuota Pro Bono**. Lihat dan edit kuota (Total, Terpakai, Sisa). Total tidak boleh di bawah Terpakai. Atur ketersediaan. Terkait: FR-09, UC-22.
- **LAW-10:** form upload dokumen ekonomi. Status awal Pending. Terkait: FR-04.
- **LAW-11:** menu admin **Verifikasi Warga Pro Bono**, terpisah dari Verifikasi Advokat. Tetapkan Pro Bono / Reguler / Pending + catatan. Terkait: FR-04, UC-26.
- **LAW-12:** notifikasi ke warga tiap status ekonomi berubah. Terkait: TR-06.

## Direktori dan Pencarian
- **LAW-4:** lihat dan edit nama, kontak, domisili warga. Terkait: FR-02. Catatan: secara isi lebih cocok ke epic akun.
- **LAW-13:** beranda sesuai `baselineui.md` bagian 5. Terkait: NFR-04.
- **LAW-14:** card advokat (nama, bidang, wilayah, rating, tarif, badge pro bono), pagination. Hanya advokat terverifikasi, aktif, tersedia. Terkait: FR-05.
- **LAW-15:** filter kasus, wilayah, rating, pro bono. Detail profil + tombol Ajukan Konsultasi. Terkait: FR-05, FR-06, NFR-02.

## Edukasi dan Informasi
- **LAW-16:** kamus (istilah bahasa awam) dan daftar peraturan per bidang, publik, dengan pencarian. Terkait: FR-14.
- **LAW-17:** menu admin **Kamus Hukum**. Tambah, edit, hapus istilah. Peraturan: CRUD serupa. Terkait: FR-14, UC-27.

## Belum ada di Jira
Ticket: `alur_pengembangan.md` bagian 7.

| Fase | Isi |
|---|---|
| F7 | Pengajuan konsultasi, status warga, batal sebelum bayar |
| F8 | Pembayaran Midtrans, notice tanpa refund, webhook |
| F9 | Beranda advokat, menu Konsultasi advokat, terima atau tolak |
| F10 | Chat dan penyelesaian |
| F11 | Rating dan ulasan |
| F12 | Pelaporan, kelola akun, batasan layanan |
| F13 | QA, performa, backup, deploy |