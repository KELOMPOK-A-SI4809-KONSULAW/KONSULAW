# 00 — Pembagian Segmen Presentasi & Matriks Flow Bisnis ↔ Kode

> **Agenda:** Presentasi Tugas Besar PPL Pertemuan 15 — **Rabu, 30 Desember 2026, pukul 09.30, Ruang KU2.03.14**  
> **Format:** Demo aplikasi berurutan sesuai flow bisnis (`docs/flowbisnis.md`) sambil menjelaskan *source code* + slot perbaikan *code smell* (diisi masing-masing anggota).  
> **Target Waktu:** ±30 menit total untuk 6 anggota (~3,5 menit demo & kode + ~1,5 menit *code smell* per anggota).  
> **Lingkungan Demo (D2 & D4):** 1 laptop dengan **DB online kelompok** (`157.10.253.27`), mode pembayaran **Midtrans Sandbox Live + Tunnel HTTPS** (cadangan: `PembayaranMidtransTest` / `MidtransSandboxE2ETest`).

---

## 1. Daftar Anggota & Cakupan Tiket (Konfirmasi D1)

| Anggota | Inisial / Avatar Jira | Tiket Jira yang Dipegang | Peran Utama di Demo |
|---|---|---|---|
| **Zuhdi** | Z | `LAW-1`, `LAW-2`, `LAW-3`, `LAW-28`, `LAW-29` | Pembuka & Penutup Presentasi, Autentikasi & Role (`Segmen 2`), Dashboard KPI & Manajemen Akun (`Segmen 10`), Backup & Infrastruktur (`Segmen 11`). |
| **Febriyan** | FI | `LAW-13`, `LAW-14`, `LAW-15`, `LAW-30`, `LAW-31` | Beranda, Direktori & Filter Advokat, Detail Advokat (`Segmen 1`), Monitor Transaksi Admin & QA Performa (`Segmen 10–11`). |
| **Widia Mesra** | foto emas | `LAW-4`, `LAW-5`, `LAW-6`, `LAW-24`, `LAW-25` | Profil Warga (`Segmen 5` awal), Profil Advokat, Tarif, Ketersediaan & Kuota Pro Bono (`Segmen 4`), Moderasi Laporan Admin (`Segmen 9`), QA Black-Box & IDOR (`Segmen 11`). |
| **Raden Fatir** *(PM)* | Raden Fatir | `LAW-7`, `LAW-8`, `LAW-9`, `LAW-26`, `LAW-27` | Project Manager, Upload Dokumen Advokat, Verifikasi Advokat oleh Admin & Notifikasi (`Segmen 3`), Pelaporan oleh Masyarakat (`Segmen 9`). |
| **Faris** | MF | `LAW-10`, `LAW-11`, `LAW-12`, `LAW-34`, `LAW-35` *(+ usulan PIC F7)* | Pengajuan & Verifikasi Pro Bono (`Segmen 5`), Pengajuan Konsultasi (`Segmen 6`), Pembayaran Reguler Midtrans Sandbox Live (`Segmen 7`). |
| **Dylan** | DN | `LAW-16`, `LAW-17`, `LAW-18`, `LAW-32`, `LAW-33` *(+ usulan PIC F9)* | Kamus Hukum & Peraturan Publik (`Segmen 1`), Keputusan Advokat, Chat, Selesai & Rating (`Segmen 8`), CRUD Kamus & Peraturan Admin (`Segmen 10`). |

> *Catatan:* Modul **F7 (Pengajuan Konsultasi)** dan **F9 (Beranda & Konsultasi Advokat)** terimplementasi penuh di kode (`KonsultasiController`, `Advokat\DashboardController`) meski kode tiket `LAW-19..23` tidak tampil di backlog Jira. Di atas diusulkan dipegang **Faris (F7)** dan **Dylan (F9)** agar menyambung langsung dengan alur pembayaran & chat.

---

## 2. Pembagian Segmen Berurutan Flow Bisnis (Segmen 0–12)

