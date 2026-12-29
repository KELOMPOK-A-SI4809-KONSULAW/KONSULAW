<?php

namespace Tests\Feature;

use App\Models\BidangHukum;
use App\Models\Konsultasi;
use App\Models\Notifikasi;
use App\Models\ProfilAdvokat;
use App\Models\User;
use App\Models\VerifikasiEkonomi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KonsultasiPrasyaratTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdvokatSiap(array $profilOverrides = []): array
    {
        $bidang = BidangHukum::create(['nama' => 'Hukum Perdata']);
        $advUser = User::factory()->create([
            'nama'        => 'Advokat Uji, S.H.',
            'role'        => 'advokat',
            'status_akun' => 'aktif',
        ]);
        $profil = ProfilAdvokat::create(array_merge([
            'user_id'           => $advUser->id,
            'no_kta'            => 'KTA-' . $advUser->id,
            'no_bas'            => 'BAS-' . $advUser->id,
            'tarif_konsultasi'  => 150000,
            'kuota_probono'     => 3,
            'kuota_terpakai'    => 0,
            'tersedia'          => true,
            'status_verifikasi' => ProfilAdvokat::STATUS_TERVERIFIKASI,
        ], $profilOverrides));
        $profil->bidangHukum()->attach([$bidang->id]);

        return [$advUser, $profil, $bidang];
    }

    public function test_pengajuan_reguler_melahirkan_menunggu_pembayaran_dengan_snapshot_tarif_dan_tidak_tampil_di_advokat(): void
    {
        [$advUser, $profil, $bidang] = $this->buatAdvokatSiap(['tarif_konsultasi' => 200000]);
        $warga = User::factory()->create(['role' => 'masyarakat', 'status_akun' => 'aktif']);

        $response = $this->actingAs($warga)->post(route('konsultasi.store'), [
            'advokat_id'    => $advUser->id,
            'bidang_id'     => $bidang->id,
            'jenis_layanan' => 'reguler',
            'judul'         => 'Sengketa Perjanjian Sewa',
            'kronologi'     => 'Kronologi lengkap perkara sewa menyewa lebih dari tiga puluh karakter.',
        ]);

        $konsultasi = Konsultasi::firstOrFail();
        $response->assertRedirect(route('konsultasi.show', $konsultasi->id));

        $this->assertSame('menunggu_pembayaran', $konsultasi->status);
        $this->assertSame(200000, (int) $konsultasi->tarif);
        $this->assertNotNull($konsultasi->batas_bayar);
        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertDatabaseCount('notifikasi', 0);

        // Pastikan tidak tampil di menu Konsultasi advokat
        $this->actingAs($advUser)
            ->get(route('advokat.konsultasi.index', ['tab' => 'masuk']))
            ->assertOk()
            ->assertDontSee('Sengketa Perjanjian Sewa');
    }

    public function test_form_kembali_ke_langkah_isi_kasus_saat_validasi_submit_gagal(): void
    {
        [$advUser, , $bidang] = $this->buatAdvokatSiap();
        $warga = User::factory()->create([
            'role' => 'masyarakat',
            'status_akun' => 'aktif',
        ]);
        $urlForm = route('konsultasi.create', ['advokat' => $advUser->id]);

        $this->followingRedirects()
            ->actingAs($warga)
            ->from($urlForm)
            ->post(route('konsultasi.store'), [
                'advokat_id' => $advUser->id,
                'bidang_id' => $bidang->id,
                'jenis_layanan' => 'reguler',
                'judul' => 'Uji validasi konsultasi',
                'kronologi' => 'Terlalu singkat.',
            ])
            ->assertOk()
            ->assertSee('Kronologi kejadian minimal terdiri dari 30 karakter', false)
            ->assertSee('let stepAktif = 3;', false);

        $this->assertDatabaseCount('konsultasi', 0);
    }

    public function test_pengajuan_pro_bono_valid_langsung_diajukan_tanpa_pembayaran_dan_kirim_notifikasi(): void
    {
        [$advUser, $profil, $bidang] = $this->buatAdvokatSiap(['kuota_probono' => 2, 'kuota_terpakai' => 0]);
        $warga = User::factory()->create([
            'role'           => 'masyarakat',
            'status_akun'    => 'aktif',
            'status_ekonomi' => 'pro_bono',
        ]);
        VerifikasiEkonomi::create([
            'user_id' => $warga->id,
            'dokumen' => 'verifikasi-ekonomi/sktm.pdf',
            'status'  => 'pro_bono',
        ]);

        $response = $this->actingAs($warga)->post(route('konsultasi.store'), [
            'advokat_id'    => $advUser->id,
            'bidang_id'     => $bidang->id,
            'jenis_layanan' => 'pro_bono',
            'judul'         => 'Bantuan Sengketa Lahan Desa',
            'kronologi'     => 'Kronologi lengkap sengketa batas lahan desa minimal tiga puluh karakter.',
        ]);

        $konsultasi = Konsultasi::firstOrFail();
        $response->assertRedirect(route('konsultasi.show', $konsultasi->id));

        $this->assertSame('diajukan', $konsultasi->status);
        $this->assertSame(0, (int) $konsultasi->tarif);
        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertSame(1, Notifikasi::where('user_id', $advUser->id)->count());

        // Tampil di menu Konsultasi advokat tab masuk
        $this->actingAs($advUser)
            ->get(route('advokat.konsultasi.index', ['tab' => 'masuk']))
            ->assertOk()
            ->assertSee('Bantuan Sengketa Lahan Desa');
    }

    public function test_pengajuan_pro_bono_ditolak_jika_kuota_habis_atau_bidang_tidak_sesuai(): void
    {
        [$advUser, $profil, $bidang] = $this->buatAdvokatSiap(['kuota_probono' => 1, 'kuota_terpakai' => 1]);
        $bidangLain = BidangHukum::create(['nama' => 'Hukum Pidana']);
        $warga = User::factory()->create([
            'role'           => 'masyarakat',
            'status_akun'    => 'aktif',
            'status_ekonomi' => 'pro_bono',
        ]);

        // Bidang tidak dimiliki advokat -> error validasi
        $this->actingAs($warga)
            ->post(route('konsultasi.store'), [
                'advokat_id'    => $advUser->id,
                'bidang_id'     => $bidangLain->id,
                'jenis_layanan' => 'pro_bono',
                'judul'         => 'Perkara Pidana',
                'kronologi'     => 'Kronologi lengkap perkara pidana minimal tiga puluh karakter.',
            ])
            ->assertSessionHasErrors('bidang_id');

        // Kuota habis -> ditolak dengan pesan jelas
        $this->actingAs($warga)
            ->post(route('konsultasi.store'), [
                'advokat_id'    => $advUser->id,
                'bidang_id'     => $bidang->id,
                'jenis_layanan' => 'pro_bono',
                'judul'         => 'Perkara Pro Bono Habis',
                'kronologi'     => 'Kronologi lengkap perkara perdata minimal tiga puluh karakter.',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('konsultasi', 0);
    }

    public function test_warga_hanya_dapat_membatalkan_saat_menunggu_pembayaran_dan_halaman_detail_memuat_notice_serta_badge(): void
    {
        [$advUser, $profil, $bidang] = $this->buatAdvokatSiap();
        $warga = User::factory()->create(['role' => 'masyarakat', 'status_akun' => 'aktif']);
        $wargaLain = User::factory()->create(['role' => 'masyarakat', 'status_akun' => 'aktif']);

        $konsultasi = Konsultasi::create([
            'masyarakat_id' => $warga->id,
            'advokat_id'    => $advUser->id,
            'bidang_id'     => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif'         => 150000,
            'judul'         => 'Konsultasi Menunggu Bayar',
            'kronologi'     => 'Kronologi lengkap perkara minimal tiga puluh karakter.',
            'status'        => 'menunggu_pembayaran',
            'batas_bayar'   => now()->addHours(24),
        ]);

        // Pemilik melihat notice, tombol bayar, dan tombol batal
        $this->actingAs($warga)
            ->get(route('konsultasi.show', $konsultasi->id))
            ->assertOk()
            ->assertSee('Menunggu Pembayaran')
            ->assertSee('Pembayaran tidak dapat dikembalikan. Advokat dapat menerima atau menolak permintaan Anda.')
            ->assertSee('Bayar Sekarang')
            ->assertSee('Batalkan Pengajuan');

        // IDOR dicegah oleh KonsultasiPolicy
        $this->actingAs($wargaLain)
            ->get(route('konsultasi.show', $konsultasi->id))
            ->assertForbidden();
        $this->actingAs($wargaLain)
            ->post(route('konsultasi.batal', $konsultasi->id))
            ->assertForbidden();

        // Pemilik membatalkan saat menunggu_pembayaran -> sukses
        $this->actingAs($warga)
            ->post(route('konsultasi.batal', $konsultasi->id))
            ->assertRedirect(route('konsultasi.show', $konsultasi->id));

        $konsultasi->refresh();
        $this->assertSame('dibatalkan', $konsultasi->status);
        $this->assertNotNull($konsultasi->dibatalkan_at);

        // Setelah diajukan, tidak bisa dibatalkan
        $diajukan = Konsultasi::create([
            'masyarakat_id' => $warga->id,
            'advokat_id'    => $advUser->id,
            'bidang_id'     => $bidang->id,
            'jenis_layanan' => 'pro_bono',
            'tarif'         => 0,
            'judul'         => 'Konsultasi Diajukan',
            'kronologi'     => 'Kronologi lengkap perkara minimal tiga puluh karakter.',
            'status'        => 'diajukan',
        ]);

        $this->actingAs($warga)
            ->get(route('konsultasi.show', $diajukan->id))
            ->assertOk()
            ->assertSee('Menunggu Tanggapan')
            ->assertDontSee('Batalkan Pengajuan');

        $this->actingAs($warga)
            ->post(route('konsultasi.batal', $diajukan->id))
            ->assertSessionHas('error');

        $this->assertSame('diajukan', $diajukan->fresh()->status);
    }
}
