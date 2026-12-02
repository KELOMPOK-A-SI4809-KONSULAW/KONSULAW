# baselineui.md — Baseline UI Konsulaw (Soft Editorial)

Stack: Laravel Blade + Tailwind CSS. Mobile-first, lalu desktop.
Gaya: editorial. Serif besar, latar ivory, merah vermilion, ruang kosong lega.
Tiga tampilan berbeda: warga, advokat, admin.

## 1. Prinsip
1. Teks sedikit. Satu kalimat cukup.
2. Merah hanya untuk aksi, penekanan, state aktif.
3. Pemisah pakai garis tipis, bukan bayangan berat.
4. Status selalu ikon + teks + warna.
5. Tanpa blur berat dan animasi besar.

## 2. Design Tokens

### Warna

| Token | Hex | Fungsi |
|---|---|---|
| `ivory` | `#FAF6EF` | Latar halaman |
| `paper` | `#FFFFFF` | Kartu, input |
| `ink` | `#1A1412` | Teks utama |
| `ink-soft` | `#6B5E57` | Teks sekunder (±5.7:1 di atas ivory) |
| `line` | `#E7DED2` | Garis, border |
| `accent` | `#C8321E` | Tombol utama, penekanan, state aktif (putih di atasnya ±5.3:1) |
| `accent-dark` | `#9E2415` | Hover, pressed |
| `accent-soft` | `#FBE3DC` | Chip aktif, focus ring |
| `glow` | `#F2542D` | Gradien header beranda warga (hanya di sana) |
| `navy` | `#1E2A5E` | Penanda tampilan advokat |
| `dark` | `#1A1412` | Bottom nav, sidebar admin, footer |

### Status

| Token | Hex | Pakai |
|---|---|---|
| `success` | `#15803D` | Terverifikasi, Selesai, Lunas |
| `info` | `#1D4ED8` | Berlangsung |
| `warning` | `#B45309` | Pending, Menunggu |
| `danger` | `#8A1538` | Ditolak, error (outline + ikon) |
| `neutral` | `#6B7280` | Dibatalkan, kedaluwarsa, nonaktif |

| Nilai | Label | Gaya |
|---|---|---|
| `menunggu_pembayaran` | Menunggu Pembayaran | warning + ikon kartu |
| `diajukan` | Menunggu Tanggapan | warning + ikon jam |
| `berlangsung` | Diterima / Berlangsung | info + ikon chat |
| `selesai` | Selesai | success + ikon centang |
| `ditolak` | Ditolak | danger outline + ikon silang |
| `dibatalkan` | Dibatalkan | neutral |
| pembayaran `pending / lunas / gagal / kedaluwarsa` | Menunggu / Lunas / Gagal / Kedaluwarsa | warning / success / danger / neutral |
| advokat `pending / terverifikasi / ditolak` | Menunggu / Terverifikasi / Ditolak | warning / success / danger |
| ekonomi `pro_bono / reguler / pending` | Pro Bono / Reguler / Menunggu | `accent-soft` / neutral / warning |

### Tipografi
- Judul: **Fraunces**. Isi dan UI: **Plus Jakarta Sans**.
- Muat: `family=Fraunces:opsz,wght@9..144,500..800&family=Plus+Jakarta+Sans:wght@400;500;600;700`. Fallback: `Georgia`, `system-ui`.

| Level | Mobile | Desktop | Font |
|---|---|---|---|
| H1 | 30px | 52px | Fraunces 700, line-height 1.05, letter-spacing -0.02em |
| H2 | 22px | 32px | Fraunces 600 |
| H3 | 18px | 20px | Fraunces 600 |
| Body | 15px | 16px | Jakarta 400, line-height 1.55 |
| Label, chip | 12-13px | 13px | Jakarta 600 |
| Angka besar | 36px | 48px | Fraunces 700 (`accent` warga, `navy` advokat) |

Kata penekanan di judul: *italic* Fraunces + `accent`.

### Bentuk
- Radius kartu / gambar / input / chip dan tombol: 20 / 16 / 14 / 999 px.
- Spasi: 4, 8, 12, 16, 24, 32, 48, 64 px. Padding halaman: 16px mobile, 32px desktop.
- Bayangan kartu: `0 1px 0 rgba(26,20,18,.04)`. Bayangan tombol utama: `0 6px 16px rgba(200,50,30,.25)`.

## 3. Tailwind

