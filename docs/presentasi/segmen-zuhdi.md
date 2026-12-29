# Segmen Presentasi — Zuhdi
*(Segmen 0: Pembuka, Segmen 2: Akun & Role, Segmen 10a: Dashboard KPI & Manajemen Akun, Segmen 11c: Backup & Infrastruktur, Segmen 12: Penutup)*

**Tiket Jira:** `LAW-1`, `LAW-2`, `LAW-3`, `LAW-28`, `LAW-29`  
**Alokasi Waktu:** ±4,5 menit (Demo + Kode) + **1,5 menit** slot *code smell* = **±6,0 menit** *(Versi ringkas -30%: ±3,0 menit Demo + Kode)*.

---

## 1. Tujuan Segmen & Kutipan Flow Bisnis
- **Tujuan:** Membuka presentasi (masalah As-Is, solusi SDG 16, arsitektur), mendemokan autentikasi & pemisahan peran (`masyarakat`, `advokat`, `admin`), menunjukkan Dashboard KPI Admin & Manajemen Status Akun (`aktif`/`nonaktif`), memaparkan *backup/restore* & HTTPS, serta menutup presentasi.
- **Kutipan Flow Bisnis (`docs/flowbisnis.md`):**
  > *"Registrasi sesuai peran → Login → Peran (Warga / Advokat / Admin)"*  
  > *"Admin: Kelola akun dan tindak lanjut laporan"*  
  > *"Advokat tampil di direktori jika Terverifikasi, akun aktif, dan `tersedia`."*

---

## 2. Skrip Demo Langkah demi Langkah

| Langkah | Akun (Seeder) | URL / Aksi | Yang Harus Terlihat | Narasi Lisan | File Kode yang Dibuka |
|---|---|---|---|---|---|
| **1 (Segmen 0)** | *Guest* | Buka `/` | Beranda Konsulaw | *"Selamat pagi Bapak/Ibu... Masalah awal yang kami angkat adalah sulitnya masyarakat mencari advokat kredibel... Kami membangun Konsulaw dengan Laravel 12, MVC + 17 Service, dan 3 layout peran."* | `routes/web.php` |
| **2 (Segmen 2)** | *Guest* → `budi.santoso@gmail.com` | Buka `/register` lalu `/login`, login sebagai Budi | Redirect otomatis ke `/` dengan layout warga | *"Nah, sekarang kita lihat alur akun. Di halaman daftar, pengguna cuma bisa memilih peran masyarakat atau advokat. Begitu login sebagai warga, sistem langsung mengarahkan ke beranda warga."* | `RegisteredUserController.php`, `AuthenticatedSessionController.php` |
| **3 (Segmen 2)** | *(Penjelasan kode)* | Tunjukkan middleware `role` & `EnsureUserIsActive` | Penjagaan `status_akun === 'aktif'` | *"Di belakang layar, setiap rute terautentikasi dijaga dua lapis: middleware `role` untuk memisahkan peran, dan `EnsureUserIsActive` supaya akun nonaktif langsung tertolak."* | `EnsureUserIsActive.php`, `RoleMiddleware.php` |
| **4 (Segmen 10a)** | `admin@konsulaw.id` (`password123`) | Buka `/admin/dashboard` lalu `/admin/pengguna` | 4 kartu KPI tertaut & daftar akun beserta toggle status | *"Sekarang kita lihat pusat kendali Admin. Di dashboard ada 4 kartu KPI yang langsung tertaut ke antrean kerja. Lalu di menu Pengguna, admin bisa menonaktifkan akun bermasalah, tapi tidak bisa menonaktifkan dirinya sendiri."* | `Admin/DashboardController.php`, `AdminPenggunaService.php` |
| **5 (Segmen 11c)** | Terminal / Editor | Tunjukkan command `backup:database` & config SSL | File command & template Nginx SSL | *"Untuk keandalan infrastruktur, kami sudah siapkan `backup:database` dan `backup:restore` yang terjadwal otomatis jam 2 pagi WIB, plus template Nginx HTTPS."* | `DatabaseBackupService.php`, `deploy/nginx-konsulaw-ssl.conf` |
| **6 (Segmen 12)** | — | Kembali ke `/` (bagian batasan layanan) | Komponen batasan layanan | *"Sebagai penutup, seluruh alur sudah teruji di 201 test otomatis, dan kami mencantumkan batasan layanan secara jelas bahwa Konsulaw bukan pengganti advokat..."* | `components/scope-limitations.blade.php` |

---

