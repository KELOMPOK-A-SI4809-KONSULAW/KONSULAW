# Hasil Pengujian Black-Box & Audit Keamanan — Konsulaw

Tanggal pengujian: **12 Desember 2026**
Lingkungan uji: PHP `8.2.12`, PHPUnit `11.5.57`, SQLite `:memory:` (`phpunit.xml`).
Acuan kebutuhan: `docs/Proposal Kelompok A_Sdg 16.pdf` (`FR-01` s.d. `FR-16`, `NFR-01`, `TR-09`) dan `docs/skenario_alur.md` (`S01` s.d. `S17`).

---

## 1. Ringkasan Eksekusi Automated Feature & Unit Test

Perintah: `php artisan test`

- **Total lulus:** `98 passed` (`805 assertions`, durasi `5.26s`)
- **Total gagal:** `1 failed` (`AlignWorkflowsMigrationTest` — kasus pra-ada terkait CHECK constraint SQLite pada nilai legacy `'paid'` setelah migrasi `2026_12_09_100000_align_payment_attempts_with_erd.php`)

| Suite Pengujian | Lulus | Gagal | Cakupan Utama |
|---|---:|---:|---|
| `Unit\ExampleTest` | 1 | 0 | Pengujian dasar unit |
| `Feature\ExampleTest` | 1 | 0 | Respons halaman awal `/` |
| `Feature\AuthTest` | 13 | 0 | Registrasi masyarakat & advokat, login/logout, throttle, reset sandi, role middleware, blokir login akun nonaktif |
| `Feature\DirektoriAdvokatTest` | 9 | 0 | Direktori advokat terverifikasi, filter bidang/wilayah/pro bono/rating, paginasi, detail advokat |
| `Feature\EdukasiHukumTest` | 9 | 0 | Kamus hukum & peraturan publik, preview/unduh PDF, CRUD konten edukasi admin |
| `Feature\LayoutUtamaBerandaTest` | 6 | 0 | Layout utama, navbar/footer/bottom-nav, komponen batasan ruang lingkup layanan (`PBI-08`) |
| `Feature\ProBonoApplicationTest` | 4 | 0 | Form pengajuan pro bono, unggah dokumen lokal privat, penolakan format tidak sah |
| `Feature\VerifikasiAdvokatTest` | 10 | 0 | Unggah dokumen privat advokat, revisi, setujui/tolak admin, notifikasi & akses dokumen |
| `Feature\VerifikasiEkonomiAdminTest` | 10 | 0 | Antrean verifikasi pro bono admin, preview/unduh aman, pengajuan ganda, transisi status |
| `Feature\VerifikasiEkonomiServiceTest` | 11 | 0 | Aturan transisi `VerifikasiEkonomiService`, validasi file fisik, otorisasi admin |
| `Feature\KonsultasiPrasyaratTest` | 4 | 0 | Pengajuan reguler (`menunggu_pembayaran`) & pro bono (`diajukan`), validasi kuota/bidang, pembatalan sebelum bayar |
| `Feature\PembayaranMidtransTest` | 5 | 0 | Halaman pembayaran Snap, validasi signature & nominal webhook, idempotensi, otorisasi pemilik |
| `Feature\ModerasiLaporanAdminTest` | 6 | 0 | Otorisasi admin moderasi, filter laporan, tindak lanjut & notifikasi pelapor, moderasi ulasan & sinkronisasi `rating_rata`, konsistensi navigasi & `target_id` |
| `Feature\AuditKeamananIdorTest` | 7 | 0 | Audit IDOR konsultasi/chat/lampiran/dokumen/pembayaran/notifikasi, eskalasi `role=admin`, blokir akun `nonaktif` (termasuk `/pro-bono` & `/konsultasi/ajukan`), validasi batas tarif |
| `Feature\PelaporanWargaTest` | 12 | 0 | Pembuatan laporan warga (`advokat`, `layanan`, `ulasan`), validasi, anti-duplikasi, rate limit, notifikasi admin atomik, dan alur lengkap warga → admin `selesai` |
| `Feature\EnsureUserIsActiveTest` | 13 | 0 | Blokir login `nonaktif`/`pending`, pemutusan sesi aktif lintas peran, penyembunyian profil advokat nonaktif dari direktori publik, dan unit perilaku middleware |
| `Feature\AlignWorkflowsMigrationTest` | 2 | 1 | Sinkronisasi status ekonomi & migrasi aman lulus; 1 gagal di insert legacy `'paid'` karena constraint `pembayaran.status` di SQLite |

---

## 2. Matriks Uji Black-Box Kebutuhan Fungsional & Keamanan (`TR-09`)

