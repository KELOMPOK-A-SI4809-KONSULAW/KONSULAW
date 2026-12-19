<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardStatusAkunTest extends TestCase
{
    use RefreshDatabase;

    public function test_route_dashboard_admin_mengarahkan_admin_ke_antrean_pro_bono(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.home'))
            ->assertRedirect(route('admin.verifikasi-probono.index'));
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
            route('admin.verifikasi.index'),
            route('admin.verifikasi-probono.index'),
            route('admin.laporan.index'),
            route('admin.edukasi.index'),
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
}