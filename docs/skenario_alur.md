# skenario_alur.md — Skenario Alur Konsulaw

Format: **Skenario** (satu baris), **Teknis**, **Hasil / Gagal**.
Skema: `erd.md`. Status dan aturan: `flow_bisnis.md`. Pembayaran: `transaksi.md`. Route dan nama kolom = usulan.

## 0. Konvensi teknis

| Hal | Aturan |
|---|---|
| Middleware | `auth`, `role:masyarakat\|advokat\|admin`, `aktif` (tolak jika `status_akun = nonaktif`) |
| Peran | Dipilih saat registrasi (`masyarakat` atau `advokat`). `admin` hanya dari seeder. Satu email satu peran |
| Status ekonomi efektif | Record `verifikasi_ekonomi` terbaru berstatus final. Tanpa record = Reguler |
| Upload | Disk private, nama acak, validasi MIME dan ukuran, akses lewat controller + Gate |
| Notifikasi | `Notifier::kirim($user, $tipe, $judul, $isi, $url)` |
| Transaksi DB | Perubahan lintas tabel dibungkus `DB::transaction` |
| Zona waktu | `Asia/Jakarta` |
| Output | Blade `{{ }}`. Tanpa `{!! !!}` untuk input pengguna |

## 1. Daftar skenario

| ID | Skenario | Aktor |
|---|---|---|
| S01 | Registrasi, login, logout, lupa sandi | Warga, Advokat |
| S02 | Cari dan buka detail advokat | Pengunjung, Warga |
| S03 | Verifikasi warga pro bono | Warga, Admin |
| S04 | Advokat daftar sampai terverifikasi | Advokat, Admin |
| S05 | Verifikasi advokat ditolak lalu revisi | Advokat, Admin |
| S06 | Atur tarif, ketersediaan, Kuota Pro Bono | Advokat |
| S07 | Konsultasi reguler penuh | Warga, Advokat, Midtrans |
| S08 | Konsultasi pro bono | Warga, Advokat |
| S09 | Advokat menolak permintaan | Advokat, Warga |
| S10 | Warga membatalkan sebelum bayar | Warga |
| S11 | Pembayaran gagal, kedaluwarsa, diulang | Warga, Midtrans |
| S12 | Laporan dan nonaktifkan akun | Warga, Admin |
| S13 | Kelola Kamus Hukum dan peraturan | Admin, Pengunjung |
| S14 | Dashboard admin dan monitor transaksi | Admin |
| S15 | Notifikasi | Semua |
| S16 | Keamanan dan kasus tepi | Teknis |
| S17 | Beranda dan menu Konsultasi advokat | Advokat |

---

## S01 — Registrasi, login, logout, lupa sandi
**Skenario:** pengunjung mendaftar sebagai warga atau advokat, lalu login, logout, atau reset sandi.

**Teknis**
1. `GET /daftar` → form + pilihan peran.
2. `POST /daftar` → validasi: `nama` wajib maks 100; `email` valid dan unik; `no_hp` format Indonesia; `password` min 8 + konfirmasi; `wilayah_id` ada; `role` hanya `masyarakat` atau `advokat` (tidak mass-assign).
3. Insert `users` (password di-hash, `status_akun = aktif`). Advokat: insert `profil_advokat` (`status_verifikasi = pending`).
4. Auto-login, `session()->regenerate()`, redirect: warga `/`, advokat `/advokat`, admin `/admin`.
5. `POST /login` → throttle 5 per menit (IP + email) → cek kredensial → cek `status_akun` → regenerate session → redirect ke tujuan semula.
6. `POST /logout` → invalidate session + regenerate token.
7. Lupa sandi: `POST /lupa-sandi` (kirim tautan email) → `GET /reset-sandi/{token}` → `POST /reset-sandi`. Respons selalu sama apa pun emailnya. Butuh SMTP (dev: Mailtrap).

**Hasil:** akun aktif, sesi aman, redirect sesuai peran.
**Gagal:** email terpakai, terlalu banyak percobaan login, akun nonaktif, token reset kedaluwarsa.

---

## S02 — Cari dan buka detail advokat
**Skenario:** pengunjung memfilter advokat berdasarkan kasus dan wilayah, membuka detail, lalu mengajukan konsultasi.

