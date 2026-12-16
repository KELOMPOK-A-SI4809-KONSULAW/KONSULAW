<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\User;
use App\Models\VerifikasiEkonomi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VerifikasiEkonomiAdminTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'nama'        => 'Admin Verifikator',
            'role'        => 'admin',
            'status_akun' => 'aktif',
        ], $overrides));
    }

    private function buatWarga(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'nama'           => 'Warga Pemohon',
            'role'           => 'masyarakat',
            'status_akun'    => 'aktif',
            'status_ekonomi' => 'reguler',
        ], $overrides));
    }

    private function buatPengajuan(
        User $warga,
        string $status = 'pending',
        string $disk = 'local',
        string $ext = 'pdf',
        bool $buatFile = true,
        ?int $pemeriksaId = null,
        ?string $catatan = null,
        ?\DateTimeInterface $createdAt = null
    ): VerifikasiEkonomi {
        $path = "verifikasi-ekonomi/{$warga->id}/dokumen-" . uniqid() . ".{$ext}";

        if ($buatFile) {
            $isi = match ($ext) {
                'pdf' => '%PDF-1.4 dummy pdf content',
                'png' => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='),
                'jpg', 'jpeg' => "\xFF\xD8\xFF\xE0\x00\x10JFIF",
                default => 'dummy content',
            };
            Storage::disk($disk)->put($path, $isi);
        }

        $record = VerifikasiEkonomi::create([
            'user_id'        => $warga->id,
            'diperiksa_oleh' => $pemeriksaId,
            'dokumen'        => $path,
            'status'         => $status,
            'catatan_admin'  => $catatan,
        ]);

        if ($createdAt !== null) {
            VerifikasiEkonomi::where('id', $record->id)->update([
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
            $record->refresh();
        }

        return $record;
    }

    public function test_guest_diarahkan_ke_login_dan_non_admin_atau_nonaktif_ditolak(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $warga = $this->buatWarga(['status_ekonomi' => 'pending']);
        $pengajuan = $this->buatPengajuan($warga, 'pending');

        // Guest redirects to login
        $this->get(route('admin.home'))->assertRedirect(route('login'));
        $this->get(route('admin.verifikasi-probono.index'))->assertRedirect(route('login'));
        $this->get(route('admin.verifikasi-probono.show', $pengajuan->id))->assertRedirect(route('login'));
        $this->get(route('admin.verifikasi-probono.dokumen', $pengajuan->id))->assertRedirect(route('login'));
        $this->get(route('admin.verifikasi-probono.unduh', $pengajuan->id))->assertRedirect(route('login'));
        $this->post(route('admin.verifikasi-probono.setujui', $pengajuan->id))->assertRedirect(route('login'));
        $this->post(route('admin.verifikasi-probono.tolak', $pengajuan->id), ['catatan_admin' => 'Alasan'])->assertRedirect(route('login'));
        $this->post(route('admin.verifikasi-probono.pending', $pengajuan->id), ['catatan_admin' => 'Alasan'])->assertRedirect(route('login'));

        // Masyarakat 403
        $this->actingAs($warga)
            ->get(route('admin.home'))
            ->assertForbidden();
        $this->actingAs($warga)
            ->get(route('admin.verifikasi-probono.index'))
            ->assertForbidden();

        // Advokat 403
        $advokat = User::factory()->create([
            'nama'        => 'Advokat',
            'role'        => 'advokat',
            'status_akun' => 'aktif',
        ]);
        $this->actingAs($advokat)
            ->get(route('admin.home'))
            ->assertForbidden();
        $this->actingAs($advokat)
            ->get(route('admin.verifikasi-probono.index'))
            ->assertForbidden();
        $this->actingAs($advokat)
            ->post(route('admin.verifikasi-probono.setujui', $pengajuan->id))
            ->assertForbidden();

        // Admin nonaktif ditolak middleware EnsureUserIsActive
        $adminNonaktif = $this->buatAdmin(['status_akun' => 'nonaktif']);
        $this->actingAs($adminNonaktif)
            ->get(route('admin.home'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->actingAs($adminNonaktif)
            ->get(route('admin.verifikasi-probono.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
    }

    public function test_login_dan_landing_admin_mengarahkan_ke_halaman_law_11(): void
    {
        $admin = $this->buatAdmin([
            'email'    => 'admin-law11@example.test',
            'password' => bcrypt('rahasia123'),
        ]);

        // Login admin mengarahkan ke admin.home, yang lalu mengarahkan ke halaman index LAW-11
        $loginRes = $this->post('/login', [
            'email'    => 'admin-law11@example.test',
            'password' => 'rahasia123',
        ]);
        $loginRes->assertRedirect(route('admin.home'));

        $homeRes = $this->get(route('admin.home'));
        $homeRes->assertRedirect(route('admin.verifikasi-probono.index'));

        $this->followingRedirects()
            ->get(route('admin.verifikasi-probono.index'))
            ->assertOk()
            ->assertSee('Verifikasi Warga')
            ->assertSee('Selamat datang, Administrator Konsulaw.');

        $this->actingAs($admin)
            ->followingRedirects()
            ->get(route('admin.home'))
            ->assertOk()
            ->assertSee('Verifikasi Warga');
    }

    public function test_index_menghitung_statistik_unik_per_user_antrean_terlama_peninjauan_ulang_filter_dan_paginasi_terpisah(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $admin = $this->buatAdmin();

        // User 1: riwayat pending -> pro_bono (tidak boleh terhitung di antrean pending)
        $warga1 = $this->buatWarga(['nama' => 'Warga Satu Pro Bono', 'status_ekonomi' => 'pro_bono']);
        $this->buatPengajuan($warga1, 'pending', 'local', 'pdf', true, null, null, now()->subHours(10));
        $this->buatPengajuan($warga1, 'pro_bono', 'local', 'pdf', true, $admin->id, 'Disetujui awal', now()->subHours(9));

        // User 2: riwayat pending -> pro_bono -> pending (Peninjauan Ulang), paling lama di antrean
        $warga2 = $this->buatWarga(['nama' => 'Warga Dua Peninjauan', 'status_ekonomi' => 'pending']);
        $this->buatPengajuan($warga2, 'pending', 'local', 'pdf', true, null, null, now()->subHours(8));
        $this->buatPengajuan($warga2, 'pro_bono', 'local', 'pdf', true, $admin->id, 'Disetujui lalu', now()->subHours(7));
        $this->buatPengajuan($warga2, 'pending', 'local', 'pdf', true, $admin->id, 'Cek ulang SKTM', now()->subHours(6));

        // User 3: reguler
        $warga3 = $this->buatWarga(['nama' => 'Warga Tiga Reguler', 'status_ekonomi' => 'reguler']);
        $this->buatPengajuan($warga3, 'pending', 'local', 'pdf', true, null, null, now()->subHours(5));
        $this->buatPengajuan($warga3, 'reguler', 'local', 'pdf', true, $admin->id, 'Tidak memenuhi kriteria', now()->subHours(4));

        // User 4..14: 11 user pending baru agar memicu pagination antrean (10 per page)
        for ($i = 4; $i <= 14; $i++) {
            $w = $this->buatWarga(['nama' => "Warga Antrean {$i}", 'status_ekonomi' => 'pending']);
            $this->buatPengajuan($w, 'pending', 'local', 'pdf', true, null, null, now()->subMinutes(60 - $i));
        }

        $res = $this->actingAs($admin)->get(route('admin.verifikasi-probono.index'));
        $res->assertOk();

        // Statistik harus berbasis record terbaru per user: Pending=12 (Warga2 + 11 baru), Pro Bono=1, Reguler=1
        $this->assertSame(12, $res->viewData('totalPending'));
        $this->assertSame(1, $res->viewData('totalProBono'));
        $this->assertSame(1, $res->viewData('totalReguler'));

        // Navbar & profil integration
        $res->assertSee(route('admin.verifikasi-probono.index'), false);
        $res->assertSee('Peninjauan Ulang');

        // Antrean terurut paling lama dulu: Warga Dua Peninjauan harus di item pertama halaman 1
        $antrean = $res->viewData('antrean');
        $this->assertSame($warga2->id, $antrean->first()->user_id);

        // Paginasi antrean page 2 terpisah dari riwayat_page
        $resPage2 = $this->actingAs($admin)->get(route('admin.verifikasi-probono.index', [
            'antrean_page' => 2,
            'status'       => 'reguler',
        ]));
        $resPage2->assertOk();
        $this->assertSame(2, $resPage2->viewData('antrean')->count());
        $riwayatFiltered = $resPage2->viewData('riwayat');
        $this->assertSame(1, $riwayatFiltered->total());
        $this->assertSame('reguler', $riwayatFiltered->first()->status);

        // Admin profil tab mengarahkan ke halaman Verifikasi Pro Bono
        $this->actingAs($admin)
            ->get(route('admin.profil.edit', ['tab' => 'verifikasi-probono']))
            ->assertOk()
            ->assertSee(route('admin.verifikasi-probono.index'), false);
    }

    public function test_show_preview_dan_unduh_mengamankan_header_dan_mendukung_local_serta_private(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $admin = $this->buatAdmin();

        $wargaPdf = $this->buatWarga(['nama' => 'Warga PDF Local', 'status_ekonomi' => 'pending']);
        $pengajuanPdf = $this->buatPengajuan($wargaPdf, 'pending', 'local', 'pdf', true);

        $wargaImg = $this->buatWarga(['nama' => 'Warga PNG Private', 'status_ekonomi' => 'pending']);
        $pengajuanImg = $this->buatPengajuan($wargaImg, 'pending', 'private', 'png', true);

        // Show PDF pakai iframe
        $this->actingAs($admin)
            ->get(route('admin.verifikasi-probono.show', $pengajuanPdf->id))
            ->assertOk()
            ->assertSee('<iframe', false)
            ->assertSee(route('admin.verifikasi-probono.dokumen', $pengajuanPdf->id), false)
            ->assertSee(route('admin.verifikasi-probono.unduh', $pengajuanPdf->id), false);

        // Show PNG pakai img
        $this->actingAs($admin)
            ->get(route('admin.verifikasi-probono.show', $pengajuanImg->id))
            ->assertOk()
            ->assertSee('<img', false);

        // Preview inline headers (local PDF)
        $resPreviewPdf = $this->actingAs($admin)
            ->get(route('admin.verifikasi-probono.dokumen', $pengajuanPdf->id));
        $resPreviewPdf->assertOk();
        $resPreviewPdf->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('private', strtolower((string) $resPreviewPdf->headers->get('Cache-Control')));
        $this->assertStringContainsString('no-store', strtolower((string) $resPreviewPdf->headers->get('Cache-Control')));
        $this->assertStringStartsWith('inline', strtolower((string) $resPreviewPdf->headers->get('Content-Disposition')));

        // Preview inline headers (private PNG)
        $resPreviewImg = $this->actingAs($admin)
            ->get(route('admin.verifikasi-probono.dokumen', $pengajuanImg->id));
        $resPreviewImg->assertOk();
        $resPreviewImg->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('inline', strtolower((string) $resPreviewImg->headers->get('Content-Disposition')));

        // Unduh attachment headers
        $resUnduh = $this->actingAs($admin)
            ->get(route('admin.verifikasi-probono.unduh', $pengajuanPdf->id));
        $resUnduh->assertOk();
        $resUnduh->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', strtolower((string) $resUnduh->headers->get('Cache-Control')));
        $this->assertStringStartsWith('attachment', strtolower((string) $resUnduh->headers->get('Content-Disposition')));
    }

    public function test_file_hilang_memunculkan_error_dan_mencegah_persetujuan_pro_bono(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $admin = $this->buatAdmin();
        $warga = $this->buatWarga(['status_ekonomi' => 'pending']);
        $pengajuan = $this->buatPengajuan($warga, 'pending', 'local', 'pdf', false);

        $this->actingAs($admin)
            ->get(route('admin.verifikasi-probono.show', $pengajuan->id))
            ->assertOk()
            ->assertSee('Berkas tidak dapat dibuka');

        $this->actingAs($admin)
            ->get(route('admin.verifikasi-probono.dokumen', $pengajuan->id))
            ->assertNotFound();

        $this->actingAs($admin)
            ->post(route('admin.verifikasi-probono.setujui', $pengajuan->id), ['catatan_admin' => 'Coba setujui'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('pending', $warga->fresh()->status_ekonomi);
        $this->assertSame(1, VerifikasiEkonomi::where('user_id', $warga->id)->count());
        $this->assertSame(0, Notifikasi::where('user_id', $warga->id)->count());
    }

    public function test_format_berkas_tidak_didukung_menolak_preview_dan_mencegah_persetujuan_pro_bono(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $admin = $this->buatAdmin();
        $warga = $this->buatWarga(['status_ekonomi' => 'pending']);
        $pengajuan = $this->buatPengajuan($warga, 'pending', 'local', 'txt', true);

        $this->actingAs($admin)
            ->get(route('admin.verifikasi-probono.show', $pengajuan->id))
            ->assertOk()
            ->assertSee('Format berkas dokumen tidak didukung');

        $this->actingAs($admin)
            ->get(route('admin.verifikasi-probono.dokumen', $pengajuan->id))
            ->assertStatus(415);

        $this->actingAs($admin)
            ->post(route('admin.verifikasi-probono.setujui', $pengajuan->id), ['catatan_admin' => 'Coba setujui format salah'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('pending', $warga->fresh()->status_ekonomi);
        $this->assertSame(1, VerifikasiEkonomi::where('user_id', $warga->id)->count());
        $this->assertSame(0, Notifikasi::where('user_id', $warga->id)->count());
    }

    public function test_alur_keputusan_admin_pending_ke_pro_bono_reguler_dan_kembali_pending_serta_tolak_usang(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $admin = $this->buatAdmin();
        $warga1 = $this->buatWarga(['status_ekonomi' => 'pending']);
        $awal1 = $this->buatPengajuan($warga1, 'pending', 'local', 'pdf', true);

        // 1. Validasi pending -> reguler wajib catatan_admin, namun catatan singkat (<10 char) tetap valid
        $this->actingAs($admin)
            ->post(route('admin.verifikasi-probono.tolak', $awal1->id), ['catatan_admin' => ''])
            ->assertSessionHasErrors('catatan_admin');

        // 2. Pending -> Pending ditolak tanpa notifikasi & record baru
        $this->actingAs($admin)
            ->post(route('admin.verifikasi-probono.pending', $awal1->id), ['catatan_admin' => 'Tetap pending'])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(1, VerifikasiEkonomi::where('user_id', $warga1->id)->count());
        $this->assertSame(0, Notifikasi::where('user_id', $warga1->id)->count());

        // 3. Pending -> Pro Bono (catatan opsional kosong diperbolehkan)
        $this->actingAs($admin)
            ->post(route('admin.verifikasi-probono.setujui', $awal1->id), ['catatan_admin' => ''])
            ->assertRedirect(route('admin.verifikasi-probono.index'))
            ->assertSessionHas('success');

        $proBono1 = VerifikasiEkonomi::where('user_id', $warga1->id)->latest('id')->first();
        $this->assertSame('pro_bono', $proBono1->status);
        $this->assertSame($admin->id, $proBono1->diperiksa_oleh);
        $this->assertSame('pro_bono', $warga1->fresh()->status_ekonomi);
        $this->assertSame('pending', $awal1->fresh()->status); // Record lama tidak tertimpa
        $this->assertSame(1, Notifikasi::where('user_id', $warga1->id)->count());

        // 4. Record lama/usang tidak bisa diputuskan lagi
        $this->actingAs($admin)
            ->post(route('admin.verifikasi-probono.tolak', $awal1->id), ['catatan_admin' => 'Tolak usang'])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(2, VerifikasiEkonomi::where('user_id', $warga1->id)->count());

        // 5. Pro Bono -> Pending wajib catatan
        $this->actingAs($admin)
            ->post(route('admin.verifikasi-probono.pending', $proBono1->id), ['catatan_admin' => ''])
            ->assertSessionHasErrors('catatan_admin');

        $this->actingAs($admin)
            ->post(route('admin.verifikasi-probono.pending', $proBono1->id), ['catatan_admin' => 'Verifikasi ulang berkas'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $pendingUlang = VerifikasiEkonomi::where('user_id', $warga1->id)->latest('id')->first();
        $this->assertSame('pending', $pendingUlang->status);
        $this->assertSame($proBono1->dokumen, $pendingUlang->dokumen);
        $this->assertSame('pro_bono', $proBono1->fresh()->status);
        $this->assertSame('pending', $warga1->fresh()->status_ekonomi);
        $this->assertSame(2, Notifikasi::where('user_id', $warga1->id)->count());

        // 6. Pending -> Reguler pada warga2
        $warga2 = $this->buatWarga(['status_ekonomi' => 'pending']);
        $awal2 = $this->buatPengajuan($warga2, 'pending', 'local', 'pdf', true);

        $this->actingAs($admin)
            ->post(route('admin.verifikasi-probono.tolak', $awal2->id), ['catatan_admin' => 'Tidak valid'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $reguler2 = VerifikasiEkonomi::where('user_id', $warga2->id)->latest('id')->first();
        $this->assertSame('reguler', $reguler2->status);
        $this->assertSame('reguler', $warga2->fresh()->status_ekonomi);

        // Reguler adalah baca-saja dan tidak dapat dikembalikan ke pending oleh admin
        $this->actingAs($admin)
            ->post(route('admin.verifikasi-probono.pending', $reguler2->id), ['catatan_admin' => 'Coba buka lagi'])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(2, VerifikasiEkonomi::where('user_id', $warga2->id)->count());
    }

    public function test_route_lama_admin_probono_tetap_kompatibel_dan_pakai_service(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $admin = $this->buatAdmin();
        $warga = $this->buatWarga(['status_ekonomi' => 'pending']);
        $awal = $this->buatPengajuan($warga, 'pending', 'local', 'pdf', true);

        $this->actingAs($admin)
            ->post(route('admin.probono.setujui', $awal->id), ['catatan_admin' => 'Via legacy route'])
            ->assertRedirect(route('admin.profil.edit', ['tab' => 'verifikasi-probono']))
            ->assertSessionHas('success');

        $terbaru = VerifikasiEkonomi::where('user_id', $warga->id)->latest('id')->first();
        $this->assertNotEquals($awal->id, $terbaru->id);
        $this->assertSame('pro_bono', $terbaru->status);
        $this->assertSame('pro_bono', $warga->fresh()->status_ekonomi);
        $this->assertSame(1, Notifikasi::where('user_id', $warga->id)->count());

        $this->actingAs($admin)
            ->post(route('admin.probono.pending', $terbaru->id), ['catatan_admin' => 'Pending via legacy'])
            ->assertRedirect(route('admin.profil.edit', ['tab' => 'verifikasi-probono']))
            ->assertSessionHas('success');
        $this->assertSame('pending', $warga->fresh()->status_ekonomi);
    }

    public function test_pengajuan_ganda_diblokir_di_kedua_jalur_masyarakat_dan_diizinkan_saat_reguler(): void
    {
        Storage::fake('local');

        $wargaPending = $this->buatWarga(['status_ekonomi' => 'pending']);
        $this->buatPengajuan($wargaPending, 'pending', 'local', 'pdf', true);

        // Jalur 1: ProBonoApplicationController diblokir saat pending
        $this->actingAs($wargaPending)
            ->post(route('pro-bono.store'), [
                'dokumen' => UploadedFile::fake()->createWithContent('sktm.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF"),
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(1, VerifikasiEkonomi::where('user_id', $wargaPending->id)->count());

        // Jalur 2: Masyarakat\ProfileController diblokir saat pending
        $this->actingAs($wargaPending)
            ->post(route('masyarakat.profil.verifikasi-ekonomi'), [
                'dokumen' => UploadedFile::fake()->createWithContent('sktm2.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF"),
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(1, VerifikasiEkonomi::where('user_id', $wargaPending->id)->count());

        // Diblokir juga saat status terbaru pro_bono
        $wargaProBono = $this->buatWarga(['status_ekonomi' => 'pro_bono']);
        $this->buatPengajuan($wargaProBono, 'pro_bono', 'local', 'pdf', true);

        $this->actingAs($wargaProBono)
            ->post(route('masyarakat.profil.verifikasi-ekonomi'), [
                'dokumen' => UploadedFile::fake()->createWithContent('sktm3.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF"),
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(1, VerifikasiEkonomi::where('user_id', $wargaProBono->id)->count());

        // Diizinkan saat status terbaru reguler
        $wargaReguler = $this->buatWarga(['status_ekonomi' => 'reguler']);
        $recordLama = $this->buatPengajuan($wargaReguler, 'reguler', 'local', 'pdf', true);

        $this->actingAs($wargaReguler)
            ->post(route('masyarakat.profil.verifikasi-ekonomi'), [
                'dokumen' => UploadedFile::fake()->createWithContent('sktm-ulang.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF"),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(2, VerifikasiEkonomi::where('user_id', $wargaReguler->id)->count());
        $this->assertSame('pending', $wargaReguler->fresh()->status_ekonomi);
        $this->assertTrue(Storage::disk('local')->exists($recordLama->dokumen));
    }

    public function test_file_baru_dibersihkan_jika_transaksi_pengajuan_gagal_tanpa_hapus_file_lama(): void
    {
        Storage::fake('local');

        $warga = $this->buatWarga(['status_ekonomi' => 'reguler']);
        $recordLama = $this->buatPengajuan($warga, 'reguler', 'local', 'pdf', true);

        // Simulasikan kegagalan DB saat insert ke verifikasi_ekonomi via trigger SQLite sementara
        DB::statement("
            CREATE TRIGGER fail_verifikasi_insert
            BEFORE INSERT ON verifikasi_ekonomi
            BEGIN
                SELECT RAISE(ABORT, 'Simulated DB failure');
            END;
        ");

        $response = $this->actingAs($warga)
            ->post(route('pro-bono.store'), [
                'dokumen' => UploadedFile::fake()->createWithContent('gagal.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF"),
            ]);

        DB::statement('DROP TRIGGER IF EXISTS fail_verifikasi_insert');

        $response->assertRedirect()->assertSessionHas('error');
        $this->assertSame(1, VerifikasiEkonomi::where('user_id', $warga->id)->count());

        // Dokumen lama harus tetap ada, file baru harus terhapus
        $files = Storage::disk('local')->allFiles("verifikasi-ekonomi/{$warga->id}");
        $this->assertCount(1, $files);
        $this->assertSame($recordLama->dokumen, $files[0]);
    }

    public function test_kedua_jalur_masyarakat_menerima_pdf_jpg_jpeg_png_dan_menolak_kosong_atau_palsu_sebelum_disimpan(): void
    {
        Storage::fake('local');

        $berkasValid = [
            UploadedFile::fake()->createWithContent('sktm.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF"),
            UploadedFile::fake()->image('kis.jpg'),
            UploadedFile::fake()->image('kks.jpeg'),
            UploadedFile::fake()->image('sktm.png'),
        ];

        foreach ($berkasValid as $berkas) {
            $wargaJalur1 = $this->buatWarga(['status_ekonomi' => 'reguler']);
            $this->actingAs($wargaJalur1)
                ->from(route('pro-bono.create'))
                ->post(route('pro-bono.store'), ['dokumen' => $berkas])
                ->assertRedirect(route('pro-bono.create'))
                ->assertSessionHas('success');

            $wargaJalur2 = $this->buatWarga(['status_ekonomi' => 'reguler']);
            $this->actingAs($wargaJalur2)
                ->from(route('masyarakat.profil.edit'))
                ->post(route('masyarakat.profil.verifikasi-ekonomi'), ['dokumen' => $berkas])
                ->assertRedirect(route('masyarakat.profil.edit', ['tab' => 'status-layanan']))
                ->assertSessionHas('success');
        }

        Storage::fake('local');

        $wargaUji = $this->buatWarga(['status_ekonomi' => 'reguler']);
        $berkasTidakValid = [
            UploadedFile::fake()->createWithContent('kosong.pdf', ''),
            UploadedFile::fake()->createWithContent('kosong.png', ''),
            UploadedFile::fake()->createWithContent('palsu.pdf', 'teks biasa bukan pdf'),
            UploadedFile::fake()->createWithContent('palsu.jpg', "%PDF-1.4\npdf berkedok jpg"),
            UploadedFile::fake()->createWithContent('palsu.jpeg', '<html>bukan jpeg</html>'),
            UploadedFile::fake()->createWithContent('palsu.png', '<html>bukan png</html>'),
        ];

        foreach ($berkasTidakValid as $berkas) {
            $this->actingAs($wargaUji)
                ->from(route('pro-bono.create'))
                ->post(route('pro-bono.store'), ['dokumen' => $berkas])
                ->assertRedirect(route('pro-bono.create'))
                ->assertSessionHasErrors('dokumen');

            $this->actingAs($wargaUji)
                ->from(route('masyarakat.profil.edit'))
                ->post(route('masyarakat.profil.verifikasi-ekonomi'), ['dokumen' => $berkas])
                ->assertRedirect(route('masyarakat.profil.edit'))
                ->assertSessionHasErrors('dokumen');
        }

        $this->assertSame(0, VerifikasiEkonomi::where('user_id', $wargaUji->id)->count());
        $this->assertEmpty(Storage::disk('local')->allFiles());
        $this->assertSame('reguler', $wargaUji->fresh()->status_ekonomi);
    }

    public function test_submission_service_menolak_berkas_kosong_atau_palsu_sebelum_menyimpan_ke_storage(): void
    {
        Storage::fake('local');

        $service = app(\App\Services\ProBonoSubmissionService::class);
        $warga = $this->buatWarga(['status_ekonomi' => 'reguler']);

        $berkasPalsu = UploadedFile::fake()->createWithContent('palsu.jpg', "%PDF-1.4\nbukan jpeg");
        $berkasKosong = UploadedFile::fake()->createWithContent('kosong.pdf', '');

        foreach ([$berkasPalsu, $berkasKosong] as $berkas) {
            try {
                $service->ajukan($warga, $berkas);
                $this->fail('ProBonoSubmissionService seharusnya menolak dokumen tidak valid sebelum menyimpan.');
            } catch (\Illuminate\Validation\ValidationException $e) {
                $this->assertArrayHasKey('dokumen', $e->errors());
            }
        }

        $this->assertEmpty(Storage::disk('local')->allFiles());
        $this->assertSame(0, VerifikasiEkonomi::where('user_id', $warga->id)->count());
    }

    public function test_admin_menolak_preview_dan_persetujuan_dokumen_kosong_atau_palsu(): void
    {
        Storage::fake('local');
        Storage::fake('private');

        $admin = $this->buatAdmin();

        // Kasus 1: berkas 0-byte pada disk
        $wargaKosong = $this->buatWarga(['status_ekonomi' => 'pending']);
        $pathKosong = "verifikasi-ekonomi/{$wargaKosong->id}/kosong.pdf";
        Storage::disk('local')->put($pathKosong, '');
        $pengajuanKosong = VerifikasiEkonomi::create([
            'user_id' => $wargaKosong->id,
            'dokumen' => $pathKosong,
            'status'  => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.verifikasi-probono.dokumen', $pengajuanKosong->id))
            ->assertStatus(415);

        $this->actingAs($admin)
            ->post(route('admin.verifikasi-probono.setujui', $pengajuanKosong->id))
            ->assertRedirect(route('admin.verifikasi-probono.show', $pengajuanKosong->id))
            ->assertSessionHas('error');

        $this->assertSame('pending', $pengajuanKosong->fresh()->status);

        // Kasus 2: berkas palsu berekstensi .jpg berisi PDF
        $wargaPalsu = $this->buatWarga(['status_ekonomi' => 'pending']);
        $pathPalsu = "verifikasi-ekonomi/{$wargaPalsu->id}/palsu.jpg";
        Storage::disk('local')->put($pathPalsu, "%PDF-1.4\npdf palsu");
        $pengajuanPalsu = VerifikasiEkonomi::create([
            'user_id' => $wargaPalsu->id,
            'dokumen' => $pathPalsu,
            'status'  => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.verifikasi-probono.dokumen', $pengajuanPalsu->id))
            ->assertStatus(415);

        $this->actingAs($admin)
            ->post(route('admin.verifikasi-probono.setujui', $pengajuanPalsu->id))
            ->assertRedirect(route('admin.verifikasi-probono.show', $pengajuanPalsu->id))
            ->assertSessionHas('error');

        $this->assertSame('pending', $pengajuanPalsu->fresh()->status);
    }

    public function test_akun_nonaktif_tidak_dapat_mengajukan_pro_bono_di_kedua_jalur(): void
    {
        Storage::fake('local');

        $pdfValid = UploadedFile::fake()->createWithContent(
            'sktm.pdf',
            "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF"
        );

        $wargaJalur1 = $this->buatWarga(['status_akun' => 'nonaktif', 'status_ekonomi' => 'reguler']);
        $this->actingAs($wargaJalur1)
            ->post(route('pro-bono.store'), ['dokumen' => $pdfValid])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $wargaJalur2 = $this->buatWarga(['status_akun' => 'nonaktif', 'status_ekonomi' => 'reguler']);
        $this->actingAs($wargaJalur2)
            ->post(route('masyarakat.profil.verifikasi-ekonomi'), ['dokumen' => $pdfValid])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->assertDatabaseCount('verifikasi_ekonomi', 0);
        $this->assertEmpty(Storage::disk('local')->allFiles());
    }
}