```js
// tailwind.config.js
export default {
  content: ['./resources/**/*.blade.php', './resources/**/*.js'],
  theme: {
    extend: {
      fontFamily: {
        display: ['Fraunces', 'Georgia', 'serif'],
        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
      },
      colors: {
        ivory: '#FAF6EF', ink: '#1A1412', 'ink-soft': '#6B5E57', line: '#E7DED2',
        accent: { DEFAULT: '#C8321E', dark: '#9E2415', soft: '#FBE3DC' },
        glow: '#F2542D', navy: '#1E2A5E', dark: '#1A1412',
        success: '#15803D', info: '#1D4ED8', warning: '#B45309', danger: '#8A1538',
      },
      borderRadius: { card: '20px', img: '16px', input: '14px' },
      boxShadow: {
        card: '0 1px 0 rgba(26,20,18,.04)',
        btn: '0 6px 16px rgba(200,50,30,.25)',
      },
    },
  },
}
```

```css
/* resources/css/app.css */
body { @apply bg-ivory text-ink font-sans min-h-dvh; }
h1, h2, h3 { @apply font-display; }
.em { @apply italic text-accent; }
.header-glow { background: linear-gradient(180deg, rgba(242,84,45,.22), rgba(250,246,239,0)); }
```

## 4. Tampilan per peran

| Aspek | Warga (+ pengunjung) | Advokat | Admin |
|---|---|---|---|
| Layout | `layouts/warga` | `layouts/advokat` | `layouts/admin` |
| Karakter | Lega, editorial | Ruang kerja ringkas | Padat |
| Nav mobile | Bottom nav | Bottom nav | Hamburger |
| Nav desktop | Top bar | Sidebar ramping | Sidebar `dark` |
| Penanda peran | Tidak ada | Chip "Advokat" (`navy`) | Chip "Admin" (`dark`) |
| Redirect login | `/` | `/advokat` | `/admin` |

### Warga
Nav: **Beranda, Konsultasi, Kamus, Akun**.

### Advokat
Nav: **Beranda, Konsultasi, Kuota Pro Bono, Profil**. Lonceng notifikasi di top bar.
- **Beranda:** banner status verifikasi (jika belum Terverifikasi), dua kartu statistik (**Permintaan Masuk**, **Warga Sedang Ditangani**, masing-masing menaut ke Konsultasi), ringkasan kuota + "Atur kuota", 5 permintaan terbaru.
- **Konsultasi:** tab Permintaan Masuk | Berlangsung | Selesai | Ditolak. Permintaan Masuk hanya berisi reguler yang sudah dibayar dan pro bono yang lolos validasi. Detail: kategori, badge layanan, kronologi. Aksi: **Terima** (utama), **Tolak** (sekunder, alasan opsional maks 200 karakter). Setelah diterima: chat + tombol **Selesaikan Konsultasi**.
- **Kuota Pro Bono:** angka Total, Terpakai, Sisa. Form edit Total (tidak boleh di bawah Terpakai).
- **Profil:** profil profesional, tarif, bidang, wilayah, toggle ketersediaan, dokumen verifikasi + catatan admin.

### Admin
Sidebar: **Dashboard, Verifikasi Advokat, Verifikasi Warga Pro Bono, Kamus Hukum, Peraturan, Pengguna dan Laporan, Transaksi (opsional)**.

| Menu | Isi |
|---|---|
| Dashboard | Angka: advokat menunggu verifikasi, warga pro bono menunggu, laporan baru, pembayaran lunas hari ini. Menaut ke menunya |
| Verifikasi Advokat | Antrean, preview Ijazah/BAS/KTA, Setujui atau Tolak (alasan wajib) |
| Verifikasi Warga Pro Bono | Antrean, preview dokumen ekonomi, tetapkan Pro Bono / Reguler / Pending + catatan |
| Kamus Hukum | Daftar, cari, tambah, edit, hapus istilah |
| Peraturan | Daftar, tambah, edit, hapus (ringkasan awam + PDF) |
| Pengguna dan Laporan | Nonaktifkan akun, tindak lanjut laporan |
| Transaksi | Daftar pembayaran, read-only |

Tabel rapat, garis `line`, filter status di atas, aksi di kolom kanan. Mobile: tabel jadi kartu.

## 5. Beranda warga

1. Top bar: logo, Masuk / Daftar.
2. Header + filter (`header-glow`): H1 "Cari advokat sesuai *kasus* Anda", chip kasus (dari `bidang_hukum`, "Semua" di awal), filter wilayah, toggle "Pro bono tersedia", urutkan.
3. Card advokat (grid, pagination).
4. Panduan singkat: 01 Pilih advokat sesuai kasus. 02 Ajukan konsultasi (layanan reguler dibayar di awal). 03 Chat setelah advokat menerima.
5. Tentang ringkas: "Konsulaw menghubungkan warga dengan advokat terverifikasi. Informasi di sini bersifat edukasi dan bukan pengganti konsultasi advokat."

Filter lewat query string. Hasil kosong: "Belum ada advokat untuk kasus ini" + tombol "Reset filter".

## 6. Card advokat

