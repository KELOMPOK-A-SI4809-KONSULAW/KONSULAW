# Segmen Presentasi — Dylan
*(Segmen 1b: Kamus Hukum & Peraturan Publik; Segmen 8: Keputusan Advokat, Chat, Selesai & Rating; Segmen 10b: CRUD Kamus & Peraturan Admin)*

**Tiket Jira:** `LAW-16`, `LAW-17`, `LAW-18`, `LAW-32`, `LAW-33` *(+ usulan PIC F9)*  
**Alokasi Waktu:** ±4,0 menit (Demo + Kode) + **1,5 menit** slot *code smell* = **±5,5 menit** *(Versi ringkas -30%: ±2,8 menit Demo + Kode)*.

---

## 1. Tujuan Segmen & Kutipan Flow Bisnis
- **Tujuan:** Mendemokan Kamus Hukum & Peraturan publik (serta CRUD-nya di sisi Admin), lalu mendemokan alur inti dari sisi Advokat: menerima/menolak konsultasi, chat dua pihak dengan lampiran privat, menyelesaikan konsultasi, hingga warga memberi rating & ulasan.
- **Kutipan Flow Bisnis (`docs/flowbisnis.md`):**
  > *"Keputusan advokat: Tolak → Status Ditolak, tanpa refund; Terima → Status Berlangsung, chat aktif, kuota berkurang jika pro bono → Advokat menyelesaikan konsultasi → Warga beri rating dan ulasan → Rata-rata rating diperbarui."*

---

## 2. Skrip Demo Langkah demi Langkah

| Langkah | Akun (Seeder) | URL / Aksi | Yang Harus Terlihat | Narasi Lisan | File Kode yang Dibuka |
|---|---|---|---|---|---|
| **1 (Segmen 1b)** | *Guest* | Buka `/kamus-hukum` dan `/peraturan` | Daftar istilah bahasa awam, filter bidang, preview/unduh PDF | *"Selain cari advokat, pengunjung bisa belajar lewat Kamus Hukum dan Direktori Peraturan yang dilengkapi preview PDF."* | `KamusHukumController.php`, `EdukasiHukumService.php` |
| **2 (Segmen 8)** | `ratna.advokat@konsulaw.id` (`password123`) | Buka `/advokat/dashboard` → `/advokat/konsultasi` → klik **Terima** | Statistik masuk & aktif; status konsultasi berubah `berlangsung` | *"Sekarang kita masuk ke akun Advokat. Di Beranda ada ringkasan permintaan masuk. Di menu Konsultasi, permintaan yang sudah dibayar atau lolos pro bono baru muncul di sini. Advokat bisa Terima atau Tolak."* | `Advokat/DashboardController.php` (`terima`, `tolak`) |
| **3 (Segmen 8)** | `ratna.advokat@konsulaw.id` & `budi.santoso@gmail.com` | Buka `/konsultasi/{id}/chat` → kirim pesan + lampiran dari kedua sisi | Pesan & lampiran tampil dua arah; lampiran lewat rute privat | *"Begitu diterima, ruang chat terbuka khusus untuk dua pihak ini saja. Lampirannya juga lewat rute privat yang dicek otorisasinya."* | `KonsultasiController.php` (`chat`, `kirimPesan`, `unduhLampiranPesan`), `ChatKonsultasiService.php` |
| **4 (Segmen 8)** | `ratna.advokat@konsulaw.id` → `budi.santoso@gmail.com` | Advokat klik **Selesaikan** → Warga buka detail konsultasi & beri **Rating + Ulasan** | Status `selesai`; form ulasan 1x; rata-rata rating advokat terbarui | *"Setelah selesai, hanya advokat yang bisa menandai Selesai. Lalu warga memberi rating 1 sampai 5 satu kali saja, dan rata-rata rating advokat otomatis diperbarui."* | `KonsultasiController.php` (`selesaikan`, `simpanUlasan`) |
| **5 (Segmen 10b)** | `admin@konsulaw.id` (`password123`) | Buka `/admin/kamus` & `/admin/peraturan` | CRUD istilah (unik, maks 100 char) & upload/hapus PDF | *"Terakhir di sisi Admin, pengelolaan Kamus Hukum dan Peraturan memiliki validasi keunikan istilah serta upload PDF."* | `Admin/EdukasiHukumController.php` |

---