| No | Segmen | Pemilik | Tiket (`LAW-xx`) | Durasi (Demo+Kode) | Akun & Peran Demo | Prasyarat Data |
|---|---|---|---|---|---|---|
| **0** | **Pembuka** | Zuhdi | `LAW-1`, `LAW-2` | 1,0 menit | *Belum login* (slide/beranda) | Aplikasi & DB online siap |
| **1** | **Pengunjung** (Beranda, Direktori, Detail, Kamus & Peraturan) | Febriyan & Dylan | `LAW-13..16`, `LAW-18` | 2,5 menit | Tamu (*Guest*) | Advokat terverifikasi, aktif, tersedia; data kamus & peraturan |
| **2** | **Akun** (Registrasi, Login, Middleware Role & Aktif, Redirect) | Zuhdi | `LAW-3` | 1,5 menit | Daftar baru / `budi.santoso@gmail.com` (`masyarakat`) | Akun seed aktif |
| **3** | **Advokat sampai Terverifikasi** (Upload Dokumen, Verifikasi Admin, Notifikasi) | Raden Fatir | `LAW-7`, `LAW-8`, `LAW-9` | 2,5 menit | Akun advokat baru / `admin@konsulaw.id` (`admin`) | Akun advokat berstatus `belum_diajukan` / `pending` |
| **4** | **Advokat Mengatur Layanan** (Profil, Tarif, Ketersediaan, Kuota Pro Bono) | Widia Mesra | `LAW-5`, `LAW-6` | 1,5 menit | `ratna.advokat@konsulaw.id` (`advokat`) | Advokat sudah terverifikasi |
| **5** | **Warga & Status Pro Bono** (Profil Warga, Ajukan Ekonomi, Admin Tetapkan, Notifikasi) | Widia Mesra & Faris | `LAW-4`, `LAW-10`, `LAW-11`, `LAW-12` | 2,0 menit | `budi.santoso@gmail.com` / `siti.aminah@gmail.com` & `admin@konsulaw.id` | Akun warga aktif & file dokumen contoh |
| **6** | **Pengajuan Konsultasi** (Pilih Advokat, Reguler/Pro Bono, Kronologi, Validasi Kuota) | Faris | F7 (`LAW-34`) | 1,5 menit | `budi.santoso@gmail.com` (Reguler) / `siti.aminah@gmail.com` (Pro Bono) | Advokat tersedia & kuota > 0 |
| **7** | **Pembayaran Reguler** (Notice Tanpa Refund, Midtrans Snap Live, Webhook, Status Diajukan) | Faris | `LAW-35` | 2,0 menit | `budi.santoso@gmail.com` (`masyarakat`) | Konsultasi reguler berstatus `menunggu_pembayaran` & tunnel aktif |
| **8** | **Keputusan Advokat, Chat, Selesai & Rating** | Dylan | F9, `LAW-32`, `LAW-34` | 2,5 menit | `ratna.advokat@konsulaw.id` (`advokat`) & `budi.santoso@gmail.com` (`masyarakat`) | Konsultasi berstatus `diajukan` |
| **9** | **Pelaporan & Moderasi** (Warga Lapor, Admin Tindak Lanjut, Efek ke Direktori) | Raden Fatir & Widia Mesra | `LAW-26`, `LAW-27`, `LAW-24` | 2,0 menit | `budi.santoso@gmail.com` (`masyarakat`) & `admin@konsulaw.id` (`admin`) | Advokat/ulasan/konsultasi untuk dilaporkan |
| **10** | **Admin Lain** (Dashboard KPI, Manajemen Akun, CRUD Kamus/Peraturan, Monitor Transaksi) | Zuhdi, Dylan, Febriyan | `LAW-28`, `LAW-17`, `LAW-30` | 2,0 menit | `admin@konsulaw.id` (`admin`) | Data transaksi & akun di DB |
| **11** | **Kualitas & Infrastruktur** (Automated Test, Audit IDOR, Performa, Backup/Restore, HTTPS) | Widia Mesra, Febriyan, Zuhdi | `LAW-25`, `LAW-31`, `LAW-29` | 1,5 menit | Terminal / Editor kode | Hasil `php artisan test` & dokumen QA |
| **12** | **Penutup** | Zuhdi | — | 1,0 menit | — | — |
| | **Slot Code Smell (6 anggota × ~1,5 menit)** | *Semua anggota* | *(Di luar lingkup file ini)* | ±9,0 menit | — | Disiapkan masing-masing anggota |
| | **Total Estimasi** | **6 Anggota** | **30 Tiket + F7 & F9** | **±30,0 menit** | — | — |

