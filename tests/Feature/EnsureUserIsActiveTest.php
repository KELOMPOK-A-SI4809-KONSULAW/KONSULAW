<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserIsActive;
use App\Models\ProfilAdvokat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EnsureUserIsActiveTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function peranDanStatusNonAktifProvider(): array
    {
        return [
            'masyarakat nonaktif' => ['masyarakat', 'nonaktif'],
            'masyarakat pending'  => ['masyarakat', 'pending'],
            'advokat nonaktif'    => ['advokat', 'nonaktif'],
            'advokat pending'     => ['advokat', 'pending'],
            'admin nonaktif'      => ['admin', 'nonaktif'],
            'admin pending'       => ['admin', 'pending'],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function rutePerPeranProvider(): array
    {
        return [
            'rute masyarakat' => ['masyarakat', '/masyarakat/profil'],
            'rute advokat'    => ['advokat', '/advokat/dashboard'],
            'rute admin'      => ['admin', '/admin/profil'],
        ];
    }

    #[DataProvider('peranDanStatusNonAktifProvider')]
    public function test_gagal_login_untuk_akun_bukan_aktif(string $role, string $statusAkun): void
    {
        User::factory()->create([
            'email'       => "{$role}.{$statusAkun}@konsulaw.id",
            'password'    => Hash::make('sandiaman123'),
            'role'        => $role,
            'status_akun' => $statusAkun,
        ]);

        $this->post('/login', [
            'email'    => "{$role}.{$statusAkun}@konsulaw.id",
            'password' => 'sandiaman123',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_kontrol_positif_login_berhasil_untuk_akun_aktif(): void
    {
        $user = User::factory()->create([
            'email'       => 'warga.aktif@konsulaw.id',
            'password'    => Hash::make('sandiaman123'),
            'role'        => 'masyarakat',
            'status_akun' => 'aktif',
        ]);

        $this->post('/login', [
            'email'    => 'warga.aktif@konsulaw.id',
            'password' => 'sandiaman123',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    #[DataProvider('rutePerPeranProvider')]
    public function test_sesi_aktif_lalu_dinonaktifkan_dikeluarkan_di_rute_peran(string $role, string $url): void
    {
        $user = User::factory()->create([
            'role'        => $role,
            'status_akun' => 'aktif',
        ]);

        $this->actingAs($user);
        $tokenAwal = session()->token();

        $user->update(['status_akun' => 'nonaktif']);

        $this->get($url)
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertNotEquals($tokenAwal, session()->token());
    }

    public function test_sesi_aktif_dinonaktifkan_dikeluarkan_di_rute_umum_dan_publik_terlindungi(): void
    {
        $warga = User::factory()->create([
            'role'        => 'masyarakat',
            'status_akun' => 'aktif',
        ]);

        $ruteGet = ['/profil', '/notifikasi', '/pro-bono', '/konsultasi/ajukan'];

        foreach ($ruteGet as $url) {
            $warga->update(['status_akun' => 'aktif']);
            $this->actingAs($warga);
            $warga->update(['status_akun' => 'nonaktif']);

            $this->get($url)
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors('email');
            $this->assertGuest();
        }

        // POST /laporan saat akun sudah dinonaktifkan
        $warga->update(['status_akun' => 'aktif']);
        $this->actingAs($warga);
        $warga->update(['status_akun' => 'nonaktif']);

        $this->post('/laporan', [
            'target_tipe' => 'advokat',
            'target_id'   => 1,
            'alasan'      => 'Alasan pelaporan lebih dari dua puluh karakter.',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_advokat_nonaktif_hilang_dari_direktori_dan_kembali_muncul_saat_diaktifkan(): void
    {
        $advNonaktif = User::factory()->create([
            'nama'        => 'Rama Nonaktif, S.H.',
            'role'        => 'advokat',
            'status_akun' => 'nonaktif',
        ]);
        $profilNonaktif = ProfilAdvokat::create([
            'user_id'           => $advNonaktif->id,
            'no_kta'            => 'KTA-NONAKTIF-01',
            'no_bas'            => 'BAS-NONAKTIF-01',
            'tarif_konsultasi'  => 150000,
            'kuota_probono'     => 2,
            'kuota_terpakai'    => 0,
            'tersedia'          => true,
            'ketersediaan'      => true,
            'status_verifikasi' => ProfilAdvokat::STATUS_TERVERIFIKASI,
        ]);

        $advAktif = User::factory()->create([
            'nama'        => 'Sinta Aktif, S.H.',
            'role'        => 'advokat',
            'status_akun' => 'aktif',
        ]);
        ProfilAdvokat::create([
            'user_id'           => $advAktif->id,
            'no_kta'            => 'KTA-AKTIF-01',
            'no_bas'            => 'BAS-AKTIF-01',
            'tarif_konsultasi'  => 150000,
            'kuota_probono'     => 2,
            'kuota_terpakai'    => 0,
            'tersedia'          => true,
            'ketersediaan'      => true,
            'status_verifikasi' => ProfilAdvokat::STATUS_TERVERIFIKASI,
        ]);

        // Advokat nonaktif tidak tampil di beranda, /cari-advokat, pencarian nama, dan detail 404
        $this->get(route('home'))->assertOk()->assertSee('Sinta Aktif, S.H.')->assertDontSee('Rama Nonaktif, S.H.');
        $this->get(route('advokat.index'))->assertOk()->assertSee('Sinta Aktif, S.H.')->assertDontSee('Rama Nonaktif, S.H.');
        $this->get(route('advokat.index', ['q' => 'Rama Nonaktif']))->assertOk()->assertDontSee('Rama Nonaktif, S.H.');
        $this->get(route('advokat.show', $profilNonaktif->id))->assertNotFound();

        // Aktifkan kembali -> muncul lagi di direktori & detail 200
        $advNonaktif->update(['status_akun' => 'aktif']);

        $this->get(route('home'))->assertOk()->assertSee('Rama Nonaktif, S.H.');
        $this->get(route('advokat.index', ['q' => 'Rama Nonaktif']))->assertOk()->assertSee('Rama Nonaktif, S.H.');
        $this->get(route('advokat.show', $profilNonaktif->id))->assertOk()->assertSee('Rama Nonaktif, S.H.');
    }

    public function test_unit_perilaku_middleware_ensure_user_is_active(): void
    {
        $middleware = new EnsureUserIsActive();
        $next = fn (Request $req) => new Response('OK', 200);

        // 1. Tamu lolos (diserahkan ke middleware auth)
        $guestRequest = Request::create('/profil', 'GET');
        $guestRequest->setLaravelSession(app('session.store'));
        $guestRequest->setUserResolver(fn () => null);
        $this->assertEquals(200, $middleware->handle($guestRequest, $next)->getStatusCode());

        // 2. Akun aktif lolos
        $activeUser = User::factory()->create(['status_akun' => 'aktif']);
        $activeRequest = Request::create('/profil', 'GET');
        $activeRequest->setLaravelSession(app('session.store'));
        $activeRequest->setUserResolver(fn () => $activeUser);
        $this->assertEquals(200, $middleware->handle($activeRequest, $next)->getStatusCode());

        // 3. Akun nonaktif dialihkan ke login dan di-logout
        $inactiveUser = User::factory()->create(['status_akun' => 'nonaktif']);
        Auth::login($inactiveUser);
        $inactiveRequest = Request::create('/profil', 'GET');
        $inactiveRequest->setLaravelSession(app('session.store'));
        $inactiveRequest->setUserResolver(fn () => $inactiveUser);

        $response = $middleware->handle($inactiveRequest, $next);
        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals(route('login'), $response->headers->get('Location'));
        $this->assertGuest();
    }
}
