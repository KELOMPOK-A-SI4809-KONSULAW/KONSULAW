# alur_pengembangan.md — Alur Pengembangan Konsulaw

Sumber: use case diagram, Jira KELOMPOK A-PPL-KONSULAW, Proposal.
Tag: [DONE] [PROGRESS] = status Jira (screenshot terakhir, perbarui). [BARU] = belum ada ticket. SP = usulan.
Status dan aturan bisnis: `flow_bisnis.md`. Skema: `erd.md`. Pembayaran: `transaksi.md`. Langkah teknis: `skenario_alur.md`. UI: `baselineui.md`.

## 1. Use case final

| ID | Use case | Aktor | Fase |
|---|---|---|---|
| UC-01 | Melihat direktori advokat terverifikasi | Pengunjung, Warga | F5 |
| UC-02 | Mencari dan memfilter advokat (`extend` UC-01) | Pengunjung, Warga | F5 |
| UC-03 | Melihat detail profil advokat | Pengunjung, Warga | F5 |
| UC-04 | Melihat Kamus Hukum Populer | Pengunjung, Warga | F6 |
| UC-05 | Melihat daftar peraturan | Pengunjung, Warga | F6 |
| UC-06 | Registrasi akun (pilih peran) | Pengunjung | F1 |
| UC-07 | Login | Semua | F1 |
| UC-08 | Logout | Semua | F1 |
| UC-09 | Pulihkan kata sandi | Semua | F1 |
| UC-10 | Mengelola profil warga | Warga | F1 |
| UC-11 | Mengajukan verifikasi status ekonomi | Warga | F4 |
| UC-12 | Mengajukan konsultasi awal | Warga | F7 |
| UC-13 | Membatalkan pengajuan sebelum membayar | Warga | F7 |
| UC-14 | Membayar konsultasi reguler (aktor eksternal: Midtrans) | Warga | F8 |
| UC-15 | Chat konsultasi | Warga, Advokat | F10 |
| UC-16 | Melihat riwayat dan status konsultasi | Warga, Advokat | F7, F9 |
| UC-17 | Memberi rating dan ulasan | Warga | F11 |
| UC-18 | Melaporkan profil, layanan, atau ulasan | Warga | F12 |
| UC-19 | Melihat notifikasi | Semua yang login | F2 |
| UC-20 | Mengelola profil profesional | Advokat | F3 |
| UC-21 | Mengunggah dokumen verifikasi | Advokat | F3 |
| UC-22 | Melihat dan mengedit Kuota Pro Bono | Advokat | F4 |
| UC-23 | Menanggapi permintaan konsultasi (terima atau tolak) | Advokat | F9 |
| UC-24 | Menyelesaikan konsultasi | Advokat | F10 |
| UC-25 | Verifikasi Advokat | Admin | F3 |
| UC-26 | Verifikasi Warga Pro Bono | Admin | F4 |
| UC-27 | Mengelola Kamus Hukum dan peraturan | Admin | F6 |
| UC-28 | Mengelola akun pengguna (nonaktifkan) | Admin | F12 |
| UC-29 | Menindaklanjuti laporan | Admin | F12 |
| UC-30 | Memantau transaksi pembayaran (opsional, read-only) | Admin | F12 |
| UC-31 | Melihat beranda advokat (permintaan masuk, warga ditangani) | Advokat | F9 |

Aktor eksternal: Midtrans (webhook pembayaran).

## 2. Koreksi relasi use case diagram

- Hapus `Registrasi <<include>> Login`. Login = precondition.
- Hapus `Ajukan Konsultasi <<include>> Chat`. Precondition UC-15: status `berlangsung`.
- Hapus `Mengelola Profil <<include>> Kuota`. UC-20 dan UC-22 terpisah, khusus advokat.
- Hapus `Unggah Dokumen <<include>> Verifikasi`. UC-21 mengisi antrean, UC-25 dan UC-26 memprosesnya.
- Validasi pro bono = `<<extend>>` dari UC-12 (gagal cepat) dan UC-23 (otoritatif). Kondisi: jenis layanan pro bono.
- Precondition UC-14: reguler, status `menunggu_pembayaran`. Terjadi sebelum advokat melihat permintaan.
- Precondition UC-23: reguler sudah dibayar, atau pro bono lolos validasi.
- UC-13 hanya sebelum bayar. Tidak ada use case refund.
- Spesifikasi UC-23: terima mengaktifkan chat.

