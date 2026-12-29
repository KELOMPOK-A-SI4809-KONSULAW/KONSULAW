<?php

namespace Tests\Feature;

use App\Models\BidangHukum;
use App\Models\DokumenAdvokat;
use App\Models\Konsultasi;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\Pembayaran;
use App\Models\ProfilAdvokat;
use App\Models\User;
use App\Models\VerifikasiEkonomi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminDashboardStatusAkunTest extends TestCase
{
    use RefreshDatabase;

    public function test_route_dashboard_admin_menampilkan_empat_kartu_kpi_tertaut_sesuai_s14(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);

        // 1. Advokat pending dengan 3 dokumen lengkap (harus terhitung) + 1 pending baru 1 dokumen (tidak terhitung di KPI 3 dokumen)
        $advLengkap = User::factory()->create(['role' => 'advokat', 'status_akun' => 'aktif']);
        $profilLengkap = ProfilAdvokat::create([
            'user_id' => $advLengkap->id,
            'tarif_konsultasi' => 150000,
            'kuota_probono' => 2,
            'kuota_terpakai' => 0,
            'tersedia' => true,
            'status_verifikasi' => ProfilAdvokat::STATUS_PENDING,
        ]);
        foreach (['Ijazah', 'BAS', 'KTA'] as $jenis) {
            DokumenAdvokat::create([
                'profil_advokat_id' => $profilLengkap->id,
                'jenis' => $jenis,
                'file' => "dokumen/{$jenis}.pdf",
                'status' => 'pending',
            ]);
        }

        $advBelumLengkap = User::factory()->create(['role' => 'advokat', 'status_akun' => 'aktif']);
        $profilBelumLengkap = ProfilAdvokat::create([
            'user_id' => $advBelumLengkap->id,
            'tarif_konsultasi' => 150000,
            'kuota_probono' => 2,
            'kuota_terpakai' => 0,
            'tersedia' => true,
            'status_verifikasi' => ProfilAdvokat::STATUS_PENDING,
        ]);
        DokumenAdvokat::create([
            'profil_advokat_id' => $profilBelumLengkap->id,
            'jenis' => 'Ijazah',
            'file' => 'dokumen/only-ijazah.pdf',
            'status' => 'pending',
        ]);

        // 2. Warga Pro Bono pending (2 akun unik)
        foreach ([1, 2] as $idx) {
            $warga = User::factory()->create(['role' => 'masyarakat', 'status_akun' => 'aktif', 'status_ekonomi' => 'pending']);
            VerifikasiEkonomi::create([
                'user_id' => $warga->id,
                'dokumen' => "verifikasi-ekonomi/{$warga->id}/doc-{$idx}.pdf",
                'status' => 'pending',
            ]);
        }

        // 3. Laporan baru (1 baru, 1 selesai)
        $pelapor = User::factory()->create(['role' => 'masyarakat', 'status_akun' => 'aktif']);
        Laporan::create([
            'pelapor_id' => $pelapor->id,
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id' => $profilLengkap->id,
            'alasan' => 'Alasan laporan baru untuk pengujian KPI dashboard admin.',
            'status' => Laporan::STATUS_BARU,
        ]);
        Laporan::create([
            'pelapor_id' => $pelapor->id,
            'target_tipe' => Laporan::TARGET_ADVOKAT,
            'target_id' => $profilBelumLengkap->id,
            'alasan' => 'Laporan selesai yang tidak masuk hitungan laporan baru.',
            'status' => Laporan::STATUS_SELESAI,
        ]);

        // 4. Pembayaran lunas hari ini (1 hari ini, 1 kemarin)
        $bidang = BidangHukum::create(['nama' => 'Hukum Perdata']);
        $konsultasiHariIni = Konsultasi::create([
            'masyarakat_id' => $pelapor->id,
            'advokat_id' => $advLengkap->id,
            'bidang_id' => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif' => 175000,
            'judul' => 'Konsultasi Lunas Hari Ini',
            'kronologi' => 'Kronologi uji pembayaran lunas hari ini di dashboard admin.',
            'status' => Konsultasi::STATUS_DIAJUKAN,
        ]);
        Pembayaran::create([
            'konsultasi_id' => $konsultasiHariIni->id,
            'order_id' => 'KSL-KPI-TODAY-001',
            'gross_amount' => 175000,
            'jumlah' => 175000,
            'status' => 'lunas',
            'paid_at' => now('Asia/Jakarta'),
        ]);

        $konsultasiKemarin = Konsultasi::create([
            'masyarakat_id' => $pelapor->id,
            'advokat_id' => $advBelumLengkap->id,
            'bidang_id' => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif' => 150000,
            'judul' => 'Konsultasi Lunas Kemarin',
            'kronologi' => 'Kronologi uji pembayaran lunas kemarin tidak masuk KPI hari ini.',
            'status' => Konsultasi::STATUS_DIAJUKAN,
        ]);
        Pembayaran::create([
            'konsultasi_id' => $konsultasiKemarin->id,
            'order_id' => 'KSL-KPI-YESTERDAY-001',
            'gross_amount' => 150000,
            'jumlah' => 150000,
            'status' => 'lunas',
            'paid_at' => now('Asia/Jakarta')->subDays(2),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.home'))
            ->assertOk()
            ->assertViewHas('advokatPendingLengkap', 1)
            ->assertViewHas('advokatPendingTotal', 2)
            ->assertViewHas('proBonoPending', 2)
            ->assertViewHas('laporanBaru', 1)
            ->assertViewHas('pembayaranLunasHariIni', 1)
            ->assertViewHas('nominalLunasHariIni', 175000)
            ->assertSee('Advokat Menunggu Verifikasi')
            ->assertSee('Warga Pro Bono Menunggu')
            ->assertSee('Laporan Baru')
            ->assertSee('Pembayaran Lunas Hari Ini')
            ->assertSee(route('admin.verifikasi.index'), false)
            ->assertSee(route('admin.verifikasi-probono.index'), false)
            ->assertSee(route('admin.laporan.index', ['status' => 'baru']), false)
            ->assertSee(route('admin.transaksi.index', ['status' => 'lunas']), false);
    }

    public function test_dashboard_admin_menampilkan_ringkasan_jumlah_pengguna(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);

        User::factory()->count(2)->create([
            'role' => 'masyarakat',
            'status_akun' => 'aktif',
        ]);

        User::factory()->create([
            'role' => 'advokat',
            'status_akun' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.profil.edit'))
            ->assertOk()
            ->assertViewHas('totalUser', 4)
            ->assertViewHas('totalMasyarakat', 2)
            ->assertViewHas('totalAdvokat', 1);
    }

    public function test_dashboard_admin_memiliki_tab_pengelolaan_yang_dikenal(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);

        $tabs = [
            'informasi-pribadi',
            'verifikasi-advokat',
            'verifikasi-probono',
            'manajemen-pengguna',
            'keamanan',
        ];

        foreach ($tabs as $tab) {
            $this->actingAs($admin)
                ->get(route('admin.profil.edit', ['tab' => $tab]))
                ->assertOk()
                ->assertViewHas('tabAktif', $tab);
        }
    }

    public function test_admin_dapat_membuka_halaman_antrean_dan_pengelolaan_admin(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);

        $routes = [
            route('admin.home'),
            route('admin.dashboard'),
            route('admin.verifikasi.index'),
            route('admin.verifikasi-probono.index'),
            route('admin.laporan.index'),
            route('admin.edukasi.index'),
            route('admin.kamus.index'),
            route('admin.peraturan.index'),
            route('admin.pengguna.index'),
        ];

        foreach ($routes as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk();
        }
    }

    public function test_pengguna_non_admin_ditolak_dari_halaman_admin(): void
    {
        $warga = User::factory()->create([
            'role' => 'masyarakat',
            'status_akun' => 'aktif',
        ]);

        $this->actingAs($warga)
            ->get(route('admin.home'))
            ->assertForbidden();

        $this->actingAs($warga)
            ->get(route('admin.profil.edit'))
            ->assertForbidden();
    }

    public function test_admin_dapat_melihat_pengguna_beserta_status_akunnya(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);

        User::factory()->create([
            'nama' => 'Warga Aktif Uji',
            'email' => 'aktif@example.test',
            'role' => 'masyarakat',
            'status_akun' => 'aktif',
        ]);

        User::factory()->create([
            'nama' => 'Warga Nonaktif Uji',
            'email' => 'nonaktif@example.test',
            'role' => 'masyarakat',
            'status_akun' => 'nonaktif',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.profil.edit', [
                'tab' => 'manajemen-pengguna',
            ]))
            ->assertOk()
            ->assertSee('Warga Aktif Uji')
            ->assertSee('aktif@example.test')
            ->assertSee('Aktif')
            ->assertSee('Warga Nonaktif Uji')
            ->assertSee('nonaktif@example.test')
            ->assertSee('Nonaktif');
    }

    public function test_akun_nonaktif_tidak_dapat_login(): void
    {
        $wargaNonaktif = User::factory()->create([
            'email' => 'nonaktif-login@example.test',
            'password' => bcrypt('password123'),
            'role' => 'masyarakat',
            'status_akun' => 'nonaktif',
        ]);

        $this->from('/login')
            ->post(route('login'), [
                'email' => $wargaNonaktif->email,
                'password' => 'password123',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email'); 

        $this->assertGuest();
    }

    public function test_sesi_pengguna_dikeluarkan_jika_status_akun_nonaktif(): void
    {
        $wargaNonaktif = User::factory()->create([
            'role' => 'masyarakat',
            'status_akun' => 'nonaktif',
        ]);

        $this->actingAs($wargaNonaktif)
            ->get(route('profil.index'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_admin_dapat_menonaktifkan_dan_mengaktifkan_akun_pengguna_serta_cabut_sesi_dan_tandai_konsultasi_berlangsung(): void
    {
        $admin = User::factory()->create([
            'nama' => 'Admin Utama',
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);

        $warga = User::factory()->create([
            'nama' => 'Warga Bermasalah',
            'email' => 'warga-target@example.test',
            'role' => 'masyarakat',
            'status_akun' => 'aktif',
        ]);

        $advokat = User::factory()->create([
            'nama' => 'Advokat Terverifikasi',
            'role' => 'advokat',
            'status_akun' => 'aktif',
        ]);

        $bidang = BidangHukum::create(['nama' => 'Hukum Ketenagakerjaan']);
        Konsultasi::create([
            'masyarakat_id' => $warga->id,
            'advokat_id' => $advokat->id,
            'bidang_id' => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif' => 150000,
            'judul' => 'Sengketa PHK Berlangsung',
            'kronologi' => 'Kronologi konsultasi berlangsung saat akun dinonaktifkan.',
            'status' => Konsultasi::STATUS_BERLANGSUNG,
        ]);

        // Simulasikan sesi aktif milik warga di tabel sessions
        DB::table('sessions')->insert([
            'id' => 'session-warga-aktif-001',
            'user_id' => $warga->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        // Nonaktifkan via PATCH /admin/pengguna/{id}/status (UC-28 / S12)
        $this->actingAs($admin)
            ->patch(route('admin.pengguna.status', $warga->id), [
                'status_akun' => 'nonaktif',
            ])
            ->assertRedirect(route('admin.pengguna.index'))
            ->assertSessionHas('success');

        $this->assertSame('nonaktif', $warga->fresh()->status_akun);
        $this->assertDatabaseMissing('sessions', ['id' => 'session-warga-aktif-001']);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $admin->id,
            'tipe' => 'akun_nonaktif_konsultasi',
        ]);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $warga->id,
            'tipe' => 'status_akun',
        ]);

        // Aktifkan kembali
        $this->actingAs($admin)
            ->patch(route('admin.pengguna.status', $warga->id), [
                'status_akun' => 'aktif',
            ])
            ->assertRedirect(route('admin.pengguna.index'))
            ->assertSessionHas('success');

        $this->assertSame('aktif', $warga->fresh()->status_akun);
    }

    public function test_admin_tidak_dapat_menonaktifkan_akunnya_sendiri_dan_non_admin_ditolak(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);

        $warga = User::factory()->create([
            'role' => 'masyarakat',
            'status_akun' => 'aktif',
        ]);

        // S12.6: Admin tidak dapat menonaktifkan akun sendiri
        $this->actingAs($admin)
            ->patch(route('admin.pengguna.status', $admin->id), [
                'status_akun' => 'nonaktif',
            ])
            ->assertRedirect(route('admin.pengguna.index'))
            ->assertSessionHas('error');

        $this->assertSame('aktif', $admin->fresh()->status_akun);

        // Non-admin ditolak 403
        $this->actingAs($warga)
            ->get(route('admin.pengguna.index'))
            ->assertForbidden();

        $this->actingAs($warga)
            ->patch(route('admin.pengguna.status', $admin->id), [
                'status_akun' => 'nonaktif',
            ])
            ->assertForbidden();
    }
}