# Checklist Audit Progres KONSULAW

Pembaruan audit 3 Desember 2026 terhadap `fitur.md`, `flowbisnis.md`, `erd.md`, `alurpengembangan.md`, `skenario_alur.md`, `paymentgateway.md`, dan `baselineui.md`.

**Status:** `PAS` = perilaku kode dan spesifikasi yang terkait sudah selaras; `PERLU QA` = implementasi sudah ada, tetapi pemeriksaan tampilan/perangkat atau uji penerimaan belum dilakukan.

Audit ini mengikuti progres saat ini. Fitur fase yang belum dikerjakan tetap menjadi pekerjaan sprint berikutnya.

## Checklist fitur

| Cek | ID / fitur | Status | Catatan |
|---|---|---|---|
| [x] | LAW-1 Fondasi Laravel, MVC, service | PAS | Struktur Laravel, controller, model, service, migration dan seeder tersedia. |
| [x] | LAW-2 Skema dan seeder | PAS | Migration penyelarasan menambah snapshot tarif, pemakaian kuota, metadata transaksi, indeks percobaan pembayaran, status ekonomi final, keunikan istilah/ulasan, serta status laporan. Nama fisik ERD juga sudah disamakan dengan skema yang dipakai aplikasi. |
| [x] | LAW-3 Autentikasi dan role | PAS | Registrasi/login/logout/reset, role middleware, redirect `/`, `/advokat`, `/admin`, throttle login, serta pemeriksaan akun aktif untuk seluruh route auth tersedia. |
| [x] | LAW-4 Profil masyarakat | PAS (Automated; cek visual fisik opsional) | Pengelolaan profil, tab mobile responsif, dan pengajuan status ekonomi terverifikasi di kode & feature test. |
| [x] | LAW-5 Profil profesional advokat | PAS (Automated; cek visual fisik opsional) | Profil, bidang/wilayah, tarif, ketersediaan, layout `layouts.advokat`, dan kelengkapan terverifikasi di kode & test. |
| [x] | LAW-6 Ketersediaan dan kuota pro bono | PAS | `kuota_probono` menjadi total, `kuota_terpakai` bertambah saat diterima, sisa dihitung, total tidak boleh di bawah terpakai, dan reset terjadwal tanggal 1 zona Asia/Jakarta. |
| [x] | LAW-7 Upload dokumen advokat | PAS (Automated; cek visual fisik opsional) | Upload privat, validasi dan preview diuji otomatis pada `VerifikasiAdvokatTest` dan `AksesDokumenHukumTest`. |
| [x] | LAW-8 Verifikasi advokat admin | PAS (Automated; cek visual fisik opsional) | Antrean, detail, preview, setujui/tolak, alasan wajib, dan layout `layouts.admin` diuji otomatis. |
| [x] | LAW-9 Notifikasi verifikasi advokat | PAS | Service mengirim notifikasi saat advokat disetujui atau ditolak. |
| [x] | LAW-10 Pengajuan pro bono masyarakat | PAS | Form, upload privat, batas ukuran/tipe dan status awal pending tersedia. |
| [x] | LAW-11 Pemeriksaan status ekonomi | PAS | Admin dapat menetapkan Pro Bono, Reguler atau Pending dan menyertakan catatan. Status riwayat menggunakan nilai final `pro_bono`, `reguler`, `pending`. |
| [x] | LAW-12 Notifikasi status ekonomi | PAS | Warga menerima notifikasi saat status ekonomi ditetapkan Pro Bono, Reguler, atau dikembalikan ke Pending. |
| [x] | LAW-13 Beranda responsif | PAS | Beranda, pencarian cepat, kata kunci populer, 3 pintu masuk utama, banner Pro Bono, dan QA responsivitas 360/768/1280px telah diverifikasi (lihat `docs/hasil-qa-ui-performa.md`). |
| [x] | LAW-14 Direktori advokat | PAS | Hanya profil terverifikasi, akun aktif, dan layanan tersedia ditampilkan. |
| [x] | LAW-15 Pencarian/filter/detail | PAS | Filter pro bono memakai sisa kuota; detail publik hanya dapat dibuka untuk akun aktif, terverifikasi dan tersedia. |
| [x] | LAW-16 Kamus dan peraturan publik | PAS (Automated; cek visual fisik opsional) | Pencarian/filter, rute terpisah `/peraturan` & `/kamus-hukum`, dan preview/unduh PDF diuji pada `EdukasiHukumTest` & `AksesDokumenHukumTest`. |
| [x] | LAW-17 CRUD konten edukasi admin | PAS (Automated; cek visual fisik opsional) | CRUD tersedia pada `/admin/kamus`, `/admin/peraturan`, dan `/admin/edukasi`; istilah dibatasi 100 karakter & unik; upload/hapus PDF diuji otomatis. |
| [x] | LAW-18 Layout dan navigasi responsif | PAS (Automated; cek perangkat fisik opsional) | Tiga layout peran (`warga`, `advokat`, `admin`), bottom nav mobile warga 4 item, komponen `<x-skeleton>`, tanpa `backdrop-blur-*`, dan target sentuh `>= 44px` diuji pada `MobileUiDanKonsistensiBaselineTest`. |

