# erd.md — ERD Konsulaw

Sumber: Proposal (13 tabel). Kolom = usulan, cocokkan dengan gambar ERD proposal.
Tabel di luar 13 proposal: `pembayaran`, `kamus_hukum`, `peraturan` **[TAMBAHAN]**.
Tidak ada tabel atau kolom refund.
Konvensi: "warga" = `users.role = masyarakat`.

## Diagram

```mermaid
erDiagram
    wilayah ||--o{ users : "domisili"
    wilayah ||--o{ advokat_wilayah : ""
    wilayah ||--o{ wilayah : "parent"
    users ||--o| profil_advokat : "punya"
    users ||--o{ verifikasi_ekonomi : "mengajukan"
    users ||--o{ notifikasi : "menerima"
    users ||--o{ konsultasi : "masyarakat"
    users ||--o{ konsultasi : "advokat"
    users ||--o{ pesan_konsultasi : "mengirim"
    users ||--o{ laporan : "melapor"
    users ||--o{ kamus_hukum : "dibuat admin"
    users ||--o{ peraturan : "dibuat admin"
    profil_advokat ||--o{ dokumen_advokat : "punya"
    profil_advokat ||--o{ advokat_bidang : ""
    profil_advokat ||--o{ advokat_wilayah : ""
    bidang_hukum ||--o{ advokat_bidang : ""
    bidang_hukum ||--o{ konsultasi : "kategori"
    bidang_hukum ||--o{ peraturan : "kategori"
    konsultasi ||--o{ pembayaran : "dibayar lewat"
    konsultasi ||--o{ pesan_konsultasi : "berisi"
    konsultasi ||--o| ulasan : "dinilai"

    users {
        bigint id PK
        string nama
        string email UK
        string no_hp
        string password
        string nik
        string alamat
        string foto_profil
        enum role "masyarakat|advokat|admin"
        enum status_akun "aktif|nonaktif|pending"
        enum status_ekonomi "reguler|pro_bono|pending"
        bigint wilayah_id FK
    }
    wilayah {
        bigint id PK
        string nama
        enum tingkat "provinsi|kota|kecamatan|desa"
        bigint parent_id FK
    }
    verifikasi_ekonomi {
        bigint id PK
        bigint user_id FK
        string dokumen
        enum status "pending|pro_bono|reguler"
        text catatan_admin
        bigint diperiksa_oleh FK
    }
    notifikasi {
        bigint id PK
        bigint user_id FK
        string tipe
        string judul
        text isi
        string tautan
        timestamp dibaca_pada
    }
    profil_advokat {
        bigint id PK
        bigint user_id FK
        string no_kta
        string no_bas
        string no_lisensi
        text pengalaman
        int tahun_mulai_praktik
        text biografi
        string nama_organisasi
        int tarif_konsultasi
        int kuota_probono "total kuota"
        int kuota_terpakai
        boolean tersedia
        enum status_verifikasi "belum_diajukan|pending|terverifikasi|ditolak"
        decimal rating_rata
    }
    dokumen_advokat {
        bigint id PK
        bigint profil_advokat_id FK
        enum jenis "KTA|BAS|Ijazah"
        string file
        enum status "pending|valid|tidak_valid"
        text catatan_admin
    }
    bidang_hukum {
        bigint id PK
        string nama
        text deskripsi
    }
    advokat_bidang {
        bigint profil_advokat_id FK
        bigint bidang_id FK
    }
    advokat_wilayah {
        bigint profil_advokat_id FK
        bigint wilayah_id FK
    }
    konsultasi {
        bigint id PK
        bigint masyarakat_id FK
        bigint advokat_id FK
        bigint bidang_id FK
        enum jenis_layanan "reguler|pro_bono"
        string judul
        text kronologi
        text pertanyaan_hukum
        text lampiran "JSON berkas yang diunggah"
        int tarif "snapshot, 0 untuk pro bono"
        enum status "menunggu_pembayaran|diajukan|berlangsung|selesai|ditolak|dibatalkan"
        string alasan_penolakan "opsional"
        timestamp diterima_at
        timestamp selesai_at
        timestamp dibatalkan_at
        timestamp batas_bayar
    }
    pembayaran {
        bigint id PK
        bigint konsultasi_id FK
        string order_id UK
        int gross_amount
        string snap_token
        enum status "pending|lunas|gagal|kedaluwarsa|dibatalkan"
        string payment_type
        string transaction_id
        string fraud_status
        json raw_notification
        timestamp paid_at
        timestamp expired_at
    }
    pesan_konsultasi {
        bigint id PK
        bigint konsultasi_id FK
        bigint pengirim_id FK
        text isi
        string lampiran
        timestamp created_at
    }
    ulasan {
        bigint id PK
        bigint konsultasi_id FK
        bigint masyarakat_id FK
        bigint advokat_id FK
        tinyint rating "1-5"
        text komentar
        enum status_moderasi "pending|disetujui|ditolak"
    }
    laporan {
        bigint id PK
        bigint pelapor_id FK
        string target_tipe "advokat|layanan|ulasan"
        bigint target_id
        text alasan
        enum status "baru|diproses|selesai"
        bigint ditangani_oleh FK
    }
    kamus_hukum {
        bigint id PK
        string istilah UK
        text arti_awam
        text contoh
        bigint dibuat_oleh FK
    }
    peraturan {
        bigint id PK
        string judul
        string nomor_tahun
        bigint bidang_hukum_id FK
        text ringkasan_awam
        string file_pdf_path
        bigint dibuat_oleh FK
    }
```

