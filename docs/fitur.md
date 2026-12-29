# fitur.md — Fitur Konsulaw (sesuai Jira)

Sumber: screenshot Backlog Jira terakhir (29 Des 2026), tampilan KONSULAW Sprint 2. Perbarui jika Jira berubah.
Nama epic terpotong di screenshot (perkiraan). LAW-21 = epic "Layanan Bantuan Hukum Pro B..." (kemungkinan Pro Bono).
PIC: inisial avatar (inferensi): Z = Zuhdi, DN = Dylan, MF = Faris, FI = Febriyan. Raden Fatir terkonfirmasi di LAW-26. Avatar foto merah sama dengan LAW-26 (inferensi: LAW-7, 8, 9, 27). Avatar foto emas belum teridentifikasi.

## Ringkasan

| Key | Fitur | Epic | Sprint | Status | SP | PIC |
|---|---|---|---|---|---|---|
| LAW-1 | Setup Repositori & Struktur Awal | Fondasi Aplikasi | 1 | Done | 2 | Z |
| LAW-2 | Migration Database & Seeder | Fondasi Aplikasi | 1 | Done | 3 | Z |
| LAW-3 | Autentikasi & Middleware Role | Fondasi Aplikasi | 1 | Done | 8 | Z |
| LAW-4 | Pengelolaan Profil Masyarakat | Direktori dan Pencarian | 1 | Done (Terverifikasi di Kode) | 3 | foto emas |
| LAW-5 | Pengelolaan Profil Profesional Advokat | Profil dan Verifikasi | 1 | Done (Terverifikasi di Kode) | 5 | foto emas |
| LAW-6 | Pengaturan Ketersediaan & Kuota Pro Bono | Layanan Bantuan | 1 | Done (Terverifikasi di Kode) | 5 | foto emas |
| LAW-7 | Upload Dokumen Legalitas Advokat | Profil dan Verifikasi | 1 | Done (Terverifikasi di Kode) | 5 | Raden Fatir |
| LAW-8 | Dashboard Admin Verifikasi Advokat | Profil dan Verifikasi | 1 | Done (Terverifikasi di Kode) | 5 | Raden Fatir |
| LAW-9 | Notifikasi Hasil Verifikasi Advokat | Profil dan Verifikasi | 1 | Done (Terverifikasi di Kode) | 3 | Raden Fatir |
| LAW-10 | Pengajuan Status Pro Bono oleh Masyarakat | Layanan Bantuan | 1 | Done | 5 | MF |
| LAW-11 | Pemeriksaan Dokumen Ekonomi oleh Admin | Layanan Bantuan | 1 → 2 | Done | 5 | MF |
| LAW-12 | Notifikasi Perubahan Status Ekonomi | Layanan Bantuan | 1 → 2 | Done | 3 | MF |
| LAW-13 | Halaman Beranda Responsif | Direktori dan Pencarian | 1 | Done (Terverifikasi di Kode) | 3 | FI |
| LAW-14 | Direktori Advokat Terverifikasi | Direktori dan Pencarian | 1 → 2 | Done | 5 | FI |
| LAW-15 | Pencarian, Filter, & Detail Profil Advokat | Direktori dan Pencarian | 1 → 2 | Done | 5 | FI |
| LAW-16 | Halaman Kamus Hukum & Direktori Peraturan | Profil dan Verifikasi (cek) | 1 → 2 | Done | 5 | DN |
| LAW-17 | CRUD Konten Edukasi oleh Admin | Edukasi dan Informasi | 1 → 2 | Done | 5 | DN |
| LAW-18 | Layout Utama & Navigasi Responsif | Fondasi Aplikasi | 1 | Done | 3 | DN |
| LAW-24 | Modul Moderasi Laporan & Ulasan (Admin) | Layanan Bantuan | 2 | Done | 5 | foto emas |
| LAW-25 | QA Black-Box & Audit Keamanan Akses | Fondasi Aplikasi | 2 | Done | 3 | foto emas |
| LAW-26 | Fitur Pelaporan oleh Masyarakat | Layanan Bantuan | 2 | Done | 5 | Raden Fatir |
| LAW-27 | Feature Test Pelaporan & Middleware Akun | Fondasi Aplikasi | 2 | Done | 3 | Raden Fatir |
| LAW-28 | Dashboard Admin & Manajemen Status Akun | Fondasi Aplikasi | 2 | Done | 5 | Z |
| LAW-29 | Setup Infrastruktur, Backup Database & Cron Scheduler | Fondasi Aplikasi | 2 | Done | 3 | Z |
| LAW-30 | Penyempurnaan Beranda & Monitor Transaksi Admin | Direktori dan Pencarian | 2 | Done | 5 | FI |
| LAW-31 | QA Visual UI & Pengujian Performa Muat Halaman | Fondasi Aplikasi | 2 | Done | 3 | FI |
| LAW-32 | Logika Inti Chat, Pembaruan Rating & Guard Akses | Layanan Bantuan | 2 | Done | 5 | DN |
| LAW-33 | Cleanup Codebase | Fondasi Aplikasi | 2 | Done | 3 | DN |
| LAW-34 | Feature Test Modul Chat, Konsultasi & Notifikasi | Layanan Bantuan | 2 | Done | 5 | MF |
| LAW-35 | Uji E2E Midtrans Sandbox & Verifikasi Akses Dokumen Hukum | Profil dan Verifikasi | 2 | Done | 3 | MF |

