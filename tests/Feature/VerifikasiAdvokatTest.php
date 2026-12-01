<?php

namespace Tests\Feature;

use App\Models\BidangHukum;
use App\Models\DokumenAdvokat;
use App\Models\Notifikasi;
use App\Models\ProfilAdvokat;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VerifikasiAdvokatTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdvokatSiap(string $status = ProfilAdvokat::STATUS_BELUM_DIAJUKAN): array
    {
        $wilayah = Wilayah::create([
            'nama'    => 'Kota Bandung',
            'tingkat' => 'kabupaten_kota',
        ]);
        $bidang = BidangHukum::create([
            'nama'      => 'Hukum Perdata',
            'deskripsi' => 'Sengketa perdata umum',
        ]);

        $user = User::factory()->create([
            'nama'       => 'Budi Advokat, S.H.',
            'role'       => 'advokat',
            'no_hp'      => '081234567899',
            'wilayah_id' => $wilayah->id,
        ]);

        $profil = ProfilAdvokat::create([
            'user_id'             => $user->id,
            'no_kta'              => 'KTA-TEST-' . $user->id,
            'no_bas'              => 'BAS-TEST-' . $user->id,
            'no_lisensi'          => 'KTA-TEST-' . $user->id,
            'pengalaman'          => '5 tahun',
            'tahun_mulai_praktik' => 2020,
            'status_verifikasi'   => $status,
            'diajukan_pada'       => $status === ProfilAdvokat::STATUS_PENDING ? now()->subHour() : null,
            'ketersediaan'        => true,
        ]);

        $profil->bidangHukum()->attach($bidang->id);
        $profil->wilayahPraktik()->attach($wilayah->id);

        return [$user, $profil];
    }

    private function buatKetigaDokumen(User $user, ProfilAdvokat $profil, string $statusDok = 'pending'): array
    {
        $docs = [];
        foreach (['Ijazah', 'BAS', 'KTA'] as $jenis) {
            $file = UploadedFile::fake()->create("{$jenis}.pdf", 200, 'application/pdf');
            $path = $file->store('dokumen/advokat/' . $user->id, 'private');

            $docs[$jenis] = DokumenAdvokat::create([
                'profil_advokat_id' => $profil->id,
                'jenis'             => $jenis,
                'file'              => $path,
                'status'            => $statusDok,
            ]);
        }

        return $docs;
    }

    public function test_upload_menolak_format_dan_ukuran_tidak_valid(): void
    {
        Storage::fake('private');
        [$user, $profil] = $this->buatAdvokatSiap();

        $badFormat = UploadedFile::fake()->create('malware.txt', 100, 'text/plain');
        $this->actingAs($user)
            ->post(route('advokat.profil.upload-dokumen'), [
                'jenis' => 'KTA',
                'file'  => $badFormat,
            ])
            ->assertSessionHasErrors('file');

        $tooLarge = UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf');
        $this->actingAs($user)
            ->post(route('advokat.profil.upload-dokumen'), [
                'jenis' => 'KTA',
                'file'  => $tooLarge,
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('dokumen_advokat', 0);
    }

    public function test_upload_tersimpan_di_disk_private_dan_mengganti_file_lama(): void
    {
        Storage::fake('private');
        [$user, $profil] = $this->buatAdvokatSiap();

        $firstFile = UploadedFile::fake()->create('kta_lama.pdf', 200, 'application/pdf');
        $this->actingAs($user)
            ->post(route('advokat.profil.upload-dokumen'), [
                'jenis' => 'KTA',
                'file'  => $firstFile,
            ])
            ->assertRedirect(route('advokat.profil.edit', ['tab' => 'dokumen-verifikasi']));

        $dok = DokumenAdvokat::where('profil_advokat_id', $profil->id)->where('jenis', 'KTA')->firstOrFail();
        $oldPath = $dok->file;
        Storage::disk('private')->assertExists($oldPath);

        $secondFile = UploadedFile::fake()->create('kta_baru.pdf', 250, 'application/pdf');
        $this->actingAs($user)
            ->post(route('advokat.profil.upload-dokumen'), [
                'jenis' => 'KTA',
                'file'  => $secondFile,
            ])
            ->assertRedirect(route('advokat.profil.edit', ['tab' => 'dokumen-verifikasi']));

        $dok->refresh();
        $this->assertNotEquals($oldPath, $dok->file);
        Storage::disk('private')->assertMissing($oldPath);
        Storage::disk('private')->assertExists($dok->file);
    }

    public function test_upload_saat_pending_ditolak_di_server(): void
    {
        Storage::fake('private');
        [$user, $profil] = $this->buatAdvokatSiap(ProfilAdvokat::STATUS_PENDING);

        $file = UploadedFile::fake()->create('kta.pdf', 200, 'application/pdf');
        $this->actingAs($user)
            ->post(route('advokat.profil.upload-dokumen'), [
                'jenis' => 'KTA',
                'file'  => $file,
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('dokumen_advokat', 0);
    }

    public function test_mengganti_dokumen_saat_terverifikasi_mengembalikan_status_ke_pending(): void
    {
        Storage::fake('private');
        [$user, $profil] = $this->buatAdvokatSiap(ProfilAdvokat::STATUS_TERVERIFIKASI);
        $this->buatKetigaDokumen($user, $profil, 'valid');

        $newFile = UploadedFile::fake()->create('bas_baru.pdf', 200, 'application/pdf');
        $this->actingAs($user)
            ->post(route('advokat.profil.upload-dokumen'), [
                'jenis' => 'BAS',
                'file'  => $newFile,
            ])
            ->assertSessionHas('success');

        $profil->refresh();
        $this->assertEquals(ProfilAdvokat::STATUS_PENDING, $profil->status_verifikasi);
        $this->assertNotNull($profil->diajukan_pada);
    }

    public function test_kirim_verifikasi_gagal_jika_belum_lengkap_dan_sukses_mereset_tidak_valid(): void
    {
        Storage::fake('private');
        [$user, $profil] = $this->buatAdvokatSiap(ProfilAdvokat::STATUS_BELUM_DIAJUKAN);

        // Belum ada dokumen -> gagal
        $this->actingAs($user)
            ->post(route('advokat.profil.kirim-verifikasi'))
            ->assertSessionHas('error');

        $profil->refresh();
        $this->assertEquals(ProfilAdvokat::STATUS_BELUM_DIAJUKAN, $profil->status_verifikasi);

        // Lengkapi dokumen (simulasi salah satu tidak_valid dari penolakan sebelumnya)
        $profil->update(['status_verifikasi' => ProfilAdvokat::STATUS_DITOLAK]);
        $this->buatKetigaDokumen($user, $profil, 'tidak_valid');

        $this->actingAs($user)
            ->post(route('advokat.profil.kirim-verifikasi'))
            ->assertSessionHas('success');

        $profil->refresh();
        $this->assertEquals(ProfilAdvokat::STATUS_PENDING, $profil->status_verifikasi);
        $this->assertNotNull($profil->diajukan_pada);
        $this->assertEquals(0, DokumenAdvokat::where('profil_advokat_id', $profil->id)->where('status', 'tidak_valid')->count());
    }

    public function test_kontrol_akses_dokumen_dan_halaman_admin(): void
    {
        Storage::fake('private');
        [$advA, $profilA] = $this->buatAdvokatSiap();
        $docsA = $this->buatKetigaDokumen($advA, $profilA);

        [$advB] = $this->buatAdvokatSiap();
        $masyarakat = User::factory()->create(['role' => 'masyarakat']);

        // Tamu diarahkan ke login
        $this->get(route('admin.verifikasi.index'))->assertRedirect(route('login'));
        $this->get(route('advokat.dokumen.preview', $docsA['KTA']->id))->assertRedirect(route('login'));

        // Masyarakat tidak bisa membuka halaman admin
        $this->actingAs($masyarakat)
            ->get(route('admin.verifikasi.index'))
            ->assertForbidden();

        // Advokat B tidak bisa membuka dokumen Advokat A
        $this->actingAs($advB)
            ->get(route('advokat.dokumen.preview', $docsA['KTA']->id))
            ->assertForbidden();

        // Pemilik (Advokat A) bisa membuka preview dengan header keamanan
        $this->actingAs($advA)
            ->get(route('advokat.dokumen.preview', $docsA['KTA']->id))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_admin_setujui_mengubah_status_mencatat_audit_kirim_notifikasi_dan_tampil_di_direktori(): void
    {
        Storage::fake('private');
        $admin = User::factory()->create(['role' => 'admin', 'nama' => 'Admin Utama']);
        [$adv, $profil] = $this->buatAdvokatSiap(ProfilAdvokat::STATUS_PENDING);
        $docs = $this->buatKetigaDokumen($adv, $profil);

        // Sebelum disetujui tidak tampil di direktori
        $this->get(route('home'))->assertDontSee($adv->nama);

        // Admin bisa preview dokumen inline dengan header keamanan
        $this->actingAs($admin)
            ->get(route('admin.dokumen.preview', $docs['KTA']->id))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Setujui
        $this->actingAs($admin)
            ->post(route('admin.verifikasi.setujui', $profil->id))
            ->assertRedirect(route('admin.verifikasi.index'))
            ->assertSessionHas('success');

        $profil->refresh();
        $this->assertEquals(ProfilAdvokat::STATUS_TERVERIFIKASI, $profil->status_verifikasi);
        $this->assertEquals($admin->id, $profil->diverifikasi_oleh);
        $this->assertNotNull($profil->diverifikasi_pada);

        $this->assertEquals(3, DokumenAdvokat::where('profil_advokat_id', $profil->id)->where('status', 'valid')->count());

        // Notifikasi terkirim ke advokat
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $adv->id,
            'tipe'    => Notifikasi::TIPE_VERIFIKASI_DISETUJUI,
        ]);

        // Tampil di direktori publik
        $this->get(route('home'))
            ->assertSee($adv->nama)
            ->assertSee('Terverifikasi');

        // Aksi ganda pada status bukan pending ditolak dan tidak menggandakan notifikasi
        $this->actingAs($admin)
            ->post(route('admin.verifikasi.setujui', $profil->id))
            ->assertRedirect(route('admin.verifikasi.show', $profil->id))
            ->assertSessionHas('error');

        $this->assertEquals(1, Notifikasi::where('user_id', $adv->id)->count());
    }

    public function test_admin_tolak_mewajibkan_alasan_menandai_dokumen_dan_kirim_notifikasi(): void
    {
        Storage::fake('private');
        $admin = User::factory()->create(['role' => 'admin']);
        [$adv, $profil] = $this->buatAdvokatSiap(ProfilAdvokat::STATUS_PENDING);
        $this->buatKetigaDokumen($adv, $profil);

        // Alasan kosong ditolak
        $this->actingAs($admin)
            ->post(route('admin.verifikasi.tolak', $profil->id), [
                'alasan_penolakan' => '',
            ])
            ->assertSessionHasErrors('alasan_penolakan');

        // Tolak dengan alasan valid + centang hanya KTA (D3)
        $alasan = 'Foto KTA buram dan tanggal berlaku tidak terbaca.';
        $this->actingAs($admin)
            ->post(route('admin.verifikasi.tolak', $profil->id), [
                'alasan_penolakan'   => $alasan,
                'dokumen_bermasalah' => ['KTA'],
            ])
            ->assertRedirect(route('admin.verifikasi.index'))
            ->assertSessionHas('success');

        $profil->refresh();
        $this->assertEquals(ProfilAdvokat::STATUS_DITOLAK, $profil->status_verifikasi);
        $this->assertEquals($alasan, $profil->catatan_verifikasi);

        $this->assertDatabaseHas('dokumen_advokat', [
            'profil_advokat_id' => $profil->id,
            'jenis'             => 'KTA',
            'status'            => 'tidak_valid',
        ]);
        $this->assertDatabaseHas('dokumen_advokat', [
            'profil_advokat_id' => $profil->id,
            'jenis'             => 'BAS',
            'status'            => 'valid',
        ]);

        $notif = Notifikasi::where('user_id', $adv->id)->firstOrFail();
        $this->assertEquals(Notifikasi::TIPE_VERIFIKASI_DITOLAK, $notif->tipe);
        $this->assertStringContainsString($alasan, $notif->isi);

        // Advokat ditolak tidak tampil di direktori (cek sebagai pengunjung/tamu)
        auth()->logout();
        session()->flush();
        $this->get(route('home'))->assertDontSee($adv->nama);
    }

    public function test_berkas_hilang_menonaktifkan_setujui(): void
    {
        Storage::fake('private');
        $admin = User::factory()->create(['role' => 'admin']);
        [$adv, $profil] = $this->buatAdvokatSiap(ProfilAdvokat::STATUS_PENDING);
        $docs = $this->buatKetigaDokumen($adv, $profil);

        // Hapus fisik file BAS dari disk private
        Storage::disk('private')->delete($docs['BAS']->file);

        $this->actingAs($admin)
            ->get(route('admin.verifikasi.show', $profil->id))
            ->assertOk()
            ->assertSee('Berkas tidak dapat dibuka');

        $this->actingAs($admin)
            ->post(route('admin.verifikasi.setujui', $profil->id))
            ->assertRedirect(route('admin.verifikasi.show', $profil->id))
            ->assertSessionHas('error');

        $profil->refresh();
        $this->assertEquals(ProfilAdvokat::STATUS_PENDING, $profil->status_verifikasi);
    }

    public function test_notifikasi_hanya_bisa_dibaca_pemilik_dan_tandai_semua_dibaca(): void
    {
        [$adv] = $this->buatAdvokatSiap();
        $orangLain = User::factory()->create(['role' => 'masyarakat']);

        $n1 = Notifikasi::create([
            'user_id' => $adv->id,
            'tipe'    => Notifikasi::TIPE_VERIFIKASI_DISETUJUI,
            'judul'   => 'Verifikasi Disetujui',
            'isi'     => 'Profil Anda sudah terverifikasi.',
            'tautan'  => route('advokat.profil.edit'),
        ]);
        $n2 = Notifikasi::create([
            'user_id' => $adv->id,
            'tipe'    => Notifikasi::TIPE_VERIFIKASI_DITOLAK,
            'judul'   => 'Info Tambahan',
            'isi'     => 'Pesan kedua.',
            'tautan'  => route('advokat.profil.edit'),
        ]);

        // Orang lain ditolak
        $this->actingAs($orangLain)
            ->post(route('notifikasi.baca', $n1->id))
            ->assertForbidden();

        // Pemilik membaca n1 -> dibaca_pada terisi & redirect ke tautan
        $this->actingAs($adv)
            ->post(route('notifikasi.baca', $n1->id))
            ->assertRedirect(route('advokat.profil.edit'));

        $n1->refresh();
        $this->assertNotNull($n1->dibaca_pada);
        $this->assertNull($n2->fresh()->dibaca_pada);

        // Tandai semua dibaca
        $this->actingAs($adv)
            ->post(route('notifikasi.baca-semua'))
            ->assertSessionHas('success');

        $this->assertNotNull($n2->fresh()->dibaca_pada);
    }
}
