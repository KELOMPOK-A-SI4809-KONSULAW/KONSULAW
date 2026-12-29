# Segmen Presentasi — Febriyan
*(Segmen 1a: Beranda, Direktori & Detail Advokat; Segmen 10c: Monitor Transaksi Admin; Segmen 11b: QA Performa Halaman)*

**Tiket Jira:** `LAW-13`, `LAW-14`, `LAW-15`, `LAW-30`, `LAW-31`  
**Alokasi Waktu:** ±3,5 menit (Demo + Kode) + **1,5 menit** slot *code smell* = **±5,0 menit** *(Versi ringkas -30%: ±2,5 menit Demo + Kode)*.

---

## 1. Tujuan Segmen & Kutipan Flow Bisnis
- **Tujuan:** Mendemokan pengalaman Pengunjung (*Guest*) saat mencari advokat di Beranda, menyaring di Direktori, dan melihat Detail Advokat; lalu menunjukkan Monitor Transaksi Admin (*read-only*) dan hasil optimasi performa halaman.
- **Kutipan Flow Bisnis (`docs/flowbisnis.md`):**
  > *"Pengunjung: Beranda (direktori + filter), detail advokat, Kamus Hukum, Daftar Peraturan."*  
  > *"Advokat tampil di direktori jika Terverifikasi, akun aktif, dan `tersedia`."*

---

## 2. Skrip Demo Langkah demi Langkah

| Langkah | Akun (Seeder) | URL / Aksi | Yang Harus Terlihat | Narasi Lisan | File Kode yang Dibuka |
|---|---|---|---|---|---|
| **1 (Segmen 1a)** | *Guest* | Buka `/` | Beranda responsif, pencarian cepat `q`, *chip* populer, 3 pintu masuk, banner Pro Bono | *"Di halaman Beranda ini, pengunjung bisa langsung mencari advokat lewat kolom pencarian cepat atau klik chip topik populer tanpa harus login dulu."* | `HomeController.php`, `welcome.blade.php` |
| **2 (Segmen 1a)** | *Guest* | Buka `/cari-advokat`, uji filter bidang/wilayah/pro bono | Kartu advokat (`advokat-card`), tarif, rating, badge pro bono, pagination | *"Masuk ke menu Cari Advokat, pengunjung bisa memfilter berdasarkan bidang hukum, wilayah, rating, maupun layanan pro bono. Hanya advokat terverifikasi, aktif, dan tersedia yang muncul di sini."* | `AdvokatController.php`, `AdvokatDirectoryService.php` |
| **3 (Segmen 1a)** | *Guest* | Klik detail salah satu advokat (`/advokat/{id}`) | Profil lengkap, pengalaman, tarif, sisa kuota pro bono, ulasan, tombol Ajukan | *"Ketika diklik, halaman detail menampilkan kualifikasi advokat, sisa kuota pro bono yang tersedia, serta ulasan warga sebelumnya."* | `advokat/show.blade.php` |
| **4 (Segmen 10c)** | `admin@konsulaw.id` | Buka `/admin/transaksi` | Tabel riwayat transaksi Midtrans (*read-only*) | *"Di sisi Admin, saya juga menangani halaman Monitor Transaksi yang bersifat read-only agar admin bisa memantau status pembayaran tanpa bisa memanipulasi data."* | `Admin/TransaksiController.php`, `admin/transaksi/index.blade.php` |
| **5 (Segmen 11b)** | Editor / Doc | Buka `PerformaDanQaHalamanTest.php` / `docs/hasil-qa-ui-performa.md` | Bukti optimasi query & hasil uji performa | *"Untuk performa muat halaman, query ulasan kami optimalkan memakai `withCount` dan `withAvg` serta lazy loading gambar, sehingga waktu muat di bawah batas 3 detik NFR-02."* | `PerformaDanQaHalamanTest.php` |

---

## 3. Peta Kode untuk Dijelaskan
1. **`app/Http/Controllers/HomeController.php`** (`index`) & **`app/Http/Controllers/AdvokatController.php`** (`index`, `show`): *"Kedua controller ini mendelegasikan query direktori ke `AdvokatDirectoryService` agar logika filter tidak duplikat."*
2. **`app/Services/AdvokatDirectoryService.php`**: *"Di service inilah filter ketat diterapkan: hanya profil dengan `status_verifikasi = 'terverifikasi'`, `ketersediaan = true`, dan user berstatus `aktif` yang tampil, plus `withCount`/`withAvg` untuk mencegah N+1 query."*
3. **`resources/views/components/advokat-card.blade.php`**: *"Komponen kartu advokat yang dipakai ulang di Beranda dan Direktori, lengkap dengan `loading="lazy"` pada gambar."*
4. **`app/Http/Controllers/Admin/TransaksiController.php`** (`index`): *"Controller read-only untuk menampilkan riwayat transaksi pembayaran ke Admin."*
5. **`tests/Feature/PerformaDanQaHalamanTest.php`**: *"Test otomatis untuk memverifikasi performa muat halaman dan konsistensi komponen."*

---

## 4. Aturan Bisnis di Kode
- **Filter visibilitas direktori:** `AdvokatDirectoryService` hanya menampilkan advokat yang terverifikasi, `ketersediaan = true`, dan akun `aktif`. Profil pending atau nonaktif mengembalikan 404 di `/advokat/{id}` (`AuditKeamananIdorTest`).
- **Monitor transaksi bersifat read-only:** `Admin\TransaksiController` hanya punya method `index` (tanpa create/update/delete).

