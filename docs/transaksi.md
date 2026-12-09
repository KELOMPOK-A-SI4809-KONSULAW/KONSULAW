# Pembayaran Konsultasi Reguler (Midtrans Snap Sandbox)

Dokumen teknis kanonis pembayaran. Skema mengikuti `erd.md`; status dan aturan bisnis mengikuti `flowbisnis.md`.

## Alur

1. Pengajuan reguler menyimpan snapshot `konsultasi.tarif`, status `menunggu_pembayaran`, dan batas bayar 24 jam. Advokat belum melihat permintaan ini.
2. Warga membuka halaman pembayaran. Peringatan tanpa refund tampil sebelum pembayaran.
3. Server membuat atau memakai ulang percobaan pending. `gross_amount` selalu berasal dari snapshot `konsultasi.tarif` di server.
4. Warga menyelesaikan Midtrans Snap. Callback browser hanya memperbarui tampilan status; tidak mengonfirmasi pembayaran.
5. `/midtrans/notification` memvalidasi `signature_key`, mencocokkan order dan nominal, lalu meminta status final ke Midtrans Status API.
6. `settlement`, atau `capture` dengan `fraud_status=accept`, menandai pembayaran `lunas`; dalam transaksi yang sama konsultasi beralih ke `diajukan`. Advokat baru melihat permintaan setelah transisi ini.
7. `capture` dengan fraud `challenge` tetap `pending`. `deny`/`failure` menjadi `gagal`, `cancel` menjadi `dibatalkan`, dan `expire` menjadi `kedaluwarsa` pada percobaan pembayaran. Percobaan baru memakai `order_id` baru.
8. Jika konsultasi dibatalkan atau kedaluwarsa sebelum webhook sukses datang, konsultasi tetap `dibatalkan`; notifikasi admin meminta penanganan manual. Sistem tidak mengalihkan permintaan dan tidak melakukan refund.
9. Pro bono tidak membuat baris pembayaran; konsultasi langsung `diajukan` hanya setelah status ekonomi dan kuota lolos validasi.

## Status

- Konsultasi: `menunggu_pembayaran`, `diajukan`, `berlangsung`, `selesai`, `ditolak`, `dibatalkan`.
- Pembayaran: `pending`, `lunas`, `gagal`, `kedaluwarsa`, `dibatalkan`.
- Satu konsultasi dapat memiliki banyak percobaan pembayaran; paling banyak satu berstatus `lunas`.
- Tidak ada status konsultasi `kedaluwarsa`, refund, atau pengalihan otomatis.

## Endpoint

| Method | Path | Kegunaan / otorisasi |
|---|---|---|
| GET | `/pembayaran/konsultasi/{id}` | Halaman bayar, hanya pemilik konsultasi warga |
| POST | `/pembayaran/konsultasi/{id}` | Buat Snap token dari tarif server, hanya pemilik |
| GET | `/pembayaran/{id}/status` | Baca status percobaan dan konsultasi, hanya pemilik |
| POST | `/pembayaran/{id}/batal` | Minta pembatalan percobaan pending ke Midtrans, hanya pemilik |
| POST | `/midtrans/notification` | Webhook server-to-server, CSRF dikecualikan, signature tetap wajib |

## Verifikasi webhook

Signature dihitung sebagai `hash('sha512', order_id . status_code . gross_amount . SERVER_KEY)` lalu dibandingkan memakai `hash_equals`. Order harus cocok dengan record lokal, nominal harus sama dengan `pembayaran.gross_amount`, dan respons Status API juga wajib menyebut order serta nominal yang cocok. Perubahan status dikunci dalam transaksi database. Status lunas terminal; notifikasi berulang tidak membuat transisi/notifikasi kedua.

Server Key hanya disimpan di `.env` dan backend. Jangan kirim nilai tarif dari browser sebagai sumber tagihan dan jangan menyimpan nomor kartu/CVV/OTP.