**Teknis**
1. `GET /?bidang=&wilayah=&probono=&urut=&page=`.
2. Query: `profil_advokat` dengan `status_verifikasi = terverifikasi`, `users.status_akun = aktif`, `tersedia = true`. Filter bidang dan wilayah (pivot), pro bono (`kuota_pro_bono - kuota_terpakai > 0`), rating minimum. `with(['user','bidang','wilayah'])`, `paginate(12)`, indeks kolom filter.
3. `GET /advokat/{id}` → 404 jika belum terverifikasi atau nonaktif.
4. Tombol Ajukan Konsultasi → `GET /advokat/{id}/konsultasi/baru` (`auth` + `role:masyarakat`). Guest: login lalu kembali. Advokat dan admin: tombol disembunyikan, akses URL 403.

**Gagal:** hasil kosong → empty state + "Reset filter".

---

## S03 — Verifikasi warga pro bono
**Skenario:** warga mengunggah dokumen ekonomi. Admin menetapkan status di menu Verifikasi Warga Pro Bono.

**Teknis**
1. `POST /akun/ekonomi` → file pdf/jpg/png, ukuran dibatasi, MIME diperiksa, disk private. Tolak jika masih ada `pending`.
2. Insert `verifikasi_ekonomi` (`pending`).
3. Admin: `GET /admin/verifikasi-pro-bono` (antrean). Dokumen: `GET /admin/verifikasi-pro-bono/{id}/dokumen` (controller + Gate).
4. `PATCH /admin/verifikasi-pro-bono/{id}` → `status` ∈ `pro_bono|reguler`, `catatan_admin` wajib jika `reguler`, set `diperiksa_oleh`.
5. Notifikasi ke warga.

**Hasil:** warga Pro Bono atau Reguler.
**Gagal:** Reguler → warga boleh mengajukan ulang dengan dokumen baru. Dokumen tidak masuk log dan tidak punya URL publik.

---

## S04 — Advokat daftar sampai terverifikasi
**Skenario:** advokat mendaftar, melengkapi profil dan dokumen. Admin menyetujui di menu Verifikasi Advokat. Advokat tampil di direktori.

**Teknis**
1. Daftar sebagai advokat (S01).
2. `PUT /advokat/profil` → `bio`; `pengalaman_tahun` ≥ 0; `tarif_konsultasi` integer > 0 (cek batas minimal Midtrans); `bidang_ids[]` min 1; `wilayah_ids[]` min 1; `no_kta`; `no_bas`. Pivot `sync()`.
3. `POST /advokat/dokumen` → `jenis` ∈ `ijazah|bas|kta`. Upload ulang menggantikan.
4. `POST /advokat/ajukan-verifikasi` → syarat: profil lengkap + 3 dokumen. Antrean admin: `status_verifikasi = pending` dan 3 dokumen ada.
5. Admin: `GET /admin/verifikasi-advokat` → detail → preview via controller + Gate. Keaslian KTA dan BAS diperiksa manual.
6. `PATCH /admin/verifikasi-advokat/{id}` aksi `setujui` → `status_verifikasi = terverifikasi`.
7. Notifikasi ke advokat. Direktori otomatis menampilkan (query S02).

**Hasil:** advokat tampil publik dan dapat menerima permintaan.
**Catatan:** warga tidak dapat menjadi advokat dengan akun yang sama.

---

## S05 — Verifikasi advokat ditolak lalu revisi
**Skenario:** admin menolak dokumen dengan alasan. Advokat mengunggah ulang. Admin menyetujui.

**Teknis**
1. `PATCH /admin/verifikasi-advokat/{id}` aksi `tolak` → `catatan_admin` wajib (min 10 karakter), `status_verifikasi = ditolak`.
2. Notifikasi ke advokat + alasan.
3. Advokat unggah ulang dokumen bermasalah → `status_verifikasi = pending`.
4. Admin periksa ulang → `setujui` (S04 langkah 6).

**Hasil:** terverifikasi. Riwayat alasan tersimpan.
**Selama `pending` atau `ditolak`:** advokat dapat login dan edit profil. Tidak tampil di direktori, tidak menerima permintaan.