## 3. Dependensi

```mermaid
flowchart LR
    F0[F0 Fondasi] --> F1[F1 Akun Hak Akses Layout Peran]
    F1 --> F2[F2 Notifikasi]
    F2 --> F3[F3 Verifikasi Advokat]
    F2 --> F4[F4 Verifikasi Warga Pro Bono dan Kuota]
    F3 --> F5[F5 Direktori]
    F1 --> F6[F6 Edukasi dan Kamus Hukum]
    F4 --> F7[F7 Pengajuan Konsultasi]
    F5 --> F7
    F7 --> F8[F8 Pembayaran Midtrans]
    F7 --> F9[F9 Beranda dan Konsultasi Advokat]
    F8 --> F9
    F9 --> F10[F10 Chat dan Selesai]
    F10 --> F11[F11 Rating]
    F5 --> F12[F12 Moderasi dan Pelaporan]
    F11 --> F13[F13 QA dan Deploy]
    F12 --> F13
    F6 --> F13
```

- F8 (pembayaran) sebelum F9 (menu Konsultasi advokat).
- Jalur pro bono dites di F9 tanpa F8.
- F6 paralel setelah F1. F5 paralel dengan F3 memakai seeder.

## 4. Fase

**F0 Fondasi** [DONE: LAW-1, 2, 18]
- Repo, Laravel + Tailwind, migration, layout responsif.
- [BARU] Seeder demo (admin, advokat terverifikasi, bidang, wilayah, warga). Token `baselineui.md` ke Tailwind.
- Demo: `migrate --seed` jalan di semua mesin.

**F1 Akun, hak akses, layout peran** [DONE: LAW-3 | PROGRESS: LAW-4]
- Registrasi, login, logout, lupa sandi, middleware role dan akun aktif. Profil warga. Halaman 403 dan 404.
- Tiga layout (`warga`, `advokat`, `admin`). Redirect login per peran.
- Demo: tiga peran masuk ke shell masing-masing. Akses silang ditolak.

**F2 Notifikasi** [BARU]
- `Notifier` service, tabel, lonceng, daftar, tandai dibaca.
- Demo: event dummy muncul di akun yang tepat.

**F3 Verifikasi Advokat** [PROGRESS: LAW-5, 7, 8, 9]
- Advokat: profil profesional, upload Ijazah/BAS/KTA (storage privat), banner status.
- Admin (menu Verifikasi Advokat): antrean, preview, Setujui atau Tolak (alasan wajib), notifikasi.
- Demo: advokat baru → admin setujui → tampil di direktori.

**F4 Verifikasi Warga Pro Bono dan Kuota** [PROGRESS: LAW-6, 10, 11, 12]
- Warga: Status Ekonomi, upload dokumen.
- Admin (menu Verifikasi Warga Pro Bono, terpisah dari Verifikasi Advokat): tetapkan status + catatan, notifikasi.
- Advokat (menu Kuota Pro Bono): lihat dan edit.
- Demo: warga jadi Pro Bono, advokat mengatur kuota.

**F5 Direktori / beranda warga** [PROGRESS: LAW-13, 14, 15]
- Beranda sesuai `baselineui.md` bagian 5. Detail advokat. Tampil hanya advokat terverifikasi, aktif, tersedia.
- Demo: pengunjung mencari dan membuka detail. Muat < 3 detik.

**F6 Edukasi dan Kamus Hukum** [PROGRESS: LAW-16, 17]
- Kamus hukum dan peraturan publik (pencarian). Admin (menu Kamus Hukum): tambah, edit, hapus. Peraturan: CRUD serupa.
- Demo: admin edit istilah → tampil publik.

