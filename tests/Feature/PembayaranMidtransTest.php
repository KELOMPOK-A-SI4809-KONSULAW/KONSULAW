<?php

namespace Tests\Feature;

use App\Models\BidangHukum;
use App\Models\Konsultasi;
use App\Models\Pembayaran;
use App\Models\ProfilAdvokat;
use App\Models\User;
use App\Services\PembayaranService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class PembayaranMidtransTest extends TestCase
{
    use RefreshDatabase;

    private function konsultasiReguler(): array
    {
        $bidang = BidangHukum::create(['nama' => 'Hukum Perdata']);
        $warga = User::factory()->create(['role' => 'masyarakat', 'status_akun' => 'aktif']);
        $advokat = User::factory()->create(['role' => 'advokat', 'status_akun' => 'aktif']);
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
            'judul' => 'Sengketa Perjanjian',
            'kronologi' => 'Kronologi sengketa perjanjian untuk menguji pembayaran sandbox.',
            'status' => 'menunggu_pembayaran',
            'batas_bayar' => now()->addDay(),
        ]);
        return [$warga, $advokat, $konsultasi];
    }

    public function test_halaman_pembayaran_milik_warga_memuat_notice_dan_snap_sandbox(): void
    {
        [$warga, , $konsultasi] = $this->konsultasiReguler();
        config(['midtrans.client_key' => 'SB-Mid-client-test']);

        $this->actingAs($warga)
            ->get(route('pembayaran.show', $konsultasi->id))
            ->assertOk()
            ->assertSee('Pembayaran tidak dapat dikembalikan')
            ->assertSee('snap.js')
            ->assertSee('Rp 175.000');
    }

    public function test_webhook_signature_invalid_tidak_mengubah_status(): void
    {
        [, , $konsultasi] = $this->konsultasiReguler();
        $payment = Pembayaran::create([
            'konsultasi_id' => $konsultasi->id,
            'order_id' => 'KSL-TEST-001',
            'gross_amount' => 175000,
            'jumlah' => 175000,
            'status' => 'pending',
        ]);
        config(['midtrans.server_key' => 'SB-Mid-server-test']);

        $this->postJson(route('midtrans.notification'), [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => '175000.00',
            'signature_key' => 'invalid',
        ])->assertForbidden();

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('menunggu_pembayaran', $konsultasi->fresh()->status);
    }

    public function test_webhook_nominal_tidak_sesuai_snapshot_ditolak_sebelum_status_api(): void
    {
        [, , $konsultasi] = $this->konsultasiReguler();
        $payment = Pembayaran::create([
            'konsultasi_id' => $konsultasi->id,
            'order_id' => 'KSL-TEST-AMOUNT',
            'gross_amount' => 175000,
            'jumlah' => 175000,
            'status' => 'pending',
        ]);
        $serverKey = 'SB-Mid-server-test';
        config(['midtrans.server_key' => $serverKey]);
        $payload = ['order_id' => $payment->order_id, 'status_code' => '200', 'gross_amount' => '175001.00'];
        $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$serverKey);
        $service = Mockery::mock(PembayaranService::class)->makePartial();
        $service->shouldNotReceive('verifyWithMidtrans');
        $this->app->instance(PembayaranService::class, $service);

        $this->postJson(route('midtrans.notification'), $payload)->assertUnprocessable();
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('menunggu_pembayaran', $konsultasi->fresh()->status);
    }

    public function test_webhook_lunas_yang_terverifikasi_meneruskan_konsultasi_idempoten(): void
    {
        [$warga, $advokat, $konsultasi] = $this->konsultasiReguler();
        $payment = Pembayaran::create([
            'konsultasi_id' => $konsultasi->id,
            'order_id' => 'KSL-TEST-002',
            'gross_amount' => 175000,
            'jumlah' => 175000,
            'status' => 'pending',
        ]);
        $serverKey = 'SB-Mid-server-test';
        config(['midtrans.server_key' => $serverKey]);
        $payload = [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => '175000.00',
        ];
        $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$serverKey);
        $service = Mockery::mock(PembayaranService::class)->makePartial();
        $service->shouldReceive('verifyWithMidtrans')->twice()->with($payment->order_id)->andReturn((object) [
            'order_id' => $payment->order_id,
            'gross_amount' => '175000.00',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'credit_card',
            'transaction_id' => 'MID-TEST-001',
        ]);
        $this->app->instance(PembayaranService::class, $service);

        $this->postJson(route('midtrans.notification'), $payload)->assertOk();
        $this->postJson(route('midtrans.notification'), $payload)->assertOk();
        $this->assertSame('lunas', $payment->fresh()->status);
        $this->assertSame('diajukan', $konsultasi->fresh()->status);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $warga->id, 'tipe' => 'pembayaran_berhasil']);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $advokat->id, 'tipe' => 'konsultasi_masuk']);
        $this->assertSame(1, Pembayaran::where('konsultasi_id', $konsultasi->id)->where('status', 'lunas')->count());
    }

    public function test_pembayaran_tidak_dapat_dilihat_atau_diproses_pengguna_lain(): void
    {
        [$warga, , $konsultasi] = $this->konsultasiReguler();
        $other = User::factory()->create(['role' => 'masyarakat', 'status_akun' => 'aktif']);
        $this->actingAs($warga)->get(route('pembayaran.show', $konsultasi->id))->assertOk();
        $this->actingAs($other)->get(route('pembayaran.show', $konsultasi->id))->assertForbidden();
        $this->actingAs($other)->postJson(route('pembayaran.inisialisasi', $konsultasi->id))->assertForbidden();
        $this->assertDatabaseCount('pembayaran', 0);
    }

    public function test_inisialisasi_pembayaran_ditolak_jika_batas_bayar_kedaluwarsa(): void
    {
        [$warga, , $konsultasi] = $this->konsultasiReguler();
        $konsultasi->update(['batas_bayar' => now()->subMinute()]);

        $this->actingAs($warga)
            ->postJson(route('pembayaran.inisialisasi', $konsultasi->id))
            ->assertUnprocessable();

        $this->assertDatabaseCount('pembayaran', 0);
    }
}