---

## S06 — Atur tarif, ketersediaan, Kuota Pro Bono
**Skenario:** advokat mengatur tarif, ketersediaan, dan kuota pro bono.

**Teknis**
1. `PUT /advokat/profil` → `tarif_konsultasi`, `tersedia`.
2. `GET /advokat/kuota` → Total, Terpakai, Sisa. `PUT /advokat/kuota` → `kuota_pro_bono` integer ≥ `kuota_terpakai`.
3. Reset bulanan: scheduler `kuota:reset` (`monthlyOn(1)`) → `kuota_terpakai = 0`. Cron: `* * * * * php artisan schedule:run`.
4. Perubahan tarif tidak memengaruhi konsultasi yang sudah dibuat (`konsultasi.tarif` = snapshot).

**Hasil:** direktori menampilkan tarif, ketersediaan, dan badge pro bono terbaru.

---

## S07 — Konsultasi reguler penuh
**Skenario:** warga mengajukan, membayar, advokat menerima, chat, advokat menyelesaikan, warga memberi rating.

```mermaid
sequenceDiagram
    participant W as Warga
    participant S as Server
    participant A as Advokat
    participant M as Midtrans
    W->>S: Ajukan konsultasi reguler
    S->>S: Status menunggu_pembayaran, simpan tarif
    S-->>W: Halaman pembayaran dengan notice
    W->>S: Bayar Sekarang
    S->>M: Minta Snap token
    M-->>S: Snap token
    S-->>W: Popup pembayaran
    W->>M: Bayar
    M->>S: Webhook
    S->>S: Verifikasi signature dan Status API
    S->>S: pembayaran lunas, konsultasi diajukan
    S->>A: Notifikasi permintaan baru
    S->>W: Notifikasi pembayaran berhasil
    A->>S: Terima
    S->>S: Status berlangsung
    S->>W: Notifikasi diterima
    W->>A: Chat dua arah
    A->>S: Selesaikan konsultasi
    S->>W: Notifikasi beri rating
    W->>S: Rating dan ulasan
    S->>A: Notifikasi ulasan baru
```

**Teknis**

*A. Ajukan*
1. `POST /konsultasi` (`masyarakat`, `aktif`) → `advokat_id` terverifikasi, aktif, tersedia; `bidang_hukum_id` milik advokat; `jenis_layanan = reguler`; `kronologi` min 30 maks 2000; cegah konsultasi aktif ganda untuk pasangan yang sama.
2. Insert `konsultasi` (`menunggu_pembayaran`, `tarif` = tarif advokat saat ini). Redirect ke `GET /konsultasi/{id}/bayar`.

*B. Bayar* (detail: `transaksi.md`)
3. Halaman menampilkan tarif + notice tanpa refund.
4. `POST /konsultasi/{id}/bayar` → syarat: pemilik, reguler, `menunggu_pembayaran`, belum ada `lunas` → token `pending` lama dipakai, atau `order_id` baru `KNS-{id}-{timestamp}` → `gross_amount = konsultasi.tarif` → `Snap::getSnapToken` → insert `pembayaran` (`pending`).
5. Frontend `snap.pay(token)`. Polling `GET /konsultasi/{id}/status` tiap 3 detik (maks ±1 menit).
6. `POST /midtrans/notification` → signature → Status API → cocokkan nominal → mapping status.
7. `lunas` → transaction: `pembayaran = lunas` (`paid_at`), `konsultasi = diajukan`. Notifikasi ke advokat dan warga.

*C. Advokat menerima*
8. `GET /advokat/konsultasi?tab=masuk` → hanya `diajukan` milik advokat itu. Detail: policy `advokat_id == auth()->id()`.
9. `POST /advokat/konsultasi/{id}/terima` → transaction, lock baris, status masih `diajukan` → `berlangsung`, `diterima_at`. Notifikasi ke warga.

*D. Chat*
10. `GET /konsultasi/{id}` (policy: warga atau advokat terkait). Panel chat aktif hanya saat `berlangsung`. Selain itu terkunci dengan pesan penjelas.
11. `POST /konsultasi/{id}/pesan` → `isi` wajib, trim, maks 2000, throttle 30 per menit, hanya saat `berlangsung`.
12. `GET /konsultasi/{id}/pesan?after={lastId}` → polling 3-5 detik, maks 50 per panggilan. Output di-escape. Tanpa notifikasi per pesan, pakai penanda belum dibaca.

