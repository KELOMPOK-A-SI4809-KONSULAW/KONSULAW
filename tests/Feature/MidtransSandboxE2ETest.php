<?php

namespace Tests\Feature;

use App\Models\BidangHukum;
use App\Models\Konsultasi;
use App\Models\Notifikasi;
use App\Models\Pembayaran;
use App\Models\ProfilAdvokat;
use App\Models\User;
use App\Services\PembayaranService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class MidtransSandboxE2ETest extends TestCase
{
    use RefreshDatabase;

    private function buatAktorDanBidang(int $tarif = 250000): array
    {
        $bidang = BidangHukum::firstOrCreate(['nama' => 'Hukum Bisnis']);

        $warga = User::factory()->create([
            'nama'           => 'Warga Sandbox',
            'no_hp'          => '081234567890',
            'role'           => 'masyarakat',
            'status_akun'    => 'aktif',
            'status_ekonomi' => 'reguler',
        ]);

        $advokat = User::factory()->create([
            'nama'        => 'Advokat Sandbox, S.H.',
            'role'        => 'advokat',
            'status_akun' => 'aktif',
        ]);

        $profil = ProfilAdvokat::create([
            'user_id'           => $advokat->id,
            'no_kta'            => 'KTA-SB-' . $advokat->id,
            'no_bas'            => 'BAS-SB-' . $advokat->id,
            'tarif_konsultasi'  => $tarif,
            'kuota_probono'     => 2,
            'kuota_terpakai'    => 0,
            'tersedia'          => true,
            'status_verifikasi' => ProfilAdvokat::STATUS_TERVERIFIKASI,
        ]);

        $profil->bidangHukum()->attach([$bidang->id]);

        return [$warga, $advokat, $profil, $bidang];
    }

    private function buatKonsultasiReguler(User $warga, User $advokat, BidangHukum $bidang, int $tarif = 250000, string $status = 'menunggu_pembayaran'): Konsultasi
    {
        return Konsultasi::create([
            'masyarakat_id' => $warga->id,
            'advokat_id'    => $advokat->id,
            'bidang_id'     => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif'         => $tarif,
            'judul'         => 'Uji E2E Pembayaran Reguler',
            'kronologi'     => 'Kronologi lengkap perkara reguler untuk pengujian end-to-end Midtrans Sandbox.',
            'status'        => $status,
            'batas_bayar'   => now()->addHours(24),
        ]);
    }

    private function signatureMidtrans(string $orderId, string $statusCode, string $grossAmount, string $serverKey): string
    {
        return hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
    }

    private function konfigurasiSandbox(): string
    {
        $serverKey = 'SB-Mid-server-e2e-key';

        config([
            'midtrans.server_key'    => $serverKey,
            'midtrans.client_key'    => 'SB-Mid-client-e2e-key',
            'midtrans.is_production' => false,
            'midtrans.is_sanitized'  => true,
            'midtrans.is_3ds'        => true,
        ]);

        return $serverKey;
    }

    public function test_alur_e2e_konsultasi_reguler_snap_token_sandbox_hingga_webhook_capture_accept_dan_idempoten(): void
    {
        $serverKey = $this->konfigurasiSandbox();
        [$warga, $advokat, , $bidang] = $this->buatAktorDanBidang(250000);

        // 1. Warga membuat pengajuan konsultasi reguler
        $this->actingAs($warga)
            ->post(route('konsultasi.store'), [
                'advokat_id'    => $advokat->id,
                'bidang_id'     => $bidang->id,
                'jenis_layanan' => 'reguler',
                'judul'         => 'Sengketa Kontrak Vendor',
                'kronologi'     => 'Kronologi lengkap sengketa kontrak vendor untuk uji end-to-end Midtrans Sandbox.',
            ])
            ->assertRedirect();

        $konsultasi = Konsultasi::firstOrFail();
        $this->assertSame('menunggu_pembayaran', $konsultasi->status);
        $this->assertSame(250000, (int) $konsultasi->tarif);

        // Sebelum dibayar, advokat belum dapat melihat permintaan di daftar maupun detail
        $this->actingAs($advokat)
            ->get(route('advokat.konsultasi.index', ['tab' => 'masuk']))
            ->assertOk()
            ->assertDontSee('Sengketa Kontrak Vendor');

        // 2. Halaman pembayaran menampilkan konfigurasi Sandbox & tombol Snap
        $this->actingAs($warga)
            ->get(route('pembayaran.show', $konsultasi->id))
            ->assertOk()
            ->assertSee('https://app.sandbox.midtrans.com/snap/snap.js', false)
            ->assertSee('SB-Mid-client-e2e-key', false)
            ->assertSee('Rp 250.000');

        // 3. Mock requestSnapToken & verifyWithMidtrans (tanpa request jaringan ke Midtrans nyata)
        $capturedPayload = null;
        $service = Mockery::mock(PembayaranService::class)->makePartial();
        $service->shouldReceive('requestSnapToken')
            ->once()
            ->withArgs(function (array $payload) use (&$capturedPayload, $konsultasi, $warga): bool {
                $capturedPayload = $payload;

                return str_starts_with($payload['transaction_details']['order_id'] ?? '', "KSL-{$konsultasi->id}-")
                    && ($payload['transaction_details']['gross_amount'] ?? null) === 250000
                    && ($payload['item_details'][0]['price'] ?? null) === 250000
                    && ($payload['customer_details']['email'] ?? null) === $warga->email;
            })
            ->andReturn('snap-sandbox-token-001');

        $this->app->instance(PembayaranService::class, $service);

        // Inisialisasi pertama membuat percobaan pending + Snap token
        $init1 = $this->actingAs($warga)
            ->postJson(route('pembayaran.inisialisasi', $konsultasi->id));

        $init1->assertOk()
            ->assertJsonStructure(['snap_token', 'order_id', 'payment_id'])
            ->assertJson(['snap_token' => 'snap-sandbox-token-001']);

        $payment = Pembayaran::firstOrFail();
        $this->assertSame($capturedPayload['transaction_details']['order_id'], $payment->order_id);
        $this->assertSame(250000, (int) $payment->gross_amount);
        $this->assertSame('pending', $payment->status);

        // Inisialisasi ulang saat masih pending menggunakan ulang percobaan & token yang sama (requestSnapToken tidak dipanggil lagi)
        $init2 = $this->actingAs($warga)
            ->postJson(route('pembayaran.inisialisasi', $konsultasi->id));

        $init2->assertOk()->assertJson([
            'snap_token' => 'snap-sandbox-token-001',
            'order_id'   => $payment->order_id,
            'payment_id' => $payment->id,
        ]);
        $this->assertSame(1, Pembayaran::where('konsultasi_id', $konsultasi->id)->count());

        // Polling status sebelum webhook masuk
        $this->actingAs($warga)
            ->getJson(route('pembayaran.status', $payment->id))
            ->assertOk()
            ->assertExactJson([
                'status'              => 'pending',
                'consultation_status' => 'menunggu_pembayaran',
            ]);

        // 4. Simulasi webhook Midtrans berhasil (capture + fraud_status=accept) & replay idempoten
        $service->shouldReceive('verifyWithMidtrans')
            ->twice()
            ->with($payment->order_id)
            ->andReturn((object) [
                'order_id'           => $payment->order_id,
                'gross_amount'       => '250000.00',
                'transaction_status' => 'capture',
                'fraud_status'       => 'accept',
                'payment_type'       => 'credit_card',
                'transaction_id'     => 'MID-CAP-001',
            ]);

        $webhookPayload = [
            'order_id'           => $payment->order_id,
            'status_code'        => '200',
            'gross_amount'       => '250000.00',
            'transaction_status' => 'capture',
            'fraud_status'       => 'accept',
            'signature_key'      => $this->signatureMidtrans($payment->order_id, '200', '250000.00', $serverKey),
        ];

        $this->postJson(route('midtrans.notification'), $webhookPayload)
            ->assertOk()
            ->assertExactJson(['status' => 'success']);

        // Replay webhook kedua untuk order lunas tidak mengubah status atau mengirim notifikasi ganda
        $this->postJson(route('midtrans.notification'), $webhookPayload)
            ->assertOk()
            ->assertExactJson(['status' => 'success']);

        $payment->refresh();
        $konsultasi->refresh();

        $this->assertSame('lunas', $payment->status);
        $this->assertSame('MID-CAP-001', $payment->transaction_id);
        $this->assertSame('credit_card', $payment->payment_type);
        $this->assertNotNull($payment->paid_at);
        $this->assertNotNull($payment->dibayar_pada);
        $this->assertSame('diajukan', $konsultasi->status);

        // Polling status sesudah lunas
        $this->actingAs($warga)
            ->getJson(route('pembayaran.status', $payment->id))
            ->assertOk()
            ->assertExactJson([
                'status'              => 'lunas',
                'consultation_status' => 'diajukan',
            ]);

        // Tepat 1 notifikasi untuk warga & 1 untuk advokat
        $this->assertSame(1, Notifikasi::where('user_id', $warga->id)->where('tipe', 'pembayaran_berhasil')->count());
        $this->assertSame(1, Notifikasi::where('user_id', $advokat->id)->where('tipe', 'konsultasi_masuk')->count());

        // Permintaan kini tampil di antrean masuk advokat
        $this->actingAs($advokat)
            ->get(route('advokat.konsultasi.index', ['tab' => 'masuk']))
            ->assertOk()
            ->assertSee('Sengketa Kontrak Vendor');

        // Percobaan membuat Snap token baru setelah konsultasi diajukan ditolak 422
        $this->actingAs($warga)
            ->postJson(route('pembayaran.inisialisasi', $konsultasi->id))
            ->assertStatus(422);
    }

    public function test_simulasi_webhook_pending_challenge_gagal_kedaluwarsa_dan_coba_ulang_order_baru(): void
    {
        $serverKey = $this->konfigurasiSandbox();
        [$warga, $advokat, , $bidang] = $this->buatAktorDanBidang(180000);
        $konsultasi = $this->buatKonsultasiReguler($warga, $advokat, $bidang, 180000);

        $service = Mockery::mock(PembayaranService::class)->makePartial();
        $service->shouldReceive('requestSnapToken')
            ->twice()
            ->andReturn('snap-attempt-1', 'snap-attempt-2');
        $this->app->instance(PembayaranService::class, $service);

        // Percobaan 1
        $res1 = $this->actingAs($warga)->postJson(route('pembayaran.inisialisasi', $konsultasi->id))->assertOk();
        $order1 = $res1->json('order_id');
        $payment1 = Pembayaran::findOrFail($res1->json('payment_id'));

        // Webhook 1: capture dengan fraud_status=challenge -> tetap pending & konsultasi tetap menunggu_pembayaran
        $service->shouldReceive('verifyWithMidtrans')->once()->with($order1)->andReturn((object) [
            'order_id'           => $order1,
            'gross_amount'       => '180000.00',
            'transaction_status' => 'capture',
            'fraud_status'       => 'challenge',
        ]);
        $this->postJson(route('midtrans.notification'), [
            'order_id'      => $order1,
            'status_code'   => '200',
            'gross_amount'  => '180000.00',
            'signature_key' => $this->signatureMidtrans($order1, '200', '180000.00', $serverKey),
        ])->assertOk();

        $this->assertSame('pending', $payment1->fresh()->status);
        $this->assertSame('menunggu_pembayaran', $konsultasi->fresh()->status);
        $this->assertDatabaseCount('notifikasi', 0);

        // Webhook 2: deny -> status percobaan menjadi gagal, konsultasi tetap menunggu_pembayaran (boleh coba lagi)
        $service->shouldReceive('verifyWithMidtrans')->once()->with($order1)->andReturn((object) [
            'order_id'           => $order1,
            'gross_amount'       => '180000.00',
            'transaction_status' => 'deny',
            'fraud_status'       => 'deny',
        ]);
        $this->postJson(route('midtrans.notification'), [
            'order_id'      => $order1,
            'status_code'   => '202',
            'gross_amount'  => '180000.00',
            'signature_key' => $this->signatureMidtrans($order1, '202', '180000.00', $serverKey),
        ])->assertOk();

        $this->assertSame('gagal', $payment1->fresh()->status);
        $this->assertSame('menunggu_pembayaran', $konsultasi->fresh()->status);

        // Warga mencoba bayar ulang -> tercipta percobaan kedua dengan order_id baru
        $res2 = $this->actingAs($warga)->postJson(route('pembayaran.inisialisasi', $konsultasi->id))->assertOk();
        $order2 = $res2->json('order_id');
        $payment2 = Pembayaran::findOrFail($res2->json('payment_id'));

        $this->assertNotSame($order1, $order2);
        $this->assertSame('snap-attempt-2', $res2->json('snap_token'));
        $this->assertSame(2, Pembayaran::where('konsultasi_id', $konsultasi->id)->count());

        // Webhook 3: expire pada percobaan kedua -> status menjadi kedaluwarsa & expired_at terisi
        $service->shouldReceive('verifyWithMidtrans')->once()->with($order2)->andReturn((object) [
            'order_id'           => $order2,
            'gross_amount'       => '180000.00',
            'transaction_status' => 'expire',
        ]);
        $this->postJson(route('midtrans.notification'), [
            'order_id'      => $order2,
            'status_code'   => '407',
            'gross_amount'  => '180000.00',
            'signature_key' => $this->signatureMidtrans($order2, '407', '180000.00', $serverKey),
        ])->assertOk();

        $payment2->refresh();
        $this->assertSame('kedaluwarsa', $payment2->status);
        $this->assertNotNull($payment2->expired_at);
        $this->assertSame('menunggu_pembayaran', $konsultasi->fresh()->status);
    }

    public function test_pembayaran_menangani_konfigurasi_hilang_otorisasi_pro_bono_dan_batal_percobaan(): void
    {
        [$warga, $advokat, , $bidang] = $this->buatAktorDanBidang(160000);
        $wargaLain = User::factory()->create(['role' => 'masyarakat', 'status_akun' => 'aktif']);

        $konsultasiProBono = Konsultasi::create([
            'masyarakat_id' => $warga->id,
            'advokat_id'    => $advokat->id,
            'bidang_id'     => $bidang->id,
            'jenis_layanan' => 'pro_bono',
            'tarif'         => 0,
            'judul'         => 'Kasus Pro Bono',
            'kronologi'     => 'Kronologi lengkap kasus pro bono tidak boleh membuka halaman pembayaran.',
            'status'        => 'diajukan',
        ]);

        // Tamu, non-pemilik, dan konsultasi pro_bono ditolak
        $this->get(route('pembayaran.show', $konsultasiProBono->id))->assertRedirect(route('login'));
        $this->actingAs($warga)->get(route('pembayaran.show', $konsultasiProBono->id))->assertForbidden();
        $this->actingAs($advokat)->get(route('pembayaran.show', $konsultasiProBono->id))->assertForbidden();

        $konsultasi = $this->buatKonsultasiReguler($warga, $advokat, $bidang, 160000);

        // Bila client_key kosong, halaman pembayaran menampilkan peringatan konfigurasi .env
        config(['midtrans.client_key' => null, 'midtrans.server_key' => null]);
        $this->actingAs($warga)
            ->get(route('pembayaran.show', $konsultasi->id))
            ->assertOk()
            ->assertSee('Key Midtrans Sandbox belum diatur');

        // Bila server_key kosong, inisialisasi mengembalikan 503
        $this->actingAs($warga)
            ->postJson(route('pembayaran.inisialisasi', $konsultasi->id))
            ->assertStatus(503);

        // Dengan server_key valid, batalkan percobaan pending
        $this->konfigurasiSandbox();
        $pending = Pembayaran::create([
            'konsultasi_id' => $konsultasi->id,
            'order_id'      => 'KSL-BATAL-001',
            'gross_amount'  => 160000,
            'jumlah'        => 160000,
            'status'        => 'pending',
        ]);

        $service = Mockery::mock(PembayaranService::class)->makePartial();
        $service->shouldReceive('cancelWithMidtrans')
            ->once()
            ->with($pending->order_id)
            ->andThrow(new RuntimeException('Cancel timeout'));
        $service->shouldReceive('cancelWithMidtrans')
            ->once()
            ->with($pending->order_id)
            ->andReturnNull();
        $this->app->instance(PembayaranService::class, $service);

        // Pengguna lain ditolak 403 pada status & batal
        $this->actingAs($wargaLain)->getJson(route('pembayaran.status', $pending->id))->assertForbidden();
        $this->actingAs($wargaLain)->postJson(route('pembayaran.batal', $pending->id))->assertForbidden();

        // Kegagalan Midtrans cancel -> 409 & status tetap pending
        $this->actingAs($warga)
            ->postJson(route('pembayaran.batal', $pending->id))
            ->assertStatus(409)
            ->assertJson(['cancelled' => false, 'status' => 'pending']);

        // Pembatalan kedua sukses -> 200 & status percobaan dibatalkan
        $this->actingAs($warga)
            ->postJson(route('pembayaran.batal', $pending->id))
            ->assertOk()
            ->assertExactJson(['cancelled' => true, 'status' => 'dibatalkan']);

        $this->assertSame('dibatalkan', $pending->fresh()->status);
        $this->assertSame('menunggu_pembayaran', $konsultasi->fresh()->status);
    }

    public function test_webhook_menangani_order_tidak_ada_status_api_error_mismatch_ganda_dan_setelah_batal(): void
    {
        $serverKey = $this->konfigurasiSandbox();
        $admin = User::factory()->create(['role' => 'admin', 'status_akun' => 'aktif']);
        [$warga, , , $bidang] = $this->buatAktorDanBidang(200000);
        [$advokat] = $this->buatAktorDanBidang(200000);

        $konsultasi = $this->buatKonsultasiReguler($warga, $advokat, $bidang, 200000);
        $payment1 = Pembayaran::create([
            'konsultasi_id' => $konsultasi->id,
            'order_id'      => 'KSL-ANOM-001',
            'gross_amount'  => 200000,
            'jumlah'        => 200000,
            'status'        => 'pending',
        ]);
        $payment2 = Pembayaran::create([
            'konsultasi_id' => $konsultasi->id,
            'order_id'      => 'KSL-ANOM-002',
            'gross_amount'  => 200000,
            'jumlah'        => 200000,
            'status'        => 'pending',
        ]);
        $konsultasiBatal = $this->buatKonsultasiReguler($warga, $advokat, $bidang, 200000, 'dibatalkan');
        $paymentLate = Pembayaran::create([
            'konsultasi_id' => $konsultasiBatal->id,
            'order_id'      => 'KSL-LATE-003',
            'gross_amount'  => 200000,
            'jumlah'        => 200000,
            'status'        => 'pending',
        ]);

        // Satu instance mock PembayaranService diikat sebelum request webhook pertama agar controller tercache memakai mock
        $service = Mockery::mock(PembayaranService::class)->makePartial();
        $service->shouldReceive('verifyWithMidtrans')
            ->once()
            ->with($payment1->order_id)
            ->andThrow(new RuntimeException('Midtrans API timeout'));
        $service->shouldReceive('verifyWithMidtrans')
            ->once()
            ->with($payment1->order_id)
            ->andReturn((object) [
                'order_id'           => $payment1->order_id,
                'gross_amount'       => '150000.00',
                'transaction_status' => 'settlement',
            ]);
        $service->shouldReceive('verifyWithMidtrans')
            ->once()
            ->with($payment2->order_id)
            ->andReturn((object) [
                'order_id'           => $payment2->order_id,
                'gross_amount'       => '200000.00',
                'transaction_status' => 'settlement',
                'fraud_status'       => 'accept',
                'payment_type'       => 'qris',
                'transaction_id'     => 'MID-DUP-002',
            ]);
        $service->shouldReceive('verifyWithMidtrans')
            ->once()
            ->with($paymentLate->order_id)
            ->andReturn((object) [
                'order_id'           => $paymentLate->order_id,
                'gross_amount'       => '200000.00',
                'transaction_status' => 'settlement',
                'fraud_status'       => 'accept',
            ]);
        $this->app->instance(PembayaranService::class, $service);

        // 1. Order tidak ditemukan -> 404
        $this->postJson(route('midtrans.notification'), [
            'order_id'      => 'KSL-TIDAK-ADA',
            'status_code'   => '200',
            'gross_amount'  => '200000.00',
            'signature_key' => $this->signatureMidtrans('KSL-TIDAK-ADA', '200', '200000.00', $serverKey),
        ])->assertNotFound();

        // 2. Midtrans Status API gagal / unavailable -> 503
        $this->postJson(route('midtrans.notification'), [
            'order_id'      => $payment1->order_id,
            'status_code'   => '200',
            'gross_amount'  => '200000.00',
            'signature_key' => $this->signatureMidtrans($payment1->order_id, '200', '200000.00', $serverKey),
        ])->assertStatus(503);

        // 3. Midtrans Status API mengembalikan nominal/order berbeda -> 422
        $this->postJson(route('midtrans.notification'), [
            'order_id'      => $payment1->order_id,
            'status_code'   => '200',
            'gross_amount'  => '200000.00',
            'signature_key' => $this->signatureMidtrans($payment1->order_id, '200', '200000.00', $serverKey),
        ])->assertUnprocessable();

        // 4. Pembayaran ganda (payment1 sudah lunas, payment2 datang lunas) -> tandai manual_review & notifikasi admin
        $payment1->update(['status' => 'lunas']);
        $this->postJson(route('midtrans.notification'), [
            'order_id'      => $payment2->order_id,
            'status_code'   => '200',
            'gross_amount'  => '200000.00',
            'signature_key' => $this->signatureMidtrans($payment2->order_id, '200', '200000.00', $serverKey),
        ])->assertOk();

        $payment2->refresh();
        $this->assertSame('pending', $payment2->status);
        $this->assertTrue($payment2->raw_notification['manual_review'] ?? false);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $admin->id,
            'tipe'    => 'pembayaran_anomali',
        ]);

        // 5. Pembayaran lunas datang setelah konsultasi dibatalkan -> konsultasi tetap dibatalkan & notifikasi admin
        $this->postJson(route('midtrans.notification'), [
            'order_id'      => $paymentLate->order_id,
            'status_code'   => '200',
            'gross_amount'  => '200000.00',
            'signature_key' => $this->signatureMidtrans($paymentLate->order_id, '200', '200000.00', $serverKey),
        ])->assertOk();

        $this->assertSame('lunas', $paymentLate->fresh()->status);
        $this->assertSame('dibatalkan', $konsultasiBatal->fresh()->status);
        $this->assertSame(2, Notifikasi::where('user_id', $admin->id)->where('tipe', 'pembayaran_anomali')->count());
    }
}
