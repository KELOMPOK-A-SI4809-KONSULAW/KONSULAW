<?php

namespace Database\Seeders;

use App\Models\BidangHukum;
use App\Models\KamusHukum;
use App\Models\Peraturan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class EdukasiHukumSeeder extends Seeder
{
    /**
     * Menambahkan data awal Kamus Hukum Populer & Direktori Peraturan secara aman
     * (menggunakan updateOrCreate tanpa truncate agar data yang sudah ada tidak terhapus).
     */
    public function run(): void
    {
        if (! Schema::hasTable('kamus_hukum') || ! Schema::hasTable('peraturan')) {
            return;
        }

        $adminId = Schema::hasTable('users')
            ? User::query()->where('role', 'admin')->value('id')
            : null;

        $bidangMap = Schema::hasTable('bidang_hukum')
            ? BidangHukum::query()->pluck('id', 'nama')->all()
            : [];

        foreach (self::defaultKamus() as $item) {
            $bidangId = self::resolveBidangId($bidangMap, $item['bidang']);

            KamusHukum::updateOrCreate(
                ['istilah' => $item['istilah']],
                [
                    'bidang_hukum_id' => $bidangId,
                    'arti_awam' => $item['arti_awam'],
                    'contoh' => $item['contoh'],
                    'dibuat_oleh' => $adminId,
                ]
            );
        }

        foreach (self::defaultPeraturan() as $item) {
            $bidangId = self::resolveBidangId($bidangMap, $item['bidang']);

            Peraturan::updateOrCreate(
                ['nomor_tahun' => $item['nomor_tahun']],
                [
                    'bidang_hukum_id' => $bidangId,
                    'judul' => $item['judul'],
                    'ringkasan_awam' => $item['ringkasan_awam'],
                    'file_pdf_path' => $item['file_pdf_path'],
                    'dibuat_oleh' => $adminId,
                ]
            );
        }
    }

    /**
     * @param  array<string, int>  $bidangMap
     */
    private static function resolveBidangId(array $bidangMap, string $namaBidang): ?int
    {
        if (isset($bidangMap[$namaBidang])) {
            return (int) $bidangMap[$namaBidang];
        }

        foreach ($bidangMap as $nama => $id) {
            if (mb_stripos($nama, $namaBidang) !== false || mb_stripos($namaBidang, $nama) !== false) {
                return (int) $id;
            }
        }

        return null;
    }

    /**
     * Mengembalikan daftar istilah kamus bawaan dalam bentuk koleksi objek publik.
     *
     * @return Collection<int, object>
     */
    public static function defaultKamusObjects(): Collection
    {
        return collect(self::defaultKamus())->map(fn (array $item): object => (object) [
            'id' => $item['id'],
            'istilah' => $item['istilah'],
            'arti_awam' => $item['arti_awam'],
            'contoh' => $item['contoh'],
            'bidang_nama' => $item['bidang'],
            'updated_at' => null,
        ]);
    }

    /**
     * Mengembalikan daftar peraturan bawaan dalam bentuk koleksi objek publik.
     *
     * @return Collection<int, object>
     */
    public static function defaultPeraturanObjects(): Collection
    {
        return collect(self::defaultPeraturan())->map(fn (array $item): object => (object) [
            'id' => $item['id'],
            'judul' => $item['judul'],
            'nomor_tahun' => $item['nomor_tahun'],
            'ringkasan_awam' => $item['ringkasan_awam'],
            'bidang_nama' => $item['bidang'],
            'file_pdf_path' => $item['file_pdf_path'],
            'punya_pdf_upload' => false,
            'updated_at' => null,
        ]);
    }

    /**
     * Menyaring istilah kamus bawaan berdasarkan kriteria filter publik.
     *
     * @return Collection<int, object>
     */
    public static function saringKamusFallback(object $kriteria): Collection
    {
        $hasil = self::defaultKamusObjects()->filter(function (object $item) use ($kriteria): bool {
            if ($kriteria->bidangFilter !== '' && mb_strtolower($item->bidang_nama) !== mb_strtolower($kriteria->bidangFilter)) {
                return false;
            }
            if ($kriteria->huruf !== '' && strtoupper(mb_substr(trim($item->istilah), 0, 1)) !== $kriteria->huruf) {
                return false;
            }
            if ($kriteria->kataKunci !== '') {
                $teks = $item->istilah . ' ' . $item->arti_awam . ' ' . ($item->contoh ?? '') . ' ' . $item->bidang_nama;

                return mb_stripos($teks, $kriteria->kataKunci) !== false;
            }

            return true;
        });

        return $hasil->sortBy('istilah')->values();
    }

    /**
     * Menyaring direktori peraturan bawaan berdasarkan kriteria filter publik.
     *
     * @return Collection<int, object>
     */
    public static function saringPeraturanFallback(object $kriteria): Collection
    {
        $hasil = self::defaultPeraturanObjects()->filter(function (object $item) use ($kriteria): bool {
            if ($kriteria->bidangFilter !== '' && mb_strtolower($item->bidang_nama) !== mb_strtolower($kriteria->bidangFilter)) {
                return false;
            }
            if ($kriteria->kataKunci !== '') {
                $teks = $item->nomor_tahun . ' ' . $item->judul . ' ' . $item->ringkasan_awam . ' ' . $item->bidang_nama;

                return mb_stripos($teks, $kriteria->kataKunci) !== false;
            }

            return true;
        });

        return $hasil->values();
    }

    /**
     * Mencari satu objek peraturan bawaan berdasarkan ID untuk fallback PDF.
     */
    public static function cariPeraturanFallback(int $id): ?object
    {
        return self::defaultPeraturanObjects()->firstWhere('id', $id);
    }

    /**
     * Daftar istilah Kamus Hukum Populer berbahasa awam (FR-14).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultKamus(): array
    {
        return [
            [
                'id' => 1,
                'istilah' => 'Pro Bono',
                'bidang' => 'Perdata',
                'arti_awam' => 'Layanan bantuan hukum yang diberikan secara cuma-cuma (gratis) oleh advokat kepada masyarakat tidak mampu yang telah lolos verifikasi kondisi ekonomi.',
                'contoh' => 'Warga desa yang mengunggah Surat Keterangan Tidak Mampu (SKTM) dan disetujui admin dapat memilih jalur konsultasi pro bono pada advokat yang kuotanya masih tersedia.',
            ],
            [
                'id' => 2,
                'istilah' => 'Pra-Litigasi',
                'bidang' => 'Perdata',
                'arti_awam' => 'Tahap awal penanganan atau penyelesaian persoalan hukum di luar persidangan pengadilan, seperti konsultasi hukum, musyawarah, mediasi, atau pengiriman surat teguran (somasi).',
                'contoh' => 'Sebelum menggugat ke pengadilan, warga berkonsultasi awal dengan advokat di Konsulaw untuk memahami hak dan opsi penyelesaian damai.',
            ],
            [
                'id' => 3,
                'istilah' => 'Wanprestasi',
                'bidang' => 'Perdata',
                'arti_awam' => 'Keadaan ketika salah satu pihak melanggar atau tidak memenuhi kewajiban yang sudah disepakati bersama dalam suatu perjanjian sah.',
                'contoh' => 'Penggarap atau penyewa lahan pertanian tidak membayarkan uang sewa maupun bagi hasil panen melewati batas waktu yang tertulis dalam surat perjanjian.',
            ],
            [
                'id' => 4,
                'istilah' => 'Somasi',
                'bidang' => 'Perdata',
                'arti_awam' => 'Surat peringatan atau teguran resmi tertulis yang dikirimkan kepada pihak lawan agar segera melaksanakan kewajibannya sebelum ditempuh langkah hukum lebih lanjut.',
                'contoh' => 'Pemberi pinjaman mengirimkan surat somasi berisi batas waktu 14 hari kepada peminjam agar melunasi tunggakan utang.',
            ],
            [
                'id' => 5,
                'istilah' => 'Eksepsi',
                'bidang' => 'Perdata',
                'arti_awam' => 'Tangkisan atau keberatan resmi yang diajukan pihak tergugat mengenai syarat formal suatu gugatan tanpa langsung membantah pokok perkaranya.',
                'contoh' => 'Tergugat mengajukan eksepsi karena gugatan sengketa tanah diajukan ke pengadilan negeri di luar wilayah letak tanah tersebut.',
            ],
            [
                'id' => 6,
                'istilah' => 'Sertifikat Hak Milik (SHM)',
                'bidang' => 'Pertanahan',
                'arti_awam' => 'Bukti kepemilikan tanah terkuat dan paling penuh yang diterbitkan oleh Badan Pertanahan Nasional (BPN), berlaku turun-temurun, dan dapat diwariskan.',
                'contoh' => 'Pemilik sawah yang sudah mengurus pendaftaran tanah ke BPN akan menerima buku SHM yang memuat luas, batas bidang, serta nama pemilik sah.',
            ],
            [
                'id' => 7,
                'istilah' => 'Letter C / Girik',
                'bidang' => 'Pertanahan',
                'arti_awam' => 'Catatan administrasi pajak atau buku riwayat penguasaan tanah lama di kantor desa/kelurahan. Dokumen ini menjadi petunjuk awal riwayat tanah, bukan sertifikat kepemilikan akhir.',
                'contoh' => 'Keluarga di desa menyimpan salinan Letter C dari balai desa sebagai dasar dokumen untuk mengurus peningkatan status tanah menjadi SHM di BPN.',
            ],
            [
                'id' => 8,
                'istilah' => 'Pemutusan Hubungan Kerja (PHK)',
                'bidang' => 'Ketenagakerjaan',
                'arti_awam' => 'Pengakhiran hubungan kerja karena sebab tertentu yang mengakhiri hak dan kewajiban antara pekerja dan pengusaha, disertai kewajiban pemenuhan hak pekerja sesuai aturan.',
                'contoh' => 'Pekerja tetap yang diberhentikan karena efisiensi perusahaan berhak menerima rincian uang pesangon, penghargaan masa kerja, dan penggantian hak.',
            ],
            [
                'id' => 9,
                'istilah' => 'Perjanjian Kerja Waktu Tertentu (PKWT)',
                'bidang' => 'Ketenagakerjaan',
                'arti_awam' => 'Kontrak kerja yang memiliki batas jangka waktu atau selesainya pekerjaan tertentu dan wajib dibuat tertulis serta dicatatkan kepada dinas ketenagakerjaan.',
                'contoh' => 'Karyawan proyek dikontrak selama 1 tahun secara tertulis dan berhak memperoleh uang kompensasi saat masa kontraknya berakhir.',
            ],
            [
                'id' => 10,
                'istilah' => 'Mediasi',
                'bidang' => 'Keluarga & Waris',
                'arti_awam' => 'Cara penyelesaian sengketa secara damai melalui perundingan yang dibantu oleh pihak ketiga yang netral (mediator) agar tercapai kesepakatan yang adil bagi semua pihak.',
                'contoh' => 'Saudara kandung menyelesaikan pembagian tanah warisan keluarga melalui mediasi dengan pendampingan advokat agar terhindar dari konflik panjang.',
            ],
            [
                'id' => 11,
                'istilah' => 'Ahli Waris & Harta Bersama',
                'bidang' => 'Keluarga & Waris',
                'arti_awam' => 'Ahli waris adalah pihak keluarga yang secara hukum berhak menerima peninggalan pewaris, sedangkan harta bersama adalah harta yang diperoleh selama masa perkawinan berlangsung.',
                'contoh' => 'Sebelum membagi harta warisan, keluarga terlebih dahulu memisahkan bagian harta bersama pasangan dan harta bawaan sesuai aturan hukum waris yang berlaku.',
            ],
            [
                'id' => 12,
                'istilah' => 'Praduga Tak Bersalah',
                'bidang' => 'Pidana',
                'arti_awam' => 'Asas hukum yang menegaskan bahwa setiap orang yang dilaporkan, ditangkap, atau diperiksa wajib dianggap tidak bersalah sampai ada putusan pengadilan berkekuatan hukum tetap.',
                'contoh' => 'Seorang warga yang dipanggil sebagai terlapor tetap berhak didampingi penasihat hukum dan diperlakukan secara adil sepanjang proses pemeriksaan.',
            ],
            [
                'id' => 13,
                'istilah' => 'Nomor Induk Berusaha (NIB)',
                'bidang' => 'Bisnis & UMKM',
                'arti_awam' => 'Identitas legalitas resmi pelaku usaha yang diterbitkan melalui sistem OSS sebagai tanda pendaftaran usaha untuk mempermudah akses perizinan, pembiayaan, dan perlindungan usaha.',
                'contoh' => 'Pelaku usaha warung atau pengrajin desa mendaftarkan NIB gratis secara daring agar usahanya terdaftar sah dan dapat mengikuti program bantuan UMKM.',
            ],
        ];
    }

    /**
     * Daftar Peraturan Perundang-undangan dikelompokkan per Bidang Hukum (FR-14).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultPeraturan(): array
    {
        return [
            [
                'id' => 1,
                'nomor_tahun' => 'UU No. 5 Tahun 1960',
                'judul' => 'Peraturan Dasar Pokok-Pokok Agraria (UUPA)',
                'bidang' => 'Pertanahan',
                'ringkasan_awam' => 'Menjadi landasan utama pengaturan hak atas tanah di Indonesia, termasuk Hak Milik, Hak Guna Usaha, Hak Guna Bangunan, dan Hak Pakai, serta menegaskan kepastian hukum melalui pendaftaran tanah bagi warga kota dan desa.',
                'file_pdf_path' => null,
            ],
            [
                'id' => 2,
                'nomor_tahun' => 'PP No. 24 Tahun 1997',
                'judul' => 'Pendaftaran Tanah',
                'bidang' => 'Pertanahan',
                'ringkasan_awam' => 'Mengatur tata cara pengukuran batas bidang tanah, pengumpulan data yuridis (termasuk riwayat tanah desa/Letter C), penerbitan sertifikat tanah, hingga peralihan hak melalui jual beli atau waris.',
                'file_pdf_path' => null,
            ],
            [
                'id' => 3,
                'nomor_tahun' => 'UU No. 16 Tahun 2011',
                'judul' => 'Bantuan Hukum',
                'bidang' => 'Perdata',
                'ringkasan_awam' => 'Menjamin hak warga negara yang kurang mampu secara ekonomi untuk memperoleh bantuan hukum secara cuma-cuma (pro bono) dalam perkara perdata, pidana, maupun tata usaha negara guna mewujudkan persamaan di hadapan hukum.',
                'file_pdf_path' => null,
            ],
            [
                'id' => 4,
                'nomor_tahun' => 'UU No. 18 Tahun 2003',
                'judul' => 'Advokat',
                'bidang' => 'Perdata',
                'ringkasan_awam' => 'Mengatur syarat resmi profesi advokat (ijazah sarjana berlatar pendidikan tinggi hukum, Berita Acara Sumpah Pengadilan Tinggi, dan Kartu Tanda Anggota), kode etik, hak, serta kewajiban pemberian bantuan hukum cuma-cuma.',
                'file_pdf_path' => null,
            ],
            [
                'id' => 5,
                'nomor_tahun' => 'UU No. 14 Tahun 2008',
                'judul' => 'Keterbukaan Informasi Publik',
                'bidang' => 'Perdata',
                'ringkasan_awam' => 'Menjamin hak setiap warga negara untuk memperoleh informasi publik yang transparan, akurat, dan mudah diakses dari badan publik maupun penyelenggara layanan masyarakat.',
                'file_pdf_path' => null,
            ],
            [
                'id' => 6,
                'nomor_tahun' => 'UU No. 13 Tahun 2003',
                'judul' => 'Ketenagakerjaan',
                'bidang' => 'Ketenagakerjaan',
                'ringkasan_awam' => 'Mengatur hak dan kewajiban dasar pekerja serta pengusaha, meliputi perjanjian kerja, upah layak, waktu kerja dan cuti, keselamatan kerja, serta perlindungan hukum bagi tenaga kerja.',
                'file_pdf_path' => null,
            ],
            [
                'id' => 7,
                'nomor_tahun' => 'PP No. 35 Tahun 2021',
                'judul' => 'PKWT, Alih Daya, Waktu Kerja dan Pemutusan Hubungan Kerja',
                'bidang' => 'Ketenagakerjaan',
                'ringkasan_awam' => 'Menjelaskan aturan kontrak kerja waktu tertentu (PKWT), hak uang kompensasi akhir kontrak, tata cara pemberitahuan PHK, serta perhitungan besaran uang pesangon dan penghargaan masa kerja.',
                'file_pdf_path' => null,
            ],
            [
                'id' => 8,
                'nomor_tahun' => 'UU No. 1 Tahun 1974',
                'judul' => 'Perkawinan (jo. UU No. 16 Tahun 2019)',
                'bidang' => 'Keluarga & Waris',
                'ringkasan_awam' => 'Mengatur syarat sah pencatatan perkawinan, batas usia minimal menikah, hak dan kewajiban suami istri, kedudukan harta bersama dalam rumah tangga, serta hak pengasuhan anak.',
                'file_pdf_path' => null,
            ],
            [
                'id' => 9,
                'nomor_tahun' => 'UU No. 35 Tahun 2014',
                'judul' => 'Perubahan atas UU Perlindungan Anak',
                'bidang' => 'Keluarga & Waris',
                'ringkasan_awam' => 'Menjamin perlindungan hak anak atas identitas, pengasuhan, pendidikan, nafkah, serta perlindungan dari segala bentuk kekerasan dan penelantaran di lingkungan keluarga maupun masyarakat.',
                'file_pdf_path' => null,
            ],
            [
                'id' => 10,
                'nomor_tahun' => 'UU No. 1 Tahun 2023',
                'judul' => 'Kitab Undang-Undang Hukum Pidana (KUHP Nasional)',
                'bidang' => 'Pidana',
                'ringkasan_awam' => 'Mengatur jenis perbuatan pidana, asas legalitas, pertanggungjawaban pidana, serta pendekatan pemidanaan yang mengedepankan keseimbangan keadilan korektif, restoratif, dan rehabilitatif.',
                'file_pdf_path' => null,
            ],
            [
                'id' => 11,
                'nomor_tahun' => 'UU No. 8 Tahun 1981',
                'judul' => 'Hukum Acara Pidana (KUHAP)',
                'bidang' => 'Pidana',
                'ringkasan_awam' => 'Menjelaskan prosedur resmi pelaporan tindak pidana, penyelidikan, penyidikan, hak pelapor maupun tersangka untuk didampingi advokat, serta tahapan pemeriksaan perkara di pengadilan.',
                'file_pdf_path' => null,
            ],
            [
                'id' => 12,
                'nomor_tahun' => 'UU No. 20 Tahun 2008',
                'judul' => 'Usaha Mikro, Kecil, dan Menengah (UMKM)',
                'bidang' => 'Bisnis & UMKM',
                'ringkasan_awam' => 'Mengatur kriteria usaha mikro, kecil, dan menengah, kemudahan perizinan usaha, perlindungan kemitraan yang sehat, serta dukungan pemberdayaan bagi pelaku usaha daerah.',
                'file_pdf_path' => null,
            ],
        ];
    }
}
