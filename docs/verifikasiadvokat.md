# verifikasiadvokat.md — Prompt: Verifikasi Advokat (LAW-7, LAW-8, LAW-9)

> Cara pakai: taruh file ini di `docs/`, lalu tempel seluruh isinya ke AI coding agent yang punya akses ke repo (Claude Code, Cursor, dsb). Kerjakan per fase. Jangan minta semuanya sekaligus.
> Temuan di bagian "Kondisi kode saat ini" berasal dari membaca kode (aplikasi belum dijalankan, `vendor/` tidak ikut di zip). AI wajib memverifikasinya di Fase 0.

## Peran
Kamu adalah senior Laravel developer. Lanjutkan dan rapikan fitur **Verifikasi Advokat** pada proyek **Konsulaw**: unggah dokumen legalitas advokat, dashboard admin untuk antrean verifikasi (preview, setujui/tolak + alasan, badge Terverifikasi), dan notifikasi dalam aplikasi untuk hasil verifikasi. Sebagian fitur sudah ada, jadi tugasmu **melengkapi dan memperbaiki**, bukan menulis ulang dari nol. Jangan mengubah fitur di luar lingkup ini.

## Cara kerja (wajib)
1. **Fase 0, tanpa kode:** baca semua file yang disebut di bawah, lalu laporkan hasil audit dan jawaban/usulan untuk bagian "Keputusan yang harus dikonfirmasi". Jalankan `php artisan test` hanya jika aman menurut "Aturan database" di bawah. **Berhenti dan tunggu konfirmasi saya.**
2. Setelah itu kerjakan Fase 1 sampai 6 satu per satu. Di akhir tiap fase: daftar file yang berubah, cara mengujinya, lalu **berhenti** untuk saya review. Satu fase = satu commit kecil (contoh: `feat(law-7): kunci upload dokumen saat pending`).
3. Jika ada ambiguitas yang menghalangi, tanyakan sebelum menulis kode. Jangan menebak dan jangan mengarang kolom atau route yang tidak ada.

## Aturan database (wajib, berlaku di semua fase)
`.env` bisa saja menunjuk ke **database bersama milik kelompok** (host bukan `127.0.0.1`/`localhost`). Sebelum menjalankan perintah apa pun yang menyentuh database, baca `DB_HOST` di `.env` dan laporkan ke saya.
- **Jika `DB_HOST` bukan localhost:** jangan pernah menjalankan `migrate:fresh`, `migrate:reset`, `migrate:rollback`, `db:wipe`, `db:seed`, `--seed`, atau `php artisan test` (jika test bisa terhubung ke database itu). Jangan juga menjalankan `migrate` tanpa persetujuan saya yang eksplisit pada saat itu.
- **Jika `DB_HOST` adalah localhost:** `migrate:fresh --seed` boleh dijalankan.
- Jangan membaca, menampilkan, atau menyalin isi `.env` (terutama `DB_PASSWORD`) ke output, log, commit, atau file lain.
- Migration baru harus bisa dijalankan di atas data yang sudah ada tanpa menghapusnya (konversi data dengan `UPDATE`, bukan drop tabel).

## Konteks proyek
- Konsulaw: platform penghubung masyarakat dan advokat terverifikasi (SDG 16). Peran: `masyarakat`, `advokat`, `admin`.
- Stack: Laravel 12, PHP 8.2+, Blade, Tailwind, MySQL/MariaDB. Test: PHPUnit 11 (`phpunit.xml` memakai SQLite `:memory:`). Branch kerja: `fatir`.
- Jira: **LAW-7** Upload Dokumen Legalitas (5 SP), **LAW-8** Dashboard Admin Verifikasi (5 SP), **LAW-9** Notifikasi Hasil Verifikasi (3 SP). Terkait FR-03, TR-04, TR-06, NFR-01, NFR-05.
- Bahasa UI: Indonesia awam, sapaan "Anda". Pesan error = apa yang salah + apa yang harus dilakukan.

