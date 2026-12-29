# pelaporan.md — Prompt: Pelaporan oleh Masyarakat + Feature Test Pelaporan & Middleware Akun

> Cara pakai: taruh file ini di `docs/`, lalu tempel seluruh isinya ke AI coding agent yang punya akses ke repo. Kerjakan per fase, jangan sekaligus.
> Isi bagian "Kondisi kode saat ini" berasal dari membaca snapshot `KONSULAW-master` (aplikasi belum dijalankan). AI wajib memverifikasinya di Fase 0, karena tim terus mengubah kode.

## Peran
Kamu adalah senior Laravel developer. Kerjakan dua fitur pada proyek **Konsulaw**:

**Fitur 1: Pelaporan oleh Masyarakat.** Antarmuka dan logika agar masyarakat dapat melaporkan profil advokat, layanan, atau ulasan yang melanggar ketentuan.
1. Tombol dan modal pop-up "Laporkan" di halaman detail advokat dan halaman ruang konsultasi.
2. `LaporanController.php` menangani `POST /laporan` dengan validasi ketat (wajib `target_tipe` dan alasan lapor).
3. Pencegahan duplikasi (spam): satu pengguna tidak bisa melaporkan target yang sama berkali-kali.
4. Laporan yang masuk otomatis mengirim notifikasi kepada Admin.

**Fitur 2: Feature Test Pelaporan & Middleware Akun (PHPUnit).**
1. Test case untuk pembuatan laporan oleh warga dan penyelesaian laporan oleh admin.
2. Test case yang memastikan middleware `EnsureUserIsActive` benar-benar memblokir akun nonaktif (gagal login dan profil hilang dari direktori publik).

Sisi admin (antrean dan tindak lanjut laporan) **sudah dibuat tim**. Tugasmu melengkapi sisi warga dan menambah test, bukan menulis ulang yang sudah ada.

## Cara kerja (wajib)
1. **Fase 0, tanpa kode:** baca semua file yang disebut di bawah, jalankan `php artisan test` untuk baseline, lalu laporkan hasil audit dan usulan jawaban untuk "Keputusan yang harus dikonfirmasi". **Berhenti dan tunggu konfirmasi saya.**
2. Kerjakan Fase 1 sampai 5 satu per satu. Di akhir tiap fase: daftar file yang berubah, cara mengujinya, lalu **berhenti** untuk saya review. Satu fase = satu commit kecil (contoh: `feat(pelaporan): endpoint POST /laporan dan pencegahan duplikat`).
3. Jika ada ambiguitas yang menghalangi, tanyakan sebelum menulis kode. Jangan mengarang kolom, route, atau class yang tidak ada. Ikuti pola kode yang sudah ada (Service Layer di `app/Services`, istilah dan pesan berbahasa Indonesia).

## Aturan database (wajib)
Baca `DB_HOST` di `.env` sebelum menjalankan perintah yang menyentuh database dan laporkan ke saya.
- Jika `DB_HOST` bukan localhost: jangan jalankan `migrate:fresh`, `migrate:reset`, `migrate:rollback`, `db:wipe`, `db:seed`, atau `--seed`. `migrate` hanya dengan persetujuan eksplisit saya.
- `php artisan test` aman karena `phpunit.xml` memakai SQLite `:memory:`.
- Jangan membaca, menampilkan, atau menyalin isi `.env` (terutama `DB_PASSWORD`).
- Jangan menyentuh atau meng-commit file `SI4809_PPL_A` di root repo (file database SQLite).
- Migration baru (jika perlu) harus aman di MySQL **dan** SQLite, tanpa SQL mentah khusus satu driver, dan tidak boleh mengedit migration lama.

## Dokumen acuan (baca dulu)
| File | Isi yang relevan |
|---|---|
| `docs/skenario_alur.md` | **S12** (laporan dan nonaktifkan akun), tabel notifikasi (baris "Laporan baru" dan "Laporan ditindaklanjuti"), risiko "akun dinonaktifkan saat sesi aktif", baris middleware `aktif` |
| `docs/alurpengembangan.md` | UC-18, UC-28, UC-29, fase F12 |
| `docs/flowbisnis.md` | aturan "penanganan laporan dilakukan manual", batasan layanan |
| `docs/erd.md` | tabel `laporan` (`target_tipe` advokat\|layanan\|ulasan, `status` baru\|diproses\|selesai) |
| `docs/baselineui.md` | token Tailwind, modal, bagian 12 (checklist merge) |
| `docs/hasil-pengujian-blackbox.md` | baris FR-15 (sisi warga tercatat masih backlog) dan daftar suite test |
| `docs/progres-audit.md` | baseline test (98 lulus, 1 gagal pra-ada) |

