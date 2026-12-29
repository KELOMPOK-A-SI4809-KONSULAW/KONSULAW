<?php

namespace Tests\Feature;

use App\Models\BidangHukum;
use App\Models\KamusHukum;
use App\Models\Peraturan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EdukasiHukumTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(): User
    {
        return User::factory()->create([
            'nama' => 'Admin Edukasi',
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);
    }

    // =========================================================================
    // LAW-16: Halaman Publik Kamus Hukum Populer & Direktori Peraturan (FR-14)
    // =========================================================================

    public function test_tamu_dapat_mengakses_halaman_kamus_hukum_dan_direktori_peraturan_dikelompokkan_per_bidang(): void
    {
        $pertanahan = BidangHukum::create(['nama' => 'Pertanahan']);
        $perdata = BidangHukum::create(['nama' => 'Perdata']);

        KamusHukum::create([
            'bidang_hukum_id' => $perdata->id,
            'istilah' => 'Wanprestasi',
            'arti_awam' => 'Keadaan ketika salah satu pihak tidak memenuhi isi perjanjian sah.',
            'contoh' => 'Penyewa lahan gagal membayar sewa melewati batas waktu.',
        ]);

        Peraturan::create([
            'bidang_hukum_id' => $pertanahan->id,
            'nomor_tahun' => 'UU No. 5 Tahun 1960',
            'judul' => 'Peraturan Dasar Pokok-Pokok Agraria',
            'ringkasan_awam' => 'Mengatur hak milik dan pendaftaran tanah di Indonesia.',
        ]);

        Peraturan::create([
            'bidang_hukum_id' => $perdata->id,
            'nomor_tahun' => 'UU No. 16 Tahun 2011',
            'judul' => 'Bantuan Hukum',
            'ringkasan_awam' => 'Menjamin akses bantuan hukum gratis bagi masyarakat tidak mampu.',
        ]);

        $response = $this->get(route('kamus.index'));

        $response->assertOk();
        $response->assertSee('Kamus Istilah Hukum &amp; Peraturan', false);
        $response->assertSee('Wanprestasi');
        $response->assertSee('UU No. 5 Tahun 1960');
        $response->assertSee('UU No. 16 Tahun 2011');
        $response->assertSee('Pertanahan');
        $response->assertSee('Perdata');
    }

    public function test_pencarian_istilah_filter_bidang_dan_huruf_awal_berfungsi(): void
    {
        $pertanahan = BidangHukum::create(['nama' => 'Pertanahan']);
        $pidana = BidangHukum::create(['nama' => 'Pidana']);

        KamusHukum::create([
            'bidang_hukum_id' => $pertanahan->id,
            'istilah' => 'Sertifikat Hak Milik',
            'arti_awam' => 'Bukti kepemilikan tanah terkuat yang diterbitkan BPN.',
        ]);

        KamusHukum::create([
            'bidang_hukum_id' => $pidana->id,
            'istilah' => 'Praduga Tak Bersalah',
            'arti_awam' => 'Setiap orang dianggap tidak bersalah sampai ada putusan inkrah.',
        ]);

        // Pencarian kata kunci
        $resCari = $this->get(route('kamus.index', ['q' => 'Sertifikat']));
        $resCari->assertOk();
        $resCari->assertSee('Sertifikat Hak Milik');
        $resCari->assertDontSee('Praduga Tak Bersalah');

        // Filter bidang hukum
        $resBidang = $this->get(route('kamus.index', ['bidang' => 'Pidana']));
        $resBidang->assertOk();
        $resBidang->assertSee('Praduga Tak Bersalah');
        $resBidang->assertDontSee('Sertifikat Hak Milik');

        // Filter huruf awal
        $resHuruf = $this->get(route('kamus.index', ['huruf' => 'P']));
        $resHuruf->assertOk();
        $resHuruf->assertSee('Praduga Tak Bersalah');
        $resHuruf->assertDontSee('Sertifikat Hak Milik');
    }

    public function test_empty_state_tampil_saat_pencarian_tidak_menemukan_hasil(): void
    {
        $response = $this->get(route('kamus.index', ['q' => 'IstilahTidakAdaXYZ']));

        $response->assertOk();
        $response->assertSee('Belum ada istilah hukum yang sesuai');
        $response->assertSee('Belum ada peraturan untuk pencarian ini');
        $response->assertSee('Reset Pencarian');
    }

    public function test_lihat_dan_unduh_pdf_peraturan_menghasilkan_dokumen_pdf_valid(): void
    {
        $perdata = BidangHukum::create(['nama' => 'Perdata']);
        $peraturan = Peraturan::create([
            'bidang_hukum_id' => $perdata->id,
            'nomor_tahun' => 'UU No. 16 Tahun 2011',
            'judul' => 'Bantuan Hukum',
            'ringkasan_awam' => 'Menjamin bantuan hukum gratis bagi masyarakat kurang mampu.',
        ]);

        // Lihat PDF (inline)
        $resLihat = $this->get(route('kamus.peraturan.pdf', $peraturan->id));
        $resLihat->assertOk();
        $resLihat->assertHeader('Content-Type', 'application/pdf');
        $resLihat->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('inline;', (string) $resLihat->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-1.4', $resLihat->getContent());

        // Unduh PDF (attachment)
        $resUnduh = $this->get(route('kamus.peraturan.unduh', $peraturan->id));
        $resUnduh->assertOk();
        $resUnduh->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('attachment;', (string) $resUnduh->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-1.4', $resUnduh->getContent());

        // ID tidak valid -> 404
        $this->get(route('kamus.peraturan.pdf', 999999))->assertNotFound();
    }

    public function test_pdf_unggahan_admin_diprioritaskan_saat_lihat_atau_unduh_pdf(): void
    {
        Storage::fake('public');

        $perdata = BidangHukum::create(['nama' => 'Perdata']);
        $kontenPdfAsli = "%PDF-1.4\n%Konten PDF Resmi Unggahan Admin\n%%EOF";
        Storage::disk('public')->put('peraturan-pdf/uu-16-2011.pdf', $kontenPdfAsli);

        $peraturan = Peraturan::create([
            'bidang_hukum_id' => $perdata->id,
            'nomor_tahun' => 'UU No. 16 Tahun 2011',
            'judul' => 'Bantuan Hukum',
            'ringkasan_awam' => 'Ringkasan bantuan hukum.',
            'file_pdf_path' => 'peraturan-pdf/uu-16-2011.pdf',
        ]);

        $res = $this->get(route('kamus.peraturan.pdf', $peraturan->id));
        $res->assertOk();
        $this->assertSame($kontenPdfAsli, $res->getContent());
    }

    // =========================================================================
    // LAW-17: CRUD Konten Edukasi oleh Admin (FR-14, PBI-07)
    // =========================================================================

    public function test_hanya_admin_yang_dapat_mengakses_dashboard_crud_edukasi(): void
    {
        // Tamu -> redirect ke login
        $this->get(route('admin.edukasi.index'))->assertRedirect(route('login'));

        // Masyarakat -> ditolak (403)
        $masyarakat = User::factory()->create(['role' => 'masyarakat', 'status_akun' => 'aktif']);
        $this->actingAs($masyarakat)->get(route('admin.edukasi.index'))->assertForbidden();

        // Advokat -> ditolak (403)
        $advokat = User::factory()->create(['role' => 'advokat', 'status_akun' => 'aktif']);
        $this->actingAs($advokat)->get(route('admin.edukasi.index'))->assertForbidden();

        // Admin -> 200 OK
        $admin = $this->buatAdmin();
        $this->actingAs($admin)
            ->get(route('admin.edukasi.index'))
            ->assertOk()
            ->assertSee('Kelola Konten');
    }

    public function test_admin_dapat_melakukan_crud_kamus_hukum(): void
    {
        $admin = $this->buatAdmin();
        $perdata = BidangHukum::create(['nama' => 'Perdata']);

        // Create
        $this->actingAs($admin)
            ->post(route('admin.edukasi.kamus.store'), [
                'istilah' => 'Somasi',
                'bidang_hukum_id' => $perdata->id,
                'arti_awam' => 'Surat peringatan tertulis resmi sebelum mengambil tindakan hukum.',
                'contoh' => 'Pemberi pinjaman mengirim somasi 14 hari.',
            ])
            ->assertRedirect(route('admin.edukasi.index', ['tab' => 'kamus']))
            ->assertSessionHas('success');

        $kamus = KamusHukum::where('istilah', 'Somasi')->firstOrFail();
        $this->assertSame($admin->id, $kamus->dibuat_oleh);

        // Read di halaman admin & publik
        $this->actingAs($admin)->get(route('admin.edukasi.index', ['tab' => 'kamus']))->assertSee('Somasi');
        $this->get(route('kamus.index'))->assertSee('Somasi');

        // Update
        $this->actingAs($admin)
            ->put(route('admin.edukasi.kamus.update', $kamus->id), [
                'istilah' => 'Somasi (Teguran Hukum)',
                'bidang_hukum_id' => $perdata->id,
                'arti_awam' => 'Teguran tertulis resmi agar pihak lawan memenuhi kewajibannya.',
                'contoh' => 'Somasi atas keterlambatan pembayaran kontrak.',
            ])
            ->assertRedirect(route('admin.edukasi.index', ['tab' => 'kamus']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kamus_hukum', [
            'id' => $kamus->id,
            'istilah' => 'Somasi (Teguran Hukum)',
        ]);

        // Delete
        $this->actingAs($admin)
            ->delete(route('admin.edukasi.kamus.destroy', $kamus->id))
            ->assertRedirect(route('admin.edukasi.index', ['tab' => 'kamus']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('kamus_hukum', ['id' => $kamus->id]);
    }

    public function test_admin_dapat_melakukan_crud_peraturan_beserta_upload_dan_hapus_pdf(): void
    {
        Storage::fake('public');

        $admin = $this->buatAdmin();
        $pertanahan = BidangHukum::create(['nama' => 'Pertanahan']);

        $filePdf = UploadedFile::fake()->create('uupa-1960.pdf', 120, 'application/pdf');

        // Create peraturan + upload PDF
        $this->actingAs($admin)
            ->post(route('admin.edukasi.peraturan.store'), [
                'nomor_tahun' => 'UU No. 5 Tahun 1960',
                'judul' => 'Pokok-Pokok Agraria',
                'bidang_hukum_id' => $pertanahan->id,
                'ringkasan_awam' => 'Dasar hukum hak atas tanah dan pendaftaran tanah di Indonesia.',
                'file_pdf' => $filePdf,
            ])
            ->assertRedirect(route('admin.edukasi.index', ['tab' => 'peraturan']))
            ->assertSessionHas('success');

        $peraturan = Peraturan::where('nomor_tahun', 'UU No. 5 Tahun 1960')->firstOrFail();
        $this->assertNotNull($peraturan->file_pdf_path);
        Storage::disk('public')->assertExists($peraturan->file_pdf_path);
        $pathLama = $peraturan->file_pdf_path;

        // Update + ganti file PDF lama dengan yang baru
        $filePdfBaru = UploadedFile::fake()->create('uupa-revisi.pdf', 150, 'application/pdf');
        $this->actingAs($admin)
            ->put(route('admin.edukasi.peraturan.update', $peraturan->id), [
                'nomor_tahun' => 'UU No. 5 Tahun 1960',
                'judul' => 'Peraturan Dasar Pokok-Pokok Agraria (UUPA)',
                'bidang_hukum_id' => $pertanahan->id,
                'ringkasan_awam' => 'Mengatur jenis hak atas tanah dan kepastian pendaftaran tanah warga.',
                'file_pdf' => $filePdfBaru,
            ])
            ->assertRedirect(route('admin.edukasi.index', ['tab' => 'peraturan']))
            ->assertSessionHas('success');

        $peraturan->refresh();
        $this->assertSame('Peraturan Dasar Pokok-Pokok Agraria (UUPA)', $peraturan->judul);
        Storage::disk('public')->assertMissing($pathLama);
        Storage::disk('public')->assertExists($peraturan->file_pdf_path);
        $pathBaru = $peraturan->file_pdf_path;

        // Delete peraturan -> file PDF juga ikut terhapus
        $this->actingAs($admin)
            ->delete(route('admin.edukasi.peraturan.destroy', $peraturan->id))
            ->assertRedirect(route('admin.edukasi.index', ['tab' => 'peraturan']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('peraturan', ['id' => $peraturan->id]);
        Storage::disk('public')->assertMissing($pathBaru);
    }

    public function test_admin_ditolak_saat_mengunggah_berkas_bukan_pdf_pada_peraturan(): void
    {
        Storage::fake('public');

        $admin = $this->buatAdmin();
        $pertanahan = BidangHukum::create(['nama' => 'Pertanahan']);
        $fileSalah = UploadedFile::fake()->create('malicious.exe', 50, 'application/octet-stream');

        $this->actingAs($admin)
            ->from(route('admin.edukasi.index', ['tab' => 'peraturan']))
            ->post(route('admin.edukasi.peraturan.store'), [
                'nomor_tahun' => 'PP No. 24 Tahun 1997',
                'judul' => 'Pendaftaran Tanah',
                'bidang_hukum_id' => $pertanahan->id,
                'ringkasan_awam' => 'Mengatur tata cara pengukuran dan penerbitan sertifikat tanah.',
                'file_pdf' => $fileSalah,
            ])
            ->assertSessionHasErrors('file_pdf');

        $this->assertDatabaseCount('peraturan', 0);
    }

    public function test_rute_terpisah_peraturan_publik_dan_admin_kamus_serta_peraturan_berfungsi(): void
    {
        $admin = $this->buatAdmin();
        $perdata = BidangHukum::create(['nama' => 'Perdata']);

        Peraturan::create([
            'bidang_hukum_id' => $perdata->id,
            'nomor_tahun' => 'UU No. 16 Tahun 2011',
            'judul' => 'Bantuan Hukum',
            'ringkasan_awam' => 'Menjamin bantuan hukum gratis bagi masyarakat tidak mampu.',
        ]);

        // Publik /peraturan & alias /kamus
        $this->get(route('peraturan.index'))
            ->assertOk()
            ->assertSee('Daftar')
            ->assertSee('UU No. 16 Tahun 2011')
            ->assertSee('Bantuan Hukum');

        $this->get('/kamus?q=Somasi')
            ->assertRedirect(route('kamus.index', ['q' => 'Somasi']));

        // Admin terpisah /admin/kamus & /admin/peraturan
        $this->actingAs($admin)
            ->get(route('admin.kamus.index'))
            ->assertOk()
            ->assertSee('Kamus Hukum');

        $this->actingAs($admin)
            ->post(route('admin.kamus.store'), [
                'istilah' => 'Mediasi',
                'bidang_hukum_id' => $perdata->id,
                'arti_awam' => 'Penyelesaian sengketa melalui perundingan yang dibantu pihak netral.',
            ])
            ->assertRedirect(route('admin.kamus.index'))
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->get(route('admin.peraturan.index'))
            ->assertOk()
            ->assertSee('UU No. 16 Tahun 2011');

        $this->actingAs($admin)
            ->post(route('admin.peraturan.store'), [
                'nomor_tahun' => 'UU No. 30 Tahun 1999',
                'judul' => 'Arbitrase dan Alternatif Penyelesaian Sengketa',
                'bidang_hukum_id' => $perdata->id,
                'ringkasan_awam' => 'Mengatur penyelesaian sengketa perdata di luar pengadilan umum.',
            ])
            ->assertRedirect(route('admin.peraturan.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kamus_hukum', ['istilah' => 'Mediasi']);
        $this->assertDatabaseHas('peraturan', ['nomor_tahun' => 'UU No. 30 Tahun 1999']);
    }
}