| ID | Kebutuhan / Skenario | Kasus Uji Black-Box | Hasil Ekspektasi | Status |
|---|---|---|---|---|
| **FR-01** | Registrasi, Login, Logout, Reset Sandi (`S01`) | Daftar masyarakat/advokat, manipulasi `role=admin`, login valid/salah, logout, reset sandi | Daftar sukses per role; `role=admin` ditolak validasi; login salah kena throttle; logout & reset sandi berhasil | **Lulus (Automated)** |
| **FR-02** | Pengelolaan Profil Pengguna | Akses profil sesuai role, edit tarif advokat (`min:0`, `max:100000000`) | Role lain ditolak; tarif negatif/overflow ditolak validasi | **Lulus Parsial** *(QA visual form profil lanjut di browser)* |
| **FR-03** | Verifikasi Advokat (`S04`, `S05`) | Upload dokumen privat (`KTA`, `BAS`, `Ijazah`), antrean admin, setujui/tolak + alasan wajib | Dokumen tersimpan privat; persetujuan tampilkan profil di direktori; penolakan kirim notifikasi + alasan | **Lulus (Automated)** |
| **FR-04** | Verifikasi Status Ekonomi (`S03`) | Upload dokumen warga (`/pro-bono`), pemeriksaan admin (`pending`/`pro_bono`/`reguler`), blokir akun `nonaktif` | Status awal `pending`; admin tetapkan status + catatan; akun `nonaktif` ditolak `EnsureUserIsActive` | **Lulus (Automated)** |
| **FR-05 & FR-06** | Direktori, Pencarian & Filter Advokat (`S02`) | Akses publik beranda & `/cari-advokat`, filter wilayah/bidang/rating/pro bono, profil `pending`/`nonaktif` | Hanya advokat `terverifikasi`, `tersedia`, dan akun `aktif` tampil; profil belum terverifikasi/nonaktif `404` | **Lulus (Automated)** |
| **FR-07 & FR-09** | Pengajuan Konsultasi & Validasi Pro Bono (`S07`, `S08`) | Pengajuan reguler (`tarif` snapshot) & pro bono (cek status ekonomi + kuota), pembatalan sebelum bayar (`S10`) | Reguler jadi `menunggu_pembayaran` & tersembunyi dari advokat; pro bono jadi `diajukan`; batal hanya saat `menunggu_pembayaran` | **Lulus (Automated)** |
| **FR-08** | Persetujuan Permintaan Konsultasi (`S09`, `S17`) | Akses advokat menerima/menolak permintaan | Hanya advokat pemilik konsultasi yang bisa memproses; pihak lain `403` | **Lulus (Automated)** |
| **FR-10** | Pembayaran Konsultasi Reguler (`S07`, `S11`) | Akses halaman bayar, verifikasi signature & nominal webhook, idempotensi, akses oleh pengguna lain | Webhook valid terkonfirmasi idempoten; signature/nominal salah ditolak; IDOR pihak lain `403` | **Lulus (Automated)** *(Uji kartu sandbox + tunnel perlu QA manual)* |
| **FR-11 & FR-12** | Chat Konsultasi & Riwayat Status | Otorisasi buka chat, kirim pesan, akses lampiran chat privat, tombol `Selesaikan Konsultasi`, riwayat | Pihak ketiga & admin ditolak `403` di chat & lampiran privat; tombol `Selesaikan` hanya tampil untuk advokat | **Lulus Otorisasi** *(Feature test fungsional lengkap chat/polling menyusul)* |
| **FR-13** | Rating dan Ulasan Advokat | Otorisasi kirim ulasan, moderasi ulasan (`disetujui`/`ditolak`), sinkronisasi `rating_rata` | Pihak lain ditolak `403`; menyembunyikan/menyetujui ulasan menghitung ulang `rating_rata` | **Lulus Moderasi & Otorisasi** *(Feature test pengisian ulasan penuh menyusul)* |
| **FR-14** | Edukasi Hukum (`S13`) | Pencarian kamus & peraturan publik, preview/unduh PDF, CRUD admin | Publik dapat mencari & unduh PDF; hanya admin dapat melakukan CRUD | **Lulus (Automated)** |
| **FR-15** | Pelaporan, Moderasi & Manajemen Akun (`S12`) | Form/modal lapor warga (`advokat`, `layanan`, `ulasan`), `POST /laporan`, anti-duplikasi, notifikasi admin; moderasi admin; blokir akun `nonaktif` | Warga dapat melapor, duplikasi/spam ditolak, admin terima notifikasi `laporan_baru` & menindaklanjuti; akun `nonaktif` terblokir | **Lulus Pelaporan Warga, Moderasi Admin & Efek Nonaktif (Automated)** *(QA visual modal & tombol toggle nonaktif akun admin masih menunggu)* |
| **FR-16 & NFR-01** | Keamanan & Hak Akses (`S16`) | Uji IDOR silang user/role ke konsultasi, chat, lampiran, dokumen verifikasi, pembayaran, notifikasi, dan manipulasi register | Seluruh percobaan IDOR mengembalikan `403` atau `404`; tidak ada kebocoran data privat | **Lulus (Automated)** |

---

## 3. Temuan Audit Keamanan yang Telah Ditambal (`fix(authz)`)