### File kode yang menjadi titik awal
`app/Http/Controllers/LaporanController.php`, `app/Http/Controllers/Admin/ModerasiController.php`, `app/Services/ModerasiService.php`, `app/Services/NotifikasiService.php`, `app/Models/{Laporan,Notifikasi,Ulasan,User,Konsultasi,ProfilAdvokat}.php`, `app/Http/Middleware/EnsureUserIsActive.php`, `bootstrap/app.php`, `routes/web.php`, `app/Policies/KonsultasiPolicy.php`, `app/Providers/AppServiceProvider.php`, `resources/views/advokat/show.blade.php`, `resources/views/konsultasi/{show,chat}.blade.php`, `resources/views/admin/laporan/index.blade.php`, `resources/views/admin/verifikasi/show.blade.php` (contoh pola modal), `resources/views/components/*`, `database/factories/UserFactory.php`, dan test yang sudah ada: `ModerasiLaporanAdminTest`, `AuthTest`, `AuditKeamananIdorTest`, `AdminDashboardStatusAkunTest`, `DirektoriAdvokatTest`.

## Kondisi kode saat ini (audit awal, verifikasi di Fase 0)

| # | Temuan | Lokasi |
|---|---|---|
| 1 | `LaporanController.php` **kosong (0 byte)** dan **route `POST /laporan` belum ada**. Jangan tertukar dengan `Admin\ModerasiController` yang sudah jalan. | `app/Http/Controllers/LaporanController.php`, `routes/web.php` |
| 2 | **Tidak ada tombol atau modal "Laporkan"** di view warga mana pun. Kata "laporan" hanya muncul di navigasi admin. | `advokat/show`, `konsultasi/show`, `konsultasi/chat` |
| 3 | Belum ada Form Request, Service, atau Policy untuk pelaporan. Pola proyek: logika di `app/Services` (contoh `ModerasiService`, `NotifikasiService`). | `app/Services` |
| 4 | **Tidak ada notifikasi "Laporan baru" ke admin.** `NotifikasiService::kirim()` sudah ada dan generik. Tipe `laporan_ditindaklanjuti` ditulis sebagai string literal di `ModerasiService`, dan `Notifikasi` hanya punya konstanta tipe verifikasi. | `NotifikasiService`, `Notifikasi` |
| 5 | **Tidak ada pencegahan duplikat.** Tabel `laporan` tanpa unique/index untuk pelapor+target. `Laporan` memakai `HasFactory` tetapi `LaporanFactory` belum ada. | migration `2026_11_08_000009`, `database/factories` |
| 6 | **Kontrak `target_id` (jangan diubah, dipakai `ModerasiService` dan test admin):** `advokat` = `profil_advokat.id`, `layanan` = `konsultasi.id`, `ulasan` = `ulasan.id`. | `Laporan::resolveTarget()` |
| 7 | Status laporan final: `baru`, `diproses`, `selesai` (migration `2026_12_03_090000` mengonversi nilai lama `pending`/`diselesaikan`). Laporan baru harus dibuat dengan `status = baru`. | `Laporan::STATUSES` |
| 8 | Middleware `EnsureUserIsActive` (alias `aktif`) sudah dipasang di grup route terautentikasi dan beberapa route publik. Test-nya **sudah ada tetapi tersebar** di `AuthTest` (login nonaktif), `AuditKeamananIdorTest` (sesi, rute, direktori), `AdminDashboardStatusAkunTest` (login dan sesi). Belum ada file test khusus middleware, dan belum ada test untuk `POST /laporan`. | `tests/Feature` |
| 9 | Test admin untuk laporan sudah ada (`ModerasiLaporanAdminTest`, 6 test: otorisasi, filter, tindak lanjut + notifikasi pelapor, moderasi ulasan). Test **pembuatan laporan oleh warga** dan **alur lengkap warga → admin selesai** belum ada. | `tests/Feature` |
| 10 | Baseline menurut `docs/progres-audit.md`: 98 lulus, 1 gagal pra-ada (`AlignWorkflowsMigrationTest > index pembayaran unik konsultasi dan idempoten`, constraint `pembayaran.status` di SQLite). **Jangan diperbaiki tanpa izin**; catat saja. | `AlignWorkflowsMigrationTest` |
| 11 | Pertanyaan yang harus dijawab dari kode: dari mana `advokat/show` mengambil `$ulasanList`, dan apakah hanya ulasan berstatus tampil publik (`disetujui`) yang ditampilkan? Tombol laporkan hanya boleh muncul pada ulasan yang memang tampil. | `AdvokatController::show`, `AdvokatDirectoryService` |

