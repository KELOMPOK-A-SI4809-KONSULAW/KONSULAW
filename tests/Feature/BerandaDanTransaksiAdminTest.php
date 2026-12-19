<?php

namespace Tests\Feature;

use App\Models\BidangHukum;
use App\Models\Konsultasi;
use App\Models\Pembayaran;
use App\Models\ProfilAdvokat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BerandaDanTransaksiAdminTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdvokatTerverifikasi(string $nama, string $bidangNama, string $bio): User
    {
        $bidang = BidangHukum::firstOrCreate(['nama' => $bidangNama]);
        $advokat = User::factory()->create([
            'nama' => $nama,
            'role' => 'advokat',
            'status_akun' => 'aktif',
        ]);

        $profil = ProfilAdvokat::create([
            'user_id' => $advokat->id,
            'tarif_konsultasi' => 150000,
            'kuota_probono' => 2,
            'kuota_terpakai' => 0,
            'tersedia' => true,
            'status_verifikasi' => 'terverifikasi',
            'biografi' => $bio,
        ]);
        $profil->bidangHukum()->attach($bidang->id);

        return $advokat;
    }

    private function buatTransaksiPembayaran(array $overrides = []): Pembayaran
    {
        $bidang = BidangHukum::firstOrCreate(['nama' => 'Hukum Perdata']);
        $warga = User::factory()->create([
            'nama' => $overrides['warga_nama'] ?? 'Budi Santoso',
            'role' => 'masyarakat',
            'status_akun' => 'aktif',
        ]);
        $advokat = User::factory()->create([
            'nama' => $overrides['advokat_nama'] ?? 'Advokat Rina SH',
            'role' => 'advokat',
            'status_akun' => 'aktif',
        ]);

        ProfilAdvokat::create([
            'user_id' => $advokat->id,
            'tarif_konsultasi' => 175000,
            'kuota_probono' => 0,
            'kuota_terpakai' => 0,
            'tersedia' => true,
            'status_verifikasi' => 'terverifikasi',
        ]);

        $konsultasi = Konsultasi::create([
            'masyarakat_id' => $warga->id,
            'advokat_id' => $advokat->id,
            'bidang_id' => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif' => 175000,
            'judul' => $overrides['judul'] ?? 'Sengketa Tanah Warisan',
            'kronologi' => 'Kronologi singkat untuk kebutuhan pengujian monitor transaksi admin.',
            'status' => 'menunggu_pembayaran',
            'batas_bayar' => now()->addDay(),
        ]);

        return Pembayaran::create([
            'konsultasi_id' => $konsultasi->id,
            'order_id' => $overrides['order_id'] ?? 'KSL-20261219-001',
            'jumlah' => $overrides['jumlah'] ?? 175000,
            'gross_amount' => $overrides['jumlah'] ?? 175000,
            'status' => $overrides['status'] ?? 'lunas',
            'metode' => $overrides['metode'] ?? 'qris',
            'payment_type' => $overrides['metode'] ?? 'qris',
            'transaction_id' => $overrides['transaction_id'] ?? 'TRX-MID-001',
            'paid_at' => ($overrides['status'] ?? 'lunas') === 'lunas' ? now() : null,
        ]);
    }

    public function test_beranda_menampilkan_pencarian_kata_kunci_chip_populer_dan_banner_pro_bono(): void
    {
        $this->buatAdvokatTerverifikasi(
            'Advokat Hendra SH',
            'Pertanahan',
            'Berpengalaman menangani sengketa tanah dan sertifikat.'
        );
        $this->buatAdvokatTerverifikasi(
            'Advokat Dewi SH',
            'Ketenagakerjaan',
            'Fokus pada perselisihan PHK dan hubungan industrial.'
        );

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('name="q"', false)
            ->assertSee('Sengketa tanah')
            ->assertSee('Waris')
            ->assertSee('PHK')
            ->assertSee('Direktori Advokat')
            ->assertSee('Kamus &amp; Peraturan', false)
            ->assertSee('Konsultasi Awal')
            ->assertSee(route('advokat.index'), false)
            ->assertSee(route('kamus.index'), false)
            ->assertSee(route('konsultasi.create'), false)
            ->assertSee(route('pro-bono.create'), false)
            ->assertSee('Advokat Hendra SH')
            ->assertSee('Advokat Dewi SH');

        $filtered = $this->get(route('home', ['q' => 'Sengketa tanah']));
        $filtered->assertOk()
            ->assertSee('Advokat Hendra SH')
            ->assertDontSee('Advokat Dewi SH');
    }

    public function test_admin_dapat_melihat_monitor_transaksi_dan_memfilter_secara_read_only(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);

        $this->buatTransaksiPembayaran([
            'warga_nama' => 'Siti Aminah',
            'advokat_nama' => 'Advokat Pratama',
            'order_id' => 'KSL-LUNAS-101',
            'status' => 'lunas',
            'metode' => 'gopay',
            'jumlah' => 200000,
        ]);

        $this->buatTransaksiPembayaran([
            'warga_nama' => 'Joko Widodo',
            'advokat_nama' => 'Advokat Lestari',
            'order_id' => 'KSL-PENDING-202',
            'status' => 'pending',
            'metode' => 'bca_va',
            'jumlah' => 150000,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.transaksi.index'));

        $response->assertOk()
            ->assertSee('KSL-LUNAS-101')
            ->assertSee('KSL-PENDING-202')
            ->assertSee('Siti Aminah')
            ->assertSee('Joko Widodo')
            ->assertSee('Transaksi')
            ->assertSee(route('admin.transaksi.index'), false)
            ->assertDontSee('method="PUT"', false)
            ->assertDontSee('method="PATCH"', false)
            ->assertDontSee('method="DELETE"', false);

        // Satu-satunya form POST di halaman hanyalah form logout di sidebar admin
        $this->assertSame(1, substr_count($response->getContent(), 'method="POST"'));

        $byStatus = $this->actingAs($admin)->get(route('admin.transaksi.index', ['status' => 'lunas']));
        $byStatus->assertOk()
            ->assertSee('KSL-LUNAS-101')
            ->assertDontSee('KSL-PENDING-202');

        $byQuery = $this->actingAs($admin)->get(route('admin.transaksi.index', ['q' => 'KSL-PENDING-202']));
        $byQuery->assertOk()
            ->assertSee('KSL-PENDING-202')
            ->assertDontSee('KSL-LUNAS-101');
    }

    public function test_non_admin_tidak_dapat_mengakses_monitor_transaksi(): void
    {
        $this->get(route('admin.transaksi.index'))
            ->assertRedirect(route('login'));

        $warga = User::factory()->create(['role' => 'masyarakat', 'status_akun' => 'aktif']);
        $this->actingAs($warga)
            ->get(route('admin.transaksi.index'))
            ->assertForbidden();

        $advokat = User::factory()->create(['role' => 'advokat', 'status_akun' => 'aktif']);
        $this->actingAs($advokat)
            ->get(route('admin.transaksi.index'))
            ->assertForbidden();
    }
}