---

## 5. Bukti Pengujian
- `tests/Feature/LayoutUtamaBerandaTest.php` & `tests/Feature/DirektoriAdvokatTest.php` — membuktikan Beranda, pencarian, dan filter direktori bekerja sesuai aturan visibilitas.
- `tests/Feature/BerandaDanTransaksiAdminTest.php` — membuktikan halaman Beranda & Monitor Transaksi Admin.
- `tests/Feature/PerformaDanQaHalamanTest.php` — membuktikan performa muat halaman (< 3 detik menurut `docs/progres-audit.md` / `docs/hasil-qa-ui-performa.md`).

---

## 6. Antisipasi Pertanyaan Dosen
1. **Q:** *Bagaimana cara memastikan advokat yang belum terverifikasi atau dinonaktifkan tidak muncul di pencarian?*  
   **A:** Di `AdvokatDirectoryService`, query selalu memfilter `status_verifikasi = 'terverifikasi'`, `ketersediaan = true`, dan relasi user `status_akun = 'aktif'`.
2. **Q:** *Bagaimana Anda mencegah N+1 query saat menampilkan rating di daftar advokat?*  
   **A:** Menggunakan `withCount` dan `withAvg` untuk agregasi ulasan langsung di query builder `AdvokatDirectoryService`.
3. **Q:** *Apakah filter pro bono di direktori mengecek kuota?*  
   **A:** Ya, filter pro bono memeriksa sisa kuota (`kuota_probono - kuota_terpakai > 0`), bukan hanya angka total kuota.
4. **Q:** *Mengapa halaman transaksi admin dibuat read-only?*  
   **A:** Agar integritas data pembayaran tetap bersumber tunggal dari webhook Midtrans (`PembayaranService`), tidak diubah manual oleh admin.
5. **Q:** *Bagaimana Anda mengukur performa NFR-02?*  
   **A:** Melalui `PerformaDanQaHalamanTest` dan laporan QA di `docs/hasil-qa-ui-performa.md` (menurut dokumen tersebut, Beranda 437,5 ms dan Pencarian 457,1 ms).

---

## 7. Risiko Demo & Rencana Cadangan
- **Risiko:** Hasil filter kombinasi tertentu kosong karena data sedikit. **Cadangan:** Gunakan filter bidang `Hukum Perdata` atau `Hukum Pertanahan & Agraria Desa` yang pasti ada di `AdvokatSeeder`.

---

## 8. Perbaikan Code Smell (Diisi Anggota)
- **Jatah Waktu:** ±1,5 menit
- **Code Smell yang Diperbaiki (`LAW-13`, `LAW-14`, `LAW-15` — commit `e22235f`, `d59611d`, `4e9584a`):**
  1. ***Fat Controller / Long Method* & *Duplicated Code*:** Sebelumnya logika query filter, pencarian, pengurutan tarif, dan agregasi ulasan menumpuk di `AdvokatController` serta terduplikasi di `HomeController`.
  2. **Solusi Refactoring:** Seluruh logika bisnis diekstrak ke `app/Services/AdvokatDirectoryService.php` dan dipecah menjadi method-method kecil yang terfokus (`queryDasarPublik`, `terapkanFilterUmum`, `terapkanFilterKataKunci`, `terapkanFilterWilayah`, `terapkanPengurutan`, `dataDetail`).
  3. **Dampak:** `HomeController.php` menyusut menjadi 22 baris (1 method `index`) dan `AdvokatController.php` menjadi 30 baris (`index` & `show`) tanpa duplikasi query.
- **Optimasi Performa & Pencegahan N+1 Query (`LAW-31` — commit `754cb62`):**
  - Mengganti *eager-load* seluruh koleksi `ulasan` pada `dataBeranda()`, `dataDirektori()`, dan `ambilAdvokatSerupa()` dengan agregasi SQL `withCount('ulasanDisetujui')` dan `withAvg('ulasanDisetujui', 'rating')`, serta membaca atribut agregat langsung di `resources/views/components/advokat-card.blade.php` + `loading="lazy" decoding="async"`.
- **Narasi Lisan Singkat (±1,5 menit):**
  > *"Untuk perbaikan code smell, awalnya query filter dan pencarian advokat menumpuk di `AdvokatController` dan terduplikasi di `HomeController` sehingga memicu Fat Controller, Long Method, dan Duplicated Code. Saya mengekstrak seluruh logika tersebut ke `AdvokatDirectoryService` dan memecahnya menjadi method-method kecil per tanggung jawab, sehingga `HomeController` kini hanya 22 baris dan `AdvokatController` 30 baris. Di LAW-31, saya juga menghilangkan potensi N+1 query pada rating dengan `withCount` dan `withAvg` di level SQL serta menambahkan `loading=\"lazy\"` pada gambar profil."*

---

## 9. Perkiraan Waktu & Versi Ringkas (-30%)
- **Normal (±3,5 menit demo+kode):** Segmen 1a (2,0m) + Segmen 10c (0,8m) + Segmen 11b (0,7m).
- **Versi Ringkas -30% (±2,5 menit):** Gabung demo filter & detail advokat (1,4m), buka `/admin/transaksi` sekilas (0,6m), sebutkan hasil QA performa (0,5m).
