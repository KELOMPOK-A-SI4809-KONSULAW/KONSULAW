# flow_bisnis.md — Alur Bisnis Konsulaw

## Ketentuan kunci
1. Tidak ada refund.
2. Advokat hanya menerima atau menolak.
3. Permintaan reguler tampil ke advokat setelah warga membayar.
4. Pro bono tidak membayar. Tampil ke advokat setelah lolos validasi.

## 1. As-Is
- Advokat dicari lewat medsos atau rekomendasi. Kualifikasi sulit dicek.
- Konsultasi tatap muka. Kendala jarak dan biaya.
- Info pro bono, istilah hukum, dan peraturan tersebar.

## 2. To-Be

```mermaid
flowchart TD
    A([Mulai]) --> B{"Punya akun?"}
    B -- Belum --> C["Registrasi sesuai peran"]
    B -- Sudah --> D["Login"]
    C --> D
    D --> E{"Peran"}

    E -- Advokat --> F["Lengkapi profil dan upload Ijazah, BAS, KTA"]
    F --> G["Admin periksa di menu Verifikasi Advokat"]
    G --> H{"Dokumen valid?"}
    H -- Tidak --> I["Ditolak dengan alasan, advokat revisi"] --> F
    H -- Ya --> J["Terverifikasi dan tampil di direktori"]
    J --> K["Atur tarif dan Kuota Pro Bono"]

    E -- Warga --> L{"Butuh pro bono?"}
    L -- Ya --> M["Ajukan dokumen status ekonomi"]
    M --> N["Admin tetapkan di menu Verifikasi Warga Pro Bono"]
    L -- Tidak --> O
    N --> O["Cari advokat berdasarkan kasus dan wilayah"]
    O --> P["Pilih advokat, jenis layanan, isi kronologi"]
    P --> Q{"Jenis layanan"}

    Q -- Reguler --> R["Status Menunggu Pembayaran, tampil peringatan tidak ada refund"]
    R --> S["Bayar lewat Midtrans"]
    S --> T{"Pembayaran berhasil?"}
    T -- Belum --> T1["Tetap Menunggu Pembayaran"]
    T1 --> T2{"Batal atau kedaluwarsa?"}
    T2 -- Ya --> T3["Status Dibatalkan"]
    T2 -- Tidak --> S
    T -- Ya --> U["Status Diajukan, tampil di menu Konsultasi advokat"]

    Q -- ProBono --> V{"Status Pro Bono dan kuota ada?"}
    V -- Tidak --> W["Tidak bisa lanjut, pilih advokat lain atau layanan reguler"] --> O
    V -- Ya --> U

    U --> X{"Keputusan advokat"}
    X -- Tolak --> Y["Status Ditolak, tanpa refund"]
    X -- Terima --> Z["Status Berlangsung, chat aktif, kuota berkurang jika pro bono"]
    Z --> AA["Advokat menyelesaikan konsultasi"]
    AA --> AB["Warga beri rating dan ulasan"]
    AB --> AC["Rata-rata rating diperbarui"]
    AC --> AD([Selesai])
```

## 3. Alur per aktor

**Pengunjung**
- Beranda (direktori + filter), detail advokat, Kamus Hukum, Daftar Peraturan.
- Registrasi atau login.

**Warga**
1. Registrasi, login, kelola profil.
2. Opsional: ajukan verifikasi status ekonomi untuk pro bono.
3. Cari dan filter advokat, buka detail.
4. Ajukan konsultasi: layanan, kategori, kronologi.
5. Reguler: bayar dulu (peringatan tanpa refund tampil). Pro bono: langsung diajukan jika lolos validasi.
6. Tunggu keputusan advokat. Diterima: chat. Selesai: rating. Bermasalah: laporkan.

**Advokat** (tampilan terpisah)
1. Registrasi, lengkapi profil, upload dokumen, tunggu verifikasi.
2. **Beranda:** jumlah permintaan masuk dan jumlah warga yang sedang ditangani.
3. **Konsultasi:** permintaan yang sudah dibayar (reguler) atau lolos validasi (pro bono). Aksi: **Terima** atau **Tolak** (alasan opsional).
4. **Kuota Pro Bono:** lihat dan edit.
5. Chat, lalu tandai selesai.

**Admin** (tampilan terpisah)
1. **Verifikasi Advokat:** setujui atau tolak dokumen (alasan wajib jika tolak).
2. **Verifikasi Warga Pro Bono:** tetapkan Pro Bono / Reguler / Pending.
3. **Kamus Hukum:** tambah, edit, hapus (juga peraturan).
4. Kelola akun dan tindak lanjut laporan.

## 4. Status konsultasi

```mermaid
stateDiagram-v2
    [*] --> menunggu_pembayaran: reguler dibuat
    [*] --> diajukan: pro bono lolos validasi
    menunggu_pembayaran --> diajukan: pembayaran lunas
    menunggu_pembayaran --> dibatalkan: warga batal atau kedaluwarsa
    diajukan --> berlangsung: advokat terima
    diajukan --> ditolak: advokat tolak
    berlangsung --> selesai: advokat menyelesaikan
    selesai --> [*]
    ditolak --> [*]
    dibatalkan --> [*]
```

Label UI: `menunggu_pembayaran` = Menunggu Pembayaran, `diajukan` = Menunggu Tanggapan, `berlangsung` = Diterima / Berlangsung, `selesai` = Selesai, `ditolak` = Ditolak, `dibatalkan` = Dibatalkan.

## 5. Aturan bisnis

- Advokat tampil di direktori jika Terverifikasi, akun aktif, dan `tersedia`.
- Reguler: permintaan tampil ke advokat setelah pembayaran `lunas` (dari webhook Midtrans, bukan callback browser).
- Pro bono: syarat status ekonomi Pro Bono dan kuota advokat tersisa.
- Kuota berkurang saat advokat menerima. Tidak ada pengembalian kuota.
- Warga membatalkan hanya sebelum bayar.
- Tidak ada refund, termasuk saat advokat menolak. Tidak ada pengalihan permintaan. Peringatan wajib tampil sebelum bayar.
- Chat dibuka setelah advokat menerima. Akses hanya dua pihak.
- Rating 1-5, satu per konsultasi, setelah Selesai.
- Verifikasi dokumen, keputusan kasus, dan penanganan laporan dilakukan manual.

## 6. Batasan
- Bukan pengganti advokat. Tidak menjamin hasil perkara.
- Tidak mencakup persidangan dan pengajuan dokumen ke pengadilan.
- Status verifikasi bukan pengesahan resmi pemerintah atau organisasi advokat.
- Midtrans mode Sandbox (tanpa uang sungguhan).

## 7. Risiko
Warga dapat membayar lalu ditolak tanpa pengembalian. Mitigasi: notice sebelum bayar, advokat yang penuh menonaktifkan `tersedia`.