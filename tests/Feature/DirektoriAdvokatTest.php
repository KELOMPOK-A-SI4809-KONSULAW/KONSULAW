<?php

namespace Tests\Feature;

use App\Models\BidangHukum;
use App\Models\Konsultasi;
use App\Models\ProfilAdvokat;
use App\Models\Ulasan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirektoriAdvokatTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdvokat(array $userOverrides = [], array $profilOverrides = []): array
    {
        $user = User::factory()->create(array_merge([
            'role'        => 'advokat',
            'status_akun' => 'aktif',
        ], $userOverrides));

        $profil = ProfilAdvokat::create(array_merge([
            'user_id'           => $user->id,
            'no_kta'            => 'KTA-' . $user->id,
            'no_bas'            => 'BAS-' . $user->id,
            'tarif_konsultasi'  => 150000,
            'kuota_probono'     => 3,
            'ketersediaan'      => true,
            'status_verifikasi' => ProfilAdvokat::STATUS_TERVERIFIKASI,
        ], $profilOverrides));

        return [$user, $profil];
    }

    private function buatUlasan(User $advokatUser, User $warga, BidangHukum $bidang, int $rating, string $statusModerasi = 'disetujui', ?string $komentar = 'Pelayanan sangat jelas.'): Ulasan
    {
        $konsultasi = Konsultasi::create([
            'masyarakat_id' => $warga->id,
            'advokat_id'    => $advokatUser->id,
            'bidang_id'     => $bidang->id,
            'jenis_layanan' => 'reguler',
            'judul'         => 'Konsultasi Uji ' . uniqid(),
            'kronologi'     => 'Kronologi uji coba konsultasi.',
            'status'        => 'selesai',
        ]);

        return Ulasan::create([
            'konsultasi_id'   => $konsultasi->id,
            'masyarakat_id'   => $warga->id,
            'advokat_id'      => $advokatUser->id,
            'rating'          => $rating,
            'komentar'        => $komentar,
            'status_moderasi' => $statusModerasi,
        ]);
    }

    public function test_tamu_dapat_mengakses_direktori_advokat_dan_hanya_melihat_advokat_terverifikasi(): void
    {
        [$advTerverifikasi] = $this->buatAdvokat(['nama' => 'Ratna Terverifikasi, S.H.'], [
            'status_verifikasi' => ProfilAdvokat::STATUS_TERVERIFIKASI,
        ]);
        [$advPending] = $this->buatAdvokat(['nama' => 'Budi Pending, S.H.'], [
            'status_verifikasi' => ProfilAdvokat::STATUS_PENDING,
        ]);
        [$advDitolak] = $this->buatAdvokat(['nama' => 'Candra Ditolak, S.H.'], [
            'status_verifikasi' => ProfilAdvokat::STATUS_DITOLAK,
        ]);
        [$advBelum] = $this->buatAdvokat(['nama' => 'Dina Belum Diajukan, S.H.'], [
            'status_verifikasi' => ProfilAdvokat::STATUS_BELUM_DIAJUKAN,
        ]);

        $response = $this->get(route('advokat.index'));

        $response->assertOk();
        $response->assertSee($advTerverifikasi->nama);
        $response->assertSee('Terverifikasi');
        $response->assertDontSee($advPending->nama);
        $response->assertDontSee($advDitolak->nama);
        $response->assertDontSee($advBelum->nama);
    }

    public function test_kartu_advokat_menampilkan_bidang_wilayah_tarif_probono_dan_rating(): void
    {
        $wilayah = Wilayah::create(['nama' => 'Kabupaten Bandung', 'tingkat' => 'kabupaten_kota']);
        $b1 = BidangHukum::create(['nama' => 'Hukum Pertanahan']);
        $b2 = BidangHukum::create(['nama' => 'Hukum Perdata']);
        $b3 = BidangHukum::create(['nama' => 'Hukum Pidana']);

        [$advUser, $profil] = $this->buatAdvokat(
            ['nama' => 'Siti Nurhaliza, S.H.', 'wilayah_id' => $wilayah->id],
            ['tarif_konsultasi' => 225000, 'kuota_probono' => 4, 'ketersediaan' => true]
        );
        $profil->wilayahPraktik()->attach([$wilayah->id]);
        $profil->bidangHukum()->attach([$b1->id, $b2->id, $b3->id]);

        // Advokat lain yang tersedia namun belum memiliki ulasan disetujui
        [$advBaru] = $this->buatAdvokat(
            ['nama' => 'Andi Baru, S.H.'],
            ['tarif_konsultasi' => 100000, 'kuota_probono' => 0, 'tersedia' => true]
        );
        // Advokat dengan tersedia = false tidak tampil di direktori (flowbisnis.md)
        [$advTutup] = $this->buatAdvokat(
            ['nama' => 'Andi Tutup, S.H.'],
            ['tarif_konsultasi' => 100000, 'kuota_probono' => 0, 'tersedia' => false]
        );

        $warga = User::factory()->create(['role' => 'masyarakat']);
        $this->buatUlasan($advUser, $warga, $b1, 5, 'disetujui');
        // Ulasan ditolak tidak boleh dihitung ke publik
        $this->buatUlasan($advBaru, $warga, $b1, 1, 'ditolak', 'Spam tidak valid');

        $response = $this->get(route('advokat.index'));

        $response->assertOk();
        $response->assertSee('Siti Nurhaliza, S.H.');
        $response->assertSee('Kabupaten Bandung');
        $response->assertSee('Hukum Pertanahan');
        $response->assertSee('Hukum Perdata');
        $response->assertSee('+1');
        $response->assertSee('Rp 225.000 / sesi');
        $response->assertSee('Pro Bono: Sisa 4');
        $response->assertSee('5.0');
        $response->assertSee('(1 ulasan)');

        $response->assertSee('Andi Baru, S.H.');
        $response->assertSee('Belum ada ulasan');
        $response->assertDontSee('Andi Tutup, S.H.');
    }

    public function test_direktori_advokat_mendukung_pagination(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            $this->buatAdvokat(['nama' => "Advokat Paginate {$i}, S.H."]);
        }

        $page1 = $this->get(route('advokat.index'));
        $page1->assertOk();
        $page1->assertSee('Menampilkan');
        $page1->assertSee('11');

        $page2 = $this->get(route('advokat.index', ['page' => 2]));
        $page2->assertOk();
        $page2->assertSee('Advokat Paginate 1, S.H.');
    }

    public function test_empty_state_tampil_ketika_belum_ada_advokat_terverifikasi(): void
    {
        $response = $this->get(route('advokat.index'));

        $response->assertOk();
        $response->assertSee('Belum ada advokat terverifikasi');
    }

    public function test_pencarian_kata_kunci_dan_filter_wilayah_bidang_probono_ketersediaan_bekerja(): void
    {
        $bandung = Wilayah::create(['nama' => 'Kabupaten Bandung', 'tingkat' => 'kabupaten_kota']);
        $jakarta = Wilayah::create(['nama' => 'Kota Jakarta Selatan', 'tingkat' => 'kabupaten_kota']);

        $pertanahan = BidangHukum::create(['nama' => 'Hukum Pertanahan']);
        $pidana = BidangHukum::create(['nama' => 'Hukum Pidana']);

        [$advA, $profilA] = $this->buatAdvokat(
            ['nama' => 'Ratna Agraria, S.H.', 'wilayah_id' => $bandung->id],
            ['tarif_konsultasi' => 120000, 'kuota_probono' => 5, 'ketersediaan' => true, 'biografi' => 'Spesialis sengketa batas sawah desa.']
        );
        $profilA->wilayahPraktik()->attach([$bandung->id]);
        $profilA->bidangHukum()->attach([$pertanahan->id]);

        [$advB, $profilB] = $this->buatAdvokat(
            ['nama' => 'Rudi Pidana, S.H.', 'wilayah_id' => $jakarta->id],
            ['tarif_konsultasi' => 300000, 'kuota_probono' => 0, 'tersedia' => true, 'biografi' => 'Konsultan hukum pidana umum.']
        );
        $profilB->wilayahPraktik()->attach([$jakarta->id]);
        $profilB->bidangHukum()->attach([$pidana->id]);

        [$advTutup, $profilTutup] = $this->buatAdvokat(
            ['nama' => 'Budi Tutup, S.H.', 'wilayah_id' => $jakarta->id],
            ['tarif_konsultasi' => 250000, 'kuota_probono' => 2, 'tersedia' => false, 'biografi' => 'Advokat non-tersedia.']
        );
        $profilTutup->wilayahPraktik()->attach([$jakarta->id]);
        $profilTutup->bidangHukum()->attach([$pidana->id]);

        // Filter kata kunci
        $this->get(route('advokat.index', ['q' => 'sawah']))
            ->assertOk()
            ->assertSee('Ratna Agraria, S.H.')
            ->assertDontSee('Rudi Pidana, S.H.')
            ->assertDontSee('Budi Tutup, S.H.');

        // Filter wilayah
        $this->get(route('advokat.index', ['wilayah' => 'Jakarta']))
            ->assertOk()
            ->assertSee('Rudi Pidana, S.H.')
            ->assertDontSee('Ratna Agraria, S.H.')
            ->assertDontSee('Budi Tutup, S.H.');

        // Filter bidang keahlian
        $this->get(route('advokat.index', ['bidang' => 'Hukum Pertanahan']))
            ->assertOk()
            ->assertSee('Ratna Agraria, S.H.')
            ->assertDontSee('Rudi Pidana, S.H.');

        // Filter kuota pro bono & sedang buka layanan
        $this->get(route('advokat.index', ['pro_bono' => 1, 'tersedia' => 1]))
            ->assertOk()
            ->assertSee('Ratna Agraria, S.H.')
            ->assertDontSee('Rudi Pidana, S.H.');

        // Empty state khusus filter tidak ada hasil
        $this->get(route('advokat.index', ['q' => 'TidakAdaSamaSekaliXYZ']))
            ->assertOk()
            ->assertSee('Tidak ada advokat yang sesuai')
            ->assertSee('Reset Filter');
    }

    public function test_filter_rating_minimum_dan_pengurutan_tarif_bekerja(): void
    {
        $bidang = BidangHukum::create(['nama' => 'Hukum Perdata']);
        $warga = User::factory()->create(['role' => 'masyarakat']);

        [$advTinggi] = $this->buatAdvokat(['nama' => 'Advokat Rating Tinggi, S.H.'], ['tarif_konsultasi' => 300000]);
        [$advRendah] = $this->buatAdvokat(['nama' => 'Advokat Rating Rendah, S.H.'], ['tarif_konsultasi' => 100000]);
        [$advTanpaUlasan] = $this->buatAdvokat(['nama' => 'Advokat Baru, S.H.'], ['tarif_konsultasi' => 150000]);

        $this->buatUlasan($advTinggi, $warga, $bidang, 5, 'disetujui');
        $this->buatUlasan($advRendah, $warga, $bidang, 3, 'disetujui');

        // Rating >= 4.5 hanya menampilkan Advokat Rating Tinggi
        $this->get(route('advokat.index', ['rating_min' => '4.5']))
            ->assertOk()
            ->assertSee('Advokat Rating Tinggi, S.H.')
            ->assertDontSee('Advokat Rating Rendah, S.H.')
            ->assertDontSee('Advokat Baru, S.H.');

        // Urutkan tarif terendah menempatkan Rp 100.000 paling awal
        $sorted = $this->get(route('advokat.index', ['urutkan' => 'tarif_terendah']));
        $sorted->assertOk();
        $sorted->assertSeeInOrder([
            'Advokat Rating Rendah, S.H.',
            'Advokat Baru, S.H.',
            'Advokat Rating Tinggi, S.H.',
        ]);
    }

    public function test_halaman_detail_profil_advokat_terverifikasi_dapat_diakses_dan_menampilkan_info_lengkap(): void
    {
        $bandung = Wilayah::create(['nama' => 'Kota Bandung', 'tingkat' => 'kabupaten_kota']);
        $b1 = BidangHukum::create(['nama' => 'Hukum Pertanahan']);
        $b2 = BidangHukum::create(['nama' => 'Hukum Keluarga & Waris']);
        $b3 = BidangHukum::create(['nama' => 'Hukum Ketenagakerjaan']);

        [$advUser, $profil] = $this->buatAdvokat(
            ['nama' => 'Yohanes Bria, S.H., M.H.', 'wilayah_id' => $bandung->id],
            [
                'no_kta'              => 'KTA-PERADI-2025-999',
                'nama_organisasi'     => 'LBH Nusantara',
                'tahun_mulai_praktik' => 2018,
                'biografi'            => 'Berpengalaman menangani sengketa tanah adat dan ketenagakerjaan desa.',
                'tarif_konsultasi'    => 175000,
                'kuota_probono'       => 6,
                'ketersediaan'        => true,
            ]
        );
        $profil->wilayahPraktik()->attach([$bandung->id]);
        $profil->bidangHukum()->attach([$b1->id, $b2->id, $b3->id]);

        $warga = User::factory()->create(['nama' => 'Siti Aminah', 'role' => 'masyarakat', 'wilayah_id' => $bandung->id]);
        $this->buatUlasan($advUser, $warga, $b1, 5, 'disetujui', 'Penjelasan hukum sangat mudah dipahami warga.');
        $this->buatUlasan($advUser, $warga, $b2, 1, 'ditolak', 'Komentar yang tidak lolos moderasi.');

        $response = $this->get(route('advokat.show', $profil->id));

        $response->assertOk();
        $response->assertSee('Yohanes Bria, S.H., M.H.');
        $response->assertSee('Terverifikasi');
        $response->assertSee('KTA-PERADI-2025-999');
        $response->assertSee('LBH Nusantara');
        $response->assertSee('Berpengalaman menangani sengketa tanah adat dan ketenagakerjaan desa.');
        $response->assertSee('Hukum Pertanahan');
        $response->assertSee('Hukum Keluarga &amp; Waris', false);
        $response->assertSee('Hukum Ketenagakerjaan');
        $response->assertSee('Rp 175.000');
        $response->assertSee('Sisa 6 Kuota');
        $response->assertSee('Penjelasan hukum sangat mudah dipahami warga.');
        $response->assertDontSee('Komentar yang tidak lolos moderasi.');
        $response->assertSee('Ajukan Konsultasi');
    }

    public function test_detail_profil_advokat_belum_terverifikasi_tidak_dapat_diakses_publik(): void
    {
        [, $profilPending] = $this->buatAdvokat(['nama' => 'Advokat Belum Verif'], [
            'status_verifikasi' => ProfilAdvokat::STATUS_PENDING,
        ]);

        $this->get(route('advokat.show', $profilPending->id))
            ->assertNotFound();
    }

    public function test_detail_profil_menampilkan_tombol_buka_konsultasi_jika_masyarakat_punya_sesi_aktif(): void
    {
        $bidang = BidangHukum::create(['nama' => 'Hukum Perdata']);
        [$advUser, $profil] = $this->buatAdvokat(['nama' => 'Ratna Aktif, S.H.']);
        $warga = User::factory()->create(['role' => 'masyarakat']);

        $konsultasiAktif = Konsultasi::create([
            'masyarakat_id' => $warga->id,
            'advokat_id'    => $advUser->id,
            'bidang_id'     => $bidang->id,
            'jenis_layanan' => 'reguler',
            'judul'         => 'Sengketa Kontrak Sewa',
            'kronologi'     => 'Masalah sewa lahan.',
            'status'        => 'diajukan',
        ]);

        $response = $this->actingAs($warga)->get(route('advokat.show', $profil->id));

        $response->assertOk();
        $response->assertSee('Buka Konsultasi');
        $response->assertSee(route('konsultasi.show', $konsultasiAktif->id));
    }
}
