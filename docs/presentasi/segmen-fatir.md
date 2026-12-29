# Segmen Presentasi — Raden Fatir (Project Manager)
*(Segmen 3: Advokat sampai Terverifikasi; Segmen 9a: Pelaporan oleh Masyarakat)*

**Tiket Jira:** `LAW-7`, `LAW-8`, `LAW-9`, `LAW-26`, `LAW-27`  
**Alokasi Waktu:** ±3,5 menit (Demo + Kode) + **1,5 menit** slot *code smell* = **±5,0 menit** *(Versi ringkas -30%: ±2,5 menit Demo + Kode)*.

---

## 1. Tujuan Segmen & Kutipan Flow Bisnis
- **Tujuan:** Mendemokan alur verifikasi advokat dari mulai upload 3 dokumen legalitas secara privat, pemeriksaan & persetujuan/penolakan oleh Admin, hingga notifikasi ke advokat; serta mendemokan fitur pelaporan pelanggaran oleh masyarakat.
- **Kutipan Flow Bisnis (`docs/flowbisnis.md`):**
  > *"Advokat: Lengkapi profil dan upload Ijazah, BAS, KTA → Admin periksa di menu Verifikasi Advokat → Dokumen valid? Tidak: Ditolak dengan alasan, advokat revisi; Ya: Terverifikasi dan tampil di direktori."*  
  > *"Warga: Bermasalah: laporkan."*

---

## 2. Skrip Demo Langkah demi Langkah

| Langkah | Akun (Seeder) | URL / Aksi | Yang Harus Terlihat | Narasi Lisan | File Kode yang Dibuka |
|---|---|---|---|---|---|
| **1 (Segmen 3)** | Akun advokat baru *(daftar/siapkan)* | Buka `/advokat/profil`, upload Ijazah, BAS, KTA → **Kirim Verifikasi** | Status berubah menjadi `pending`, berkas tersimpan privat | *"Nah, advokat yang baru mendaftar belum langsung tampil di direktori. Mereka harus melengkapi profil dan mengunggah 3 dokumen wajib: Ijazah, BAS, dan KTA, lalu klik Kirim Verifikasi."* | `Advokat/ProfileController.php`, `ProfilAdvokatService.php` |
| **2 (Segmen 3)** | `admin@konsulaw.id` (`password123`) | Buka `/admin/verifikasi-advokat`, klik detail → preview dokumen → **Setujui** | Preview dokumen tampil; status advokat menjadi `terverifikasi` | *"Sekarang dari sisi Admin, di menu Verifikasi Advokat kita bisa memeriksa antrean dan preview dokumennya. Kalau ditolak, alasan wajib diisi. Kalau valid, kita klik Setujui."* | `Admin/VerifikasiAdvokatController.php`, `VerifikasiAdvokatService.php` |
| **3 (Segmen 3)** | Akun advokat tadi | Buka `/notifikasi` | Notifikasi hasil verifikasi & badge **Terverifikasi** | *"Begitu disetujui, `NotifikasiService` langsung mengirim notifikasi ke advokat dan badge Terverifikasi aktif."* | `NotifikasiController.php`, `NotifikasiService.php` |
| **4 (Segmen 9a)** | `budi.santoso@gmail.com` (`password123`) | Buka `/advokat/{id}` atau `/konsultasi/{id}/chat` → klik **Laporkan** → isi alasan → Submit | Modal pop-up laporan, toast sukses, pencegahan duplikat | *"Selanjutnya di fitur pelaporan warga: di detail advokat atau ruang chat ada tombol Laporkan. Warga cukup mengisi alasan di modal ini, dan sistem mencegah laporan aktif ganda untuk target yang sama."* | `LaporanController.php`, `LaporanService.php`, `modal-laporan.blade.php` |

---

## 3. Peta Kode untuk Dijelaskan
1. **`app/Http/Controllers/Advokat/ProfileController.php`** (`uploadDokumen`, `kirimVerifikasi`) & **`app/Services/ProfilAdvokatService.php`**: *"Dokumen disimpan ke disk `private` agar tidak bisa diakses lewat URL publik biasa."*
2. **`app/Http/Controllers/Admin/VerifikasiAdvokatController.php`** (`setujui`, `tolak`, `previewDokumen`) & **`app/Services/VerifikasiAdvokatService.php`**: *"Service ini memastikan file fisik benar-benar ada sebelum disetujui, mewajibkan alasan saat menolak, dan mencatat audit verifikasi."*
3. **`app/Services/NotifikasiService.php`**: *"Service terpusat untuk mengirim notifikasi in-app ke advokat maupun admin."*
4. **`app/Http/Controllers/LaporanController.php`** (`store`), **`app/Http/Requests/StoreLaporanRequest.php`**, & **`app/Services/LaporanService.php`**: *"Rute `POST /laporan` diproteksi middleware `role:masyarakat` dan `throttle:laporan`, lalu `LaporanService` menolak duplikat laporan aktif dan mengirim notifikasi `laporan_baru` ke admin aktif."*

