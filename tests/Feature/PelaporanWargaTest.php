<?php

namespace Tests\Feature;

use App\Models\BidangHukum;
use App\Models\Konsultasi;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\ProfilAdvokat;
use App\Models\Ulasan;
use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Tests\TestCase;

class PelaporanWargaTest extends TestCase
{
    use RefreshDatabase;

    private function buatWarga(string $statusAkun = 'aktif'): User
    {
        return User::factory()->create([
            'role'           => 'masyarakat',
            'status_akun'    => $statusAkun,
            'status_ekonomi' => 'reguler',
        ]);
    }

    /**
     * @return array{User, ProfilAdvokat}
     */
    private function buatAdvokat(
        string $statusVerifikasi = ProfilAdvokat::STATUS_TERVERIFIKASI,
        bool $tersedia = true,
        string $statusAkun = 'aktif'
    ): array {
        $user = User::factory()->create([
            'role'        => 'advokat',
            'status_akun' => $statusAkun,
        ]);

        $profil = ProfilAdvokat::create([
            'user_id'           => $user->id,
            'no_kta'            => 'KTA-LPR-' . $user->id,
            'no_bas'            => 'BAS-LPR-' . $user->id,
            'tarif_konsultasi'  => 150000,
            'kuota_probono'     => 2,
            'kuota_terpakai'    => 0,
            'tersedia'          => $tersedia,
            'ketersediaan'      => $tersedia,
            'status_verifikasi' => $statusVerifikasi,
        ]);

        return [$user, $profil];
    }

    private function buatKonsultasi(User $warga, User $advokatUser, string $status = Konsultasi::STATUS_SELESAI): Konsultasi
    {
        $bidang = BidangHukum::firstOrCreate(
            ['nama' => 'Hukum Perdata'],
            ['deskripsi' => 'Perdata umum']
        );

        return Konsultasi::create([
            'masyarakat_id' => $warga->id,
            'advokat_id'    => $advokatUser->id,
            'bidang_id'     => $bidang->id,
            'jenis_layanan' => 'reguler',
            'judul'         => 'Konsultasi Perjanjian Sewa',
            'kronologi'     => 'Kronologi lengkap kasus sengketa perjanjian sewa rumah.',
            'status'        => $status,
        ]);
    }

    private function buatUlasan(User $warga, User $advokatUser, Konsultasi $konsultasi, string $statusModerasi = Ulasan::STATUS_DISETUJUI): Ulasan
    {
        return Ulasan::create([
            'konsultasi_id'   => $konsultasi->id,
            'masyarakat_id'   => $warga->id,
            'advokat_id'      => $advokatUser->id,
            'rating'          => 5,
            'komentar'        => 'Penjelasan advokat jelas dan sangat membantu.',
            'status_moderasi' => $statusModerasi,
        ]);
    }

    public function test_warga_berhasil_melapor_advokat_layanan_dan_ulasan(): void
    {
        $warga = $this->buatWarga();
        $wargaLain = $this->buatWarga();
        [$advUser, $profil] = $this->buatAdvokat();
        $konsultasiWarga = $this->buatKonsultasi($warga, $advUser);
        $konsultasiLain = $this->buatKonsultasi($wargaLain, $advUser);
        $ulasanLain = $this->buatUlasan($wargaLain, $advUser, $konsultasiLain);

        // 1. Lapor Advokat (target_id = profil_advokat.id)
        $this->actingAs($warga)
            ->from(route('advokat.show', $profil->id))
            ->post(route('laporan.store'), [
                'target_tipe' => Laporan::TARGET_ADVOKAT,
                'target_id'   => $profil->id,
                'alasan'      => 'Profil mencantumkan informasi yang tidak sesuai fakta praktik.',
            ])
            ->assertRedirect(route('advokat.show', $profil->id))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('laporan', [
            'pelapor_id'  => $warga->id,
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => $profil->id,
            'status'      => Laporan::STATUS_BARU,
        ]);

        // 2. Lapor Layanan (target_id = konsultasi.id)
        $this->actingAs($warga)
            ->from(route('konsultasi.show', $konsultasiWarga->id))
            ->post(route('laporan.store'), [
                'target_tipe' => Laporan::TARGET_LAYANAN,
                'target_id'   => $konsultasiWarga->id,
                'alasan'      => 'Advokat tidak merespons sesi konsultasi sesuai jadwal yang disepakati.',
            ])
            ->assertRedirect(route('konsultasi.show', $konsultasiWarga->id))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('laporan', [
            'pelapor_id'  => $warga->id,
            'target_tipe' => Laporan::TARGET_LAYANAN,
            'target_id'   => $konsultasiWarga->id,
            'status'      => Laporan::STATUS_BARU,
        ]);

        // 3. Lapor Ulasan milik orang lain (target_id = ulasan.id)
        $this->actingAs($warga)
            ->from(route('advokat.show', $profil->id))
            ->post(route('laporan.store'), [
                'target_tipe' => Laporan::TARGET_ULASAN,
                'target_id'   => $ulasanLain->id,
                'alasan'      => 'Ulasan mengandung kata-kata kasar yang melanggar etika komunitas.',
            ])
            ->assertRedirect(route('advokat.show', $profil->id))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('laporan', [
            'pelapor_id'  => $warga->id,
            'target_tipe' => Laporan::TARGET_ULASAN,
            'target_id'   => $ulasanLain->id,
            'status'      => Laporan::STATUS_BARU,
        ]);
    }

