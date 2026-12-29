# Segmen Presentasi — Widia Mesra
*(Segmen 4: Tarif, Ketersediaan & Kuota Pro Bono Advokat; Segmen 5a: Profil Warga; Segmen 9b: Moderasi Laporan Admin; Segmen 11a: QA Black-Box & Audit IDOR)*

**Tiket Jira:** `LAW-4`, `LAW-5`, `LAW-6`, `LAW-24`, `LAW-25`  
**Alokasi Waktu:** ±3,5 menit (Demo + Kode) + **1,5 menit** slot *code smell* = **±5,0 menit** *(Versi ringkas -30%: ±2,5 menit Demo + Kode)*.

---

## 1. Tujuan Segmen & Kutipan Flow Bisnis
- **Tujuan:** Mendemokan pengelolaan profil profesional advokat (tarif, ketersediaan, dan kuota pro bono), pengelolaan profil warga, moderasi laporan & ulasan oleh Admin, serta memaparkan hasil QA Black-Box & Audit Keamanan IDOR.
- **Kutipan Flow Bisnis (`docs/flowbisnis.md`):**
  > *"Terverifikasi dan tampil di direktori → Atur tarif dan Kuota Pro Bono"*  
  > *"Kuota berkurang saat advokat menerima. Tidak ada pengembalian kuota."*  
  > *"Admin: Kelola akun dan tindak lanjut laporan."*

---

## 2. Skrip Demo Langkah demi Langkah

| Langkah | Akun (Seeder) | URL / Aksi | Yang Harus Terlihat | Narasi Lisan | File Kode yang Dibuka |
|---|---|---|---|---|---|
| **1 (Segmen 4)** | `ratna.advokat@konsulaw.id` (`password123`) | Buka `/advokat/profil` | Tab tarif & toggle ketersediaan | *"Setelah advokat terverifikasi, di menu Profil Advokat mereka bisa mengatur tarif konsultasi dan toggle ketersediaan kalau sedang penuh."* | `Advokat/ProfileController.php`, `ProfilAdvokatService.php` |
| **2 (Segmen 4)** | `ratna.advokat@konsulaw.id` | Buka `/advokat/kuota`, ubah kuota | Total, Terpakai, Sisa kuota; validasi jika total < terpakai | *"Di menu Kuota Pro Bono, advokat bisa melihat total, yang sudah terpakai, dan sisa kuota. Sistem menolak kalau total kuota diubah lebih kecil dari yang sudah terpakai."* | `Advokat/KuotaController.php`, `advokat/kuota.blade.php` |
| **3 (Segmen 5a)** | `budi.santoso@gmail.com` (`password123`) | Buka `/masyarakat/profil` | Form nama, kontak, dan domisili warga | *"Di sisi warga, menu Profil Warga memungkinkan masyarakat memperbarui nama, nomor HP, dan wilayah domisili mereka."* | `Masyarakat/ProfileController.php`, `ProfileService.php` |
| **4 (Segmen 9b)** | `admin@konsulaw.id` (`password123`) | Buka `/admin/laporan` | Daftar laporan masuk, aksi tindak lanjut & moderasi ulasan | *"Ketika ada laporan masuk dari warga, admin memeriksanya di menu Moderasi Laporan, lalu bisa menindaklanjuti atau memoderasi ulasan terkait."* | `Admin/ModerasiController.php`, `ModerasiService.php` |
| **5 (Segmen 11a)** | Terminal / Editor | Tunjukkan `AuditKeamananIdorTest.php` & `hasil-pengujian-blackbox.md` | Hasil 201 test lulus & cakupan audit IDOR | *"Untuk memastikan keamanan akses, kami menjalankan AuditKeamananIdorTest dan pengujian black-box—total 201 test otomatis lulus."* | `AuditKeamananIdorTest.php` |

---