## Total

| Kelompok | Item | SP |
|---|---|---|
| Sprint 2 (terlihat), semua Done | 18 | 76 |
| Sprint 1 Done (LAW-1 s.d. LAW-10, LAW-13, LAW-18) | 12 | 50 |
| **Total terverifikasi di kode** | **30** | **126** |

Sprint 2 menyelesaikan 76 SP, termasuk 28 SP carry-over dari Sprint 1 (LAW-11, 12, 14, 15, 16, 17) dan 48 SP ticket baru (LAW-24 sampai 35).
*Catatan sinkronisasi 29 Des 2026:* Modul pada fase F7 (Pengajuan Konsultasi), F8 (Pembayaran Midtrans Snap Sandbox), dan F9 (Beranda & Menu Konsultasi Advokat) sudah terimplementasi penuh dan lulus pengujian otomatis di repo meskipun kode tiket Jira LAW-19 s.d. LAW-23 tidak terlihat di screenshot backlog.

## Fondasi Aplikasi
- **LAW-1:** repo, Laravel + Tailwind, struktur MVC + Service Layer, `.env`, aturan branch. Terkait: TR-02, TR-08.
- **LAW-2:** migration sesuai `erd.md`, relasi FK, seeder (admin, wilayah, bidang hukum). Terkait: TR-03.
- **LAW-3:** registrasi warga dan advokat, login, logout, reset sandi, middleware role, hashing sandi, redirect login per peran. Terkait: FR-01, FR-16, NFR-01.
- **LAW-18:** layout master Blade sesuai `baselineui.md`: tiga layout (`warga`, `advokat`, `admin`) dengan penanda peran. Terkait: NFR-04, NFR-06.
- **LAW-25:** QA black-box dan audit keamanan akses. Terkait: `skenario_alur.md` S16.
- **LAW-27:** feature test pelaporan dan middleware akun.
- **LAW-28:** dashboard admin dan manajemen status akun (aktif, nonaktif). Terkait: UC-28, S14.
- **LAW-29:** setup infrastruktur, backup database, cron scheduler. Terkait: NFR-03, S06.
- **LAW-31:** QA visual UI dan pengujian performa muat halaman. Terkait: NFR-02, NFR-04.
- **LAW-33:** cleanup codebase.

## Profil dan Verifikasi Advokat
- **LAW-5:** bio, pengalaman, tarif, KTA, BAS, bidang, wilayah, toggle ketersediaan. Terkait: FR-02.
- **LAW-7:** upload Ijazah, BAS, KTA. Validasi tipe dan ukuran. Storage privat. Status awal pending. Terkait: FR-03, TR-04.
- **LAW-8:** menu admin **Verifikasi Advokat**: antrean, preview dokumen, Setujui atau Tolak (alasan wajib). Terkait: FR-03, UC-25.
- **LAW-9:** notifikasi ke advokat saat disetujui atau ditolak (+ alasan). Terkait: TR-06.
- **LAW-35:** uji E2E Midtrans Sandbox dan verifikasi akses dokumen hukum. Terkait: `transaksi.md`.