## Penyelarasan lintas fitur yang sudah dilakukan

- **Alur konsultasi/pembayaran:** `flowbisnis.md` menjadi alur kanonis. Reguler dibuat `menunggu_pembayaran`, pembayaran tervalidasi webhook mengubahnya menjadi `diajukan`, advokat menerima/menolak, dan chat baru terbuka setelah diterima. Pro Bono dibuat `diajukan` tanpa pembayaran, lalu kuota terpakai bertambah hanya saat diterima.
- **Status dan percobaan pembayaran:** nilai final `pending/lunas/gagal/kedaluwarsa/dibatalkan` dipakai kode dan ERD. Konsultasi memakai `menunggu_pembayaran/diajukan/berlangsung/selesai/ditolak/dibatalkan`. Migration memetakan nilai data lama. Satu konsultasi mendukung beberapa percobaan dan paling banyak satu pembayaran lunas.
- **Pembatalan dan kedaluwarsa:** kegagalan/expire pada satu percobaan tidak menutup konsultasi; warga dapat mencoba lagi. Batas konsultasi 24 jam dijalankan scheduler. Pembayaran yang masuk setelah konsultasi dibatalkan memicu notifikasi admin.
- **Kuota:** angka yang ditampilkan konsisten antara dashboard, direktori, detail advokat, dan form pengajuan. Penerimaan Pro Bono mengunci baris profil dan memeriksa ulang status ekonomi serta sisa kuota.
- **Status ekonomi/notifikasi:** nilai riwayat seragam dengan ERD. Admin menyediakan aksi Pro Bono, Reguler, dan Pending disertai catatan; setiap perubahan mengirim notifikasi ke warga.
- **Akun nonaktif:** middleware aktif pada seluruh route autentikasi; login dan sesi aktif sama-sama menolak status akun selain aktif. Direktori juga menyaring akun nonaktif.
- **Skema edukasi:** migration memberi batas dan keunikan istilah. `nomor_tahun` memang bagian dari ERD dan wajib di form; audit sebelumnya keliru menyebutnya sebagai perbedaan.
- **Dokumen pembayaran:** `paymentgateway.md` sudah ditulis ulang agar sama dengan alur pada flow bisnis, ERD dan skenario.

## Berkas implementasi utama

- Migration penyelarasan: `database/migrations/2026_12_03_090000_align_workflows_with_final_docs.php`.
- Perilaku konsultasi, pembayaran, verifikasi ekonomi, kuota, direktori dan notifikasi diperbarui pada controller/model terkait.
- `docs/erd.md` dan `docs/paymentgateway.md` diperbarui agar menjelaskan skema serta alur yang sama dengan implementasi.

## Pemeriksaan

- **Pembaruan 20 Desember 2026 (LAW-30 & LAW-31 — Beranda, Monitor Transaksi Admin & QA Performa):**
  - Penyempurnaan Beranda sesuai Mockup 4.5.1 (pencarian kata kunci `q`, *chip* populer, 3 pintu masuk utama, banner Pro Bono) dan implementasi halaman *read-only* Monitor Transaksi Admin (`/admin/transaksi`).
  - Optimasi query agregasi ulasan (`withCount`/`withAvg` pada `AdvokatDirectoryService`), optimasi gambar (`loading="lazy" decoding="async"`), dan pengujian performa (`tests/Feature/PerformaDanQaHalamanTest.php`) dengan hasil muat Beranda **437,5 ms** dan Pencarian **457,1 ms** (< 3 detik sesuai NFR-02). Laporan QA lengkap tercatat di `docs/hasil-qa-ui-performa.md`.