## Fungsi tabel

- `users`: semua pengguna. `status_akun = nonaktif` memblokir login dan menyembunyikan advokat dari direktori.
- `verifikasi_ekonomi`: pengajuan warga untuk pro bono. Tanpa record = Reguler.
- `profil_advokat`: KTA, BAS, tarif, kuota pro bono (total, terpakai), `tersedia`, status verifikasi, rata-rata rating.
- `konsultasi`: pengajuan warga ke advokat. Reguler lahir `menunggu_pembayaran`. Pro bono lahir `diajukan`.
- `pembayaran`: percobaan bayar Midtrans per konsultasi reguler. Maksimal satu `lunas`.
- `ulasan`: rating 1-5, satu per konsultasi.
- `notifikasi`: `tautan` = tujuan saat diklik; `dibaca_pada` kosong berarti belum dibaca.
- `kamus_hukum`, `peraturan`: konten edukasi yang dikelola admin.
- Lainnya: referensi dan pivot N:M.

## Aturan data

- Reguler: `konsultasi` = `menunggu_pembayaran` + `pembayaran` `pending`. Jadi `diajukan` (tampil ke advokat) hanya setelah `pembayaran.status = lunas`.
- Pro bono: syarat status ekonomi efektif `pro_bono` dan `kuota_probono - kuota_terpakai > 0`. Lolos = `diajukan`. Tanpa record `pembayaran`.
- `kuota_terpakai` bertambah saat advokat menerima pro bono (`DB::transaction` + `lockForUpdate()`). Tidak pernah dikurangi.
- Warga membatalkan hanya saat `menunggu_pembayaran`. Setelah `diajukan`: tidak ada pembatalan, tidak ada refund.
- `pembayaran.gross_amount = konsultasi.tarif`, dibaca di server.
- `ulasan.konsultasi_id` UNIQUE, hanya jika `selesai`.
- Satu pasangan warga-advokat maksimal satu konsultasi aktif (`menunggu_pembayaran`, `diajukan`, `berlangsung`).
- `pesan_konsultasi` hanya dibuat saat `berlangsung`.
- `kuota_probono >= kuota_terpakai` saat diedit.
- Pivot memakai composite unique.

## Query turunan (beranda advokat)

| Angka | Definisi |
|---|---|
| Permintaan Masuk | `COUNT(konsultasi)`: `advokat_id = me`, `status = 'diajukan'` |
| Warga Sedang Ditangani | `COUNT(DISTINCT masyarakat_id)`: `advokat_id = me`, `status = 'berlangsung'` |
| Sisa Kuota | `kuota_probono - kuota_terpakai` |

Indeks: `konsultasi (advokat_id, status)`, `konsultasi (masyarakat_id, status)`, `pembayaran (konsultasi_id, status)`.

## Catatan
- `pembayaran`, `kamus_hukum`, `peraturan` belum ada di 13 tabel proposal. Revisi proposal.
- Reset kuota: Laravel Scheduler tiap tanggal 1 (`Asia/Jakarta`).