---

## 3. Matriks Flow Bisnis ↔ Kode

| Langkah Flow Bisnis (`docs/flowbisnis.md`) | Route (Nama & URL) | Controller@Method | Service | Model / Tabel | View | Bukti Test (`tests/Feature`) |
|---|---|---|---|---|---|---|
| **1. Pengunjung: Beranda, Direktori, Filter, Detail Advokat** | `home` (`GET /`), `advokat.index` (`GET /cari-advokat`), `advokat.show` (`GET /advokat/{id}`) | `HomeController@index`, `AdvokatController@index`, `AdvokatController@show` | `AdvokatDirectoryService` | `User`, `ProfilAdvokat`, `BidangHukum`, `Wilayah`, `Ulasan` | `welcome.blade.php`, `advokat/index.blade.php`, `advokat/show.blade.php`, `components/advokat-card.blade.php` | `LayoutUtamaBerandaTest`, `DirektoriAdvokatTest`, `BerandaDanTransaksiAdminTest`, `PerformaDanQaHalamanTest` |
| **1b. Pengunjung: Kamus Hukum & Peraturan** | `kamus.index` (`GET /kamus-hukum`), `peraturan.index` (`GET /peraturan`), `kamus.peraturan.pdf` (`GET /kamus-hukum/peraturan/{id}/pdf`) | `KamusHukumController@index`, `@peraturan`, `@lihatPdf`, `@unduhPdf` | `EdukasiHukumService` | `KamusHukum`, `Peraturan`, `BidangHukum` | `kamus/index.blade.php`, `peraturan/index.blade.php` | `EdukasiHukumTest`, `AksesDokumenHukumTest` |
| **2. Akun: Registrasi, Login, Role & Aktif Middleware** | `register` (`GET/POST /register`), `login` (`GET/POST /login`), `logout` (`POST /logout`), `profil.index` (`GET /profil`) | `RegisteredUserController@store`, `AuthenticatedSessionController@store`, `ProfileController@index` | — (`RoleMiddleware`, `EnsureUserIsActive`) | `User`, `ProfilAdvokat` | `auth/register.blade.php`, `auth/login.blade.php`, `layouts/{warga,advokat,admin}.blade.php` | `AuthTest`, `EnsureUserIsActiveTest`, `MobileUiDanKonsistensiBaselineTest` |
| **3. Advokat: Lengkapi Profil & Upload Dokumen** | `advokat.profil.edit` (`GET /advokat/profil`), `advokat.profil.upload-dokumen` (`POST /advokat/profil/upload-dokumen`), `advokat.profil.kirim-verifikasi` (`POST /advokat/profil/kirim-verifikasi`) | `Advokat\ProfileController@edit`, `@uploadDokumen`, `@kirimVerifikasi` | `ProfilAdvokatService` | `ProfilAdvokat`, `DokumenAdvokat` | `advokat/profil.blade.php` | `VerifikasiAdvokatTest`, `AksesDokumenHukumTest` |
| **3b. Admin: Verifikasi Advokat & Notifikasi** | `admin.verifikasi.index` (`GET /admin/verifikasi-advokat`), `admin.verifikasi.show` (`GET /admin/verifikasi-advokat/{id}`), `admin.verifikasi.setujui` (`POST .../setujui`), `admin.verifikasi.tolak` (`POST .../tolak`), `notifikasi.index` (`GET /notifikasi`) | `Admin\VerifikasiAdvokatController@index`, `@show`, `@setujui`, `@tolak`; `NotifikasiController@index` | `VerifikasiAdvokatService`, `NotifikasiService` | `ProfilAdvokat`, `DokumenAdvokat`, `Notifikasi` | `admin/verifikasi/index.blade.php`, `admin/verifikasi/show.blade.php`, `notifikasi/index.blade.php` | `VerifikasiAdvokatTest`, `NotifikasiTest` |
| **4. Advokat: Tarif, Ketersediaan & Kuota Pro Bono** | `advokat.profil.tarif-ketersediaan` (`PUT /advokat/profil/tarif-ketersediaan`), `advokat.kuota.edit` (`GET /advokat/kuota`), `advokat.kuota.update` (`PUT /advokat/kuota`) | `Advokat\ProfileController@updateTarifKetersediaan`, `Advokat\KuotaController@edit`, `@update` | `ProfilAdvokatService` | `ProfilAdvokat` (`tarif_konsultasi`, `ketersediaan`, `kuota_probono`, `kuota_terpakai`) | `advokat/profil.blade.php`, `advokat/kuota.blade.php` | `AuditKeamananIdorTest` *(uji kuota negatif/di bawah terpakai)* |
| **5. Warga: Profil & Pengajuan Status Ekonomi Pro Bono** | `masyarakat.profil.edit` (`GET /masyarakat/profil`), `pro-bono.create` (`GET /pro-bono`), `pro-bono.store` (`POST /pro-bono`), `masyarakat.profil.verifikasi-ekonomi` (`POST /masyarakat/profil/verifikasi-ekonomi`) | `Masyarakat\ProfileController@edit`, `@ajukanVerifikasiEkonomi`, `ProBonoApplicationController@create`, `@store` | `ProfileService`, `ProBonoSubmissionService`, `DokumenEkonomiInspector` | `User`, `VerifikasiEkonomi` | `masyarakat/profil.blade.php`, `pro_bono/create.blade.php` | `ProBonoApplicationTest`, `VerifikasiEkonomiAdminTest` |
| **5b. Admin: Verifikasi Ekonomi Warga & Notifikasi** | `admin.verifikasi-probono.index` (`GET /admin/verifikasi-pro-bono`), `admin.verifikasi-probono.show` (`GET .../{id}`), `.setujui`, `.tolak`, `.pending` | `Admin\VerifikasiProBonoController@index`, `@show`, `@setujui`, `@tolak`, `@pending` | `VerifikasiEkonomiService`, `ProBonoAdminQueryService`, `NotifikasiService` | `VerifikasiEkonomi`, `User`, `Notifikasi` | `admin/verifikasi-pro-bono/index.blade.php`, `admin/verifikasi-pro-bono/show.blade.php` | `VerifikasiEkonomiAdminTest`, `VerifikasiEkonomiServiceTest` |
| **6. Pengajuan Konsultasi (Reguler / Pro Bono)** | `konsultasi.create` (`GET /konsultasi/ajukan`), `konsultasi.store` (`POST /konsultasi/ajukan`), `konsultasi.show` (`GET /konsultasi/{id}`) | `KonsultasiController@create`, `@store`, `@show` | — *(validasi & transaksi di controller + `KonsultasiPolicy`)* | `Konsultasi`, `ProfilAdvokat`, `BidangHukum` | `konsultasi/ajukan.blade.php`, `konsultasi/show.blade.php`, `components/badge-status.blade.php` | `KonsultasiPrasyaratTest`, `KonsultasiAlurLengkapTest` |
| **7. Pembayaran Reguler (Midtrans & Webhook)** | `pembayaran.show` (`GET /pembayaran/konsultasi/{id}`), `pembayaran.inisialisasi` (`POST /pembayaran/konsultasi/{id}`), `midtrans.notification` (`POST /midtrans/notification`), `pembayaran.status` (`GET /pembayaran/{id}/status`) | `PembayaranController@show`, `@inisialisasi`, `@webhook`, `@status` | `PembayaranService`, `NotifikasiService` | `Pembayaran`, `Konsultasi` | `konsultasi/bayar.blade.php`, `components/notice-pembayaran.blade.php` | `PembayaranMidtransTest`, `MidtransSandboxE2ETest` |
| **8. Keputusan Advokat, Chat, Selesai & Rating** | `advokat.dashboard` (`GET /advokat/dashboard`), `advokat.konsultasi.index` (`GET /advokat/konsultasi`), `.terima` (`POST .../terima`), `.tolak` (`POST .../tolak`), `konsultasi.chat` (`GET /konsultasi/{id}/chat`), `.kirim` (`POST .../chat`), `.selesaikan` (`POST .../selesai`), `.ulasan` (`POST .../ulasan`) | `Advokat\DashboardController@index`, `@konsultasi`, `@terima`, `@tolak`; `KonsultasiController@chat`, `@ambilPesan`, `@kirimPesan`, `@selesaikan`, `@simpanUlasan` | `ChatKonsultasiService`, `NotifikasiService` | `Konsultasi`, `PesanKonsultasi`, `Ulasan`, `ProfilAdvokat` | `advokat/dashboard.blade.php`, `advokat/konsultasi/index.blade.php`, `konsultasi/chat.blade.php`, `konsultasi/show.blade.php` | `KonsultasiAlurLengkapTest`, `ChatKonsultasiTest`, `LogikaChatRatingGuardTest` |
| **9. Pelaporan & Moderasi Admin** | `laporan.store` (`POST /laporan`), `admin.laporan.index` (`GET /admin/laporan`), `admin.laporan.tindak-lanjut` (`PATCH/POST /admin/laporan/{id}`), `admin.ulasan.moderasi` (`PATCH/POST /admin/ulasan/{id}/moderasi`) | `LaporanController@store`, `Admin\ModerasiController@index`, `@tindakLanjut`, `@moderasiUlasan` | `LaporanService`, `ModerasiService`, `NotifikasiService` | `Laporan`, `Ulasan`, `User` | `components/modal-laporan.blade.php`, `admin/laporan/index.blade.php` | `PelaporanWargaTest`, `ModerasiLaporanAdminTest` |
| **10. Admin Lain (Dashboard KPI, Akun, Edukasi, Transaksi)** | `admin.dashboard` (`GET /admin/dashboard`), `admin.pengguna.index` (`GET /admin/pengguna`), `admin.pengguna.status` (`PATCH /admin/pengguna/{id}/status`), `admin.kamus.*`, `admin.peraturan.*`, `admin.transaksi.index` (`GET /admin/transaksi`) | `Admin\DashboardController@index`, `Admin\PenggunaController@index`, `@updateStatus`, `Admin\EdukasiHukumController`, `Admin\TransaksiController@index` | `AdminPenggunaService`, `EdukasiHukumService` | `User`, `KamusHukum`, `Peraturan`, `Pembayaran` | `admin/dashboard.blade.php`, `admin/pengguna/index.blade.php`, `admin/kamus/index.blade.php`, `admin/peraturan/index.blade.php`, `admin/transaksi/index.blade.php` | `AdminDashboardStatusAkunTest`, `EdukasiHukumTest`, `BerandaDanTransaksiAdminTest` |
| **11. Kualitas & Infrastruktur** | Artisan commands: `backup:database`, `backup:restore` | `BackupDatabaseCommand`, `RestoreDatabaseCommand` | `DatabaseBackupService` | — | — | `InfrastructureBackupSchedulerTest`, `AuditKeamananIdorTest`, `PerformaDanQaHalamanTest` |

