# Pembayaran Konsultasi Reguler (Midtrans Sandbox)

Dokumen ini mengikuti alur kanonis pada `flowbisnis.md`, `erd.md`, dan S07/S10/S11 pada `skenario_alur.md`.

## Alur bisnis

1. Warga mengajukan konsultasi reguler. Sistem menyimpan tarif saat itu sebagai snapshot, membuat konsultasi `menunggu_pembayaran`, serta memberi batas waktu 24 jam.
2. Warga melihat tarif dan peringatan bahwa pembayaran tidak dapat dikembalikan, lalu membayar melalui Midtrans Snap.
3. Webhook dengan signature valid diverifikasi lagi melalui Status API Midtrans. Pembayaran sukses mengubah pembayaran menjadi `lunas` dan konsultasi menjadi `diajukan`.
4. Permintaan reguler baru masuk antrean advokat setelah lunas. Advokat memilih Terima atau Tolak. Terima membuka chat dan mengubah status menjadi `berlangsung`; Tolak mengubahnya menjadi `ditolak`, tanpa refund.
5. Pembayaran gagal, dibatalkan, atau kedaluwarsa hanya mengubah status percobaan pembayaran. Warga bisa mencoba lagi selama konsultasi belum melewati batas waktu.
6. Konsultasi yang belum dibayar setelah 24 jam menjadi `dibatalkan`. Pembayaran yang berhasil setelah konsultasi dibatalkan memerlukan penanganan admin.
7. Jalur Pro Bono tidak membuat pembayaran. Jika status ekonomi warga `pro_bono` dan kuota advokat tersedia, konsultasi langsung `diajukan`; chat tetap menunggu advokat menerima.

## Status data

- Konsultasi: `menunggu_pembayaran`, `diajukan`, `berlangsung`, `selesai`, `ditolak`, `dibatalkan`.
- Pembayaran: `pending`, `lunas`, `gagal`, `kedaluwarsa`, `dibatalkan`.
- Satu konsultasi dapat memiliki beberapa percobaan pembayaran, dengan paling banyak satu pembayaran `lunas`.
- `pembayaran.gross_amount` bersumber dari snapshot `konsultasi.tarif`, bukan nilai dari browser atau tarif advokat terkini.

## Endpoint aplikasi

- `POST /pembayaran/konsultasi/{id}` (auth, pemilik masyarakat, konsultasi reguler `menunggu_pembayaran`): buat atau gunakan ulang percobaan pending dan minta Snap token.
- `POST /pembayaran/konsultasi/{id}/simulasi` (sandbox lokal): simulasi konfirmasi pembayaran, lalu meneruskan konsultasi ke antrean advokat. Bukan pengganti webhook di penggunaan sandbox bersama.
- `POST /midtrans/notification` (server-to-server, tanpa CSRF): validasi signature, Status API, order, nominal, idempotensi, dan simpan payload mentah.

## Ketentuan webhook

- Signature: `hash('sha512', order_id . status_code . gross_amount . SERVER_KEY)` dan bandingkan memakai `hash_equals`.
- Cocokkan gross amount dengan `pembayaran.gross_amount`; ambil status akhir dari `\Midtrans\Transaction::status($order_id)`.
- `settlement`, atau `capture` dengan `fraud_status=accept`: `lunas`.
- `capture` dengan `fraud_status=challenge`: tetap `pending`, chat dan antrean advokat tidak dibuka.
- `deny`/`failure`: `gagal`; `cancel`: `dibatalkan`; `expire`: `kedaluwarsa`; percobaan baru mendapat `order_id` baru.
- Pembayaran `lunas` tidak boleh diturunkan oleh notifikasi yang datang belakangan. Perubahan status dan transisi konsultasi dilakukan dalam transaksi database.
- Status browser Snap bukan bukti pembayaran. Hanya hasil webhook yang sudah diverifikasi yang meneruskan konsultasi.
- Server Key hanya di `.env` dan backend. Jangan simpan data kartu.

## Acceptance checklist

- [ ] Reguler berstatus `menunggu_pembayaran`; belum tampil ke advokat.
- [ ] Pro Bono tidak membuat pembayaran dan baru dapat diterima dengan status ekonomi Pro Bono serta kuota tersisa.
- [ ] Pembayaran lunas membuat konsultasi `diajukan`; chat baru aktif setelah advokat menerima.
- [ ] Percobaan gagal/kedaluwarsa dapat diulang selama batas konsultasi belum lewat.
- [ ] Batas 24 jam membatalkan konsultasi yang belum dibayar.
- [ ] Signature atau nominal tidak valid ditolak tanpa mengubah status data.
- [ ] Webhook idempoten; paling banyak satu percobaan tercatat `lunas` untuk satu konsultasi.
- [ ] Pembayaran setelah konsultasi dibatalkan memunculkan notifikasi penanganan admin.
- [ ] Tidak ada refund atau akses pembayaran antar pengguna.

## Pengujian sandbox

Isi `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, dan `MIDTRANS_IS_PRODUCTION=false` pada `.env`. Konfigurasikan Payment Notification URL ke `/midtrans/notification` melalui tunnel yang tersedia. Gunakan kartu dan simulator sandbox Midtrans untuk hasil sukses, gagal, dan kedaluwarsa. Callback Snap di browser tidak mengubah status final.