## Keputusan yang harus dikonfirmasi (jawab di Fase 0, default = usulan)
| # | Keputusan | Default |
|---|---|---|
| D1 | Validasi | `target_tipe` required, `in:advokat,layanan,ulasan` (ambil dari `Laporan::TARGET_TIPES`). `target_id` required, integer, min 1. `alasan` required, string, **min 20, maks 1000** (sesuai S12), di-trim. Pesan error Indonesia. Pakai `StoreLaporanRequest` (FormRequest). |
| D2 | Siapa boleh melapor | Hanya peran `masyarakat` dan akun aktif (`auth` + `aktif` + `role:masyarakat`). Tamu diarahkan ke login. Advokat dan admin mendapat 403. |
| D3 | Aturan per target | **advokat:** profil `terverifikasi`, akun aktif, tersedia (sama dengan yang tampil publik), selain itu 404. **layanan:** hanya konsultasi milik pelapor (`masyarakat_id` = pelapor), selain itu 403. **ulasan:** hanya ulasan yang tampil publik, dan bukan ulasan tulisan pelapor sendiri (422). Target tidak ada: 404. |
| D4 | Duplikasi | Satu laporan **aktif** (`baru` atau `diproses`) per kombinasi pelapor + `target_tipe` + `target_id`. Laporan kedua ditolak dengan pesan jelas (422). Setelah laporan `selesai`, pelapor boleh melapor lagi. Pelapor lain boleh melapor target yang sama. Pengecekan di dalam `DB::transaction` dengan kunci (misalnya `lockForUpdate` pada baris pelapor) supaya dua klik cepat tidak lolos. Opsional: migration indeks `(pelapor_id, target_tipe, target_id, status)`. |
| D5 | Throttle | `RateLimiter::for('laporan', ...)` maks. 10 laporan per jam per pengguna, dipasang di route `POST /laporan`. |
| D6 | Notifikasi admin | Ke **semua admin berstatus aktif**, tipe `laporan_baru`, judul "Laporan Baru Masuk", isi memuat jenis target saja (tanpa isi alasan dan tanpa data pribadi), tautan ke `admin.laporan.index` dengan `status=baru`. Tambahkan konstanta tipe di `Notifikasi` dan method di `NotifikasiService`. Rapikan `laporan_ditindaklanjuti` menjadi konstanta juga (tanpa mengubah nilainya). Laporan **dan** notifikasi disimpan dalam satu transaksi. Tidak ada admin aktif: laporan tetap tersimpan. |
| D7 | Implementasi modal | Satu modal per halaman sebagai komponen Blade `components/modal-laporan.blade.php`, JavaScript biasa (proyek tidak memakai Alpine), mengikuti pola modal di `admin/verifikasi/show`. Tombol membawa `data-lapor-tipe`, `data-lapor-id`, `data-lapor-label`. |
| D8 | Penempatan tombol | `advokat/show`: tombol "Laporkan Profil" dan tombol "Laporkan" di setiap ulasan. `konsultasi/show` dan `konsultasi/chat`: "Laporkan Layanan". Hanya tampil untuk warga yang login. Jika sudah punya laporan aktif untuk target itu: tombol nonaktif bertulisan "Sudah dilaporkan" (ambil dalam satu query, tanpa N+1). |
| D9 | Struktur test | File baru `PelaporanWargaTest` dan `EnsureUserIsActiveTest`. Test lama **tidak diubah atau dihapus**. File baru memberi jejak eksplisit untuk poin penilaian dan menutup celah. Boleh menambah `LaporanFactory`. Ikuti pola helper `buatWarga`/`buatAdvokat` yang dipakai test lama. |

## Lingkup per fase