---

## 4. Alur Serah-Terima Antar Pembicara (Transisi Mulus)

| Perpindahan | Kondisi Aplikasi Saat Berpindah | Kalimat Penutup Pembicara Sebelumnya | Kalimat Pembuka Pembicara Berikutnya |
|---|---|---|---|
| **0 → 1** *(Zuhdi → Febriyan/Dylan)* | Browser di Beranda (`/`), belum login (*Guest*). | *"Untuk melihat langsung bagaimana warga mencari bantuan hukum pertama kali, silakan Febriyan melanjutkan dari sisi Pengunjung."* | *"Baik, terima kasih Zuhdi. Di halaman Beranda ini, pengunjung bisa langsung mencari advokat tanpa harus login dulu..."* |
| **1 → 2** *(Dylan → Zuhdi)* | Browser di halaman Peraturan (`/peraturan`), belum login. | *"Selain direktori, pengunjung juga bisa membaca Kamus Hukum dan Peraturan. Untuk mulai berkonsultasi, tentu perlu akun—silakan Zuhdi."* | *"Terima kasih Dylan. Sekarang kita masuk ke alur pembuatan akun dan login, sekaligus melihat bagaimana sistem memisahkan hak akses per peran..."* |
| **2 → 3** *(Zuhdi → Raden Fatir)* | Login sebagai Advokat baru atau siap masuk ke `/advokat/profil`. | *"Setelah login, sistem otomatis mengarahkan ke layout sesuai peran. Jika perannya advokat baru, proses verifikasi akan dijelaskan oleh Fatir."* | *"Oke, terima kasih. Jadi advokat yang baru daftar belum langsung muncul di direktori sebelum dokumennya diverifikasi Admin..."* |
| **3 → 4** *(Raden Fatir → Widia)* | Advokat baru saja disetujui Admin & menerima notifikasi. | *"Sekarang advokat sudah berstatus Terverifikasi. Pengaturan tarif, ketersediaan, dan kuota pro bono-nya akan dilanjutkan oleh Widia."* | *"Terima kasih Fatir. Setelah terverifikasi, advokat perlu mengatur tarif konsultasi, status ketersediaan, dan kuota pro bono-nya di sini..."* |
| **4 → 5** *(Widia → Faris)* | Login sebagai Advokat di `/advokat/kuota`. | *"Kuota pro bono advokat sudah siap. Selanjutnya bagaimana warga mengajukan status ekonomi pro bono akan didemokan oleh Faris."* | *"Siap, terima kasih Widia. Di sisi warga, bagi masyarakat kurang mampu yang ingin layanan gratis, mereka bisa mengajukan verifikasi ekonomi..."* |
| **5 → 6** *(Faris lanjut)* | Warga sudah login (`budi.santoso@gmail.com` / `siti.aminah@gmail.com`), siap buka `/advokat/{id}`. | *(Masih Faris)* — transisi internal: | *"Setelah akun warga siap—baik reguler maupun pro bono—sekarang kita masuk ke pengajuan konsultasi..."* |
| **6 → 7** *(Faris lanjut)* | Halaman detail konsultasi reguler (`menunggu_pembayaran`) terbuka. | *(Masih Faris)* — transisi internal: | *"Untuk konsultasi reguler, statusnya masih Menunggu Pembayaran dan belum muncul di sisi advokat sampai dibayar via Midtrans..."* |
| **7 → 8** *(Faris → Dylan)* | Pembayaran Midtrans lunas via webhook, status konsultasi menjadi `diajukan`. | *"Pembayaran sudah terkonfirmasi webhook dan statusnya berubah jadi Diajukan. Sekarang giliran advokat merespons dan membuka ruang chat—silakan Dylan."* | *"Terima kasih Faris. Nah, sekarang kita pindah ke akun Advokat untuk melihat permintaan yang baru masuk, menerimanya, lalu memulai chat sampai selesai dan diberi rating..."* |
| **8 → 9** *(Dylan → Raden Fatir & Widia)* | Sesi konsultasi selesai & rating tersimpan. | *"Konsultasi selesai dan rating sudah memperbarui rata-rata advokat. Jika ada pelanggaran saat prosesnya, warga bisa melapor—dilanjutkan oleh Fatir dan Widia."* | *"Terima kasih Dylan. Di halaman detail advokat maupun ruang chat, ada tombol Laporkan yang mencegah laporan ganda..."* |
| **9 → 10** *(Widia → Zuhdi/Dylan/Febriyan)* | Login sebagai Admin (`admin@konsulaw.id`) di `/admin/laporan`. | *"Selain moderasi laporan, Admin juga punya pusat kendali KPI, manajemen akun, edukasi hukum, dan monitor transaksi—silakan Zuhdi."* | *"Oke, kita lihat ringkasan Dashboard Admin yang merangkum 4 KPI utama, pengelolaan status akun, hingga monitor transaksi..."* |
| **10 → 11** *(Febriyan → Widia/Zuhdi)* | Terminal / Editor kode terbuka. | *"Dari sisi fitur bisnis sudah lengkap, sekarang kita tunjukkan bukti pengujian otomatis, keamanan akses, performa, dan backup infrastruktur."* | *"Untuk memastikan seluruh alur tadi aman dan andal, kami menjalankan 201 automated test di Laravel..."* |
| **11 → 12** *(Zuhdi)* | Penutup PM. | *(Masih Zuhdi)* — penutup: | *"Sebagai penutup, berikut ringkasan hasil, batasan layanan Konsulaw, dan pembelajaran tim kami..."* |

