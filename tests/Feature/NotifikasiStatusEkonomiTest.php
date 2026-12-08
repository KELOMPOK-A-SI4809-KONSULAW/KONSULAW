<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\User;
use App\Models\VerifikasiEkonomi;
use App\Services\VerifikasiEkonomiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotifikasiStatusEkonomiTest extends TestCase
{
    use RefreshDatabase;

    private VerifikasiEkonomiService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(VerifikasiEkonomiService::class);
    }

    private function buatAdmin(): User
    {
        return User::factory()->create([
            'nama'        => 'Admin Verifikator',
            'role'        => 'admin',
            'status_akun' => 'aktif',
        ]);
    }

    private function buatWarga(string $statusEkonomi = 'reguler', string $nama = 'Warga Uji'): User
    {
        return User::factory()->create([
            'nama'           => $nama,
            'role'           => 'masyarakat',
            'status_akun'    => 'aktif',
            'status_ekonomi' => $statusEkonomi,
        ]);
    }

    private function buatPengajuanDenganFile(User $warga, string $status = 'pending', ?int $pemeriksaId = null, ?string $catatan = null): VerifikasiEkonomi
    {
        $path = "verifikasi-ekonomi/{$warga->id}/sktm-" . uniqid() . '.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 dummy content');

        return VerifikasiEkonomi::create([
            'user_id'        => $warga->id,
            'diperiksa_oleh' => $pemeriksaId,
            'dokumen'        => $path,
            'status'         => $status,
            'catatan_admin'  => $catatan,
        ]);
    }

    public function test_tab_status_layanan_menampilkan_indikator_belum_mengajukan_dengan_benar(): void
    {
        $warga = $this->buatWarga('reguler', 'Siti Belum Mengajukan');

        $response = $this->actingAs($warga)
            ->get(route('masyarakat.profil.edit', ['tab' => 'status-layanan']));

        $response->assertOk()
            ->assertSee('Reguler (Belum Mengajukan)')
            ->assertSee('Akun Anda Saat Ini Berstatus Reguler')
            ->assertSee('Ajukan Verifikasi Pro Bono')
            ->assertDontSee('Peninjauan Ulang')
            ->assertDontSee('Status Pro Bono Anda Aktif');
    }

    public function test_tab_status_layanan_membedakan_pending_awal_dan_pending_peninjauan_ulang_beserta_catatan(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $admin = $this->buatAdmin();

        // 1. Pending pengajuan awal (diperiksa_oleh = null)
        $wargaBaru = $this->buatWarga('pending', 'Budi Pending Awal');
        $this->buatPengajuanDenganFile($wargaBaru, 'pending');

        $this->actingAs($wargaBaru)
            ->get(route('masyarakat.profil.edit', ['tab' => 'status-layanan']))
            ->assertOk()
            ->assertSee('Sedang Diproses')
            ->assertSee('Verifikasi Diproses')
            ->assertSee('Dokumen Verifikasi Sedang Diperiksa Admin')
            ->assertDontSee('Peninjauan Ulang');

        // 2. Pending hasil pengembalian pro_bono -> pending (Peninjauan Ulang) dengan catatan admin
        $wargaTinjau = $this->buatWarga('pending', 'Dewi Peninjauan Ulang');
        $awal = $this->buatPengajuanDenganFile($wargaTinjau, 'pending');
        $disetujui = $this->service->setujui($awal->id, $admin, 'SKTM valid.');
        $alasanTinjau = 'Mohon unggah ulang SKTM terbaru tahun berjalan untuk verifikasi ulang.';
        $this->service->kembalikanKePending($disetujui->id, $admin, $alasanTinjau);

        $this->actingAs($wargaTinjau->fresh())
            ->get(route('masyarakat.profil.edit', ['tab' => 'status-layanan']))
            ->assertOk()
            ->assertSee('Sedang Diproses')
            ->assertSee('Peninjauan Ulang')
            ->assertSee('Status Pro Bono Dikembalikan untuk Peninjauan Ulang')
            ->assertSee($alasanTinjau);
    }

    public function test_tab_status_layanan_menampilkan_pro_bono_dengan_atau_tanpa_catatan_dan_reguler_pasca_penolakan(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $admin = $this->buatAdmin();

        // Pro Bono tanpa catatan opsional
        $wargaProTanpaCatatan = $this->buatWarga('pending', 'Pro Tanpa Catatan');
        $p1 = $this->buatPengajuanDenganFile($wargaProTanpaCatatan, 'pending');
        $this->service->setujui($p1->id, $admin);

        $this->actingAs($wargaProTanpaCatatan->fresh())
            ->get(route('masyarakat.profil.edit', ['tab' => 'status-layanan']))
            ->assertOk()
            ->assertSee('Pro Bono Aktif')
            ->assertSee('Status Pro Bono Anda Aktif & Terverifikasi', false)
            ->assertDontSee('Catatan Administrator:');

        // Pro Bono dengan catatan opsional admin
        $wargaProDenganCatatan = $this->buatWarga('pending', 'Pro Dengan Catatan');
        $p2 = $this->buatPengajuanDenganFile($wargaProDenganCatatan, 'pending');
        $catatanSetuju = 'Diverifikasi sesuai KKS dan SKTM Kelurahan Sukamaju.';
        $this->service->setujui($p2->id, $admin, $catatanSetuju);

        $this->actingAs($wargaProDenganCatatan->fresh())
            ->get(route('masyarakat.profil.edit', ['tab' => 'status-layanan']))
            ->assertOk()
            ->assertSee('Pro Bono Aktif')
            ->assertSee('Catatan Administrator:')
            ->assertSee($catatanSetuju);

        // Reguler setelah penolakan
        $wargaDitolak = $this->buatWarga('pending', 'Warga Ditolak');
        $p3 = $this->buatPengajuanDenganFile($wargaDitolak, 'pending');
        $alasanTolak = 'Foto KIS buram dan masa berlaku tidak terbaca.';
        $this->service->tolak($p3->id, $admin, $alasanTolak);

        $this->actingAs($wargaDitolak->fresh())
            ->get(route('masyarakat.profil.edit', ['tab' => 'status-layanan']))
            ->assertOk()
            ->assertSee('Status Reguler · Pengajuan Belum Disetujui')
            ->assertSee('Pengajuan Verifikasi Belum Disetujui')
            ->assertSee($alasanTolak)
            ->assertSee('Kirim Ulang Dokumen');
    }

    public function test_alur_notifikasi_status_ekonomi_tampil_di_navbar_dan_halaman_notifikasi_baca_redirect_serta_otorisasi(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $admin = $this->buatAdmin();
        $warga = $this->buatWarga('pending', 'Warga Notifikasi');
        $wargaLain = $this->buatWarga('reguler', 'Warga Lain');

        $pengajuan = $this->buatPengajuanDenganFile($warga, 'pending');
        $this->service->setujui($pengajuan->id, $admin, 'Berkas disetujui.');

        $notif = Notifikasi::where('user_id', $warga->id)->firstOrFail();
        $this->assertSame(VerifikasiEkonomiService::TIPE_NOTIFIKASI_STATUS_EKONOMI, $notif->tipe);
        $this->assertSame('Status Pro Bono Disetujui', $notif->judul);
        $this->assertNull($notif->dibaca_pada);
        $this->assertSame(route('masyarakat.profil.edit', ['tab' => 'status-layanan']), $notif->tautan);

        // 1. Tampil di lonceng navbar (unread badge + dropdown recentNotifikasi) pada halaman profil & halaman /notifikasi
        $this->actingAs($warga->fresh())
            ->get(route('masyarakat.profil.edit'))
            ->assertOk()
            ->assertSee('notif-bell-btn', false)
            ->assertSee('notif-dropdown', false)
            ->assertSee('Status Pro Bono Disetujui')
            ->assertSee('Berkas disetujui.');

        $this->actingAs($warga->fresh())
            ->get(route('notifikasi.index'))
            ->assertOk()
            ->assertSee('Status Pro Bono Disetujui')
            ->assertSee('Berkas disetujui.')
            ->assertSee('Ada 1 notifikasi belum dibaca.')
            ->assertViewHas('jumlahBelumDibaca', 1);

        // 2. Pengguna lain tidak boleh menandai dibaca (403)
        $this->actingAs($wargaLain)
            ->post(route('notifikasi.baca', $notif->id))
            ->assertForbidden();
        $this->assertNull($notif->fresh()->dibaca_pada);

        // 3. Pemilik menandai dibaca -> dibaca_pada terisi & redirect ke tab Status Layanan
        $bacaRes = $this->actingAs($warga)
            ->post(route('notifikasi.baca', $notif->id));
        $bacaRes->assertRedirect(route('masyarakat.profil.edit', ['tab' => 'status-layanan']));
        $this->assertNotNull($notif->fresh()->dibaca_pada);

        // Mengikuti redirect langsung menampilkan status terkini Pro Bono Aktif dan tidak ada lagi unread count
        $this->actingAs($warga->fresh())
            ->get($bacaRes->headers->get('Location'))
            ->assertOk()
            ->assertSee('Pro Bono Aktif')
            ->assertDontSee('Tandai semua dibaca');
    }

    public function test_tandai_semua_dibaca_memperbarui_jumlah_belum_dibaca_pada_notifikasi_status_ekonomi(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $admin = $this->buatAdmin();
        $warga = $this->buatWarga('pending', 'Warga Multi Notifikasi');
        $pengajuan = $this->buatPengajuanDenganFile($warga, 'pending');

        // Transisi 1: pending -> pro_bono (1 notifikasi)
        $proBono = $this->service->setujui($pengajuan->id, $admin, 'Awal disetujui.');
        // Transisi 2: pro_bono -> pending (notifikasi ke-2)
        $pendingUlang = $this->service->kembalikanKePending($proBono->id, $admin, 'Perlu verifikasi ulang.');

        $this->assertSame(2, Notifikasi::where('user_id', $warga->id)->belumDibaca()->count());

        $this->actingAs($warga->fresh())
            ->get(route('notifikasi.index'))
            ->assertOk()
            ->assertSee('Ada 2 notifikasi belum dibaca.')
            ->assertSee('Status Pro Bono Disetujui')
            ->assertSee('Status Pro Bono Menunggu')
            ->assertViewHas('jumlahBelumDibaca', 2);

        // Tandai semua dibaca
        $this->actingAs($warga)
            ->from(route('notifikasi.index'))
            ->post(route('notifikasi.baca-semua'))
            ->assertRedirect(route('notifikasi.index'))
            ->assertSessionHas('success');

        $this->assertSame(0, Notifikasi::where('user_id', $warga->id)->belumDibaca()->count());

        // Halaman notifikasi & navbar kini menunjukkan 0 belum dibaca
        $this->actingAs($warga->fresh())
            ->get(route('notifikasi.index'))
            ->assertOk()
            ->assertSee('Semua notifikasi sudah dibaca.')
            ->assertDontSee('Tandai semua dibaca')
            ->assertViewHas('jumlahBelumDibaca', 0);

        // Transisi 3: pending ulang -> reguler mengirim 1 notifikasi baru lagi (tidak ganda)
        $this->service->tolak($pendingUlang->id, $admin, 'Dokumen tidak diperbarui.');
        $this->assertSame(1, Notifikasi::where('user_id', $warga->id)->belumDibaca()->count());
        $this->assertSame(3, Notifikasi::where('user_id', $warga->id)->count());
    }
}