**F7 Pengajuan konsultasi** [BARU]
- Form: layanan, kategori, kronologi. Validasi advokat terverifikasi, aktif, tersedia; bidang sesuai; maksimal satu konsultasi aktif per pasangan.
- Reguler: simpan `tarif` (snapshot), status `menunggu_pembayaran`, arahkan ke halaman bayar. Tidak tampil ke advokat.
- Pro bono: cek status ekonomi dan sisa kuota. Lolos = `diajukan` + notifikasi advokat.
- Konsultasi warga: daftar, status, tombol Batalkan (hanya `menunggu_pembayaran`).
- Demo: dua jalur menghasilkan status yang benar.

**F8 Pembayaran Midtrans** [BARU]
- Spesifikasi: `transaksi.md`. Notice tanpa refund, Snap, webhook (signature + Status API + nominal + idempotent).
- `lunas` → `diajukan` + notifikasi. Gagal atau kedaluwarsa: tetap `menunggu_pembayaran`. Lewat batas waktu: `dibatalkan`.
- Demo: kartu sandbox `4811 1111 1111 1114` → lunas via webhook → permintaan muncul di akun advokat.

**F9 Beranda dan Konsultasi advokat** [BARU]
- Beranda: Permintaan Masuk, Warga Sedang Ditangani, ringkasan kuota, permintaan terbaru.
- Konsultasi: tab Permintaan Masuk, Berlangsung, Selesai, Ditolak.
- Terima: pro bono → transaction + `lockForUpdate()`, cek ulang status dan kuota, `kuota_terpakai + 1`. Status `berlangsung`, `diterima_at`, notifikasi.
- Tolak: `ditolak`, alasan opsional, notifikasi. Tanpa refund.
- Demo: angka beranda benar. Terima dan tolak dari dua akun warga.

**F10 Chat dan penyelesaian** [BARU]
- Chat hanya saat `berlangsung`, akses dua pihak (policy), polling 3-5 detik. Advokat menyelesaikan → `selesai`, chat baca-saja.
- Demo: dua akun saling kirim pesan. Akun lain 403.

**F11 Rating dan ulasan** [BARU]
- Setelah `selesai`, satu per konsultasi, rata-rata advokat diperbarui.
- Demo: rata-rata berubah di direktori.

**F12 Moderasi dan pelaporan** [BARU]
- Warga melapor. Admin: laporan, nonaktifkan akun, monitor transaksi (opsional), batasan layanan.
- Demo: laporan masuk → admin tindak lanjut → akun nonaktif hilang dari direktori.

**F13 QA dan deploy** [BARU]
- Uji lintas fitur dan IDOR (`skenario_alur.md` S16), responsif, NFR-02, backup dan restore (NFR-03).
- Deploy VPS + HTTPS. Midtrans tetap sandbox. Dokumentasi pengujian.

## 5. Skenario uji
- Jalur penuh: S04 → S03 → S08 → S07 → S09.
- Pembayaran: S11, S10.
- Kuota: S06, S08 (terima bersamaan).
- Keamanan dan kasus tepi: S16.

## 6. Workflow tim

- Branch: `main` stabil. Satu branch per ticket (`feature/LAW-14-direktori`). PR direview satu orang.
- WIP maksimal 2 ticket In Progress per orang.
- Definition of Ready: ada FR, mockup, kriteria diterima.
- Definition of Done: jalan di `main`, lolos review, tes untuk logika kritis, responsif 360px, tanpa hex liar, ticket Done.
- Tes otomatis: role middleware, kuota (termasuk race), signature webhook, idempotensi, otorisasi chat/dokumen/pembayaran, visibilitas permintaan di advokat.
- Demo akhir sprint berupa alur, bukan layar terpisah.

## 7. Ticket Jira baru