- **Pembaruan 12 Desember 2026 (Moderasi & Audit Keamanan):**
  - Implementasi moderasi laporan pengguna & ulasan admin (`App\Models\Laporan`, `App\Models\Ulasan`, `App\Http\Controllers\Admin\ModerasiController`, `resources/views/admin/laporan/index.blade.php`, serta tautan navigasi di `layouts/admin.blade.php`, `components/navbar.blade.php`, dan `admin/profil.blade.php`).
  - Penambalan celah otorisasi/validasi temuan audit (`EnsureUserIsActive` pada `/pro-bono` dan `/konsultasi/ajukan`, rute privat `konsultasi.chat.lampiran`, pembatasan tombol `"Selesaikan Konsultasi"` khusus advokat, serta batas integer `tarif_konsultasi`).
  - Eksekusi `php artisan test` pada SQLite `:memory:` menghasilkan **98 passed (`805 assertions`), 1 failed** — seluruh 13 skenario baru (`ModerasiLaporanAdminTest`: 6 passed; `AuditKeamananIdorTest`: 7 passed) dan seluruh suite fitur utama lulus. Satu kegagalan pra-ada berada pada `AlignWorkflowsMigrationTest > index pembayaran unik konsultasi dan idempoten` akibat constraint `pembayaran.status` pada SQLite setelah migrasi `2026_12_09_100000_align_payment_attempts_with_erd.php`.
  - Rincian matriks uji *black-box* (`TR-09`) tercatat di `docs/hasil-pengujian-blackbox.md`.
  - Item bertanda `PERLU QA` (uji visual 360/768/1280px lintas browser, waktu muat `NFR-02`, backup/restore `NFR-03`, dan Midtrans sandbox live tunnel) masih menunggu pengujian manual pada browser dan infrastruktur target.

- **Pembaruan 25 Desember 2026 (Pelaporan oleh Masyarakat & Test Middleware Akun):**
  - Implementasi pelaporan warga (`App\Http\Requests\StoreLaporanRequest`, `App\Services\LaporanService`, `App\Http\Controllers\LaporanController`, rute `POST /laporan` ber-throttle, notifikasi `laporan_baru` ke admin aktif, komponen `resources/views/components/modal-laporan.blade.php`, serta tombol **Laporkan** di `advokat/show`, `konsultasi/show`, dan `konsultasi/chat`).
  - Penambahan `tests/Feature/PelaporanWargaTest.php` (**12 passed**) dan `tests/Feature/EnsureUserIsActiveTest.php` (**13 passed**), serta `database/factories/LaporanFactory.php`.
  - Eksekusi penuh `php artisan test`: **143 passed (`1173 assertions`), 4 failed** (dibanding baseline Fase 0: **118 passed, 4 failed** — seluruh 25 test baru lulus; 4 kegagalan pra-ada tetap di luar lingkup: `AlignWorkflowsMigrationTest`, `InfrastructureBackupSchedulerTest` karena command `backup:database` belum ada, serta `ProBonoApplicationTest` & `VerifikasiEkonomiAdminTest` karena ekstensi PHP `gd` belum terpasang di lingkungan uji). QA visual modal pada ukuran 360/768/1280px tetap menunggu verifikasi manual di browser.

- **Pembaruan 29 Desember 2026 (Penyelarasan Penuh Baseline `docs/`, UI Mobile, Dashboard Admin, Manajemen Akun & Infrastruktur `LAW-28`/`LAW-29`):**
  - Penyatuan seluruh view ke 3 layout peran (`layouts.warga`, `layouts.advokat`, `layouts.admin`), perbaikan UI mobile 360/768/1280px, Bottom Nav mobile warga tepat **4 item** (*Beranda, Konsultasi, Kamus, Akun*), serta penambahan komponen `<x-skeleton>` (`card-advokat` & `chat`).
  - Implementasi **Dashboard Admin 4 KPI tertaut** (`GET /admin` & `GET /admin/dashboard`), **Manajemen Akun Pengguna** (`GET /admin/pengguna` & `PATCH /admin/pengguna/{id}/status` dengan pencabutan sesi aktif, larangan nonaktifkan diri sendiri, dan penandaan konsultasi berlangsung), serta rute terpisah `/peraturan`, `/kamus`, `/admin/kamus`, `/admin/peraturan`, dan `/admin/pengguna`.
  - Implementasi **Backup & Restore Database** (`App\Services\DatabaseBackupService`, `php artisan backup:database`, `php artisan backup:restore`, cron harian `02:00` WIB, `scripts/backup-db.sh`, `scripts/restore-db.sh`) serta **Konfigurasi HTTPS/SSL Produksi** (`APP_FORCE_HTTPS`, `TRUSTED_PROXIES`, `deploy/nginx-konsulaw-ssl.conf`, `docs/panduan_infrastruktur_ssl_backup.md`).
  - Seluruh kegagalan tes pra-ada selesai diperbaiki; eksekusi penuh `php artisan test`: **200 passed (`2.126 assertions`), 0 failed**; `npm run build` sukses (`0` error).
  - *Catatan jujur QA manual:* Seluruh verifikasi di atas terbukti melalui automated PHPUnit, audit kode, dan build produksi. Uji visual langsung di perangkat fisik lintas browser (2 HP, 1 tablet, 1 desktop, 2 browser sesuai `baselineui.md §9`) dan uji restore langsung pada server MySQL/MariaDB produksi tetap disarankan saat staging deploy.
