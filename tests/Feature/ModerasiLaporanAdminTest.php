<?php

namespace Tests\Feature;

use App\Models\BidangHukum;
use App\Models\Konsultasi;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\ProfilAdvokat;
use App\Models\Ulasan;
use App\Models\User;
use App\Services\ModerasiService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModerasiLaporanAdminTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'nama'        => 'Admin Moderasi',
            'role'        => 'admin',
            'status_akun' => 'aktif',
        ], $overrides));
    }

    private function buatWarga(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'nama'        => 'Warga Pelapor',
            'role'        => 'masyarakat',
            'status_akun' => 'aktif',
        ], $overrides));
    }

    private function buatAdvokat(array $userOverrides = [], array $profilOverrides = []): array
    {
        $user = User::factory()->create(array_merge([
            'nama'        => 'Advokat Terlapor, S.H.',
            'role'        => 'advokat',
            'status_akun' => 'aktif',
        ], $userOverrides));

        $profil = ProfilAdvokat::create(array_merge([
            'user_id'           => $user->id,
            'no_kta'            => 'KTA-' . $user->id,
            'no_bas'            => 'BAS-' . $user->id,
            'tarif_konsultasi'  => 150000,
            'kuota_probono'     => 3,
            'tersedia'          => true,
            'status_verifikasi' => ProfilAdvokat::STATUS_TERVERIFIKASI,
        ], $profilOverrides));

        return [$user, $profil];
    }

    private function buatKonsultasiDanUlasan(
        User $warga,
        User $advokatUser,
        BidangHukum $bidang,
        int $rating,
        string $komentar = 'Ulasan klien.',
        string $statusModerasi = Ulasan::STATUS_DISETUJUI
    ): array {
        $konsultasi = Konsultasi::create([
            'masyarakat_id' => $warga->id,
            'advokat_id'    => $advokatUser->id,
            'bidang_id'     => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif'         => 150000,
            'judul'         => 'Konsultasi ' . uniqid(),
            'kronologi'     => 'Kronologi permasalahan hukum minimal tiga puluh karakter.',
            'status'        => Konsultasi::STATUS_SELESAI,
        ]);

        $ulasan = Ulasan::create([
            'konsultasi_id'   => $konsultasi->id,
            'masyarakat_id'   => $warga->id,
            'advokat_id'      => $advokatUser->id,
            'rating'          => $rating,
            'komentar'        => $komentar,
            'status_moderasi' => $statusModerasi,
        ]);

        return [$konsultasi, $ulasan];
    }

    public function test_guest_dan_role_non_admin_atau_admin_nonaktif_ditolak(): void
    {
        $warga = $this->buatWarga();
        [$advokatUser, $profil] = $this->buatAdvokat();
        $bidang = BidangHukum::create(['nama' => 'Hukum Perdata']);
        [, $ulasan] = $this->buatKonsultasiDanUlasan($warga, $advokatUser, $bidang, 4);

        $laporan = Laporan::create([
            'pelapor_id'  => $warga->id,
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => $profil->id,
            'alasan'      => 'Laporan uji coba otorisasi akses admin.',
            'status'      => Laporan::STATUS_BARU,
        ]);

        // Guest diarahkan ke login
        $this->get(route('admin.laporan.index'))->assertRedirect(route('login'));
        $this->patch(route('admin.laporan.tindak-lanjut', $laporan->id), ['status' => Laporan::STATUS_SELESAI])
            ->assertRedirect(route('login'));
        $this->patch(route('admin.ulasan.moderasi', $ulasan->id), ['status_moderasi' => Ulasan::STATUS_DITOLAK])
            ->assertRedirect(route('login'));

        // Masyarakat ditolak 403
        $this->actingAs($warga)->get(route('admin.laporan.index'))->assertForbidden();
        $this->actingAs($warga)
            ->patch(route('admin.laporan.tindak-lanjut', $laporan->id), ['status' => Laporan::STATUS_SELESAI])
            ->assertForbidden();
        $this->actingAs($warga)
            ->patch(route('admin.ulasan.moderasi', $ulasan->id), ['status_moderasi' => Ulasan::STATUS_DITOLAK])
            ->assertForbidden();

        // Advokat ditolak 403
        $this->actingAs($advokatUser)->get(route('admin.laporan.index'))->assertForbidden();
        $this->actingAs($advokatUser)
            ->patch(route('admin.laporan.tindak-lanjut', $laporan->id), ['status' => Laporan::STATUS_SELESAI])
            ->assertForbidden();
        $this->actingAs($advokatUser)
            ->patch(route('admin.ulasan.moderasi', $ulasan->id), ['status_moderasi' => Ulasan::STATUS_DITOLAK])
            ->assertForbidden();

        // Admin nonaktif ditolak oleh EnsureUserIsActive
        $adminNonaktif = $this->buatAdmin(['status_akun' => 'nonaktif']);
        $this->actingAs($adminNonaktif)
            ->get(route('admin.laporan.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
    }

    public function test_admin_dapat_memfilter_daftar_laporan_berdasarkan_status_tipe_dan_kata_kunci(): void
    {
        $admin = $this->buatAdmin();
        $pelapor1 = $this->buatWarga(['nama' => 'Pelapor Pertama']);
        $pelapor2 = $this->buatWarga(['nama' => 'Pelapor Kedua']);
        [$advokatUser, $profil] = $this->buatAdvokat(['nama' => 'Advokat Rujukan, S.H.']);
        $bidang = BidangHukum::create(['nama' => 'Hukum Ketenagakerjaan']);
        [$konsultasi, $ulasan] = $this->buatKonsultasiDanUlasan($pelapor1, $advokatUser, $bidang, 2, 'Komentar kurang pantas.');

        Laporan::create([
            'pelapor_id'  => $pelapor1->id,
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => $profil->id,
            'alasan'      => 'Informasi tarif advokat tidak sesuai deskripsi.',
            'status'      => Laporan::STATUS_BARU,
        ]);

        Laporan::create([
            'pelapor_id'  => $pelapor2->id,
            'target_tipe' => Laporan::TARGET_LAYANAN,
            'target_id'   => $konsultasi->id,
            'alasan'      => 'Sesi layanan konsultasi tidak ditanggapi sesuai jadwal.',
            'status'      => Laporan::STATUS_DIPROSES,
            'ditangani_oleh' => $admin->id,
        ]);

        Laporan::create([
            'pelapor_id'  => $pelapor1->id,
            'target_tipe' => Laporan::TARGET_ULASAN,
            'target_id'   => $ulasan->id,
            'alasan'      => 'Komentar ulasan mengandung kata kasar yang melanggar aturan.',
            'status'      => Laporan::STATUS_SELESAI,
            'ditangani_oleh' => $admin->id,
        ]);

        // Tanpa filter: semua tampil
        $semua = $this->actingAs($admin)->get(route('admin.laporan.index'));
        $semua->assertOk()
            ->assertSee('Informasi tarif advokat tidak sesuai deskripsi.')
            ->assertSee('Sesi layanan konsultasi tidak ditanggapi sesuai jadwal.')
            ->assertSee('Komentar ulasan mengandung kata kasar yang melanggar aturan.');

        // Filter status=baru
        $hanyaBaru = $this->actingAs($admin)->get(route('admin.laporan.index', ['status' => Laporan::STATUS_BARU]));
        $hanyaBaru->assertOk()
            ->assertSee('Informasi tarif advokat tidak sesuai deskripsi.')
            ->assertDontSee('Sesi layanan konsultasi tidak ditanggapi sesuai jadwal.')
            ->assertDontSee('Komentar ulasan mengandung kata kasar yang melanggar aturan.');

        // Filter target_tipe=layanan
        $hanyaLayanan = $this->actingAs($admin)->get(route('admin.laporan.index', ['target_tipe' => Laporan::TARGET_LAYANAN]));
        $hanyaLayanan->assertOk()
            ->assertSee('Sesi layanan konsultasi tidak ditanggapi sesuai jadwal.')
            ->assertDontSee('Informasi tarif advokat tidak sesuai deskripsi.')
            ->assertDontSee('Komentar ulasan mengandung kata kasar yang melanggar aturan.');

        // Filter kata kunci q
        $cariKata = $this->actingAs($admin)->get(route('admin.laporan.index', ['q' => 'kata kasar']));
        $cariKata->assertOk()
            ->assertSee('Komentar ulasan mengandung kata kasar yang melanggar aturan.')
            ->assertDontSee('Informasi tarif advokat tidak sesuai deskripsi.')
            ->assertDontSee('Sesi layanan konsultasi tidak ditanggapi sesuai jadwal.');
    }

    public function test_tindak_lanjut_laporan_mencatat_ditangani_oleh_dan_mengirim_notifikasi_ke_pelapor(): void
    {
        $admin = $this->buatAdmin(['nama' => 'Admin Penangan']);
        $pelapor = $this->buatWarga(['nama' => 'Siti Pelapor']);
        [, $profil] = $this->buatAdvokat();

        $laporan = Laporan::create([
            'pelapor_id'  => $pelapor->id,
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => $profil->id,
            'alasan'      => 'Dugaan pelanggaran etika layanan konsultasi.',
            'status'      => Laporan::STATUS_BARU,
        ]);

        // Status tidak valid ditolak validasi
        $this->actingAs($admin)
            ->patch(route('admin.laporan.tindak-lanjut', $laporan->id), ['status' => 'tidak_valid'])
            ->assertSessionHasErrors('status');

        $response = $this->actingAs($admin)
            ->patch(route('admin.laporan.tindak-lanjut', $laporan->id), [
                'status' => Laporan::STATUS_SELESAI,
            ]);

        $response->assertRedirect(route('admin.laporan.index', ['tab' => 'laporan']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('laporan', [
            'id'             => $laporan->id,
            'status'         => Laporan::STATUS_SELESAI,
            'ditangani_oleh' => $admin->id,
        ]);

        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $pelapor->id,
            'tipe'    => 'laporan_ditindaklanjuti',
        ]);
    }

    public function test_tindak_lanjut_laporan_ulasan_dapat_menyembunyikan_ulasan_dan_memperbarui_rating_rata_advokat(): void
    {
        $admin = $this->buatAdmin();
        $warga1 = $this->buatWarga(['nama' => 'Warga Satu']);
        $warga2 = $this->buatWarga(['nama' => 'Warga Dua']);
        [$advokatUser, $profil] = $this->buatAdvokat([], ['rating_rata' => 3.00]);
        $bidang = BidangHukum::create(['nama' => 'Hukum Keluarga']);

        // Dua ulasan awal disetujui: rating 5 dan 1 (rata-rata = 3.00)
        $this->buatKonsultasiDanUlasan($warga1, $advokatUser, $bidang, 5, 'Sangat membantu.');
        [, $ulasanBermasalah] = $this->buatKonsultasiDanUlasan($warga2, $advokatUser, $bidang, 1, 'Konten spam.');

        $laporan = Laporan::create([
            'pelapor_id'  => $warga1->id,
            'target_tipe' => Laporan::TARGET_ULASAN,
            'target_id'   => $ulasanBermasalah->id,
            'alasan'      => 'Ulasan berisi spam promosi tidak relevan.',
            'status'      => Laporan::STATUS_BARU,
        ]);

        $response = $this->actingAs($admin)
            ->patch(route('admin.laporan.tindak-lanjut', $laporan->id), [
                'status'      => Laporan::STATUS_SELESAI,
                'aksi_ulasan' => 'sembunyikan',
            ]);

        $response->assertRedirect(route('admin.laporan.index', ['tab' => 'laporan']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('laporan', [
            'id'             => $laporan->id,
            'status'         => Laporan::STATUS_SELESAI,
            'ditangani_oleh' => $admin->id,
        ]);

        $this->assertDatabaseHas('ulasan', [
            'id'              => $ulasanBermasalah->id,
            'status_moderasi' => Ulasan::STATUS_DITOLAK,
        ]);

        // Setelah ulasan rating 1 ditolak, hanya ulasan rating 5 yang dihitung -> rating_rata = 5.00
        $profil->refresh();
        $this->assertSame('5.00', number_format((float) $profil->rating_rata, 2, '.', ''));

        $this->assertSame(1, Notifikasi::where('user_id', $warga1->id)->where('tipe', 'laporan_ditindaklanjuti')->count());
    }

    public function test_admin_dapat_memoderasi_ulasan_langsung_dan_menutup_laporan_aktif_terkait(): void
    {
        $admin = $this->buatAdmin();
        $warga1 = $this->buatWarga();
        $warga2 = $this->buatWarga();
        [$advokatUser, $profil] = $this->buatAdvokat([], ['rating_rata' => 3.50]);
        $bidang = BidangHukum::create(['nama' => 'Hukum Bisnis']);

        $this->buatKonsultasiDanUlasan($warga1, $advokatUser, $bidang, 5, 'Penjelasan runtut.');
        [, $ulasan2] = $this->buatKonsultasiDanUlasan($warga2, $advokatUser, $bidang, 2, 'Bahasa kurang sopan.');

        $laporanTerkait = Laporan::create([
            'pelapor_id'  => $warga1->id,
            'target_tipe' => Laporan::TARGET_ULASAN,
            'target_id'   => $ulasan2->id,
            'alasan'      => 'Ulasan perlu ditinjau moderator.',
            'status'      => Laporan::STATUS_BARU,
        ]);

        // Tab ulasan dapat diakses & moderasi tolak + tutup laporan terkait
        $this->actingAs($admin)
            ->get(route('admin.laporan.index', ['tab' => 'ulasan']))
            ->assertOk()
            ->assertSee('Bahasa kurang sopan.');

        $this->actingAs($admin)
            ->patch(route('admin.ulasan.moderasi', $ulasan2->id), [
                'status_moderasi'        => Ulasan::STATUS_DITOLAK,
                'tandai_laporan_selesai' => 1,
            ])
            ->assertRedirect(route('admin.laporan.index', ['tab' => 'ulasan']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('ulasan', [
            'id'              => $ulasan2->id,
            'status_moderasi' => Ulasan::STATUS_DITOLAK,
        ]);
        $this->assertDatabaseHas('laporan', [
            'id'             => $laporanTerkait->id,
            'status'         => Laporan::STATUS_SELESAI,
            'ditangani_oleh' => $admin->id,
        ]);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $warga1->id,
            'tipe'    => 'laporan_ditindaklanjuti',
        ]);

        $profil->refresh();
        $this->assertSame('5.00', number_format((float) $profil->rating_rata, 2, '.', ''));

        // Pulihkan ulasan menjadi disetujui -> rata-rata kembali (5 + 2) / 2 = 3.50
        $this->actingAs($admin)
            ->patch(route('admin.ulasan.moderasi', $ulasan2->id), [
                'status_moderasi' => Ulasan::STATUS_DISETUJUI,
            ])
            ->assertRedirect(route('admin.laporan.index', ['tab' => 'ulasan']));

        $profil->refresh();
        $this->assertSame('3.50', number_format((float) $profil->rating_rata, 2, '.', ''));
    }

    public function test_tautan_moderasi_tampil_di_navigasi_admin_dan_target_advokat_konsisten_pakai_profil_id(): void
    {
        $admin = $this->buatAdmin();
        $pelapor = $this->buatWarga();
        [, $profil] = $this->buatAdvokat(['nama' => 'Advokat Konsisten, S.H.']);

        // Tautan Laporan & Moderasi tersedia dari halaman admin yang memakai layouts.app (navbar & profil admin)
        $this->actingAs($admin)
            ->get(route('admin.profil.edit'))
            ->assertOk()
            ->assertSee(route('admin.laporan.index'), false)
            ->assertSee('Laporan &amp; Moderasi', false);

        $this->actingAs($admin)
            ->get(route('admin.verifikasi-probono.index'))
            ->assertOk()
            ->assertSee(route('admin.laporan.index'), false);

        // TARGET_ADVOKAT merujuk konsisten ke profil_advokat.id
        $laporan = Laporan::create([
            'pelapor_id'  => $pelapor->id,
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => $profil->id,
            'alasan'      => 'Pengujian konsistensi target_id profil_advokat.',
            'status'      => Laporan::STATUS_BARU,
        ]);

        $resolved = $laporan->resolveTarget();
        $this->assertInstanceOf(ProfilAdvokat::class, $resolved);
        $this->assertSame($profil->id, $resolved->id);
    }

    public function test_moderasi_service_menolak_pengguna_non_admin_atau_nonaktif(): void
    {
        $warga = $this->buatWarga();
        $adminNonaktif = $this->buatAdmin(['status_akun' => 'nonaktif']);
        [, $profil] = $this->buatAdvokat();

        $laporan = Laporan::create([
            'pelapor_id'  => $warga->id,
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => $profil->id,
            'alasan'      => 'Pengujian otorisasi lapisan service moderasi.',
            'status'      => Laporan::STATUS_BARU,
        ]);

        $service = app(ModerasiService::class);

        $this->expectException(AuthorizationException::class);
        $service->tindakLanjutLaporan($laporan->id, ['status' => Laporan::STATUS_SELESAI], $adminNonaktif);
    }
}
