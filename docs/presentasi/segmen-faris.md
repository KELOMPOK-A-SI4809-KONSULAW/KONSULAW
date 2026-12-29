# Segmen Presentasi — Faris
*(Segmen 5b: Pengajuan & Verifikasi Pro Bono; Segmen 6: Pengajuan Konsultasi; Segmen 7: Pembayaran Reguler Midtrans Sandbox Live)*

**Tiket Jira:** `LAW-10`, `LAW-11`, `LAW-12`, `LAW-34`, `LAW-35` *(+ usulan PIC F7)*  
**Alokasi Waktu:** ±4,0 menit (Demo + Kode) + **1,5 menit** slot *code smell* = **±5,5 menit** *(Versi ringkas -30%: ±2,8 menit Demo + Kode)*.

---

## 1. Tujuan Segmen & Kutipan Flow Bisnis
- **Tujuan:** Mendemokan pengajuan status ekonomi Pro Bono oleh warga hingga verifikasi Admin + notifikasi, pengajuan konsultasi (Reguler & Pro Bono), serta pembayaran Reguler melalui Midtrans Snap Sandbox Live + webhook.
- **Kutipan Flow Bisnis (`docs/flowbisnis.md`):**
  > *"Ajukan dokumen status ekonomi → Admin tetapkan di menu Verifikasi Warga Pro Bono"*  
  > *"Reguler: Status Menunggu Pembayaran, tampil peringatan tidak ada refund → Bayar lewat Midtrans → Status Diajukan, tampil di menu Konsultasi advokat."*  
  > *"Pro Bono: Status Pro Bono dan kuota ada? Ya → Status Diajukan."*

---

## 2. Skrip Demo Langkah demi Langkah

| Langkah | Akun (Seeder) | URL / Aksi | Yang Harus Terlihat | Narasi Lisan | File Kode yang Dibuka |
|---|---|---|---|---|---|
| **1 (Segmen 5b)** | `budi.santoso@gmail.com` (`password123`) | Buka `/pro-bono` → upload dokumen ekonomi → Submit | Status pengajuan `pending` | *"Untuk warga kurang mampu yang butuh bantuan hukum gratis, mereka bisa mengajukan status Pro Bono di sini dengan mengunggah dokumen ekonomi."* | `ProBonoApplicationController.php`, `DokumenEkonomiInspector.php` |
| **2 (Segmen 5b)** | `admin@konsulaw.id` (`password123`) | Buka `/admin/verifikasi-pro-bono` → preview → tetapkan **Pro Bono** / **Reguler** | Perubahan status + catatan + notifikasi ke warga | *"Admin memeriksa dokumen di menu Verifikasi Warga Pro Bono, lalu menetapkan statusnya disertai catatan, yang otomatis mengirim notifikasi ke warga."* | `Admin/VerifikasiProBonoController.php`, `VerifikasiEkonomiService.php` |
| **3 (Segmen 6)** | `budi.santoso@gmail.com` & `siti.aminah@gmail.com` | Buka `/konsultasi/ajukan` → buat 1 **Reguler** (Budi) & 1 **Pro Bono** (Siti) | Reguler → `menunggu_pembayaran`; Pro Bono → langsung `diajukan` | *"Sekarang kita ajukan konsultasi. Untuk jalur Reguler, status awalnya Menunggu Pembayaran dan belum tampil di sisi advokat. Sedangkan untuk Siti yang berstatus Pro Bono, selama kuota advokat masih ada, statusnya langsung Diajukan."* | `KonsultasiController.php` (`store`), `KonsultasiPolicy.php` |
| **4 (Segmen 7)** | `budi.santoso@gmail.com` | Buka `/pembayaran/konsultasi/{id}` → lihat notice → klik **Bayar dengan Midtrans Snap** → bayar di simulator | Notice tanpa refund; Snap terbuka; setelah bayar, webhook mengubah status jadi `diajukan` | *"Di halaman pembayaran ini wajib tampil peringatan bahwa tidak ada refund. Sekarang kita bayar lewat Midtrans Snap Sandbox. Begitu pembayaran sukses, webhook Midtrans masuk lewat tunnel dan mengubah status konsultasi jadi Diajukan."* | `PembayaranController.php`, `PembayaranService.php` |

---

## 3. Peta Kode untuk Dijelaskan
1. **`app/Services/DokumenEkonomiInspector.php`** & **`app/Services/ProBonoSubmissionService.php`**: *"Memeriksa keaslian isi berkas (menolak berkas kosong atau ekstensi palsu) sebelum disimpan ke storage private."*
2. **`app/Services/VerifikasiEkonomiService.php`**: *"Menjaga histori record verifikasi ekonomi lama sekaligus menyinkronkan `users.status_ekonomi`."*
3. **`app/Http/Controllers/KonsultasiController.php`** (`store`, baris 116–280): *"Menyimpan snapshot tarif saat pengajuan, memvalidasi prasyarat Pro Bono (status ekonomi, bidang hukum, dan sisa kuota), serta menentukan status awal."*
4. **`app/Http/Controllers/PembayaranController.php`** (`inisialisasi`, `webhook`) & **`app/Services/PembayaranService.php`**: *"Endpoint `POST /midtrans/notification` mengecek signature key dan Status API Midtrans secara idempoten dalam transaksi DB, jadi konfirmasi lunas murni dari server-to-server webhook, bukan callback browser."*

