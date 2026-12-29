# Bank Q&A Lintas Fitur — Antisipasi Pertanyaan Dosen Penguji

> Setiap jawaban di bawah merujuk langsung pada file, class, method, atau test yang terverifikasi ada di repositori `KONSULAW`.

---

## 1. Arsitektur & Desain Sistem
- **Q1: Mengapa menggunakan Service Layer (17 service) di atas MVC Laravel biasa?**
  - **Jawab:** Agar controller tetap ramping (hanya validasi request, otorisasi, dan return view/redirect), sementara aturan bisnis kompleks—seperti transaksi pembayaran Midtrans (`PembayaranService`), verifikasi berkas (`VerifikasiAdvokatService`, `VerifikasiEkonomiService`), dan moderasi (`ModerasiService`)—terpusat, dapat dipakai ulang oleh beberapa controller, dan mudah diuji terpisah (contohnya `VerifikasiEkonomiServiceTest`).
- **Q2: Mengapa memisahkan 3 layout (`warga`, `advokat`, `admin`)?**
  - **Jawab:** Untuk memisahkan navigasi, konteks peran, dan struktur UI secara tegas (misalnya *bottom navigation* 4 item khusus warga di `resources/views/components/bottom-nav.blade.php` vs sidebar admin/advokat). Hal ini diuji pada `MobileUiDanKonsistensiBaselineTest`.

---

## 2. Keamanan & Kontrol Akses
- **Q3: Bagaimana sistem mencegah IDOR (pengguna mengakses konsultasi, chat, atau pembayaran milik orang lain)?**
  - **Jawab:** Melalui `KonsultasiPolicy` (`app/Policies/KonsultasiPolicy.php`) dan pengecekan kepemilikan di `KonsultasiController`, `PembayaranController`, serta `NotifikasiController`. Semua skenario akses lintas pengguna diuji di `tests/Feature/AuditKeamananIdorTest.php` (mengembalikan HTTP 403).
- **Q4: Bagaimana keamanan dokumen sensitif (KTA, BAS, Ijazah advokat, SKTM warga, lampiran chat)?**
  - **Jawab:** Berkas tidak disimpan di `storage/app/public`, melainkan di disk **`private`**. Pengunduhan atau preview hanya dilayani melalui rute controller (`Admin\VerifikasiAdvokatController@previewDokumen`, `Admin\VerifikasiProBonoController@previewDokumen`, `KonsultasiController@unduhLampiranPesan`) yang memverifikasi peran dan kepemilikan. Terbukti pada `tests/Feature/AksesDokumenHukumTest.php`.
- **Q5: Bagaimana jika user mendaftar lalu memanipulasi field `role` menjadi `admin`?**
  - **Jawab:** Ditolak oleh validasi di `Auth\RegisteredUserController@store` yang hanya mengizinkan `masyarakat` atau `advokat`. Teruji di `AuditKeamananIdorTest`.
- **Q6: Apa yang terjadi jika akun dinonaktifkan Admin saat user tersebut masih memiliki sesi login aktif?**
  - **Jawab:** `EnsureUserIsActive` (`app/Http/Middleware/EnsureUserIsActive.php`) berjalan di setiap request terautentikasi untuk memeriksa `status_akun === 'aktif'`, dan `AdminPenggunaService` turut mencabut sesi aktif user tersebut (`AdminDashboardStatusAkunTest` & `EnsureUserIsActiveTest`).
- **Q7: Mengapa endpoint webhook `/midtrans/notification` dikecualikan dari CSRF, dan apakah itu aman?**
  - **Jawab:** Karena webhook dikirim server-to-server oleh Midtrans tanpa cookie sesi browser. Keamanannya dijaga di `PembayaranService` dengan memverifikasi **signature key** (SHA-512) dan melakukan konfirmasi ulang ke Status API Midtrans (`PembayaranMidtransTest`).

---

