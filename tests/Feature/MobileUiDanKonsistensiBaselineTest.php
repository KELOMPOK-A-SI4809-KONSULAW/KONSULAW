<?php

namespace Tests\Feature;

use App\Models\BidangHukum;
use App\Models\Konsultasi;
use App\Models\Notifikasi;
use App\Models\ProfilAdvokat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileUiDanKonsistensiBaselineTest extends TestCase
{
    use RefreshDatabase;

    private function buatAktor(): array
    {
        $bidang = BidangHukum::firstOrCreate(['nama' => 'Hukum Perdata']);

        $warga = User::factory()->create([
            'nama' => 'Warga Mobile',
            'role' => 'masyarakat',
            'status_akun' => 'aktif',
        ]);

        $advokat = User::factory()->create([
            'nama' => 'Advokat Mobile, S.H.',
            'role' => 'advokat',
            'status_akun' => 'aktif',
        ]);

        $profil = ProfilAdvokat::create([
            'user_id' => $advokat->id,
            'no_kta' => 'KTA-MOB-' . $advokat->id,
            'no_bas' => 'BAS-MOB-' . $advokat->id,
            'tarif_konsultasi' => 175000,
            'kuota_probono' => 3,
            'kuota_terpakai' => 0,
            'tersedia' => true,
            'status_verifikasi' => ProfilAdvokat::STATUS_TERVERIFIKASI,
        ]);
        $profil->bidangHukum()->attach([$bidang->id]);

        $admin = User::factory()->create([
            'nama' => 'Admin Mobile',
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);

        return [$warga, $advokat, $profil, $admin, $bidang];
    }

    public function test_tiga_layout_peran_dan_navigasi_mobile_terpisah_sesuai_baselineui(): void
    {
        [$warga, $advokat, $profil, $admin] = $this->buatAktor();

        Notifikasi::create([
            'user_id' => $admin->id,
            'tipe' => 'laporan_baru',
            'judul' => 'Laporan Baru',
            'isi' => 'Ada laporan masuk.',
        ]);

        // 1. Halaman publik & warga memakai layout warga (bottom-nav floating dark pill)
        foreach ([
            route('home'),
            route('advokat.index'),
            route('advokat.show', $profil->id),
            route('kamus.index'),
            route('peraturan.index'),
            route('pro-bono.create'),
            route('login'),
            route('register'),
        ] as $url) {
            $res = $this->get($url);
            $res->assertOk()
                ->assertSee('id="navigasi-bawah-mobile"', false)
                ->assertDontSee('backdrop-blur-md', false);
        }

        // Bottom nav mobile warga memiliki tepat 4 item (Beranda, Konsultasi, Kamus, Akun) sesuai baselineui.md §4 & §7
        $berandaWargaHtml = $this->actingAs($warga)->get(route('home'))->assertOk()->getContent();
        $this->assertSame(4, substr_count($berandaWargaHtml, 'data-bottom-nav-item'));
        $this->assertStringContainsString('id="beranda-skeleton-advokat"', $berandaWargaHtml);

        $direktoriHtml = $this->get(route('advokat.index'))->assertOk()->getContent();
        $this->assertStringContainsString('id="direktori-skeleton-advokat"', $direktoriHtml);

        // 2. Halaman advokat memakai layout advokat (bottom-nav advokat + tombol keluar mobile)
        foreach ([
            route('advokat.dashboard'),
            route('advokat.konsultasi.index'),
            route('advokat.kuota.edit'),
            route('advokat.profil.edit'),
            route('notifikasi.index'),
        ] as $url) {
            $res = $this->actingAs($advokat)->get($url);
            $res->assertOk()
                ->assertSee('aria-label="Navigasi Mobile Advokat"', false)
                ->assertSee('id="advokat-logout-form"', false)
                ->assertDontSee('id="navigasi-bawah-mobile"', false)
                ->assertDontSee('backdrop-blur-xs', false);
        }

        // 3. Halaman admin memakai layout admin (hamburger drawer + badge notifikasi + kartu mobile pengguna)
        foreach ([
            route('admin.home'),
            route('admin.dashboard'),
            route('admin.verifikasi.index'),
            route('admin.verifikasi-probono.index'),
            route('admin.edukasi.index'),
            route('admin.kamus.index'),
            route('admin.peraturan.index'),
            route('admin.pengguna.index'),
            route('admin.laporan.index'),
            route('admin.transaksi.index'),
            route('admin.profil.edit', ['tab' => 'manajemen-pengguna']),
            route('notifikasi.index'),
        ] as $url) {
            $res = $this->actingAs($admin)->get($url);
            $res->assertOk()
                ->assertSee('id="admin-mobile-toggle"', false)
                ->assertSee('id="admin-mobile-menu"', false)
                ->assertSee('data-notif-badge', false)
                ->assertDontSee('id="navigasi-bawah-mobile"', false)
                ->assertDontSee('backdrop-blur-[1px]', false);
        }

        // Daftar pengguna admin memiliki tampilan kartu mobile (md:hidden)
        $this->actingAs($admin)
            ->get(route('admin.profil.edit', ['tab' => 'manajemen-pengguna']))
            ->assertOk()
            ->assertSee('md:hidden space-y-3', false)
            ->assertSee($warga->nama);
    }

    public function test_wizard_pengajuan_konsultasi_konsisten_dengan_flowbisnis_bayar_sebelum_advokat(): void
    {
        [$warga, $advokat] = $this->buatAktor();

        $this->actingAs($warga)
            ->get(route('konsultasi.create', ['advokat' => $advokat->id]))
            ->assertOk()
            ->assertSee('Bayar terlebih dahulu melalui Midtrans')
            ->assertDontSee('Bayar setelah advokat menerima');
    }

    public function test_advokat_tidak_dapat_membuka_detail_konsultasi_umum_saat_menunggu_pembayaran_dan_chat_memakai_layout_peran(): void
    {
        [$warga, $advokat, , , $bidang] = $this->buatAktor();

        $menungguBayar = Konsultasi::create([
            'masyarakat_id' => $warga->id,
            'advokat_id' => $advokat->id,
            'bidang_id' => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif' => 175000,
            'judul' => 'Perkara Belum Dibayar',
            'kronologi' => 'Kronologi perkara reguler sebelum pembayaran lunas untuk uji proteksi.',
            'status' => Konsultasi::STATUS_MENUNGGU_PEMBAYARAN,
            'batas_bayar' => now()->addHours(24),
        ]);

        // Warga pemilik tetap dapat melihat halaman detail & tombol bayar
        $this->actingAs($warga)
            ->get(route('konsultasi.show', $menungguBayar->id))
            ->assertOk()
            ->assertSee('Perkara Belum Dibayar');

        // Advokat ditolak 404 sebelum pembayaran lunas (flowbisnis.md & transaksi.md)
        $this->actingAs($advokat)
            ->get(route('konsultasi.show', $menungguBayar->id))
            ->assertNotFound();

        // Saat berlangsung, ruang chat memakai layout sesuai peran masing-masing
        $berlangsung = Konsultasi::create([
            'masyarakat_id' => $warga->id,
            'advokat_id' => $advokat->id,
            'bidang_id' => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif' => 175000,
            'judul' => 'Perkara Berlangsung',
            'kronologi' => 'Kronologi perkara reguler yang sudah berlangsung untuk uji layout chat.',
            'status' => Konsultasi::STATUS_BERLANGSUNG,
        ]);

        $this->actingAs($warga)
            ->get(route('konsultasi.chat', $berlangsung->id))
            ->assertOk()
            ->assertSee('id="navigasi-bawah-mobile"', false)
            ->assertSee('id="chat-skeleton-loading"', false);

        $this->actingAs($advokat)
            ->get(route('konsultasi.chat', $berlangsung->id))
            ->assertOk()
            ->assertSee('aria-label="Navigasi Mobile Advokat"', false)
            ->assertDontSee('id="navigasi-bawah-mobile"', false);
    }
}