---

## 4. Aturan Bisnis di Kode
- **Penyimpanan dokumen privat:** Dokumen advokat disimpan di storage `private` dan hanya bisa di-preview oleh pemilik atau admin (`VerifikasiAdvokatTest`, `AksesDokumenHukumTest`).
- **Alasan wajib saat tolak:** `VerifikasiAdvokatController@tolak` / `VerifikasiAdvokatService` mewajibkan alasan penolakan.
- **Anti-spam & anti-duplikat laporan:** `POST /laporan` memakai `throttle:laporan`, dan `LaporanService` menolak laporan aktif ganda (`PelaporanWargaTest`).

---

## 5. Bukti Pengujian
- `tests/Feature/VerifikasiAdvokatTest.php` — membuktikan upload, kirim verifikasi, preview privat, setujui/tolak admin, dan notifikasi.
- `tests/Feature/AksesDokumenHukumTest.php` — membuktikan dokumen privat tidak dapat diakses lewat URL publik.
- `tests/Feature/PelaporanWargaTest.php` — membuktikan pembuatan laporan, pencegahan duplikat, dan notifikasi admin (`12 passed` di laporan audit).

---

## 6. Antisipasi Pertanyaan Dosen
1. **Q:** *Apakah dokumen KTA/BAS/Ijazah advokat bisa diakses langsung lewat URL `/storage/...`?*  
   **A:** Tidak, file disimpan di disk `private` dan hanya dilayani lewat controller yang mengecek kepemilikan atau role `admin` (`AksesDokumenHukumTest`).
2. **Q:** *Bagaimana jika file dokumen fisik ternyata hilang di server saat admin klik Setujui?*  
   **A:** `VerifikasiAdvokatService` mengecek keberadaan berkas fisik terlebih dahulu dan menolak persetujuan jika berkas hilang.
3. **Q:** *Bagaimana jika advokat mengganti dokumen setelah sudah terverifikasi?*  
   **A:** Status verifikasi otomatis dikembalikan ke `pending` agar admin memverifikasi ulang dokumen barunya.
4. **Q:** *Bagaimana mencegah warga melakukan spam tombol Laporkan?*  
   **A:** Rute `POST /laporan` diberi rate-limiter `throttle:laporan`, dan `LaporanService` menolak jika masih ada laporan berstatus `pending` untuk target yang sama.
5. **Q:** *Siapa yang menerima notifikasi saat warga melapor?*  
   **A:** `LaporanService` mengirim notifikasi bertipe `laporan_baru` ke seluruh akun admin yang berstatus `aktif`.

---

## 7. Risiko Demo & Rencana Cadangan
- **Risiko:** Belum ada akun advokat baru berstatus `belum_diajukan` di DB online. **Cadangan:** Daftar cepat 1 akun advokat baru di `/register` sebelum demo dimulai (atau saat Segmen 3).
- **Risiko:** Tidak membawa file PDF/gambar contoh untuk upload. **Cadangan:** Siapkan 3 file PDF/PNG kecil (misal di folder `Desktop/demo-files/`) sebelum presentasi.

---

## 8. Perbaikan Code Smell (Diisi Anggota)
- **Jatah Waktu:** ±1,5 menit
- *(Slot kosong — diisi sendiri oleh Raden Fatir dengan hasil perbaikan code smell masing-masing).*

---

## 9. Perkiraan Waktu & Versi Ringkas (-30%)
- **Normal (±3,5 menit demo+kode):** Segmen 3 (2,2m) + Segmen 9a (1,3m).
- **Versi Ringkas -30% (±2,5 menit):** Segmen 3 cukup tunjukkan 1 upload + langsung ke `/admin/verifikasi-advokat` untuk Setujui (1,5m), Segmen 9a buka modal Laporkan & tunjukkan `LaporanService` (1,0m).
