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

        // Advokat lain dengan 0 ulasan & ketersediaan tutup
        [$advTutup] = $this->buatAdvokat(
            ['nama' => 'Andi Tutup, S.H.'],
            ['tarif_konsultasi' => 100000, 'kuota_probono' => 0, 'ketersediaan' => false]
        );

        // Buat 1 ulasan untuk Siti
        $warga = User::factory()->create(['role' => 'masyarakat']);
        $konsultasi = Konsultasi::create([
            'masyarakat_id'  => $warga->id,
            'advokat_id'     => $advUser->id,
            'bidang_id'      => $b1->id,
            'jenis_layanan'  => 'reguler',
            'judul'          => 'Konsultasi Sengketa Tanah',
            'kronologi'      => 'Kronologi uji coba konsultasi.',
            'status'         => 'selesai',
        ]);
        Ulasan::create([
            'konsultasi_id' => $konsultasi->id,
            'masyarakat_id' => $warga->id,
            'advokat_id'    => $advUser->id,
            'rating'        => 5,
            'komentar'      => 'Sangat membantu.',
        ]);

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

        $response->assertSee('Andi Tutup, S.H.');
        $response->assertSee('Belum ada ulasan');
        $response->assertSee('Sedang Tutup');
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
}