### Dokumen acuan (baca dulu)
| File | Isi yang relevan |
|---|---|
| `docs/fitur.md` | LAW-7, LAW-8, LAW-9 |
| `docs/flowbisnis.md` | alur advokat dan admin, aturan "baru tampil di direktori setelah Terverifikasi" |
| `docs/erd.md` | `profil_advokat`, `dokumen_advokat`, `notifikasi` |
| `docs/baselineui.md` | token Tailwind, badge status, modal, tabel admin (mobile jadi kartu), checklist merge |
| `README.md` | bagian 2.1 (5 kondisi banner), 2.5 (tab dokumen), 3 (dasbor), 4 (hak akses), 6 (checklist), B4.5 (notifikasi) |
| `docs/Proposal Kelompok A_Sdg 16.pdf` | FR-03, TR-04, TR-06, use case C "Melakukan Verifikasi Dokumen Advokat" |

### File kode yang menjadi titik awal
`app/Http/Controllers/Advokat/ProfileController.php` (`uploadDokumen`, `kirimVerifikasi`), `app/Http/Controllers/Admin/ProfileController.php` (`edit`, `setujuiAdvokat`, `tolakAdvokat`, `unduhDokumen`), `app/Http/Controllers/Auth/RegisteredUserController.php`, `app/Http/Controllers/Advokat/DashboardController.php`, `app/Http/Controllers/HomeController.php`, `app/Models/{ProfilAdvokat,DokumenAdvokat,Notifikasi}.php`, `resources/views/advokat/profil.blade.php` (tab `dokumen-verifikasi`), `resources/views/admin/profil.blade.php` (tab `verifikasi-advokat`), `resources/views/components/navbar.blade.php`, `routes/web.php`, migration `2026_11_08_000002`, `2026_11_08_000010`, `2026_11_25_000001`.

## Kondisi kode saat ini (audit awal)

**Sudah ada:** upload 3 dokumen (KTA, BAS, Ijazah) ke disk `private` dengan validasi pdf/jpg/png maks 5 MB; kartu dokumen + tombol "Kirim untuk Verifikasi" (aktif jika kelengkapan 100%); tab antrean di halaman profil admin dengan modal tolak (alasan wajib) dan riwayat 15 terakhir; unduh dokumen lewat route admin; tabel dan model `notifikasi`.

**Celah yang ditemukan (verifikasi semuanya di Fase 0):**