## 3. Integritas Data & Aturan Bisnis
- **Q8: Bagaimana mencegah *race condition* pada pengurangan Kuota Pro Bono?**
  - **Jawab:** Pada `Advokat\DashboardController@terima`, pengurangan/penambahan `kuota_terpakai` dijalankan di dalam `DB::transaction` dengan mengunci baris `ProfilAdvokat` menggunakan `lockForUpdate()`, sekaligus mengecek ulang status ekonomi warga dan sisa kuota.
- **Q9: Mengapa permintaan konsultasi Reguler tidak langsung muncul di menu Advokat setelah warga submit?**
  - **Jawab:** Sesuai aturan bisnis (`docs/flowbisnis.md`), status awal Reguler adalah `menunggu_pembayaran`. Advokat hanya melihat permintaan berstatus `diajukan` (setelah webhook Midtrans mengonfirmasi pembayaran `lunas`). Hal ini diuji di `KonsultasiPrasyaratTest` dan `KonsultasiAlurLengkapTest`.
- **Q10: Bagaimana jika tarif advokat berubah setelah warga mengajukan konsultasi?**
  - **Jawab:** `KonsultasiController@store` menyimpan *snapshot* tarif pada tabel `konsultasi` saat pengajuan dibuat, sehingga tagihan pembayaran tetap memakai tarif saat pengajuan (`KonsultasiPrasyaratTest`).
- **Q11: Bagaimana jika webhook Midtrans masuk dua kali untuk transaksi yang sama?**
  - **Jawab:** `PembayaranService` memproses pembaruan status dalam transaksi database secara **idempoten** dan satu konsultasi hanya diizinkan memiliki maksimal satu pembayaran `lunas` (`AlignWorkflowsMigrationTest`, `PembayaranMidtransTest`).

---

## 4. Pengujian & Kualitas
- **Q12: Apa strategi pengujian Anda dan berapa cakupan tes saat ini?**
  - **Jawab:** Kami menggunakan **PHPUnit Feature & Unit Test** di atas SQLite `:memory:` (`phpunit.xml`). Pada eksekusi langsung di Fase 0 (`php artisan test`), tercatat **201 passed (2.130 assertions), 0 failed** dalam 22,78 detik across 27 file `tests/Feature` + `Unit`.
- **Q13: Apa yang belum teruji oleh automated test?**
  - **Jawab:** Uji visual lintas perangkat fisik (2 HP, 1 tablet, 1 desktop) serta uji restore langsung pada server MySQL target (karena automated test berjalan di SQLite `:memory:`).

---

## 5. Performa, Infrastruktur & Batasan
- **Q14: Bagaimana optimasi performa agar halaman direktori tetap cepat?**
  - **Jawab:** `AdvokatDirectoryService` menggunakan agregasi `withCount` dan `withAvg` untuk menghindari N+1 query pada ulasan, serta gambar kartu menggunakan `loading="lazy" decoding="async"`. Menurut `docs/hasil-qa-ui-performa.md`, waktu muat Beranda tercatat 437,5 ms dan Pencarian 457,1 ms (< 3 detik NFR-02).
- **Q15: Bagaimana strategi backup & HTTPS di lingkungan produksi?**
  - **Jawab:** Tersedia `DatabaseBackupService` dengan command `php artisan backup:database` dan `php artisan backup:restore` yang dijadwalkan harian pukul 02:00 WIB (`InfrastructureBackupSchedulerTest`), serta template Nginx SSL di `deploy/nginx-konsulaw-ssl.conf` (`docs/panduan_infrastruktur_ssl_backup.md`).
- **Q16: Apa batasan utama aplikasi Konsulaw?**
  - **Jawab:** Konsulaw bukan pengganti advokat, tidak menjamin hasil perkara, tidak mencakup persidangan/pengajuan dokumen ke pengadilan, status verifikasi bukan pengesahan resmi pemerintah/organisasi advokat, dan pembayaran masih berjalan pada mode Midtrans Sandbox (`components/scope-limitations.blade.php` & `docs/flowbisnis.md` bagian 6).