1. **`GET/POST /pro-bono` & `GET /konsultasi/ajukan` tanpa `EnsureUserIsActive`:** Diterapkan middleware `EnsureUserIsActive` pada ketiga rute tersebut serta pengecekan `status_akun !== 'aktif'` di `ProBonoApplicationController::store()`.
2. **Lampiran pesan chat disimpan di disk `private` namun ditautkan ke `asset('storage/...')`:** Ditambahkan rute privat terotorisasi `konsultasi.chat.lampiran` (`KonsultasiController::unduhLampiranPesan`) dengan `Gate::authorize('chat', $konsultasi)` dan header keamanan `X-Content-Type-Options: nosniff`.
3. **Tombol `"Selesaikan Konsultasi"` tampil untuk masyarakat di view chat:** Dibatasi di `resources/views/konsultasi/chat.blade.php` hanya untuk `$isAdvokat`, selaras dengan `KonsultasiPolicy::selesai()`.
4. **Validasi tarif konsultasi advokat (`Advokat\ProfileController::updateTarifKetersediaan`):** Diperketat menjadi `integer|min:0|max:100000000` untuk mencegah input negatif/desimal/overflow.

---

## 4. Item QA Manual yang Masih Harus Dilakukan di Browser / Infrastruktur

- **NFR-02 (Kinerja < 3 detik):** Telah diuji pada LAW-31 (`docs/hasil-qa-ui-performa.md` & `tests/Feature/PerformaDanQaHalamanTest.php`) — Beranda (`/`) **437,5 ms** dan Pencarian (`/cari-advokat`) **457,1 ms** pada MySQL aktif (**Lolos < 3 detik**).
- **NFR-04 & NFR-06 (Usability, Responsif & Kompatibilitas):** QA visual untuk Beranda, Direktori, Detail Advokat, Navbar, dan Monitor Transaksi Admin pada `360px`, `768px`, dan `1280px` telah dicatat di `docs/hasil-qa-ui-performa.md` (halaman profil/verifikasi lain tetap dapat diperiksa lintas perangkat tambahan).
- **NFR-03 (Backup & Restore):** Pengujian prosedur pencadangan dan pemulihan database MySQL/MariaDB.
- **Midtrans Sandbox Live Tunnel:** **Lulus (29 Desember 2026)** melalui tunnel HTTPS (`ngrok`) ke `/midtrans/notification`:
  - Jalur sukses kartu `4811 1111 1111 1114` (`KSL-4-a20d81daa2cf681c`, `Rp 175.000`, `credit_card`) → webhook `HTTP 200`, pembayaran `lunas`, konsultasi `#4` beralih ke `diajukan`, notifikasi warga terkirim.
  - Jalur ditolak kartu `4911 1111 1111 1113` (`KSL-6-27678010fbc4da52`, `Rp 250.000`, `credit_card`) → webhook `HTTP 200`, pembayaran `gagal`, konsultasi `#6` tetap `menunggu_pembayaran`.
  - Temuan live QA yang ditambal: dukungan `MIDTRANS_SIGNATURE_KEY` (Signature Secret Key terpisah pada Midtrans Sandbox Access Keys terbaru) dengan fallback `MIDTRANS_SERVER_KEY` di `config/midtrans.php` dan `app/Services/PembayaranService.php`.

---

## 5. Pembaruan Verifikasi Otomatis Penuh (29 Desember 2026)

- **Eksekusi `php artisan test`:** **200 passed (`2.126 assertions`), 0 failed** (seluruh suite termasuk `AdminDashboardStatusAkunTest`, `InfrastructureBackupSchedulerTest`, `ProBonoApplicationTest`, `VerifikasiEkonomiAdminTest`, `EdukasiHukumTest`, dan `MobileUiDanKonsistensiBaselineTest`).
- **`FR-15` & `UC-28` (Manajemen Status Akun Admin):** **Lulus (Automated)** — rute `GET /admin/pengguna` dan `PATCH /admin/pengguna/{id}/status` telah diimplementasikan lengkap dengan modal konfirmasi, pencabutan sesi aktif, larangan menonaktifkan akun admin sendiri, dan notifikasi admin bila akun nonaktif masih memiliki konsultasi berlangsung.
- **`S14` & `LAW-28` (Dashboard Admin KPI):** **Lulus (Automated)** — `GET /admin` menampilkan 4 kartu KPI tertaut (Advokat pending 3 dokumen, Pro Bono pending, Laporan baru, Pembayaran lunas hari ini).
- **`NFR-03` & `TR-05` (`LAW-29`):** **Lulus (Automated SQLite & Konfigurasi)** — `php artisan backup:database`, `php artisan backup:restore`, jadwal harian `02:00` WIB, script `scripts/backup-db.sh` & `scripts/restore-db.sh`, serta konfigurasi HTTPS/SSL (`APP_FORCE_HTTPS`, `TRUSTED_PROXIES`, `deploy/nginx-konsulaw-ssl.conf`) telah tersedia dan teruji otomatis (0 pelanggaran foreign key saat restore SQLite). Uji restore langsung pada database MySQL/MariaDB server staging tetap direkomendasikan saat deployment.