### Fase 1 — Backend pelaporan (Fitur 1, poin 2, 3, 4)
- `StoreLaporanRequest`, `LaporanService::buat(User $pelapor, array $data): Laporan`, dan `LaporanController@store` yang tipis (controller hanya memanggil service). Isi `LaporanController.php` yang kosong, jangan membuat controller baru dengan nama lain.
- Route `POST /laporan` bernama `laporan.store` di grup `auth` + `aktif`, dengan `role:masyarakat` dan throttle D5.
- `pelapor_id` selalu dari `auth()->id()`, `status` selalu `baru`, `ditangani_oleh` selalu `null`. Input `pelapor_id`, `status`, `ditangani_oleh` dari klien **diabaikan** (hindari mass assignment).
- Aturan D3 dan D4 di service. Respons error: redirect kembali dengan error bag dan `old()` agar modal terbuka lagi di UI. Sukses: redirect kembali dengan flash "Laporan Anda telah dikirim dan akan ditinjau tim administrator."
- Notifikasi admin sesuai D6.

### Fase 2 — UI modal dan tombol (Fitur 1, poin 1)
- Komponen modal (D7) dan penempatan tombol (D8). Isi modal: judul "Laporkan {label}", penjelasan singkat bahwa laporan ditinjau manual oleh admin dan laporan palsu dapat ditindak, textarea alasan dengan penghitung karakter (min 20, maks 1000), tombol Batal dan Kirim Laporan dengan state memuat dan nonaktif ganda.
- Aksesibilitas: `role="dialog"`, `aria-modal="true"`, `aria-labelledby`, tutup dengan Esc, klik latar, dan tombol Batal, fokus masuk ke textarea lalu kembali ke tombol pemicu. Target sentuh min. 44px, kontras 4.5:1, ikon garis (bukan emoji). Status "Sudah dilaporkan" memakai ikon + teks.
- Jika server mengembalikan error validasi, modal terbuka otomatis dengan pesan dan isian lama.
- Responsif 360px, 768px, 1280px. Semua teks pengguna di-escape (`{{ }}`). Periksa juga bahwa `admin/laporan/index` menampilkan `alasan` dengan escaping.