*E. Selesai*
13. `POST /konsultasi/{id}/selesai` (advokat pemilik, status `berlangsung`) → `selesai`, `selesai_at`. Chat baca-saja. Notifikasi ke warga.

*F. Rating*
14. `POST /konsultasi/{id}/ulasan` → pemilik warga, status `selesai`, belum ada ulasan. `rating` 1-5, `komentar` opsional maks 1000.
15. Transaction: insert `ulasan`, hitung ulang `profil_advokat.rating_rata`. Notifikasi ke advokat.

**Tabel yang berubah:** `konsultasi`, `pembayaran`, `pesan_konsultasi`, `ulasan`, `profil_advokat.rating_rata`, `notifikasi`.

---

## S08 — Konsultasi pro bono
**Skenario:** warga berstatus Pro Bono mengajukan tanpa bayar. Advokat menerima dan kuota berkurang.

**Teknis**
1. `POST /konsultasi` dengan `jenis_layanan = pro_bono` → cek awal: status ekonomi efektif `pro_bono`, `kuota_pro_bono - kuota_terpakai > 0`, `tersedia`. Gagal → 422 dengan pesan jelas ("Kuota pro bono advokat ini habis bulan ini. Pilih advokat lain atau layanan reguler.").
2. Insert `konsultasi` (`diajukan`, `tarif = 0`). Notifikasi ke advokat. Tanpa record `pembayaran`.
3. `POST /advokat/konsultasi/{id}/terima` → transaction:
   - `lockForUpdate()` pada baris `profil_advokat`.
   - Cek ulang: status ekonomi warga masih `pro_bono`, kuota masih ada.
   - `kuota_terpakai + 1`, `berlangsung`, `diterima_at`. Notifikasi ke warga.
4. Chat, selesai, rating: S07 langkah D sampai F.

**Gagal**
- Kuota habis saat menerima: aksi terima ditahan, advokat diberi pesan (tolak atau naikkan kuota).
- Status Pro Bono warga dicabut sebelum diterima: terima ditahan, advokat diberi alasan.
- Kuota tidak dikembalikan setelah `berlangsung`.

---

## S09 — Advokat menolak permintaan
**Skenario:** advokat menolak permintaan reguler atau pro bono.

**Teknis**
1. `POST /advokat/konsultasi/{id}/tolak` → `alasan_penolakan` opsional maks 200. Status harus `diajukan`.
2. `status = ditolak`. Kuota tidak berubah. `pembayaran` (reguler) tetap `lunas`. Tidak ada pengembalian dan tidak ada pengalihan.
3. Notifikasi ke warga: "Advokat belum dapat menerima permintaan ini." + alasan (jika diisi) + tautan direktori.

**Hasil:** konsultasi `ditolak`. Warga mengajukan konsultasi baru ke advokat lain (reguler: bayar lagi).

---

## S10 — Warga membatalkan sebelum bayar
**Skenario:** warga membatalkan konsultasi reguler yang belum dibayar.

**Teknis**
1. `POST /konsultasi/{id}/batal` (pemilik) → hanya `menunggu_pembayaran`. Status lain: 403 atau 422.
2. Transaction: `konsultasi = dibatalkan` (`dibatalkan_at`). `pembayaran pending` → `dibatalkan`. Batalkan atau kedaluwarsakan order di Midtrans agar tidak bisa dibayar (cek `Transaction::cancel` / `Transaction::expire`).

**Kasus tepi:** webhook `lunas` tiba setelah `dibatalkan` → status konsultasi tidak berubah. Pembayaran ditandai "perlu penanganan manual" + notifikasi admin.

---

## S11 — Pembayaran gagal, kedaluwarsa, diulang
**Skenario:** warga menutup popup atau pembayaran gagal. Warga mencoba lagi atau pembayaran kedaluwarsa.

