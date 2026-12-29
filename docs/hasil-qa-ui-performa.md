# Laporan QA Visual UI & Pengujian Performa Muat Halaman (LAW-31)

**Tanggal Pengujian:** 20 Desember 2026  
**Acuan:** `docs/baselineui.md`, `docs/fitur.md`, `docs/Proposal Kelompok A_Sdg 16.pdf` (Mockup 4.5.1, NFR-02, NFR-04, NFR-06)  
**Lingkungan Uji:** Laravel 12, PHP 8.2, Vite Production Build (`npm run build`), MySQL (`SI4809_PPL_A`), dan PHPUnit (`RefreshDatabase` SQLite `:memory:`).

---

## 1. Hasil QA Responsivitas UI (360px, 768px, 1280px)

Pemeriksaan antarmuka dilakukan terhadap standar *Soft Editorial* (`baselineui.md`), konsistensi tata letak, target sentuh minimal `44px`, dan pencegahan *horizontal overflow*:

| Halaman / Komponen | 360px (Mobile) | 768px (Tablet) | 1280px (Desktop) | Catatan Pemeriksaan |
|---|---|---|---|---|
| **Beranda Publik (`/`)** | Lolos | Lolos | Lolos | Pencarian kata kunci (`q`), *chip* populer, 3 kartu pintu masuk utama (`grid-cols-1 md:grid-cols-3`), grid advokat (`grid-cols-1 md:grid-cols-2 lg:grid-cols-3`), banner Pro Bono, dan batasan layanan tampil proporsional. |
| **Direktori & Pencarian (`/cari-advokat`)** | Lolos | Lolos | Lolos | Panel filter *"Saring Advokat"* tersusun vertikal rapi di mobile dan menjadi sidebar di desktop; pagination dan kartu advokat tidak meluber. |
| **Detail Profil Advokat (`/advokat/{id}`)** | Lolos | Lolos | Lolos | Header profil, panel tarif/tombol *Ajukan Konsultasi*, ulasan klien, dan grid *Advokat Terverifikasi Lainnya* tampil simetris. |
| **Komponen Kartu Advokat (`advokat-card`)** | Lolos | Lolos | Lolos | Footer kartu diseragamkan menjadi tata letak vertikal (`Tarif` di atas, `Lihat Profil` + `Ajukan Konsultasi` sejajar di bawah dengan `min-h-[44px]`) agar semua kartu simetris. |
| **Navbar & Navigasi Bawah Mobile** | Lolos | Lolos | Lolos | Menu desktop baru aktif pada `lg+` (`>= 1024px`) sehingga tidak meluber pada tablet `768px`; navigasi bawah mobile (`md:hidden`) aktif di `360px`. |
| **Monitor Transaksi Admin (`/admin/transaksi`)** | Lolos | Lolos | Lolos | 4 kartu KPI responsif, tabel transaksi otomatis beralih menjadi daftar kartu pada layar `< 768px`, murni *read-only* tanpa aksi ubah/hapus. |

---

## 2. Pengujian Waktu Muat Halaman (*Load Time* < 3 Detik — NFR-02, NFR-06)

### A. Pengukuran Langsung terhadap Database MySQL Aktif
Pengukuran dilakukan melalui HTTP Kernel Laravel setelah *warm-up* terhadap basis data MySQL proyek (`SI4809_PPL_A`):

| Rute | Status HTTP | Waktu Muat Server (ms) | DevTools Browser `Load` (`360px`) | Jumlah Query SQL | Target NFR-02 (< 3000 ms) |
|---|---:|---:|---:|---:|---|
| `/` (Beranda) | 200 | **437,5 ms** (0,44 dtk) | **2,07 s** (`DOMContentLoaded: 1,99 s`, 8 req, 249 kB) | 12 query | **Lolos** |
| `/cari-advokat` (Direktori) | 200 | **457,1 ms** (0,46 dtk) | **2,03 s** (`DOMContentLoaded: 2,03 s`, 8 req, 227 kB) | 15 query | **Lolos** |
| `/cari-advokat?q=Hukum` (Pencarian) | 200 | **449,6 ms** (0,45 dtk) | — | 15 query | **Lolos** |
| `/kamus-hukum` (Kamus & Peraturan) | 200 | **427,7 ms** (0,43 dtk) | — | 14 query | **Lolos** |