## 3. Peta Kode untuk Dijelaskan
1. **`app/Http/Controllers/Advokat/DashboardController.php`** (`index`, `konsultasi`, `terima`, `tolak`): *"Di `terima()`, khusus pro bono kita pakai `DB::transaction` dengan `lockForUpdate()` pada `ProfilAdvokat` agar pengurangan kuota aman dari race condition."*
2. **`app/Http/Controllers/KonsultasiController.php`** (`chat`, `kirimPesan`, `selesaikan`, `simpanUlasan`) & **`app/Services/ChatKonsultasiService.php`**: *"Memastikan akses chat hanya untuk warga dan advokat pemilik konsultasi, tombol selesai khusus advokat, dan ulasan hanya bisa dikirim sekali setelah status `selesai`."*
3. **`app/Http/Controllers/KamusHukumController.php`** & **`app/Http/Controllers/Admin/EdukasiHukumController.php`** (`EdukasiHukumService.php`): *"Menangani tampilan publik dan CRUD admin untuk kamus & peraturan."*

---

## 4. Aturan Bisnis di Kode
- **Kuota pro bono berkurang atomik saat diterima:** `Advokat\DashboardController@terima` mengunci baris `ProfilAdvokat` dengan `lockForUpdate`.
- **Chat hanya dua pihak setelah `berlangsung`:** Dijaga oleh `KonsultasiPolicy` dan status check di `KonsultasiController@chat` & `ChatKonsultasiService`.
- **Selesai khusus advokat, ulasan 1x oleh warga:** `KonsultasiController@selesaikan` & `@simpanUlasan` (`LogikaChatRatingGuardTest`).

---

## 5. Bukti Pengujian
- `tests/Feature/KonsultasiAlurLengkapTest.php` — membuktikan alur terima/tolak advokat, pengurangan kuota pro bono, selesai, dan rating.
- `tests/Feature/ChatKonsultasiTest.php` & `tests/Feature/LogikaChatRatingGuardTest.php` — membuktikan guard chat, lampiran privat, dan aturan rating 1 kali.
- `tests/Feature/EdukasiHukumTest.php` — membuktikan halaman publik & CRUD admin kamus/peraturan.

---

## 6. Antisipasi Pertanyaan Dosen
1. **Q:** *Bagaimana jika dua permintaan pro bono diterima bersamaan dan sisa kuota tinggal 1?*  
   **A:** Di `Advokat\DashboardController@terima`, baris `ProfilAdvokat` dikunci dengan `lockForUpdate()` di dalam `DB::transaction`, jadi hanya satu yang lolos.
2. **Q:** *Apakah warga atau admin bisa ikut mengklik "Selesaikan Konsultasi"?*  
   **A:** Tidak, `KonsultasiController@selesaikan` membatasi aksi tersebut khusus untuk advokat yang menangani konsultasi itu.
3. **Q:** *Apakah warga bisa memberi ulasan berkali-kali untuk menaikkan rating?*  
   **A:** Tidak, `KonsultasiController@simpanUlasan` dan constraint unik di tabel `ulasan` membatasi 1 ulasan per konsultasi.
4. **Q:** *Bagaimana keamanan lampiran file di dalam chat?*  
   **A:** File disimpan di storage privat dan diunduh melalui `KonsultasiController@unduhLampiranPesan` yang mengecek kepemilikan konsultasi (`AksesDokumenHukumTest`).
5. **Q:** *Apakah admin bisa ikut mengintip isi chat konsultasi?*  
   **A:** Tidak, `KonsultasiPolicy` membatasi akses ruang chat dan lampiran chat hanya untuk dua pihak terkait (warga & advokat).

---

## 7. Risiko Demo & Rencana Cadangan
- **Risiko:** Belum ada konsultasi `diajukan` untuk diterima. **Cadangan:** Gunakan konsultasi yang baru diajukan Faris di Segmen 6/7, atau siapkan 1 konsultasi `diajukan` di DB sebelum tampil.

---

## 8. Perbaikan Code Smell (Diisi Anggota)
- **Jatah Waktu:** ±1,5 menit
- *(Slot kosong — diisi sendiri oleh Dylan dengan hasil perbaikan code smell masing-masing).*

---

## 9. Perkiraan Waktu & Versi Ringkas (-30%)
- **Normal (±4,0 menit demo+kode):** Segmen 1b (0,7m) + Segmen 8 (2,6m) + Segmen 10b (0,7m).
- **Versi Ringkas -30% (±2,8 menit):** Segmen 1b (0,4m), Segmen 8 fokus Terima → 1 pesan chat → Selesai → Rating (1,9m), Segmen 10b tunjukkan halaman `/admin/kamus` sekilas (0,5m).