| # | Celah | Lokasi |
|---|---|---|
| 1 | **Nilai status tidak konsisten.** Kode menulis `disetujui`, sedangkan README, ERD, proposal, dan use case memakai `terverifikasi`. `HomeController` hanya memfilter `disetujui`, tempat lain menerima keduanya. | Admin `setujuiAdvokat`, `HomeController`, seeder, banyak `in_array` di view |
| 2 | **Advokat baru langsung berstatus `pending`** (padahal seharusnya `belum_diajukan`), sehingga muncul di antrean admin tanpa dokumen. | `RegisteredUserController` (sekitar baris 76), `Advokat\DashboardController::index` (`firstOrCreate`) |
| 3 | **Upload tidak dikunci di server.** Advokat berstatus Pending atau Terverifikasi masih bisa mengunggah lewat request langsung; yang menguncinya hanya Blade. File lama dihapus sebelum file baru dipastikan tersimpan. | `uploadDokumen` |
| 4 | Saat kirim ulang setelah ditolak, dokumen `tidak_valid` yang belum diganti tidak direset ke `pending`. | `kirimVerifikasi` |
| 5 | **Belum ada preview dokumen**, hanya `response()->download`. Advokat juga tidak punya route untuk melihat dokumennya sendiri (README bagian 4: pemilik atau admin). | `unduhDokumen`, view admin |
| 6 | Setujui/tolak **tidak mewajibkan status `pending`** (POST langsung bisa menyetujui advokat `belum_diajukan`), tidak mengecek 3 dokumen lengkap, tidak memakai `DB::transaction`, tidak mencatat siapa dan kapan. | `setujuiAdvokat`, `tolakAdvokat` |
| 7 | **Setujui/tolak tidak mengirim notifikasi** (use case C langkah 8 dan alternatif). Inilah inti LAW-9. | idem |
| 8 | **Tidak ada UI notifikasi** sama sekali: tidak ada lonceng, daftar, tandai dibaca, atau hitung belum dibaca. Tabel hanya punya `tipe`, `isi`, `dibaca_pada` (ERD punya `judul`, README B4.5 meminta tautan). Notifikasi lain dibuat lewat `DB::table()->insert` langsung dengan guard `Schema::hasTable`. | `notifikasi`, `KonsultasiController` |
| 9 | Dashboard admin hanya tab di halaman **profil** admin, dan `Admin\ProfileController` sudah campur banyak tanggung jawab. Arsitektur "MVC + Service Layer" (LAW-1) belum terlihat: tidak ada `app/Services`. | `Admin\ProfileController` |
| 10 | Antrean diurutkan `updated_at` terbaru, padahal antrean seharusnya yang paling lama dulu, dan `updated_at` ikut berubah saat advokat mengedit bio. | `Admin\ProfileController::edit` |
| 11 | Migration `2026_11_25_000001` memakai `ALTER TABLE ... MODIFY COLUMN` (khusus MySQL). Kemungkinan besar `RefreshDatabase` gagal di SQLite `:memory:`. Cek dulu, ini menentukan apakah test bisa ditulis. | migration |
| 12 | Belum ada test untuk fitur ini. | `tests/Feature` |
| 13 | **Kolom `no_lisensi`, `tahun_mulai_praktik`, dan `biografi` dipakai model, controller, dan seeder tetapi tidak dibuat oleh migration mana pun** (sudah dicek di semua branch). `migrate:fresh --seed` gagal di `AdvokatSeeder`, dan `Advokat\ProfileController::updateDataProfesional` akan error saat menyimpan. Perbaiki dengan migration baru (dengan guard `hasColumn`). Jika sudah dilakukan di luar prompt ini, lewati. | `AdvokatSeeder`, `ProfilAdvokat`, `Advokat\ProfileController` |

## Keputusan yang harus dikonfirmasi (jawab di Fase 0, default = usulan)
| # | Keputusan | Default |
|---|---|---|
| D1 | Nilai status final | `terverifikasi`. Buat migration yang mengonversi data `disetujui` menjadi `terverifikasi`, hapus `disetujui` dari enum, perbarui seeder, `HomeController`, dan semua `in_array`. Sediakan `ProfilAdvokat::scopeTerverifikasi()`, `isTerverifikasi()`, dan konstanta status sebagai **satu-satunya sumber kebenaran**. |
| D2 | Lokasi dashboard admin | Halaman khusus `/admin/verifikasi-advokat` (antrean) dan `/admin/verifikasi-advokat/{id}` (detail + preview), dengan `Admin\VerifikasiAdvokatController` dan `VerifikasiAdvokatService`. Tab lama di profil admin diganti ringkasan + tautan. Alternatif: tetap tab. |
| D3 | Granularitas keputusan | Keputusan di level profil (sesuai use case). Saat menolak, admin boleh mencentang dokumen yang bermasalah (opsional): yang dicentang jadi `tidak_valid`, sisanya `valid`. Jika tidak ada yang dicentang, semua `tidak_valid`. |
| D4 | Perubahan setelah Terverifikasi | Ikuti README 2.1: mengganti dokumen atau mengubah `no_kta` / `no_bas` mengembalikan status ke `pending` dan advokat keluar dari direktori sampai disetujui lagi (beri peringatan jelas sebelum disimpan). Alternatif: blokir penggantian. |
| D5 | Skema notifikasi | Migration tambahan: `judul` (string, nullable) dan `tautan` (string, nullable) di `notifikasi`. **Tetap pakai `dibaca_pada`**, jangan ganti ke `sudah_dibaca`. Perbarui `docs/erd.md` agar sesuai. |
| D6 | Audit verifikasi | Tambah di `profil_advokat`: `diajukan_pada`, `diverifikasi_oleh` (FK `users`, nullable), `diverifikasi_pada`. Antrean diurutkan `diajukan_pada` menaik. |
| D7 | Preview | Inline di halaman detail: PDF lewat `<iframe>`, gambar lewat `<img>`, via route terautentikasi (bukan link publik). Tombol Unduh tetap ada. |

