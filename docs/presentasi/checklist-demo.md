# Checklist Persiapan Demo — Konsulaw (Pagi Hari Presentasi)

> **Waktu & Tempat:** Rabu, 30 Desember 2026, pukul 09.30, Ruang KU2.03.14  
> **Konfigurasi Demo (D2 & D4):** 1 Laptop, **DB Online Kelompok (`157.10.253.27`)**, Mode Pembayaran **Midtrans Sandbox Live + Tunnel HTTPS**.

---

## 1. Prasyarat Teknis & Build (Minimal 30 Menit Sebelum Tampil)
- [ ] Pastikan **PHP 8.2+**, **Composer**, **Node.js & NPM**, serta koneksi internet stabil (siapkan **hotspot HP cadangan**).
- [ ] Pastikan file `.env` sudah terkonfigurasi mengarah ke DB online kelompok dan key Midtrans Sandbox aktif *(jangan tampilkan isi `.env` saat presentasi)*.
- [ ] Jalankan di terminal folder proyek (`KONSULAW/`):
  - `composer install` *(jika ada perubahan vendor)*
  - `npm install && npm run build` *(pastikan aset Vite/Tailwind ter-build tanpa error)*
  - `php artisan storage:link` *(jika belum terhubung)*
  - `php artisan optimize:clear` *(bersihkan cache config/route/view sebelum tampil)*
- [ ] **Peringatan Database Online (`157.10.253.27`):**
  - **JANGAN** menjalankan `php artisan migrate:fresh`, `db:wipe`, atau `db:seed` pada DB online saat mendekati jam presentasi tanpa koordinasi seluruh tim, karena dapat menghapus data persiapan demo.
  - *(Jika memakai DB lokal cadangan)*: baru jalankan `php artisan migrate:fresh --seed`.
- [ ] Jalankan server lokal untuk demo:
  - `php artisan serve --host=0.0.0.0 --port=8000`
- [ ] Jalankan **Tunnel HTTPS** (ngrok / cloudflared) ke port `8000` dan pastikan URL **Payment Notification URL** di dashboard Midtrans Sandbox sudah mengarah ke `https://<URL-tunnel>/midtrans/notification`.

---

## 2. File & Data Demo yang Harus Disiapkan
- [ ] Siapkan **1 folder khusus** (misal di `Desktop/demo-konsulaw/`) berisi:
  - 3 file PDF/PNG kecil valid untuk demo upload dokumen advokat (**Ijazah, BAS, KTA** — Segmen 3).
  - 1 file PDF/PNG kecil valid untuk demo upload **SKTM / dokumen ekonomi** warga (Segmen 5).
  - 1 file gambar/PDF kecil untuk lampiran **chat** (Segmen 8) dan **peraturan** (Segmen 10).
- [ ] Pastikan di DB online tersedia minimal:
  - 1 akun advokat baru berstatus `belum_diajukan` untuk demo Segmen 3 *(atau siapkan email dummy baru untuk didaftarkan cepat saat Segmen 2/3)*.
  - Kuota pro bono `ratna.advokat@konsulaw.id` tersisa minimal `2` untuk demo Segmen 4, 6, dan 8.

---

## 3. Daftar Akun Demo (Dari `UserSeeder` & `AdvokatSeeder`)
*Kata sandi default seluruh akun seeder:* `password123`

| Peran | Nama | Email | Status / Catatan |
|---|---|---|---|
| **Admin** | Administrator Konsulaw | `admin@konsulaw.id` | `aktif` |
| **Masyarakat (Reguler)** | Budi Santoso | `budi.santoso@gmail.com` | `status_ekonomi = reguler` |
| **Masyarakat (Pro Bono)** | Siti Aminah | `siti.aminah@gmail.com` | `status_ekonomi = pro_bono` |
| **Advokat 1** | Ratna Sembiring, S.H. | `ratna.advokat@konsulaw.id` | Terverifikasi, Tarif Rp150.000, Kuota awal 5 |
| **Advokat 2** | Yohanes Bria, S.H., M.H. | `yohanes.advokat@konsulaw.id` | Terverifikasi, Tarif Rp250.000, Kuota awal 4 |
| **Advokat 3** | Siti Nurhaliza, S.H. | `siti.advokat@konsulaw.id` | Terverifikasi, Tarif Rp200.000, Kuota awal 6 |
| **Advokat 4** | Ahmad Fadillah, S.H. | `ahmad.advokat@konsulaw.id` | Terverifikasi, Tarif Rp175.000, Kuota awal 3 |
| **Advokat 5** | Dewi Lestari, S.H., LL.M. | `dewi.advokat@konsulaw.id` | Terverifikasi, Tarif Rp220.000, Kuota awal 5 |
| **Advokat 6** | Bambang Prakoso, S.H. | `bambang.advokat@konsulaw.id` | Terverifikasi, Tarif Rp280.000, Kuota awal 2 |

---

## 4. Pengaturan Browser, Layar & Tab (Agar Tidak Bolak-Balik Logout)
Gunakan **3 jendela browser terpisah** (misal: **Chrome Normal** untuk Tamu/Warga, **Chrome Incognito** untuk Advokat, dan **Edge/Firefox/Profil Chrome lain** untuk Admin):
1. **Jendela 1 — Tamu / Warga:**
   - Tab 1: `/` (Beranda)
   - Tab 2: `/cari-advokat`
   - Tab 3: `/kamus-hukum` dan `/peraturan`
2. **Jendela 2 — Advokat (`ratna.advokat@konsulaw.id`):**
   - Sudah login siap di `/advokat/dashboard` & `/advokat/kuota` (untuk Segmen 4 & 8).
3. **Jendela 3 — Admin (`admin@konsulaw.id`):**
   - Sudah login siap di `/admin/dashboard`, `/admin/verifikasi-advokat`, `/admin/verifikasi-pro-bono`, `/admin/laporan`, `/admin/transaksi`.
4. **Editor Kode (VS Code / Antigravity) & Terminal:**
   - Pastikan font editor cukup besar (**14–16 pt**) agar terbaca jelas di proyektor.
   - Siapkan terminal di folder `KONSULAW/` untuk menjalankan `php artisan test` bila diminta dosen.

---

## 5. Data Simulator Midtrans Sandbox (Segmen 7)
- **Kartu Kredit Sukses:** `4811 1111 1111 1114` | **CVV:** `123` | **OTP:** `112233` *(tanggal kedaluwarsa valid, misal `12/28`)*.
- **Kartu Kredit Ditolak (jika perlu):** `4911 1111 1111 1113`.

---

## 6. Rencana Pemulihan Jika Terjadi Masalah Saat Demo
- **Tunnel HTTPS putus / Webhook Midtrans lambat:**
  - Jangan panik atau menunggu terlalu lama. Tunjukkan halaman bayar + Snap yang sudah muncul, lalu jalankan di terminal:
    `php artisan test --filter=PembayaranMidtransTest` dan `MidtransSandboxE2ETest` sebagai bukti terverifikasi.
- **Koneksi DB online (`157.10.253.27`) lambat/terputus:**
  - Segera aktifkan hotspot HP cadangan pada laptop presenter.
- **Tampilan CSS/JS berantakan:**
  - Jalankan `npm run build` dan hard-refresh browser (`Ctrl + Shift + R`).
- **Terlihat baris data seed lama (`OperasionalSeeder` status `diproses`):**
  - Jangan klik baris contoh lama tersebut; selalu gunakan konsultasi baru yang dibuat selama alur demo.