### Fase 3 — Test Pelaporan (Fitur 2, poin 1)
Berkas `tests/Feature/PelaporanWargaTest.php` (`RefreshDatabase`). Minimal mencakup:
- Warga berhasil melapor advokat, layanan, dan ulasan: laporan tersimpan (`status = baru`, `pelapor_id` benar, `target_id` sesuai kontrak #6), redirect dengan flash sukses.
- Validasi: `target_tipe` kosong/tidak dikenal, `target_id` kosong/bukan angka, `alasan` kosong/19 karakter/1001 karakter. Tidak ada laporan tersimpan, error pada field yang benar.
- Mass assignment: `status=selesai`, `pelapor_id` orang lain, `ditangani_oleh` dikirim klien diabaikan.
- Target: tidak ada 404, advokat belum terverifikasi/nonaktif 404, layanan milik warga lain 403, ulasan sendiri 422.
- Duplikasi: laporan kedua pada target sama saat aktif ditolak (jumlah tetap 1, termasuk status `diproses`), boleh lagi setelah `selesai`, warga lain boleh, target lain boleh.
- Throttle: melewati batas menghasilkan 429 (boleh mengisi limiter lewat `RateLimiter::hit`).
- Notifikasi admin: setiap admin aktif menerima tepat 1 notifikasi `laporan_baru` dengan tautan benar, admin nonaktif dan non-admin tidak, tanpa admin laporan tetap tersimpan. Atomik: jika pengiriman notifikasi dipaksa gagal, laporan tidak tersimpan.
- Akses: tamu diarahkan ke login, advokat dan admin 403, warga nonaktif ditolak oleh middleware dan tidak ada data tersimpan.
- Tampilan: tombol Laporkan muncul di `advokat/show` dan `konsultasi/show` untuk warga yang berhak, tidak muncul untuk tamu/advokat/admin, dan berubah menjadi "Sudah dilaporkan" setelah melapor.
- **Alur lengkap:** warga melapor → admin membuka `/admin/laporan?status=baru` dan laporan tampil → admin menindaklanjuti ke `selesai` → status `selesai`, `ditangani_oleh` terisi, pelapor menerima notifikasi `laporan_ditindaklanjuti`.

### Fase 4 — Test middleware akun (Fitur 2, poin 2)
Berkas `tests/Feature/EnsureUserIsActiveTest.php`. Gunakan `dataProvider` untuk tiga peran bila relevan. Minimal mencakup:
- **Gagal login:** kredensial benar tetapi `status_akun` bukan `aktif`: tetap tamu (`assertGuest`), ada pesan error, tidak ada sesi. Kontrol positif: akun aktif dengan kredensial sama berhasil.
- **Sesi aktif lalu dinonaktifkan:** request berikutnya ke rute terlindungi diarahkan ke login, pengguna ter-logout, sesi tidak valid, pesan akun tidak aktif muncul. Uji beberapa rute representatif per peran (`/profil`, `/notifikasi`, rute konsultasi, rute `masyarakat/*`, `advokat/*`, `admin/*`) dan `POST /laporan`, `/pro-bono`, `/konsultasi/ajukan`.
- **Direktori publik:** advokat nonaktif (terverifikasi dan tersedia) tidak tampil di beranda `/`, `/cari-advokat` (termasuk saat dicari dengan namanya), dan `/advokat/{id}` mengembalikan 404. Kontrol positif: advokat aktif tetap tampil, dan setelah akun diaktifkan kembali profil muncul lagi.
- **Unit perilaku:** middleware dipanggil langsung: tamu lolos (diserahkan ke middleware `auth`), akun aktif lolos, akun nonaktif dialihkan.
- Periksa dulu nilai `status_akun` yang valid di migration sebelum menulis kasus nilai selain `aktif`.

### Fase 5 — Dokumentasi dan regresi
- Jalankan seluruh suite dan bandingkan dengan baseline Fase 0 (tidak boleh ada test baru yang merah; kegagalan pra-ada #10 dicatat apa adanya).
- Perbarui `docs/hasil-pengujian-blackbox.md` (baris FR-15 dan tabel suite) dan tambahkan catatan singkat di `docs/progres-audit.md`. Jangan mengklaim "lulus" untuk hal yang belum diuji (misalnya QA visual manual).

## Keamanan (wajib)
- Validasi, otorisasi, dan kepemilikan di server. Jangan hanya mengandalkan tampilan tombol.
- Pesan error tidak membocorkan keberadaan data pihak lain (target milik orang lain: 403/404 yang konsisten dengan `AuditKeamananIdorTest`).
- Laporan tidak memberi tahu pihak yang dilaporkan, dan notifikasi admin tidak memuat isi alasan.
- CSRF aktif pada form. Output alasan selalu di-escape.

## Di luar lingkup
Tombol toggle nonaktif akun oleh admin (`PATCH /admin/pengguna/{id}/status`, masih backlog di tim lain), perubahan logika moderasi admin, perubahan kontrak `target_id`, UI lonceng notifikasi, chat, rating, pembayaran, dan perbaikan test pra-ada yang gagal. Jika menemukan bug di area lain, **catat di laporan**, jangan langsung diperbaiki.

## Kriteria diterima (acceptance criteria)
- [ ] Warga melihat tombol dan modal Laporkan di detail advokat (profil dan ulasan) dan di halaman konsultasi/chat, dan bisa mengirim laporan.
- [ ] `POST /laporan` menolak `target_tipe` kosong/tidak valid dan alasan kosong/terlalu pendek/terlalu panjang.
- [ ] Laporan aktif ganda untuk target yang sama oleh pelapor yang sama ditolak, termasuk saat klik berulang cepat.
- [ ] Setiap laporan baru membuat notifikasi untuk semua admin aktif dalam satu transaksi.
- [ ] Peran, kepemilikan layanan, dan status target divalidasi di server.
- [ ] `PelaporanWargaTest` dan `EnsureUserIsActiveTest` lengkap, hijau, dan tidak mengubah test lama.
- [ ] `php artisan test` tidak menambah kegagalan di luar baseline.
- [ ] Checklist merge `baselineui.md` bagian 12 terpenuhi untuk UI baru, dan tidak ada `.env` atau file sensitif ikut ter-commit.

## Output yang diminta (tiap fase)
1. Daftar file yang dibuat/diubah.
2. Kode lengkap (service, request, controller, route, Blade, JS, test).
3. Langkah menjalankan dan mengujinya.
4. Catatan asumsi dan temuan di luar lingkup.