## 3. Peta Kode untuk Dijelaskan
1. **`routes/web.php`** (baris 60–107 & 191–256): *"Jadi di sini kita lihat pengelompokan rute berdasarkan middleware `guest`, `auth` + `EnsureUserIsActive`, dan `role:admin`."*
2. **`app/Http/Controllers/Auth/RegisteredUserController.php`** (`store`): *"Saat registrasi, validasi hanya mengizinkan role `masyarakat` atau `advokat`, jadi celah manipulasi role menjadi `admin` sudah tertutup."*
3. **`app/Http/Middleware/EnsureUserIsActive.php`** (`handle`): *"Middleware ini mengecek `status_akun === 'aktif'` di setiap request. Kalau akun dinonaktifkan admin saat sedang login, sesinya langsung di-logout."*
4. **`app/Services/AdminPenggunaService.php`**: *"Di service manajemen pengguna, ada penjagaan agar admin tidak bisa menonaktifkan akunnya sendiri dan pencabutan sesi aktif otomatis saat status diubah ke nonaktif."*
5. **`app/Services/DatabaseBackupService.php`** & **`app/Console/Commands/BackupDatabaseCommand.php`**: *"Ini service untuk backup dan restore database MySQL secara terstruktur."*

---

## 4. Aturan Bisnis di Kode
- **Anti-eskalasi role saat daftar:** `RegisteredUserController@store` membatasi role hanya `masyarakat` dan `advokat` (terbukti di `AuditKeamananIdorTest`).
- **Akun nonaktif tidak bisa akses sistem:** `AuthenticatedSessionController@store` + `EnsureUserIsActive` menolak login dan memutus sesi aktif (`EnsureUserIsActiveTest`).
- **Admin tidak bisa menonaktifkan diri sendiri:** dijaga di `AdminPenggunaService` (`AdminDashboardStatusAkunTest`).

---

## 5. Bukti Pengujian
- `tests/Feature/AuthTest.php` — membuktikan registrasi, login, logout, dan `RoleMiddleware`.
- `tests/Feature/EnsureUserIsActiveTest.php` — membuktikan akun nonaktif ditolak di seluruh rute terautentikasi.
- `tests/Feature/AdminDashboardStatusAkunTest.php` — membuktikan 4 kartu KPI tertaut dan aturan aktif/nonaktif akun.
- `tests/Feature/InfrastructureBackupSchedulerTest.php` — membuktikan command backup/restore dan jadwal cron.

---

## 6. Antisipasi Pertanyaan Dosen
1. **Q:** *Bagaimana mencegah user mendaftar sebagai admin lewat inspect element / API?*  
   **A:** Di `RegisteredUserController@store`, validasi `Rule::in(['masyarakat', 'advokat'])` menolak nilai role selain dua itu, dan sudah diuji di `AuditKeamananIdorTest`.
2. **Q:** *Kalau user sedang login lalu dinonaktifkan admin, apakah masih bisa akses?*  
   **A:** Tidak, `EnsureUserIsActive` mengecek `status_akun` di setiap request dan `AdminPenggunaService` mencabut sesi user tersebut.
3. **Q:** *Mengapa memakai 3 layout terpisah (`warga`, `advokat`, `admin`)?*  
   **A:** Agar navigasi dan konteks peran tidak tercampur, sesuai `LAW-18` dan diverifikasi di `MobileUiDanKonsistensiBaselineTest`.
4. **Q:** *Bagaimana mekanisme backup database berjalan?*  
   **A:** Melalui command `php artisan backup:database` yang memanggil `DatabaseBackupService` dan dijadwalkan harian pukul 02:00 WIB.
5. **Q:** *Apakah data password aman di database?*  
   **A:** Semua password di-hash menggunakan `Hash::make` (bcrypt/Laravel default) dan tidak pernah disimpan dalam plaintext.

---

## 7. Risiko Demo & Rencana Cadangan
- **Risiko:** Salah mengetik email/password saat login `admin@konsulaw.id` atau `budi.santoso@gmail.com`. **Cadangan:** Siapkan catatan kecil kredensial (`password123`) atau buka tab yang sudah terorganisir rapi.
- **Risiko:** Menonaktifkan akun demo yang masih dipakai anggota lain. **Cadangan:** Gunakan akun dummy uji atau langsung aktifkan kembali setelah didemokan.

---

## 8. Perbaikan Code Smell (Diisi Anggota)
- **Jatah Waktu:** ±1,5 menit
- *(Slot kosong — diisi sendiri oleh Zuhdi dengan hasil perbaikan code smell masing-masing).*

---

## 9. Perkiraan Waktu & Versi Ringkas (-30%)
- **Normal (±4,5 menit demo+kode):** Segmen 0 (1,0m) + Segmen 2 (1,5m) + Segmen 10a (0,8m) + Segmen 11c (0,5m) + Segmen 12 (0,7m).
- **Versi Ringkas -30% (±3,0 menit):** Segmen 0 (0,7m), Segmen 2 cukup tunjukkan login + buka `EnsureUserIsActive.php` (0,8m), Segmen 10a cukup buka `/admin/dashboard` & `/admin/pengguna` sekilas (0,6m), Segmen 11c sebutkan command tanpa buka semua file (0,4m), Segmen 12 (0,5m).