## Layanan Bantuan (Pro Bono, Konsultasi, Pelaporan)
- **LAW-6:** menu advokat **Kuota Pro Bono**: lihat dan edit (Total, Terpakai, Sisa). Total tidak boleh di bawah Terpakai. Atur ketersediaan. Terkait: FR-09, UC-22.
- **LAW-10:** form upload dokumen ekonomi. Status awal Pending. Terkait: FR-04.
- **LAW-11:** menu admin **Verifikasi Warga Pro Bono**, terpisah dari Verifikasi Advokat. Tetapkan Pro Bono / Reguler / Pending + catatan. Terkait: FR-04, UC-26.
- **LAW-12:** notifikasi ke warga tiap status ekonomi berubah. Terkait: TR-06.
- **LAW-24:** moderasi laporan dan ulasan oleh admin. Terkait: UC-29, S12.
- **LAW-26:** tombol dan modal pop-up "Laporkan" di halaman detail advokat dan halaman ruang konsultasi. Warga melaporkan profil advokat, layanan, atau ulasan yang melanggar ketentuan. Terkait: UC-18, S12.
- **LAW-32:** logika inti chat, pembaruan rating, dan guard akses. Terkait: UC-15, UC-17, S07 (D sampai F).
- **LAW-34:** feature test modul chat, konsultasi, dan notifikasi.

## Direktori dan Pencarian
- **LAW-4:** lihat dan edit nama, kontak, domisili warga. Terkait: FR-02. Catatan: secara isi lebih cocok ke epic akun.
- **LAW-13:** beranda sesuai `baselineui.md` bagian 5. Terkait: NFR-04.
- **LAW-14:** card advokat (nama, bidang, wilayah, rating, tarif, badge pro bono), pagination. Hanya advokat terverifikasi, aktif, tersedia. Terkait: FR-05.
- **LAW-15:** filter kasus, wilayah, rating, pro bono. Detail profil + tombol Ajukan Konsultasi. Terkait: FR-05, FR-06, NFR-02.
- **LAW-30:** penyempurnaan beranda dan monitor transaksi admin (read-only). Terkait: UC-30, S14.

## Edukasi dan Informasi
- **LAW-16:** kamus (istilah bahasa awam) dan daftar peraturan per bidang, publik, dengan pencarian. Terkait: FR-14.
- **LAW-17:** menu admin **Kamus Hukum**: tambah, edit, hapus istilah. Peraturan: CRUD serupa. Terkait: FR-14, UC-27.

## Pemetaan fase ke ticket

| Fase | Ticket terlihat | Catatan |
|---|---|---|
| F0 Fondasi | LAW-1, 2, 29, 33 | |
| F1 Akun dan layout | LAW-3, 4, 18, 27, 28 | |
| F2 Notifikasi | LAW-9, 12, 34 | Service notifikasi bersama: cek apakah ada ticket sendiri |
| F3 Verifikasi Advokat | LAW-5, 7, 8, 9 | |
| F4 Verifikasi Warga Pro Bono dan Kuota | LAW-6, 10, 11, 12 | |
| F5 Direktori | LAW-13, 14, 15, 30 | |
| F6 Edukasi | LAW-16, 17 | |
| F7 Pengajuan konsultasi | Terimplementasi di kode (cek kode tiket LAW-19..23 di Jira) | `KonsultasiController`, `KonsultasiPrasyaratTest`, `KonsultasiAlurLengkapTest` |
| F8 Pembayaran | LAW-35 (E2E), LAW-30 (monitor) | `PembayaranService`, `PembayaranController`, `PembayaranMidtransTest` |
| F9 Beranda dan Konsultasi advokat | Terimplementasi di kode (cek kode tiket LAW-19..23 di Jira) | `Advokat\DashboardController`, `Advokat\KuotaController` |
| F10 Chat | LAW-32, 34 | |
| F11 Rating | LAW-32 | Digabung dengan chat |
| F12 Moderasi dan pelaporan | LAW-24, 26, 27, 28 | Termasuk Dashboard Admin KPI (`/admin`) & Nonaktifkan/Aktifkan pengguna (`/admin/pengguna`) |
| F13 QA dan deploy | LAW-25, 29, 31, 35 | Termasuk `backup:database`, `backup:restore`, script `scripts/`, template SSL `deploy/nginx-konsulaw-ssl.conf`, dan `docs/panduan_infrastruktur_ssl_backup.md` |

## Catatan data
- LAW-16 kini berepik "Profil dan Verifikas..." (sebelumnya "Edukasi dan Infor...") sedangkan LAW-17 tetap Edukasi. Kemungkinan salah parent, cek dan samakan di Jira.
- Status kode LAW-4 s.d. LAW-9 dan LAW-13 sudah diselaraskan menjadi `Done (Terverifikasi di Kode)` berdasarkan audit kode & 200/200 tes otomatis lulus (29 Des 2026); perbarui papan Jira bila status tiket di Jira belum ditutup.
- Deskripsi ticket baru (LAW-24 sampai 35) diambil dari judul dan dari panel LAW-26. Cek deskripsi aslinya di Jira sebelum dijadikan acuan.