**Teknis**
1. Popup ditutup: `pembayaran` tetap `pending`, konsultasi tetap `menunggu_pembayaran`.
2. Klik bayar lagi: `pending` belum kedaluwarsa → token lama. Selain itu `order_id` baru (record `pembayaran` baru, record lama jadi riwayat).
3. Webhook: `expire` → `kedaluwarsa`. `deny` / `failure` → `gagal`. `cancel` → `dibatalkan`. Konsultasi tetap `menunggu_pembayaran`.
4. `capture` + `fraud_status = challenge` → tetap `pending`, tidak diteruskan ke advokat.
5. Lewat batas waktu pembayaran (usulan 24 jam) → konsultasi `dibatalkan`.
6. Setiap notifikasi disimpan di `raw_notification`.

**Hasil:** hanya satu pembayaran `lunas` yang meneruskan permintaan ke advokat.

---

## S12 — Laporan dan nonaktifkan akun
**Skenario:** warga melaporkan advokat. Admin menindaklanjuti dan dapat menonaktifkan akun.

**Teknis**
1. `POST /laporan` (warga) → `target_tipe` ∈ `advokat|layanan|ulasan`, `target_id` ada, `alasan` min 20. Satu laporan aktif per pelapor-target, throttle.
2. Insert `laporan` (`baru`). Notifikasi ke semua admin.
3. Admin: `GET /admin/laporan?status=baru` → detail dengan konteks target.
4. `PATCH /admin/laporan/{id}` → `status` ∈ `diproses|selesai`, `ditangani_oleh`, catatan. Tindakan:
   - Tolak laporan.
   - Hapus ulasan melanggar (soft delete) + hitung ulang `rating_rata`.
   - `PATCH /admin/pengguna/{id}/status` → `nonaktif`.
5. Efek nonaktif: login ditolak (`aktif`), advokat hilang dari direktori, tidak menerima permintaan baru. Konsultasi `berlangsung` milik akun itu ditandai, admin menangani manual.
6. Admin tidak dapat menonaktifkan akunnya sendiri.
7. Notifikasi ke pelapor (tanpa detail sanksi).

---

## S13 — Kelola Kamus Hukum dan peraturan
**Skenario:** admin menambah atau mengedit istilah dan peraturan. Pengunjung langsung melihatnya.

**Teknis**
1. `GET /admin/kamus` (daftar + cari). `POST /admin/kamus` → `istilah` wajib maks 100 unik, `arti_awam` wajib, `contoh` opsional. `PUT /admin/kamus/{id}`. `DELETE` dengan modal konfirmasi.
2. `POST /admin/peraturan` → `judul` wajib, `nomor_tahun`, `bidang_hukum_id`, `ringkasan_awam` wajib, `file_pdf` (hanya PDF, maks 5 MB, nama acak).
3. Teks disimpan sebagai teks biasa dan di-escape saat tampil. Editor rich text (jika dipakai) wajib disanitasi.
4. Publik: `GET /kamus?q=&huruf=` dan `GET /peraturan?bidang=`. Tanpa login. Tanpa notifikasi.

---

## S14 — Dashboard admin dan monitor transaksi
**Skenario:** admin melihat antrean dan memantau pembayaran.

**Teknis**
1. `GET /admin` → angka: advokat pending (dengan 3 dokumen), verifikasi pro bono pending, laporan `baru`, pembayaran `lunas` hari ini. Tiap angka menaut ke menunya.
2. `GET /admin/transaksi?status=` (opsional, read-only) → `order_id`, konsultasi, nominal, status, metode, waktu. Tanpa data kartu. Tanpa tombol ubah status (status hanya berubah lewat webhook).

---

## S15 — Notifikasi
**Teknis**
1. `Notifier::kirim()` → insert `notifikasi` (`user_id`, `tipe`, `judul`, `isi`, `url`, `sudah_dibaca = false`).
2. Lonceng: jumlah belum dibaca dimuat saat halaman dibuka, lalu polling `GET /notifikasi/jumlah` tiap 30 detik.
3. `GET /notifikasi` → klik item = tandai dibaca + redirect ke `url`. `POST /notifikasi/baca-semua`.
4. Policy: hanya pemilik yang membaca notifikasinya.