    public function test_validasi_menolak_input_tidak_valid_dan_tidak_menyimpan_laporan(): void
    {
        $warga = $this->buatWarga();
        [, $profil] = $this->buatAdvokat();

        // target_tipe kosong & tidak dikenal
        $this->actingAs($warga)->post(route('laporan.store'), [
            'target_tipe' => '',
            'target_id'   => $profil->id,
            'alasan'      => str_repeat('a', 25),
        ])->assertSessionHasErrors('target_tipe');

        $this->actingAs($warga)->post(route('laporan.store'), [
            'target_tipe' => 'pengguna',
            'target_id'   => $profil->id,
            'alasan'      => str_repeat('a', 25),
        ])->assertSessionHasErrors('target_tipe');

        // target_id kosong & bukan angka
        $this->actingAs($warga)->post(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => '',
            'alasan'      => str_repeat('a', 25),
        ])->assertSessionHasErrors('target_id');

        $this->actingAs($warga)->post(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => 'abc',
            'alasan'      => str_repeat('a', 25),
        ])->assertSessionHasErrors('target_id');

        // alasan kosong, 19 karakter, dan 1001 karakter
        $this->actingAs($warga)->post(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => $profil->id,
            'alasan'      => '',
        ])->assertSessionHasErrors('alasan');

        $this->actingAs($warga)->post(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => $profil->id,
            'alasan'      => str_repeat('a', 19),
        ])->assertSessionHasErrors('alasan');

        $this->actingAs($warga)->post(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => $profil->id,
            'alasan'      => str_repeat('a', 1001),
        ])->assertSessionHasErrors('alasan');

        $this->assertDatabaseCount('laporan', 0);
    }

    public function test_mass_assignment_status_pelapor_dan_petugas_diabaikan(): void
    {
        $warga = $this->buatWarga();
        $orangLain = $this->buatWarga();
        $admin = User::factory()->create(['role' => 'admin']);
        [, $profil] = $this->buatAdvokat();

        $this->actingAs($warga)
            ->post(route('laporan.store'), [
                'target_tipe'    => Laporan::TARGET_ADVOKAT,
                'target_id'      => $profil->id,
                'alasan'         => 'Percobaan manipulasi field internal laporan oleh klien.',
                'status'         => Laporan::STATUS_SELESAI,
                'pelapor_id'     => $orangLain->id,
                'ditangani_oleh' => $admin->id,
            ])
            ->assertSessionHas('success');

        $laporan = Laporan::firstOrFail();
        $this->assertEquals(Laporan::STATUS_BARU, $laporan->status);
        $this->assertEquals($warga->id, $laporan->pelapor_id);
        $this->assertNull($laporan->ditangani_oleh);
    }

    public function test_aturan_target_advokat_layanan_dan_ulasan_ditegakkan(): void
    {
        $warga = $this->buatWarga();
        $wargaLain = $this->buatWarga();
        [$advUser, $profilAktif] = $this->buatAdvokat();
        [, $profilPending] = $this->buatAdvokat(ProfilAdvokat::STATUS_PENDING);
        [, $profilTutup] = $this->buatAdvokat(ProfilAdvokat::STATUS_TERVERIFIKASI, false);
        [, $profilNonaktif] = $this->buatAdvokat(ProfilAdvokat::STATUS_TERVERIFIKASI, true, 'nonaktif');

        $konsultasiMilikSendiri = $this->buatKonsultasi($warga, $advUser);
        $ulasanMilikSendiri = $this->buatUlasan($warga, $advUser, $konsultasiMilikSendiri);

        $konsultasiMilikLain = $this->buatKonsultasi($wargaLain, $advUser);
        $ulasanPending = $this->buatUlasan($wargaLain, $advUser, $konsultasiMilikLain, Ulasan::STATUS_PENDING);

        $alasan = 'Alasan pelaporan yang valid lebih dari dua puluh karakter.';

        // Target tidak ada -> 404
        $this->actingAs($warga)->post(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => 999999,
            'alasan'      => $alasan,
        ])->assertNotFound();

        $this->actingAs($warga)->post(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_LAYANAN,
            'target_id'   => 999999,
            'alasan'      => $alasan,
        ])->assertNotFound();

        $this->actingAs($warga)->post(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_ULASAN,
            'target_id'   => 999999,
            'alasan'      => $alasan,
        ])->assertNotFound();

        // Advokat belum terverifikasi / tutup / nonaktif -> 404
        foreach ([$profilPending, $profilTutup, $profilNonaktif] as $p) {
            $this->actingAs($warga)->post(route('laporan.store'), [
                'target_tipe' => Laporan::TARGET_ADVOKAT,
                'target_id'   => $p->id,
                'alasan'      => $alasan,
            ])->assertNotFound();
        }

        // Layanan milik warga lain -> 403
        $this->actingAs($warga)->post(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_LAYANAN,
            'target_id'   => $konsultasiMilikLain->id,
            'alasan'      => $alasan,
        ])->assertForbidden();

        // Ulasan belum disetujui -> 404
        $this->actingAs($warga)->post(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_ULASAN,
            'target_id'   => $ulasanPending->id,
            'alasan'      => $alasan,
        ])->assertNotFound();

        // Ulasan sendiri -> 422 / error pada alasan
        $this->actingAs($warga)
            ->postJson(route('laporan.store'), [
                'target_tipe' => Laporan::TARGET_ULASAN,
                'target_id'   => $ulasanMilikSendiri->id,
                'alasan'      => $alasan,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('alasan');

        $this->assertDatabaseCount('laporan', 0);
    }

    public function test_pencegahan_duplikasi_laporan_aktif_dan_boleh_ulang_setelah_selesai(): void
    {
        $warga = $this->buatWarga();
        $wargaLain = $this->buatWarga();
        [, $profil1] = $this->buatAdvokat();
        [, $profil2] = $this->buatAdvokat();
        $alasan = 'Pelanggaran kode etik pada profil advokat yang bersangkutan.';

        // Laporan pertama (status baru) -> berhasil
        $this->actingAs($warga)->post(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => $profil1->id,
            'alasan'      => $alasan,
        ])->assertSessionHas('success');

        // Laporan kedua saat status baru -> ditolak
        $this->actingAs($warga)->postJson(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => $profil1->id,
            'alasan'      => $alasan,
        ])->assertStatus(422)->assertJsonValidationErrors('alasan');

        $laporan = Laporan::firstOrFail();
        $laporan->update(['status' => Laporan::STATUS_DIPROSES]);

        // Laporan kedua saat status diproses -> tetap ditolak
        $this->actingAs($warga)->postJson(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => $profil1->id,
            'alasan'      => $alasan,
        ])->assertStatus(422);

        $this->assertEquals(1, Laporan::where('pelapor_id', $warga->id)->count());

        // Warga lain boleh melaporkan target yang sama
        $this->actingAs($wargaLain)->post(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => $profil1->id,
            'alasan'      => $alasan,
        ])->assertSessionHas('success');

        // Pelapor sama boleh melaporkan target lain
        $this->actingAs($warga)->post(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => $profil2->id,
            'alasan'      => $alasan,
        ])->assertSessionHas('success');

        // Setelah laporan pertama selesai, pelapor boleh melapor ulang
        $laporan->update(['status' => Laporan::STATUS_SELESAI]);
        $this->actingAs($warga)->post(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => $profil1->id,
            'alasan'      => 'Laporan lanjutan setelah laporan sebelumnya selesai ditinjau.',
        ])->assertSessionHas('success');
    }

    public function test_throttle_laporan_mengembalikan_429_saat_melewati_batas(): void
    {
        $warga = $this->buatWarga();
        [, $profil] = $this->buatAdvokat();

        $key = 'laporan' . $warga->id;
        // Simulasikan 10 request pada limiter 'laporan' (key Laravel throttle memakai hash/md5 dari name+key)
        // Paling akurat: kirim 10 request ke target berbeda atau isi limiter via endpoint
        for ($i = 0; $i < 10; $i++) {
            [, $p] = $this->buatAdvokat();
            $this->actingAs($warga)->post(route('laporan.store'), [
                'target_tipe' => Laporan::TARGET_ADVOKAT,
                'target_id'   => $p->id,
                'alasan'      => 'Pengujian batas rate limiter laporan yang kesekian kalinya.',
            ])->assertSessionHas('success');
        }

        // Request ke-11 dalam 1 jam -> 429 Too Many Requests
        $this->actingAs($warga)->post(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => $profil->id,
            'alasan'      => 'Request kesebelas seharusnya ditolak oleh rate limiter.',
        ])->assertStatus(429);

        RateLimiter::clear('laporan' . $warga->id);
    }

    public function test_notifikasi_ke_admin_aktif_dan_atomik_transaksi(): void
    {
        $warga = $this->buatWarga();
        $adminAktif1 = User::factory()->create(['role' => 'admin', 'status_akun' => 'aktif']);
        $adminAktif2 = User::factory()->create(['role' => 'admin', 'status_akun' => 'aktif']);
        $adminNonaktif = User::factory()->create(['role' => 'admin', 'status_akun' => 'nonaktif']);
        $advokatLain = User::factory()->create(['role' => 'advokat', 'status_akun' => 'aktif']);
        [, $profil] = $this->buatAdvokat();

        $alasanRahasia = 'Alasan sensitif pelapor yang tidak boleh bocor ke isi notifikasi.';

        $this->actingAs($warga)->post(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => $profil->id,
            'alasan'      => $alasanRahasia,
        ])->assertSessionHas('success');

        foreach ([$adminAktif1, $adminAktif2] as $admin) {
            $notif = Notifikasi::where('user_id', $admin->id)->get();
            $this->assertCount(1, $notif);
            $this->assertEquals(Notifikasi::TIPE_LAPORAN_BARU, $notif->first()->tipe);
            $this->assertEquals(route('admin.laporan.index', ['status' => Laporan::STATUS_BARU]), $notif->first()->tautan);
            $this->assertStringNotContainsString($alasanRahasia, $notif->first()->isi);
        }

        $this->assertEquals(0, Notifikasi::where('user_id', $adminNonaktif->id)->count());
        $this->assertEquals(0, Notifikasi::where('user_id', $advokatLain->id)->count());
    }

    public function test_transaksi_laporan_rollback_jika_notifikasi_gagal(): void
    {
        $warga = $this->buatWarga();
        User::factory()->create(['role' => 'admin', 'status_akun' => 'aktif']);
        [, $profil] = $this->buatAdvokat();

        $this->mock(NotifikasiService::class, function ($mock) {
            $mock->shouldReceive('kirimLaporanBaruKeAdmin')
                ->andThrow(new RuntimeException('Simulasi gagal kirim notifikasi'));
        });

        $this->expectException(RuntimeException::class);
        try {
            $this->withoutExceptionHandling()
                ->actingAs($warga)
                ->post(route('laporan.store'), [
                    'target_tipe' => Laporan::TARGET_ADVOKAT,
                    'target_id'   => $profil->id,
                    'alasan'      => 'Laporan ini harus gagal tersimpan jika notifikasi gagal.',
                ]);
        } finally {
            $this->assertDatabaseMissing('laporan', [
                'pelapor_id' => $warga->id,
                'target_id'  => $profil->id,
            ]);
        }
    }

    public function test_tanpa_admin_aktif_laporan_tetap_tersimpan(): void
    {
        $warga = $this->buatWarga();
        [, $profil] = $this->buatAdvokat();

        $this->actingAs($warga)->post(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => $profil->id,
            'alasan'      => 'Laporan tetap tersimpan meskipun belum ada admin aktif.',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('laporan', [
            'pelapor_id' => $warga->id,
            'target_id'  => $profil->id,
        ]);
    }

    public function test_akses_berdasarkan_peran_dan_status_akun(): void
    {
        $wargaNonaktif = $this->buatWarga('nonaktif');
        $admin = User::factory()->create(['role' => 'admin']);
        [$advUser, $profil] = $this->buatAdvokat();

        $payload = [
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => $profil->id,
            'alasan'      => 'Pengujian akses endpoint pelaporan untuk berbagai peran.',
        ];

        // Tamu -> login
        $this->post(route('laporan.store'), $payload)->assertRedirect(route('login'));

        // Advokat & Admin -> 403
        $this->actingAs($advUser)->post(route('laporan.store'), $payload)->assertForbidden();
        $this->actingAs($admin)->post(route('laporan.store'), $payload)->assertForbidden();

        // Warga nonaktif -> ditolak middleware aktif, diarahkan ke login
        $this->actingAs($wargaNonaktif)->post(route('laporan.store'), $payload)->assertRedirect(route('login'));

        $this->assertDatabaseCount('laporan', 0);
    }

    public function test_tampilan_tombol_laporkan_dan_sudah_dilaporkan_di_halaman_publik_dan_konsultasi(): void
    {
        $warga = $this->buatWarga();
        $wargaLain = $this->buatWarga();
        $admin = User::factory()->create(['role' => 'admin']);
        [$advUser, $profil] = $this->buatAdvokat();
        $konsultasi = $this->buatKonsultasi($warga, $advUser);
        $konsultasiLain = $this->buatKonsultasi($wargaLain, $advUser);
        $this->buatUlasan($wargaLain, $advUser, $konsultasiLain);

        // Tamu, advokat, admin tidak melihat tombol Laporkan Profil di advokat/show
        $this->get(route('advokat.show', $profil->id))->assertOk()->assertDontSee('Laporkan Profil');
        $this->actingAs($advUser)->get(route('advokat.show', $profil->id))->assertOk()->assertDontSee('Laporkan Profil');
        $this->actingAs($admin)->get(route('advokat.show', $profil->id))->assertOk()->assertDontSee('Laporkan Profil');

        // Warga melihat tombol Laporkan Profil, Laporkan ulasan, dan Laporkan Layanan
        $this->actingAs($warga)
            ->get(route('advokat.show', $profil->id))
            ->assertOk()
            ->assertSee('Laporkan Profil')
            ->assertSee('data-lapor-label="Ulasan"', false)
            ->assertDontSee('Sudah dilaporkan');

        $this->actingAs($warga)
            ->get(route('konsultasi.show', $konsultasi->id))
            ->assertOk()
            ->assertSee('Laporkan Layanan');

        // Setelah melapor profil advokat & layanan -> berubah menjadi Sudah dilaporkan
        $this->actingAs($warga)->post(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id'   => $profil->id,
            'alasan'      => 'Melaporkan profil advokat untuk menguji status tombol.',
        ]);
        $this->actingAs($warga)->post(route('laporan.store'), [
            'target_tipe' => Laporan::TARGET_LAYANAN,
            'target_id'   => $konsultasi->id,
            'alasan'      => 'Melaporkan layanan konsultasi untuk menguji status tombol.',
        ]);

        $this->actingAs($warga)
            ->get(route('advokat.show', $profil->id))
            ->assertOk()
            ->assertDontSee('Laporkan Profil')
            ->assertSee('Sudah dilaporkan');

        $this->actingAs($warga)
            ->get(route('konsultasi.show', $konsultasi->id))
            ->assertOk()
            ->assertDontSee('Laporkan Layanan')
            ->assertSee('Sudah dilaporkan');
    }

    public function test_alur_lengkap_warga_melapor_hingga_admin_menindaklanjuti_selesai(): void
    {
        $warga = $this->buatWarga();
        $admin = User::factory()->create(['role' => 'admin', 'status_akun' => 'aktif']);
        [, $profil] = $this->buatAdvokat();

        $alasan = 'Advokat meminta pembayaran di luar jalur resmi yang ditentukan.';

        // 1. Warga melapor
        $this->actingAs($warga)
            ->post(route('laporan.store'), [
                'target_tipe' => Laporan::TARGET_ADVOKAT,
                'target_id'   => $profil->id,
                'alasan'      => $alasan,
            ])
            ->assertSessionHas('success');

        $laporan = Laporan::firstOrFail();

        // 2. Admin membuka antrean baru dan melihat laporan
        $this->actingAs($admin)
            ->get(route('admin.laporan.index', ['status' => Laporan::STATUS_BARU]))
            ->assertOk()
            ->assertSee($alasan);

        // 3. Admin menindaklanjuti ke selesai
        $this->actingAs($admin)
            ->patch(route('admin.laporan.tindak-lanjut', $laporan->id), [
                'status' => Laporan::STATUS_SELESAI,
            ])
            ->assertSessionHas('success');

        $laporan->refresh();
        $this->assertEquals(Laporan::STATUS_SELESAI, $laporan->status);
        $this->assertEquals($admin->id, $laporan->ditangani_oleh);

        // 4. Pelapor menerima notifikasi laporan_ditindaklanjuti
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $warga->id,
            'tipe'    => Notifikasi::TIPE_LAPORAN_DITINDAKLANJUTI,
        ]);
    }

    public function test_laporan_dengan_alasan_hanya_spasi_ditolak(): void
    {
        $warga = $this->buatWarga();
        [, $profil] = $this->buatAdvokat();

        $this->actingAs($warga)
            ->post(route('laporan.store'), [
                'target_tipe' => Laporan::TARGET_ADVOKAT,
                'target_id'   => $profil->id,
                'alasan'      => str_repeat(' ', 25),
            ])
            ->assertSessionHasErrors('alasan');

        $this->assertDatabaseCount('laporan', 0);
    }
}