## 3. Peta Kode untuk Dijelaskan
1. **`app/Http/Controllers/Advokat/ProfileController.php`** (`updateTarifKetersediaan`) & **`app/Http/Controllers/Advokat/KuotaController.php`** (`edit`, `update`): *"Di `KuotaController@update`, ada validasi agar kuota tidak bisa negatif atau di bawah `kuota_terpakai`."*
2. **`app/Http/Controllers/Masyarakat/ProfileController.php`** (`edit`, `update`) & **`app/Services/ProfileService.php`**: *"Service bersama untuk pembaruan profil dan foto profil warga."*
3. **`app/Http/Controllers/Admin/ModerasiController.php`** (`index`, `tindakLanjut`, `moderasiUlasan`) & **`app/Services/ModerasiService.php`**: *"Menangani perubahan status laporan dan moderasi ulasan oleh Admin secara transaksional."*
4. **`tests/Feature/AuditKeamananIdorTest.php`**: *"Menguji bahwa user lain tidak bisa mengakses konsultasi, chat, dokumen verifikasi, atau pembayaran milik orang lain (403)."*

---

## 4. Aturan Bisnis di Kode
- **Kuota tidak boleh di bawah terpakai:** Validasi di `Advokat\KuotaController@update` dan `Advokat\ProfileController@updateKuota` (diuji di `AuditKeamananIdorTest`).
- **Tarif tidak boleh negatif / overflow:** Divalidasi di `Advokat\ProfileController@updateTarifKetersediaan`.
- **Moderasi laporan hanya oleh Admin:** Dibatasi middleware `role:admin` pada prefix `/admin/laporan`.

---

## 5. Bukti Pengujian
- `tests/Feature/ModerasiLaporanAdminTest.php` — membuktikan alur tindak lanjut laporan dan moderasi ulasan oleh admin.
- `tests/Feature/AuditKeamananIdorTest.php` — membuktikan proteksi IDOR lintas user, validasi tarif, dan validasi kuota pro bono.
- `docs/hasil-pengujian-blackbox.md` — dokumentasi matriks uji black-box (`LAW-25`).

---

## 6. Antisipasi Pertanyaan Dosen
1. **Q:** *Apa yang terjadi jika advokat menurunkan kuota pro bono di bawah jumlah yang sudah terpakai?*  
   **A:** Ditolak oleh validasi di `KuotaController@update` agar sisa kuota tidak pernah bernilai negatif.
2. **Q:** *Kapan kuota pro bono advokat berkurang?*  
   **A:** Hanya saat advokat menekan **Terima** pada konsultasi pro bono (dengan `lockForUpdate`), dan tidak ada pengembalian kuota.
3. **Q:** *Bagaimana Anda menguji celah IDOR di aplikasi ini?*  
   **A:** Di `AuditKeamananIdorTest.php`, kami mensimulasikan user A mengakses rute detail, chat, lampiran, dokumen verifikasi, dan pembayaran milik user B, dan memastikan sistem mengembalikan HTTP 403.
4. **Q:** *Apakah admin bisa menghapus ulasan secara sepihak tanpa jejak?*  
   **A:** Di `ModerasiService`, status moderasi ulasan dicatat (`status_moderasi`) dan laporan yang ditindaklanjuti mencatat `ditangani_oleh` (ID admin).
5. **Q:** *Apa dampak jika advokat mematikan toggle `tersedia`?*  
   **A:** Advokat tersebut tidak lagi muncul di direktori publik (`/cari-advokat`) untuk mencegah permintaan baru masuk saat ia sibuk.

---

## 7. Risiko Demo & Rencana Cadangan
- **Risiko:** Belum ada laporan pending di `/admin/laporan` saat demo. **Cadangan:** Koordinasikan dengan Raden Fatir (Segmen 9a) yang baru saja mengirim laporan di langkah sebelumnya, atau gunakan data seed laporan di `OperasionalSeeder`.

---

## 8. Perbaikan Code Smell (Diisi Anggota)
- **Jatah Waktu:** ±1,5 menit
- *(Slot kosong — diisi sendiri oleh Widia Mesra dengan hasil perbaikan code smell masing-masing).*

---

## 9. Perkiraan Waktu & Versi Ringkas (-30%)
- **Normal (±3,5 menit demo+kode):** Segmen 4 (1,2m) + Segmen 5a (0,6m) + Segmen 9b (0,9m) + Segmen 11a (0,8m).
- **Versi Ringkas -30% (±2,5 menit):** Segmen 4 fokus ke `/advokat/kuota` (0,8m), Segmen 5a tunjukkan singkat (0,4m), Segmen 9b (0,7m), Segmen 11a sebutkan cakupan IDOR (0,6m).