| Event | Penerima |
|---|---|
| Advokat disetujui atau ditolak | Advokat |
| Status ekonomi ditetapkan | Warga |
| Permintaan baru (pro bono lolos atau reguler lunas) | Advokat |
| Pembayaran berhasil | Warga |
| Permintaan diterima atau ditolak | Warga |
| Konsultasi selesai | Warga |
| Ulasan baru | Advokat |
| Laporan baru | Semua admin |
| Laporan ditindaklanjuti | Pelapor |
| Pembayaran lunas setelah batal | Admin |

---

## S16 — Keamanan dan kasus tepi

| Kasus | Risiko | Penanganan |
|---|---|---|
| Akses data orang lain (IDOR) | Membuka konsultasi, dokumen, atau pembayaran milik akun lain | Policy per resource, 403 |
| Daftar dengan `role=admin` | Eskalasi hak akses | Whitelist peran, tanpa mass-assign |
| Dua permintaan pro bono diterima bersamaan | Kuota terlewati | `DB::transaction` + `lockForUpdate()` |
| Klik Bayar berulang | Pembayaran ganda | Pakai token `pending`, maksimal satu `lunas` |
| Webhook palsu | Status bayar dimanipulasi | Signature + Status API + cocokkan nominal |
| Notifikasi ganda atau tidak berurutan | Status mundur | Handler idempotent, status tidak diturunkan |
| Nominal diubah dari browser | Bayar murah | Nominal dari `konsultasi.tarif` di server |
| Permintaan reguler belum dibayar | Tampil di advokat | Query advokat hanya `diajukan` |
| Unggah file berbahaya | Eksekusi file | MIME + ekstensi, nama acak, disk private |
| XSS lewat chat, kronologi, ulasan | Pencurian sesi | Blade `{{ }}`, tanpa `{!! !!}` |
| Brute force login | Pembobolan akun | Throttle, pesan error generik |
| Enumerasi email di lupa sandi | Kebocoran data akun | Respons selalu sama |
| Akun dinonaktifkan saat sesi aktif | Tetap bisa akses | Middleware `aktif` di semua route terautentikasi |
| Batas bulan kuota | Salah hitung | `Asia/Jakarta`, scheduler tanggal 1 |
| URL advokat belum terverifikasi | Kebocoran profil | 404 |
| Webhook `lunas` setelah batal | Uang masuk tanpa layanan | Tandai manual + notifikasi admin |
| Advokat nonaktif setelah pembayaran lunas | Permintaan tak tertangani | Notifikasi admin, penanganan manual |

---

## S17 — Beranda dan menu Konsultasi advokat
**Skenario:** advokat membuka Beranda untuk melihat angka, lalu menu Konsultasi untuk menanggapi permintaan.

**Teknis**
1. `GET /advokat` → Permintaan Masuk = `COUNT(konsultasi)` (`advokat_id = me`, `status = diajukan`). Warga Sedang Ditangani = `COUNT(DISTINCT masyarakat_id)` (`advokat_id = me`, `status = berlangsung`). Sisa kuota = `kuota_pro_bono - kuota_terpakai`.
2. Banner status verifikasi tampil jika `status_verifikasi != terverifikasi`.
3. `GET /advokat/konsultasi?tab=masuk|berlangsung|selesai|ditolak` → hanya milik advokat itu. Tab `masuk` tidak pernah memuat `menunggu_pembayaran`.
4. Detail: kategori, badge layanan (Reguler Lunas atau Pro Bono), kronologi. Aksi: Terima (S07 langkah 9, S08 langkah 3) atau Tolak (S09).
5. Query memakai indeks `konsultasi (advokat_id, status)`.

**Hasil:** angka beranda selalu konsisten dengan isi tab.

---

## Pemetaan ke fase

| Skenario | Fase |
|---|---|
| S01 | F1 |
| S15 | F2 |
| S04, S05 | F3 |
| S03, S06 | F4 |
| S02 | F5 |
| S13 | F6 |
| S07 (A), S08 (1-2), S10 | F7 |
| S07 (B), S11 | F8 |
| S07 (C), S08 (3), S09, S17 | F9 |
| S07 (D-E) | F10 |
| S07 (F) | F11 |
| S12, S14 | F12 |
| S16 | Dibangun di tiap fase, diuji di F13 |