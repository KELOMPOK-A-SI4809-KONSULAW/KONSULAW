# Panduan Uji Pembayaran Midtrans Sandbox

## Setup

1. Install dependency proyek: `composer install` (SDK `midtrans/midtrans-php` ada di `composer.json` dan `composer.lock`).
2. Isi key sandbox dari dashboard Midtrans pada `.env` lokal. Jangan commit file ini:

   ```dotenv
   MIDTRANS_SERVER_KEY=SB-Mid-server-...
   MIDTRANS_SIGNATURE_KEY=Mid-server-...
   MIDTRANS_CLIENT_KEY=Mid-client-...
   MIDTRANS_IS_PRODUCTION=false
   MIDTRANS_IS_SANITIZED=true
   MIDTRANS_IS_3DS=true
   ```
   *(Jika akun Midtrans memakai Access Keys granular yang memisahkan **Server Key** dan **Signature Secret Key**, isi `MIDTRANS_SIGNATURE_KEY` dengan Signature Secret Key; jika tidak dipisah, `MIDTRANS_SIGNATURE_KEY` boleh dikosongkan karena otomatis memakai `MIDTRANS_SERVER_KEY`.)*

3. Jalankan `php artisan config:clear`, lalu aplikasi lokal (contoh: `php artisan serve --host=0.0.0.0 --port=8000`).
4. Buat tunnel HTTPS ke port aplikasi menggunakan ngrok (`ngrok http 8000`) atau cloudflared (`cloudflared tunnel --url http://localhost:8000`). Gunakan URL publik yang ditampilkan tunnel.
5. Di dashboard Midtrans Sandbox, isi **Payment Notification URL** dengan `https://<URL-tunnel>/midtrans/notification`. Pastikan tunnel tetap aktif saat transaksi diuji. Endpoint webhook tidak memakai CSRF, tetapi selalu memverifikasi signature dan Status API Midtrans.

## Jalur sukses

1. Masuk sebagai warga dan buka profil advokat terverifikasi yang tersedia.
2. Ajukan layanan **Reguler**, lengkapi kategori, judul, dan kronologi.
3. Pada detail konsultasi, pastikan status **Menunggu Pembayaran**, nominal sama dengan tarif saat pengajuan, notice tanpa refund tampil sebelum tombol bayar, dan permintaan belum ada di menu advokat.
4. Klik **Bayar Sekarang**, lalu **Bayar dengan Midtrans Snap**. Pilih pembayaran kartu kredit dan isi kartu sukses `4811 1111 1111 1114`, CVV `123`, OTP `112233` (gunakan tanggal kedaluwarsa valid yang diterima simulator).
5. Setelah Snap selesai, tunggu webhook masuk melalui tunnel. Status pembayaran menjadi **Lunas**, konsultasi menjadi **Menunggu Tanggapan / diajukan**, dan permintaan baru muncul pada menu Konsultasi advokat. Callback Snap di browser sendiri bukan konfirmasi.

## Jalur ditolak

1. Ulangi langkah pengajuan konsultasi reguler di atas.
2. Di Snap, gunakan kartu ditolak `4911 1111 1111 1113` (isi detail lain yang diminta simulator).
3. Hasil yang diharapkan: percobaan pembayaran menjadi **Gagal**, konsultasi tetap **Menunggu Pembayaran**, permintaan belum tampil ke advokat, dan warga dapat mencoba pembayaran lagi selama batas konsultasi belum lewat.

## Yang dapat diuji tanpa layanan eksternal

Feature test lokal memeriksa kepemilikan konsultasi, halaman bayar, signature salah, transisi webhook lunas menggunakan Status API tiruan, serta idempotensi. Integrasi nyata sampai Midtrans memerlukan key sandbox aktif, koneksi internet, dan tunnel publik. Lingkungan kerja ini tidak mengklaim telah menguji webhook nyata, kartu sandbox, dashboard Midtrans, ataupun tunnel.