---

## 4. Aturan Bisnis di Kode
- **Permintaan reguler baru tampil ke advokat setelah lunas dari webhook:** Status awal `menunggu_pembayaran`, berubah ke `diajukan` hanya lewat `PembayaranService` saat webhook tervalidasi.
- **Notice tanpa refund wajib tampil sebelum bayar:** Komponen `resources/views/components/notice-pembayaran.blade.php` di `konsultasi/bayar.blade.php` & `konsultasi/show.blade.php`.
- **Satu konsultasi maksimal satu pembayaran lunas:** Dijaga oleh constraint DB dan logika idempotensi di `PembayaranService`.

---

## 5. Bukti Pengujian
- `tests/Feature/ProBonoApplicationTest.php`, `VerifikasiEkonomiAdminTest.php`, `VerifikasiEkonomiServiceTest.php` — membuktikan validasi file, histori ekonomi, dan notifikasi.
- `tests/Feature/KonsultasiPrasyaratTest.php` — membuktikan snapshot tarif reguler dan validasi kuota/bidang pro bono.
- `tests/Feature/PembayaranMidtransTest.php` & `tests/Feature/MidtransSandboxE2ETest.php` — membuktikan signature webhook, status API, dan idempotensi pembayaran.

---

## 6. Antisipasi Pertanyaan Dosen
1. **Q:** *Mengapa konfirmasi lunas tidak langsung dari callback JavaScript Midtrans Snap di browser?*  
   **A:** Karena callback browser bisa dimanipulasi di sisi klien. Konfirmasi lunas hanya sah lewat webhook server-to-server (`POST /midtrans/notification`) yang diverifikasi signature key dan Status API-nya.
2. **Q:** *Bagaimana jika webhook Midtrans terkirim dua kali (retry) untuk transaksi yang sama?*  
   **A:** `PembayaranService` bersifat idempoten dan memakai transaksi DB, sehingga webhook ganda tidak menggandakan pembayaran lunas atau mengacaukan status konsultasi.
3. **Q:** *Bagaimana jika tarif advokat berubah setelah warga mengajukan konsultasi reguler?*  
   **A:** Nominal pembayaran tetap menggunakan *snapshot* tarif yang disimpan di tabel `konsultasi` saat pengajuan (`KonsultasiController@store`).
4. **Q:** *Apa yang terjadi jika warga mengunggah file `.txt` yang di-rename menjadi `.pdf` untuk pro bono?*  
   **A:** `DokumenEkonomiInspector` memeriksa magic bytes/header berkas, sehingga berkas palsu atau kosong langsung ditolak sebelum disimpan.
5. **Q:** *Apakah warga bisa membatalkan konsultasi yang sudah dibayar?*  
   **A:** Tidak, tombol batal hanya tersedia saat status masih `menunggu_pembayaran`.

---

## 7. Risiko Demo & Rencana Cadangan
- **Risiko:** Tunnel HTTPS (ngrok/cloudflared) putus atau internet lambat saat webhook Midtrans. **Cadangan:** Segera jalankan/tunjukkan `php artisan test --filter=PembayaranMidtransTest` dan `MidtransSandboxE2ETest` sebagai bukti terverifikasi.
- **Risiko:** Kartu sandbox ditolak. **Cadangan:** Gunakan nomor kartu sukses dari `docs/panduan_pembayaran.md` (`4811 1111 1111 1114`, CVV `123`, OTP `112233`).

---

## 8. Perbaikan Code Smell (Diisi Anggota)
- **Jatah Waktu:** ±1,5 menit
- *(Slot kosong — diisi sendiri oleh Faris dengan hasil perbaikan code smell masing-masing).*

---

## 9. Perkiraan Waktu & Versi Ringkas (-30%)
- **Normal (±4,0 menit demo+kode):** Segmen 5b (1,2m) + Segmen 6 (1,2m) + Segmen 7 (1,6m).
- **Versi Ringkas -30% (±2,8 menit):** Segmen 5b cukup pakai akun `siti.aminah@gmail.com` yang sudah `pro_bono` dan tunjukkan halaman `/admin/verifikasi-pro-bono` sekilas (0,6m), Segmen 6 ajukan Reguler (0,8m), Segmen 7 demo Snap + webhook (1,4m).