| Bagian | Spesifikasi |
|---|---|
| Foto | Persegi atau 4:5, radius 16px. Fallback: inisial (serif, latar `accent-soft`) |
| Nama | Fraunces 18px |
| Badge | Terverifikasi (selalu), Pro Bono (jika sisa kuota > 0) |
| Bidang | Maks 2 chip + "+n" |
| Wilayah | Satu baris + ikon pin |
| Rating | Bintang + angka + jumlah ulasan. "Belum ada ulasan" jika 0 |
| Tarif | "Rp xx / sesi" |
| Aksi | **Lihat Profil** |
| Gaya | `paper`, border `line`, radius 20px |

Grid: 1 kolom mobile, 2 (`md`), 3 (`lg`).

## 7. Komponen

| Komponen | Spesifikasi |
|---|---|
| Button utama | `accent`, teks putih 700, pill, tinggi min 48px |
| Button sekunder | Border `line`, latar `paper` |
| Button bahaya | Outline `danger` + ikon |
| Chip filter | Pill 36px. Aktif = `accent` |
| Input | Radius 14px, tinggi min 48px, border `line`, focus ring 3px `accent-soft`, label di atas |
| Kartu statistik | `paper`, border `line`, angka serif besar, tautan di bawah |
| Notice pembayaran | Kotak border `warning` + ikon. Teks: "Pembayaran tidak dapat dikembalikan. Advokat dapat menerima atau menolak permintaan Anda." Wajib tampil sebelum tombol Bayar |
| Bottom nav | Floating, `dark`, item aktif `accent`, 4 item |
| Sidebar | Admin: `dark`. Advokat (desktop): ramping, item aktif `navy` |
| Modal | Konfirmasi tolak, selesaikan, hapus |
| Empty state | Ikon garis + 1 kalimat + 1 tombol |
| Skeleton | Card advokat, chat |
| Ikon | Lucide atau Heroicons. Tanpa emoji |

## 8. Halaman warga

- Detail advokat: profil, tarif, kuota pro bono, ulasan, tombol Ajukan Konsultasi.
- Form konsultasi: layanan, kategori, kronologi. Reguler: tarif + notice + "Lanjut ke Pembayaran".
- Pembayaran: tarif, notice, tombol bayar (Snap), status.
- Konsultasi: daftar dan detail, badge status, tombol bayar (jika `menunggu_pembayaran`), chat, ulasan, laporkan. Chat terkunci selain `berlangsung`.
- Status ekonomi: status, upload dokumen, catatan admin.
- Kamus dan peraturan: pencarian, ringkasan awam, unduh PDF.
- Auth: registrasi (pilih peran), login, lupa sandi.

## 9. Teks dan aksesibilitas
- Bahasa Indonesia awam. Sapaan "Anda". Tombol berupa kata kerja.
- Pesan error: masalah + tindakan.
- Tanpa angka palsu. Pakai angka dinamis dari database.
- Disclaimer di beranda dan form konsultasi: informasi edukasi, bukan pengganti konsultasi advokat, verifikasi bukan pengesahan resmi.
- Penolakan ke warga: "Advokat belum dapat menerima permintaan ini." + alasan (jika diisi) + tautan "Cari advokat lain".
- Kontras teks minimal 4.5:1. Target sentuh minimal 44x44px. Focus ring terlihat. Setiap input punya `<label>`. Error dibacakan (`aria-live`). Hormati `prefers-reduced-motion`.
- Uji: 2 HP, 1 tablet, 1 desktop, 2 browser. Muat beranda < 3 detik.

## 10. Struktur Blade

```
resources/views/
  layouts/        warga  advokat  admin
  beranda.blade.php
  advokat/        beranda  konsultasi/(index,show)  kuota  profil
  admin/          dashboard  verifikasi-advokat  verifikasi-pro-bono  kamus  peraturan  pengguna  laporan  transaksi
  components/     top-bar  filter-kasus  advokat-card  panduan-singkat  tentang-ringkas
                  badge-status  notice-pembayaran  stat-card  bottom-nav  sidebar
```

## 11. Checklist merge
- [ ] Token Tailwind dipakai, tanpa hex liar
- [ ] Judul `font-display`, isi sans
- [ ] Layout sesuai peran + penanda peran
- [ ] Menu advokat: Beranda, Konsultasi, Kuota Pro Bono, Profil
- [ ] Menu admin memuat Verifikasi Advokat, Verifikasi Warga Pro Bono, Kamus Hukum
- [ ] `menunggu_pembayaran` tidak tampil di akun advokat
- [ ] Notice pembayaran tampil sebelum tombol bayar
- [ ] Badge status sesuai tabel
- [ ] State loading, kosong, error ada
- [ ] Responsif 360 / 768 / 1280px, kontras 4.5:1
- [ ] Tanpa emoji dan angka palsu