| Fase | Ticket | SP |
|---|---|---|
| F0 | Seeder data demo | 3 |
| F1 | Layout tiga peran + redirect | 5 |
| F2 | Notifikasi: service, tabel, UI | 5 |
| F6 | Tabel dan model kamus + peraturan | 2 |
| F7 | Form pengajuan konsultasi + validasi | 5 |
| F7 | Daftar dan status konsultasi warga + batal sebelum bayar | 5 |
| F8 | Tabel, model, service pembayaran + Snap token | 5 |
| F8 | Webhook: signature, status, idempotent | 5 |
| F8 | UI bayar + notice tanpa refund + kedaluwarsa | 3 |
| F8 | Feature test pembayaran | 3 |
| F9 | Beranda advokat | 3 |
| F9 | Menu Konsultasi advokat | 5 |
| F9 | Terima / tolak + aturan kuota (transaction + lock) | 5 |
| F10 | Chat: kirim / ambil pesan (polling) + otorisasi | 8 |
| F10 | UI chat, kunci, baca-saja, tombol selesai | 5 |
| F11 | Rating dan ulasan + rata-rata | 5 |
| F12 | Form laporan | 3 |
| F12 | Admin: laporan + kelola akun | 5 |
| F12 | Pernyataan batasan layanan | 2 |
| F12 | Monitor transaksi (opsional) | 3 |
| F13 | Uji lintas fitur | 5 |
| F13 | Uji performa, responsif, browser | 3 |
| F13 | Backup, restore, deploy HTTPS | 5 |
| F13 | Dokumentasi pengujian | 3 |

Total baru ±101 SP. Sisa Sprint 1 ±62 SP (screenshot terakhir). Velocity Sprint 1 ±21 SP. Satu sprint tidak cukup.

- Sprint 2: sisa Sprint 1 + F2 + F7
- Sprint 3: F8 + F9
- Sprint 4: F10 + F11
- Sprint 5: F12 + F13

## 8. Penyesuaian ticket Jira

| Ticket | Penyesuaian |
|---|---|
| LAW-3, LAW-18 | Tiga layout dan redirect per peran |
| LAW-6 | Menu Kuota Pro Bono: lihat dan edit |
| LAW-8 | Menu Verifikasi Advokat |
| LAW-11 | Menu Verifikasi Warga Pro Bono (terpisah dari LAW-8) |
| LAW-13 | Beranda warga sesuai `baselineui.md` bagian 5 |
| LAW-17 | Menu Kamus Hukum: tambah, edit, hapus |

## 9. Keputusan

Sudah ditetapkan:
- Tanpa refund. Tanpa pengalihan permintaan yang ditolak.
- Pro bono tidak membayar dan tampil ke advokat setelah validasi.
- Pembatalan oleh warga hanya sebelum bayar.
- Advokat hanya terima atau tolak. Alasan penolakan opsional (maks 200 karakter).
- Pembayaran Midtrans Snap, sandbox.

Perlu diputuskan tim:
1. Batas waktu pembayaran (usulan 24 jam). Konsultasi tak terbayar → `dibatalkan`.
2. Chat: polling (MVP) atau realtime (Reverb).
3. Penyelesai konsultasi: advokat (usulan). Penutupan otomatis: ya atau tidak.
4. Admin boleh membaca chat saat ada laporan: ya atau tidak.
5. Tabel `pembayaran`, `kamus_hukum`, `peraturan` resmi ditambah.

## 10. Revisi proposal

- FR-08, FR-10: pembayaran reguler sebelum permintaan tampil ke advokat. Advokat terima atau tolak.
- FR-11, FR-12: chat setelah advokat menerima. Daftar status: `menunggu_pembayaran`, `diajukan`, `berlangsung`, `selesai`, `ditolak`, `dibatalkan`. Pembatalan hanya sebelum bayar.
- Tambah kebijakan: tidak ada refund.
- Spesifikasi "Menanggapi Permintaan": permintaan tampil setelah pembayaran (reguler).
- Kolom "Kebutuhan Terkait" tabel PBI: FR-17 sampai FR-21 tidak ada. Perbaiki.
- Tambah PBI Pembayaran dan PBI Notifikasi (TR-06).
- Jadwal: teks "lima sprint" vs tabel dua sprint. Selaraskan.
- "Pembayaran di luar sistem" diganti Midtrans Snap (sandbox).
- Tambah kebutuhan tampilan per peran.
- Perbarui use case diagram (bagian 1 dan 2) + aktor Midtrans.