---

## 5. Naskah Pembuka & Penutup (Zuhdi — Maks. 1 Menit Masing-Masing)

### Naskah Pembuka (Zuhdi — ±1 menit)
> "Selamat pagi Bapak/Ibu dosen penguji. Hari ini kami dari kelompok Konsulaw akan mempresentasikan tugas besar PPL kami secara berurutan sesuai flow bisnis.
>
> Masalah awal yang kami angkat adalah sulitnya masyarakat—khususnya warga desa dan masyarakat kurang mampu—untuk mencari advokat yang kredibel, mengakses bantuan hukum *pro bono*, serta memahami istilah dan peraturan hukum yang tersebar. Untuk menjawab kebutuhan tersebut dan mendukung SDG 16 (*Peace, Justice and Strong Institutions*), kami membangun **Konsulaw**, platform konsultasi hukum daring berbasis web.
>
> Secara arsitektur, aplikasi ini dibangun dengan **Laravel 12, PHP 8.2, Blade, Tailwind CSS**, dan **MySQL**, menggunakan pola **MVC + Service Layer** (17 *service* di `app/Services`), 117 *route*, serta pemisahan 3 peran utama (`masyarakat`, `advokat`, `admin`) dengan layout masing-masing. Di akhir nanti kami juga akan menunjukkan hasil pengujian otomatis—sebanyak **201 test lulus (2.130 assertions)**—serta audit keamanan dan infrastruktur *backup*.
>
> Untuk memulai demo sesuai alur bisnis dari sisi Pengunjung, silakan Febriyan."

### Naskah Penutup (Zuhdi — ±1 menit)
> "Demikian seluruh rangkaian demo aplikasi Konsulaw dari alur pengunjung hingga infrastruktur dan pengujian otomatis.
>
> Secara ringkas, seluruh alur inti—mulai dari verifikasi kredensial advokat secara manual oleh admin, validasi status ekonomi pro bono beserta kuota atomik, pembayaran reguler Midtrans Sandbox yang terkonfirmasi *webhook* tanpa *refund*, hingga ruang chat privat, rating, pelaporan, dan moderasi—sudah berjalan dan teruji pada 201 *automated test*.
>
> Kami juga mencatat batasan layanan secara transparan di dalam sistem: Konsulaw bukan pengganti advokat, tidak menjamin hasil perkara, tidak mencakup persidangan pengadilan, dan verifikasi platform bukan pengesahan resmi pemerintah atau organisasi advokat. Pembayaran saat ini beroperasi pada mode Midtrans Sandbox.
>
> Terima kasih atas perhatian Bapak/Ibu dosen, kami siap menerima pertanyaan dan masukan."
