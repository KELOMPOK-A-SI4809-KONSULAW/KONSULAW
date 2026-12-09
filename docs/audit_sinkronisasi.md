# Audit Sinkronisasi Dokumentasi dan Kode

Audit kode dilakukan setelah membaca semua tujuh dokumen panduan yang tersedia. Acuan konflik: `erd.md` untuk skema dan `flowbisnis.md` untuk status serta aturan bisnis.

## Nama dokumen dan pertentangan

Saat audit awal, repo memakai nama `flowbisnis.md` dan `alurpengembangan.md`, sedangkan instruksi menuliskan nama dengan underscore. Spesifikasi pembayaran dirujuk sebagai `transaksi.md` oleh dokumen lain, tetapi yang tersedia saat audit ialah `paymentgateway.md`. Isi spesifikasi lama sudah dibaca; setelah audit dibuat `transaksi.md` sebagai nama kanonis. `paymentgateway.md` disimpan sebagai penunjuk ke dokumen kanonis.

| Topik | Pertentangan di docs | Keputusan audit |
|---|---|---|
| Konfirmasi pembayaran | `paymentgateway.md` mengusulkan endpoint simulasi yang bisa mengubah status menjadi lunas; `flowbisnis.md` mengharuskan pembayaran reguler terverifikasi Midtrans sebelum status diajukan. | Simulasi yang memalsukan pembayaran dihapus; hanya webhook terverifikasi dapat mengonfirmasi reguler. |
| Kedaluwarsa | `flowbisnis.md` menyebut konsultasi tak terbayar menjadi `dibatalkan`; spesifikasi pembayaran memberi status `kedaluwarsa` untuk percobaan pembayaran dan membatalkan konsultasi setelah batas waktu. | Enam status konsultasi dari ERD/flow dipertahankan; `kedaluwarsa` hanya status pembayaran. |
| Skema pembayaran | ERD mengizinkan banyak percobaan per konsultasi; migration lama menetapkan `konsultasi_id` unik dan kolom tambahan kompatibilitas. | Migration baru menghapus batas unik dan melengkapi kolom kanonis tanpa mengedit migration lama. |
| Kuota pro bono | `flowbisnis.md` menetapkan kuota berkurang saat advokat menerima. | Kuota divalidasi saat pengajuan dan dikunci/diperiksa saat penerimaan. |

## Hasil audit

| Area | Di docs | Di kode saat audit | Status | Tindakan |
|---|---|---|---|---|
| Tabel dan relasi ERD inti | Tabel ERD, FK, pivot unik, dan relasi konsultasi | Migration berlapis menambah sebagian besar skema; ada migration lama dengan skema/status usang | Beda | Tambah migration koreksi kompatibel; migration lama tidak diubah. |
| Status konsultasi dan enum | `menunggu_pembayaran`, `diajukan`, `berlangsung`, `selesai`, `ditolak`, `dibatalkan` | Model dan migration sinkronisasi telah memakai enam nilai | Sesuai | Pertahankan enum/status kanonis. |
| Label status UI | Menunggu Pembayaran, Menunggu Tanggapan, Diterima/Berlangsung, Selesai, Ditolak, Dibatalkan | Badge dan halaman memakai label utama, tetapi status pada sebagian filter/teks belum seragam | Beda | Selaraskan label filter dan halaman pembayaran. |
| Snapshot tarif | `konsultasi.tarif`; pro bono 0; pembayaran dari tarif snapshot | Model/controller konsultasi menyimpan snapshot | Sesuai | Pertahankan; nominal gateway diambil dari snapshot server. |
| Pengajuan reguler | Dibuat `menunggu_pembayaran`, belum terlihat advokat sebelum lunas | Status/snapshot sudah disimpan; dashboard advokat hanya menampilkan `diajukan` | Sesuai | Pertahankan dan verifikasi regresi. |
| Pengajuan pro bono | Ekonomi efektif Pro Bono dan kuota tersedia; tanpa pembayaran; status `diajukan` | Validasi ekonomi/kuota dan jalur tanpa pembayaran tersedia | Sesuai | Pertahankan dan verifikasi regresi. |
| Konsultasi warga | Daftar/detail, badge, bayar saat menunggu pembayaran, batal sebelum bayar | Daftar/detail ada di profil dan detail konsultasi | Sesuai | Tombol bayar diarahkan ke halaman pembayaran mandiri. |
| Notice tanpa refund | Wajib tampil sebelum tombol bayar | Notice ada pada detail konsultasi | Sesuai | Notice juga ditampilkan di halaman bayar. |
| Midtrans Snap dan service | SDK Midtrans, sandbox, key `.env`, nominal dari server | SDK sudah ada di Composer; service kosong, key config memakai fallback demo, Snap tertanam di detail | Beda | Isi service, hapus key fallback, pisahkan halaman Snap, pin SDK `^2.6`. |
| Tabel pembayaran | Banyak percobaan, order unik, gross amount, status enum dan metadata | Migration lama membatasi satu percobaan dan belum punya kolom kanonis lengkap | Beda | Migration baru menghapus unique, menambah enum/indeks dan kolom metadata. |
| Route pembayaran | Halaman/token, status, batal, webhook tanpa CSRF | Token dan webhook ada; simulasi juga ada; route status/batal belum ada; view bayar kosong | Beda | Tambah halaman dan route status/batal; hapus route simulasi; CSRF webhook dikecualikan. |
| Webhook | Signature `hash_equals`, cocok order/nominal, Status API, idempotensi | Pemeriksaan ada di controller dengan transaksi parsial | Beda | Pindahkan ke `PembayaranService`, atomik dan idempoten. |
| Tanpa refund/pengalihan | Penolakan tanpa refund/pengalihan | Tidak ada refund otomatis; UI mengarahkan warga mencari advokat lain setelah ditolak | Sesuai | Tidak menambah refund/pengalihan pembayaran. |
| Otorisasi pembayaran | Hanya warga pemilik; nominal server; jangan simpan data kartu | Policy pemilik ada; simulasi sebelumnya mengizinkan admin | Beda | Hapus simulasi; route status/batal/bayar memakai otorisasi pemilik. |
| Layout per peran | Layout warga, advokat, admin dan menu masing-masing | Tiga layout dan rute per peran tersedia | Sesuai | Tidak perlu perubahan struktural. |
| Tailwind/UI dasar | Token warna, tipografi dan komponen baseline | Token Tailwind dan komponen utama tersedia | Sesuai | Gunakan token pada halaman pembayaran baru. |
| Chat, rating, laporan | Fase lanjutan, bukan prasyarat pembayaran | Beberapa route/controller/view sudah ada di repo | Beda | Tidak dibangun atau diperluas dalam pekerjaan ini; keberadaan awal dicatat. |
| Feature test pembayaran | Uji nominal, otorisasi, signature, idempotensi, transisi | Belum ada test Midtrans khusus | Belum ada | Tambah feature test lokal deterministik tanpa key/tunnel eksternal. |

## Hasil sinkronisasi dan pengujian

- `PembayaranMidtransTest`: 5 lulus, 23 assertions.
- `KonsultasiPrasyaratTest`: 4 lulus, 37 assertions.
- Migration pembayaran baru berjalan pada SQLite lewat kedua suite dan tidak mengubah migration lama.
- Chat, rating, dan laporan yang sudah ada tidak dikembangkan lebih lanjut.
- Webhook nyata, kartu sandbox, dashboard Midtrans, dan tunnel publik belum diuji karena memerlukan key sandbox serta URL tunnel aktif.