### B. Pengujian Otomatis Performa & Bebas N+1 Query (`PHPUnit`)
Diuji melalui `tests/Feature/PerformaDanQaHalamanTest.php` dengan 15 advokat terverifikasi beserta relasi bidang hukum, wilayah praktik, konsultasi selesai, dan ulasan disetujui:
- `test_beranda_memuat_dibawah_3_detik_dan_bebas_n_plus_1_query`: **Lulus** (< 3000 ms, `<= 12` query).
- `test_pencarian_direktori_memuat_dibawah_3_detik_dan_bebas_n_plus_1_query`: **Lulus** (< 3000 ms, `<= 15` query).
- Total rangkaian pengujian terkait (`PerformaDanQaHalamanTest`, `BerandaDanTransaksiAdminTest`, `LayoutUtamaBerandaTest`, `DirektoriAdvokatTest`): **20 passed (149 assertions), 0 failed**.

### C. Ukuran Aset Produksi (`npm run build`)
- CSS (`public/build/assets/app-*.css`): **87,50 kB** (gzip **14,10 kB**)
- JS (`public/build/assets/app-*.js`): **59,10 kB** (gzip **22,24 kB**)

---

## 3. Optimasi yang Dilakukan pada LAW-31

1. **Optimasi Query Database (`app/Services/AdvokatDirectoryService.php`):**
   - `dataBeranda()`, `dataDirektori()`, dan `ambilAdvokatSerupa()` tidak lagi menarik seluruh baris koleksi `ulasan` / `ulasanDisetujui` ke memori PHP, melainkan menggunakan agregasi SQL `withCount('ulasanDisetujui')` dan `withAvg('ulasanDisetujui', 'rating')`.
   - Menghapus kolom `name` yang tidak ada pada tabel `users` di `terapkanFilterKataKunci()` agar pencarian kata kunci aman di MySQL.
2. **Pencegahan N+1 Query & Perapihan Kartu (`resources/views/components/advokat-card.blade.php`):**
   - Memprioritaskan pembacaan agregat `ulasan_disetujui_count` dan `ulasan_disetujui_avg_rating` tanpa memicu *lazy-load* ke relasi `ulasan`.
   - Menyeragamkan footer kartu advokat (`flex-col gap-3` dan `min-h-[44px]`) agar sejajar di semua ukuran layar.
3. **Optimasi Pemuatan Gambar (`advokat-card.blade.php` & `advokat/show.blade.php`):**
   - Menambahkan atribut `loading="lazy"` dan `decoding="async"` pada gambar foto profil advokat agar tidak menghambat *first paint*.

---

## 4. Pembaruan Perluasan Audit UI Mobile & Komponen Baseline (29 Desember 2026)

- **Cakupan 3 Layout Peran (`layouts.warga`, `layouts.advokat`, `layouts.admin`):** Seluruh halaman publik, warga, advokat, dan admin (termasuk halaman baru `/admin`, `/admin/pengguna`, `/admin/kamus`, `/admin/peraturan`, dan `/peraturan`) telah diseragamkan tanpa tersisa `layouts.app` dan tanpa `backdrop-blur-*`.
- **Komponen Baseline UI:**
  - **Bottom Nav Mobile Warga (`components/bottom-nav.blade.php`):** diselaraskan menjadi tepat **4 item** (*Beranda, Konsultasi, Kamus, Akun*) sesuai `baselineui.md §4 & §7`.
  - **Skeleton Loading (`components/skeleton.blade.php`):** ditambahkan untuk kartu advokat (Beranda & Direktori) serta ruang chat (`konsultasi/chat.blade.php`) sesuai `baselineui.md §7`.
  - **Tabel Admin Mobile:** daftar pengguna (`/admin/pengguna` & tab `admin/profil`), verifikasi, edukasi, laporan, dan transaksi beralih menjadi tampilan kartu (`md:hidden`) di layar kecil.
- **Hasil Build & Verifikasi Otomatis:**
  - `npm run build`: **Sukses** — CSS `98,48 kB` (gzip `15,67 kB`), JS `59,10 kB` (gzip `22,24 kB`).
  - `php artisan test`: **200 passed (`2.126 assertions`), 0 failed** (termasuk `MobileUiDanKonsistensiBaselineTest` dan `LayoutUtamaBerandaTest`).
  - *Catatan:* Verifikasi otomatis menguji struktur layout peran, komponen, dan respons halaman; pemeriksaan visual langsung pada perangkat fisik (2 HP, 1 tablet, 1 desktop, 2 browser) tetap direkomendasikan sebelum rilis akhir.