## Lingkup per fase

### Fase 1 — Fondasi status dan data
- Pastikan kolom `no_lisensi`, `tahun_mulai_praktik`, `biografi` ada di `profil_advokat` (celah #13), dengan migration ber-guard `hasColumn` agar aman dijalankan di database yang kolomnya sudah ada.
- Migration D1, D5, D6 (aman untuk MySQL **dan** SQLite; tanpa SQL mentah yang khusus satu driver. Jika migration lama memblokir test, usulkan perbaikannya dulu).
- Perbaiki celah #2: registrasi dan `DashboardController` membuat profil `belum_diajukan`.
- Perbarui `HomeController`, `KonsultasiController`, seeder, dan view agar memakai scope/konstanta dari D1.

### Fase 2 — LAW-7 Upload Dokumen Legalitas
- Server-side: tolak upload jika status `pending` (dan `terverifikasi` sesuai D4). Respons 403/redirect dengan pesan jelas.
- Validasi: `mimes` **dan** `mimetypes` (pdf, jpeg, png), maks 5 MB, jenis hanya `KTA|BAS|Ijazah`. Pesan error Indonesia.
- Simpan file baru dulu, baru hapus file lama setelah sukses. Nama file acak (bukan nama asli), disk `private`, tidak pernah lewat `public`/`storage:link`.
- `kirimVerifikasi`: syarat 3 dokumen + data profesional lengkap, isi `diajukan_pada`, reset dokumen `tidak_valid` menjadi `pending`, hanya dari status `belum_diajukan` atau `ditolak`.
- Route preview dokumen untuk **pemilik** (cek `user_id`) agar advokat bisa melihat berkasnya sendiri. Advokat A tidak boleh membuka dokumen advokat B.
- Tab dokumen: tampilkan nama file, tanggal unggah, status per dokumen (Belum diunggah / Menunggu / Disetujui / Ditolak) dengan **ikon + teks**, catatan admin, kotak privasi (TR-04). Ganti emoji (`⏳`, `✓`) pada bagian yang kamu sentuh dengan ikon garis.

### Fase 3 — LAW-9 bagian backend notifikasi
- `NotifikasiService::kirim(User $penerima, string $tipe, string $judul, string $isi, ?string $tautan = null)`. Tipe baru: `verifikasi_advokat_disetujui`, `verifikasi_advokat_ditolak` (jangan mengganti nama tipe yang sudah dipakai fitur lain).
- Method `jumlahBelumDibaca(User)`, `tandaiDibaca(Notifikasi)`, `tandaiSemuaDibaca(User)`. Update `Notifikasi` model (`$fillable`, scope `belumDibaca`, relasi) dan boleh dipakai ulang oleh LAW-12.
- Isi pesan:
  - Disetujui: "Selamat, dokumen legalitas Anda telah diverifikasi. Profil Anda kini tampil di direktori dengan badge Terverifikasi." Tautan ke Profil Saya.
  - Ditolak: "Pengajuan verifikasi Anda belum dapat disetujui. Alasan: {alasan}. Perbaiki dokumen lalu kirim ulang." Tautan ke `advokat.profil.edit?tab=dokumen-verifikasi`.

### Fase 4 — LAW-8 Dashboard Admin Verifikasi
- **Antrean:** kartu ringkasan (Menunggu, Terverifikasi, Ditolak), tabel antrean (nama, email, wilayah, tanggal diajukan, jumlah dokumen), terlama dulu, paginasi. Mobile: tabel berubah jadi kartu. State: kosong ("Belum ada pengajuan verifikasi"), memuat, error.
- **Detail:** data profesional (nama, no. KTA, no. BAS, pengalaman, organisasi, bidang, wilayah) berdampingan dengan preview 3 dokumen (D7), supaya admin bisa mencocokkan identitas dengan berkas.
- **Setujui:** modal konfirmasi, lalu `status_verifikasi = terverifikasi`, dokumen `valid`, `catatan_verifikasi = null`, isi `diverifikasi_oleh/pada`, kirim notifikasi disetujui.
- **Tolak:** modal dengan alasan **wajib** (min. 10, maks. 1000 karakter) + centang dokumen bermasalah (D3), lalu `ditolak`, isi `catatan_verifikasi` dan `catatan_admin` dokumen, kirim notifikasi ditolak beserta alasan.
- **Aturan aksi:** hanya jika status saat ini `pending` dan ketiga dokumen ada. Di dalam `DB::transaction` dengan `lockForUpdate` (dua admin tidak boleh memproses pengajuan yang sama). Status perubahan dan notifikasi harus **atomik**: notifikasi gagal berarti status batal. Jika sudah diproses admin lain: pesan "Pengajuan ini sudah diproses."
- **Situasi error (use case C):** berkas hilang/rusak/tidak bisa dibuka menampilkan "Berkas tidak dapat dibuka", tombol Setujui nonaktif, dan admin diarahkan memakai Tolak dengan catatan.
- **Badge Terverifikasi:** komponen `components/badge-status.blade.php` (hijau + ikon centang + teks, sesuai `baselineui.md`). Pasang di kartu direktori, header profil advokat, dan riwayat admin. Hanya advokat `terverifikasi` (dan `ketersediaan = true`) yang tampil di direktori publik.
- **Riwayat:** filter per status, paginasi, tampilkan admin pemeriksa dan waktu.

### Fase 5 — LAW-9 UI notifikasi
- Komponen lonceng di navbar (semua peran login) dengan badge jumlah belum dibaca (angka dari view composer, query hanya jika `auth`), dropdown 5 terbaru + "Lihat semua". Bottom nav tetap 4 item, jangan ditambah.
- Halaman `/notifikasi` (paginasi, belum dibaca ditandai jelas, state kosong, tombol "Tandai semua dibaca").
- Klik notifikasi: `POST /notifikasi/{id}/baca` mengisi `dibaca_pada` lalu redirect ke `tautan`. Pengguna hanya boleh mengakses notifikasi miliknya.
- Banner Ditolak di Profil Saya advokat menampilkan `catatan_verifikasi`; banner Terverifikasi dan Pending mengikuti 5 kondisi README 2.1. Periksa dan lengkapi jika belum.

### Fase 6 — Test dan dokumentasi
- Feature test (lihat daftar di bawah), perbarui `docs/erd.md` dan README, tambahkan bagian "Uji Verifikasi Advokat" (akun seed admin/advokat, langkah manual).

## Aturan bisnis
- Advokat baru tampil di direktori dan boleh menerima konsultasi **hanya** setelah `terverifikasi`.
- Alur status: `belum_diajukan` → `pending` → `terverifikasi` | `ditolak` → (perbaiki) → `pending`.
- Tolak **wajib** alasan. Keputusan verifikasi selalu manual oleh admin, tidak ada auto-approve.
- Status verifikasi bukan pengesahan resmi pemerintah atau organisasi advokat. Jangan menulis klaim sebaliknya di UI.

## Keamanan (wajib)
- Dokumen hanya di `storage/app/private`, tidak ada URL publik, hanya bisa diakses admin atau pemilik lewat controller yang mengecek peran/kepemilikan (TR-04, NFR-01, NFR-05).
- Respons preview: `Content-Disposition: inline`, `Content-Type` dari hasil deteksi server (bukan input klien), `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`.
- Tidak ada path file, no. KTA/BAS lengkap, atau catatan admin yang bocor ke halaman publik atau ke advokat lain.
- Semua route admin di balik `role:admin`, route advokat di balik `role:advokat`, plus pengecekan kepemilikan (jangan hanya mengandalkan middleware peran).
- Output alasan penolakan di Blade pakai `{{ }}` (escaped). Jangan `{!! !!}`.
- Rate limit ringan pada endpoint upload.

## Di luar lingkup
Verifikasi ekonomi pro bono (LAW-11/12), pembayaran, konsultasi, kuota pro bono (LAW-6), email/push/WhatsApp notification, redesign halaman di luar yang disebut, perubahan nama kolom yang sudah ada, penambahan package berat. Jika menemukan bug di area lain, **catat di laporan**, jangan langsung diperbaiki.

## Cara uji
Feature test (PHPUnit, `Storage::fake('private')`) minimal untuk:
- Upload: format/ukuran salah ditolak, upload saat `pending` ditolak, file tersimpan di disk private, file lama terganti.
- Kirim verifikasi: gagal jika data/dokumen belum lengkap, sukses mengubah ke `pending` dan mengisi `diajukan_pada`.
- Akses: advokat A tidak bisa membuka dokumen advokat B (403), masyarakat tidak bisa membuka halaman admin, tamu diarahkan ke login.
- Setujui: status `terverifikasi`, dokumen `valid`, notifikasi terkirim ke advokat, advokat muncul di direktori.
- Tolak: alasan kosong ditolak, alasan tersimpan, notifikasi memuat alasan, advokat tidak muncul di direktori, advokat bisa mengunggah ulang dan kirim ulang.
- Setujui/tolak pada status selain `pending` ditolak. Aksi ganda tidak menggandakan notifikasi.
- Notifikasi: hanya pemilik yang bisa membaca dan menandai, jumlah belum dibaca benar, tandai semua dibaca.
- Registrasi advokat menghasilkan `belum_diajukan`, bukan `pending`.

Uji manual: 360px, 768px, 1280px; PDF dan gambar tampil di preview; berkas dihapus manual dari storage lalu admin membuka detail (state error).

## Kriteria diterima (acceptance criteria)
- [ ] Advokat baru berstatus `belum_diajukan` dan tidak muncul di antrean admin.
- [ ] Upload KTA, BAS, Ijazah berjalan; format/ukuran salah ditolak dengan pesan jelas; saat Pending upload terkunci **di server**.
- [ ] Dokumen tidak bisa diakses lewat URL publik; advokat lain mendapat 403.
- [ ] Admin melihat antrean terlama dulu, membuka detail, dan melihat preview ketiga dokumen tanpa mengunduh.
- [ ] Setujui mengubah status menjadi Terverifikasi, badge tampil, dan advokat tampil di direktori.
- [ ] Tolak tanpa alasan tidak bisa dikirim; dengan alasan, advokat melihat alasan di banner dan di notifikasi.
- [ ] Notifikasi hasil verifikasi muncul di lonceng dengan jumlah belum dibaca, bisa dibuka dan ditandai dibaca, dan tautannya benar.
- [ ] Pengajuan yang sudah diproses tidak bisa diproses ulang; status dan notifikasi atomik.
- [ ] Berkas rusak/hilang ditangani (Setujui nonaktif, jalur Tolak tersedia).
- [ ] Tidak ada nilai `disetujui` yang tersisa di kode, seeder, dan data.
- [ ] Semua test hijau (`php artisan test`), checklist merge `baselineui.md` bagian 12 terpenuhi (token Tailwind, badge ikon + teks, tanpa emoji, responsif, kontras 4.5:1).

## Output yang diminta (tiap fase)
1. Daftar file yang dibuat/diubah.
2. Kode lengkap (migration, model, service, controller, route, Blade, test).
3. Langkah menjalankan dan mengujinya.
4. Catatan asumsi dan temuan baru di luar lingkup.