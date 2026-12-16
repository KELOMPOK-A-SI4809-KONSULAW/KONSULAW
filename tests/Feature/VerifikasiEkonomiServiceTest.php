<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\User;
use App\Models\VerifikasiEkonomi;
use App\Services\VerifikasiEkonomiService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VerifikasiEkonomiServiceTest extends TestCase
{
    use RefreshDatabase;

    private VerifikasiEkonomiService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(VerifikasiEkonomiService::class);
    }

    private function buatAdmin(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'nama'        => 'Admin Verifikator',
            'role'        => 'admin',
            'status_akun' => 'aktif',
        ], $overrides));
    }

    private function buatWargaDenganPengajuan(
        string $status = 'pending',
        string $disk = 'local',
        bool $buatFile = true,
        ?string $catatan = null,
        ?int $pemeriksaId = null
    ): array {
        $warga = User::factory()->create([
            'nama'           => 'Warga Pemohon',
            'role'           => 'masyarakat',
            'status_akun'    => 'aktif',
            'status_ekonomi' => $status,
        ]);

        $path = "verifikasi-ekonomi/{$warga->id}/sktm-{$warga->id}.pdf";
        if ($buatFile) {
            Storage::disk($disk)->put($path, '%PDF-1.4 dummy content');
        }

        $verifikasi = VerifikasiEkonomi::create([
            'user_id'        => $warga->id,
            'diperiksa_oleh' => $pemeriksaId,
            'dokumen'        => $path,
            'status'         => $status,
            'catatan_admin'  => $catatan,
        ]);

        return [$warga, $verifikasi];
    }

    public function test_pending_ke_pro_bono_membuat_record_baru_mempertahankan_record_lama_dan_sinkron_user(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $admin = $this->buatAdmin();
        [$warga, $awal] = $this->buatWargaDenganPengajuan('pending', 'local', true);

        $hasil = $this->service->setujui($awal->id, $admin, 'SKTM valid dari kelurahan.');

        $this->assertNotEquals($awal->id, $hasil->id);
        $this->assertEquals(2, VerifikasiEkonomi::where('user_id', $warga->id)->count());

        // Record lama tetap utuh
        $awal->refresh();
        $this->assertEquals('pending', $awal->status);
        $this->assertNull($awal->diperiksa_oleh);
        $this->assertNull($awal->catatan_admin);

        // Record baru mencatat keputusan admin
        $this->assertEquals('pro_bono', $hasil->status);
        $this->assertEquals($admin->id, $hasil->diperiksa_oleh);
        $this->assertEquals('SKTM valid dari kelurahan.', $hasil->catatan_admin);
        $this->assertEquals($awal->dokumen, $hasil->dokumen);

        // User ikut sinkron & tepat 1 notifikasi terkirim
        $this->assertEquals('pro_bono', $warga->fresh()->status_ekonomi);
        $this->assertEquals(1, Notifikasi::where('user_id', $warga->id)->count());
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $warga->id,
            'tipe'    => 'status_ekonomi',
            'judul'   => 'Status Pro Bono Disetujui',
        ]);
    }

    public function test_pending_ke_pro_bono_mengizinkan_catatan_kosong(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $admin = $this->buatAdmin();
        [$warga, $awal] = $this->buatWargaDenganPengajuan('pending', 'local', true);

        $hasil = $this->service->setujui($awal->id, $admin, null);

        $this->assertEquals('pro_bono', $hasil->status);
        $this->assertNull($hasil->catatan_admin);
        $this->assertEquals('pro_bono', $warga->fresh()->status_ekonomi);
        $this->assertEquals(1, Notifikasi::where('user_id', $warga->id)->count());
    }

    public function test_pending_ke_reguler_membuat_record_baru_mempertahankan_record_lama_dan_mewajibkan_catatan(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $admin = $this->buatAdmin();
        [$warga, $awal] = $this->buatWargaDenganPengajuan('pending', 'local', true);

        try {
            $this->service->tolak($awal->id, $admin, '   ');
            $this->fail('Seharusnya melempar DomainException ketika catatan kosong.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('wajib', strtolower($e->getMessage()));
        }

        $this->assertEquals(1, VerifikasiEkonomi::where('user_id', $warga->id)->count());
        $this->assertEquals(0, Notifikasi::where('user_id', $warga->id)->count());

        $hasil = $this->service->tolak($awal->id, $admin, 'Dokumen buram dan tidak mencantumkan stempel resmi.');

        $this->assertNotEquals($awal->id, $hasil->id);
        $this->assertEquals(2, VerifikasiEkonomi::where('user_id', $warga->id)->count());

        $awal->refresh();
        $this->assertEquals('pending', $awal->status);
        $this->assertNull($awal->catatan_admin);

        $this->assertEquals('reguler', $hasil->status);
        $this->assertEquals($admin->id, $hasil->diperiksa_oleh);
        $this->assertEquals('Dokumen buram dan tidak mencantumkan stempel resmi.', $hasil->catatan_admin);
        $this->assertEquals('reguler', $warga->fresh()->status_ekonomi);

        $this->assertEquals(1, Notifikasi::where('user_id', $warga->id)->count());
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $warga->id,
            'tipe'    => 'status_ekonomi',
            'judul'   => 'Status Pro Bono Belum Disetujui',
        ]);
    }

    public function test_pro_bono_ke_pending_membuat_record_baru_mempertahankan_record_lama_dan_mewajibkan_catatan(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $adminAwal = $this->buatAdmin(['nama' => 'Admin Pertama']);
        $adminPeninjau = $this->buatAdmin(['nama' => 'Admin Peninjau']);
        [$warga, $recordProBono] = $this->buatWargaDenganPengajuan(
            'pro_bono',
            'local',
            true,
            'Disetujui pada pemeriksaan awal.',
            $adminAwal->id
        );

        try {
            $this->service->kembalikanKePending($recordProBono->id, $adminPeninjau, '');
            $this->fail('Seharusnya melempar DomainException ketika catatan pengembalian kosong.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('wajib', strtolower($e->getMessage()));
        }

        $this->assertEquals(1, VerifikasiEkonomi::where('user_id', $warga->id)->count());
        $this->assertEquals(0, Notifikasi::where('user_id', $warga->id)->count());

        $recordTinjau = $this->service->kembalikanKePending(
            $recordProBono->id,
            $adminPeninjau,
            'Perlu verifikasi ulang masa berlaku SKTM.'
        );

        $this->assertNotEquals($recordProBono->id, $recordTinjau->id);
        $this->assertEquals(2, VerifikasiEkonomi::where('user_id', $warga->id)->count());

        // Record Pro Bono lama tetap utuh beserta pemeriksa dan catatan awalnya
        $recordProBono->refresh();
        $this->assertEquals('pro_bono', $recordProBono->status);
        $this->assertEquals($adminAwal->id, $recordProBono->diperiksa_oleh);
        $this->assertEquals('Disetujui pada pemeriksaan awal.', $recordProBono->catatan_admin);

        // Record Pending baru mempertahankan path dokumen yang sama tanpa menyalin/menghapus file
        $this->assertEquals('pending', $recordTinjau->status);
        $this->assertEquals($recordProBono->dokumen, $recordTinjau->dokumen);
        $this->assertEquals($adminPeninjau->id, $recordTinjau->diperiksa_oleh);
        $this->assertEquals('Perlu verifikasi ulang masa berlaku SKTM.', $recordTinjau->catatan_admin);
        Storage::disk('local')->assertExists($recordProBono->dokumen);

        $this->assertEquals('pending', $warga->fresh()->status_ekonomi);
        $this->assertEquals(1, Notifikasi::where('user_id', $warga->id)->count());

        // Keputusan akhir pada record peninjauan ulang membuat record ke-3 sehingga catatan peninjauan tetap utuh
        $recordAkhir = $this->service->tolak($recordTinjau->id, $adminPeninjau, 'Masa berlaku SKTM sudah habis.');
        $this->assertEquals(3, VerifikasiEkonomi::where('user_id', $warga->id)->count());
        $this->assertEquals('Perlu verifikasi ulang masa berlaku SKTM.', $recordTinjau->fresh()->catatan_admin);
        $this->assertEquals('reguler', $recordAkhir->status);
        $this->assertEquals('reguler', $warga->fresh()->status_ekonomi);
        $this->assertEquals(2, Notifikasi::where('user_id', $warga->id)->count());
    }

    public function test_pending_ke_pending_dan_status_sama_ditolak_sebagai_no_op(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $admin = $this->buatAdmin();
        [$wargaPending, $recPending] = $this->buatWargaDenganPengajuan('pending', 'local', true);
        $updatedAwal = $recPending->updated_at;

        try {
            $this->service->kembalikanKePending($recPending->id, $admin, 'Mencoba set pending lagi.');
            $this->fail('pending -> pending seharusnya ditolak.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('menunggu', strtolower($e->getMessage()));
        }

        $this->assertEquals(1, VerifikasiEkonomi::where('user_id', $wargaPending->id)->count());
        $this->assertEquals($updatedAwal->toDateTimeString(), $recPending->fresh()->updated_at->toDateTimeString());
        $this->assertEquals('pending', $wargaPending->fresh()->status_ekonomi);
        $this->assertEquals(0, Notifikasi::where('user_id', $wargaPending->id)->count());

        // pro_bono -> pro_bono juga ditolak
        [$wargaProBono, $recProBono] = $this->buatWargaDenganPengajuan('pro_bono', 'local', true);
        try {
            $this->service->setujui($recProBono->id, $admin, 'Ulang');
            $this->fail('pro_bono -> pro_bono seharusnya ditolak.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('pro bono', strtolower($e->getMessage()));
        }

        $this->assertEquals(1, VerifikasiEkonomi::where('user_id', $wargaProBono->id)->count());
        $this->assertEquals(0, Notifikasi::where('user_id', $wargaProBono->id)->count());
    }

    public function test_record_bukan_terbaru_ditolak_dan_tidak_mengubah_status_user(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $admin = $this->buatAdmin();
        [$warga, $recordLama] = $this->buatWargaDenganPengajuan('pending', 'local', true);
        $recordDisetujui = $this->service->setujui($recordLama->id, $admin, 'Awal disetujui.');

        $this->assertFalse($this->service->isRecordTerbaru($recordLama));
        $this->assertTrue($this->service->isRecordTerbaru($recordDisetujui));

        try {
            $this->service->tolak($recordLama->id, $admin, 'Mencoba menolak record lama.');
            $this->fail('Seharusnya menolak pemrosesan record yang bukan terbaru.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('bukan record terbaru', strtolower($e->getMessage()));
        }

        $this->assertEquals(2, VerifikasiEkonomi::where('user_id', $warga->id)->count());
        $this->assertEquals('pro_bono', $warga->fresh()->status_ekonomi);
        $this->assertEquals(1, Notifikasi::where('user_id', $warga->id)->count());
    }

    public function test_reguler_lama_tidak_dapat_diubah_ke_pro_bono_atau_pending_oleh_admin(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $admin = $this->buatAdmin();
        [$warga, $recordReguler] = $this->buatWargaDenganPengajuan('reguler', 'local', true, 'Ditolak sebelumnya.', $admin->id);

        try {
            $this->service->setujui($recordReguler->id, $admin, 'Coba setujui langsung.');
            $this->fail('reguler -> pro_bono seharusnya ditolak.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('baca-saja', strtolower($e->getMessage()));
        }

        try {
            $this->service->kembalikanKePending($recordReguler->id, $admin, 'Coba buka kembali.');
            $this->fail('reguler -> pending seharusnya ditolak.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('baca-saja', strtolower($e->getMessage()));
        }

        $this->assertEquals(1, VerifikasiEkonomi::where('user_id', $warga->id)->count());
        $this->assertEquals('reguler', $warga->fresh()->status_ekonomi);
        $this->assertEquals(0, Notifikasi::where('user_id', $warga->id)->count());
    }

    public function test_pro_bono_ke_reguler_langsung_ditolak(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $admin = $this->buatAdmin();
        [$warga, $recordProBono] = $this->buatWargaDenganPengajuan('pro_bono', 'local', true);

        try {
            $this->service->tolak($recordProBono->id, $admin, 'Mencabut langsung ke reguler.');
            $this->fail('pro_bono -> reguler langsung seharusnya ditolak.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('langsung', strtolower($e->getMessage()));
        }

        $this->assertEquals(1, VerifikasiEkonomi::where('user_id', $warga->id)->count());
        $this->assertEquals('pro_bono', $warga->fresh()->status_ekonomi);
        $this->assertEquals(0, Notifikasi::where('user_id', $warga->id)->count());
    }

    public function test_persetujuan_pro_bono_ditolak_jika_file_fisik_hilang(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $admin = $this->buatAdmin();
        [$warga, $awal] = $this->buatWargaDenganPengajuan('pending', 'local', false);

        try {
            $this->service->setujui($awal->id, $admin, 'Coba setujui tanpa file.');
            $this->fail('Seharusnya menolak persetujuan jika file tidak ditemukan.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('tidak ditemukan', strtolower($e->getMessage()));
        }

        $this->assertEquals(1, VerifikasiEkonomi::where('user_id', $warga->id)->count());
        $this->assertEquals('pending', $warga->fresh()->status_ekonomi);
        $this->assertEquals(0, Notifikasi::where('user_id', $warga->id)->count());
    }

    public function test_file_pada_disk_local_maupun_private_terdeteksi_dengan_benar(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $admin = $this->buatAdmin();

        // Unggahan pola LAW-10 tersimpan di disk 'local'
        $wargaLocal = User::factory()->create(['role' => 'masyarakat', 'status_ekonomi' => 'pending']);
        $fileLocal = UploadedFile::fake()->createWithContent(
            'sktm.pdf',
            "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF"
        );
        $pathLocal = $fileLocal->store("verifikasi-ekonomi/{$wargaLocal->id}", 'local');
        $verifLocal = VerifikasiEkonomi::create([
            'user_id' => $wargaLocal->id,
            'dokumen' => $pathLocal,
            'status'  => 'pending',
        ]);

        $this->assertTrue($this->service->dokumenDapatDibuka($verifLocal));
        $metaLocal = $this->service->deteksiTipeBerkas($verifLocal);
        $this->assertTrue($metaLocal['dapat_dibuka']);
        $this->assertTrue($metaLocal['is_pdf']);

        $hasilLocal = $this->service->setujui($verifLocal->id, $admin);
        $this->assertEquals('pro_bono', $hasilLocal->status);

        // Unggahan di disk 'private' (gambar) juga terdeteksi
        $wargaPrivate = User::factory()->create(['role' => 'masyarakat', 'status_ekonomi' => 'pending']);
        $filePrivate = function_exists('imagecreatetruecolor')
            ? UploadedFile::fake()->image('kis.jpg')
            : UploadedFile::fake()->createWithContent(
                'kis.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
            );
        $pathPrivate = $filePrivate->store("verifikasi-ekonomi/{$wargaPrivate->id}", 'private');
        $verifPrivate = VerifikasiEkonomi::create([
            'user_id' => $wargaPrivate->id,
            'dokumen' => $pathPrivate,
            'status'  => 'pending',
        ]);

        $this->assertTrue($this->service->dokumenDapatDibuka($verifPrivate));
        $metaPrivate = $this->service->deteksiTipeBerkas($verifPrivate);
        $this->assertTrue($metaPrivate['dapat_dibuka']);
        $this->assertTrue($metaPrivate['is_image']);

        // Unggahan PNG di disk juga terdeteksi valid
        $wargaPng = User::factory()->create(['role' => 'masyarakat', 'status_ekonomi' => 'pending']);
        $filePng = function_exists('imagecreatetruecolor')
            ? UploadedFile::fake()->image('kks.png')
            : UploadedFile::fake()->createWithContent(
                'kks.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
            );
        $pathPng = $filePng->store("verifikasi-ekonomi/{$wargaPng->id}", 'local');
        $verifPng = VerifikasiEkonomi::create([
            'user_id' => $wargaPng->id,
            'dokumen' => $pathPng,
            'status'  => 'pending',
        ]);

        $this->assertTrue($this->service->dokumenDapatDibuka($verifPng));
        $metaPng = $this->service->deteksiTipeBerkas($verifPng);
        $this->assertTrue($metaPng['dapat_dibuka']);
        $this->assertTrue($metaPng['is_image']);
        $this->assertSame('image/png', $metaPng['mime']);
    }

    public function test_berkas_kosong_dan_berkas_palsu_ditolak_oleh_inspector_dan_service(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $admin = $this->buatAdmin();

        $kasus = [
            ['ext' => 'pdf', 'isi' => ''],
            ['ext' => 'pdf', 'isi' => 'ini bukan pdf hanya teks biasa'],
            ['ext' => 'jpg', 'isi' => '<html>bukan gambar jpeg</html>'],
            ['ext' => 'jpeg', 'isi' => "%PDF-1.4\npdf disamarkan sebagai jpeg"],
            ['ext' => 'png', 'isi' => "\xFF\xD8\xFF\xE0\x00\x10JFIF"],
        ];

        foreach ($kasus as $idx => $item) {
            $warga = User::factory()->create(['role' => 'masyarakat', 'status_ekonomi' => 'pending']);
            $path = "verifikasi-ekonomi/{$warga->id}/invalid-{$idx}.{$item['ext']}";
            Storage::disk('local')->put($path, $item['isi']);

            $verif = VerifikasiEkonomi::create([
                'user_id' => $warga->id,
                'dokumen' => $path,
                'status'  => 'pending',
            ]);

            $meta = $this->service->deteksiTipeBerkas($verif);
            $this->assertFalse($meta['format_didukung']);

            if ($item['isi'] === '') {
                $this->assertFalse($meta['dapat_dibuka']);
                $this->assertFalse($this->service->dokumenDapatDibuka($verif));
            } else {
                $this->assertTrue($meta['dapat_dibuka']);
            }

            try {
                $this->service->setujui($verif->id, $admin);
                $this->fail('Dokumen kosong atau palsu seharusnya tidak dapat disetujui.');
            } catch (DomainException $e) {
                $this->assertNotEmpty($e->getMessage());
            }

            $this->assertSame('pending', $verif->fresh()->status);
            $this->assertSame('pending', $warga->fresh()->status_ekonomi);
        }
    }

    public function test_non_admin_ditolak_saat_memanggil_service(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $bukanAdmin = User::factory()->create(['role' => 'masyarakat']);
        [$warga, $awal] = $this->buatWargaDenganPengajuan('pending', 'local', true);

        try {
            $this->service->setujui($awal->id, $bukanAdmin);
            $this->fail('Non-admin seharusnya ditolak oleh service.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('administrator', strtolower($e->getMessage()));
        }

        $this->assertEquals(1, VerifikasiEkonomi::where('user_id', $warga->id)->count());
        $this->assertEquals('pending', $warga->fresh()->status_ekonomi);
        $this->assertEquals(0, Notifikasi::where('user_id', $warga->id)->count());
    }
}
