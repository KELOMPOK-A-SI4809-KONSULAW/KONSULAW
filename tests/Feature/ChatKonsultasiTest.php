<?php

namespace Tests\Feature;

use App\Models\BidangHukum;
use App\Models\Konsultasi;
use App\Models\PesanKonsultasi;
use App\Models\ProfilAdvokat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatKonsultasiTest extends TestCase
{
    use RefreshDatabase;

    private function buatParaPihak(): array
    {
        $bidang = BidangHukum::firstOrCreate(['nama' => 'Hukum Ketenagakerjaan']);

        $warga = User::factory()->create([
            'nama'        => 'Klien Chat',
            'role'        => 'masyarakat',
            'status_akun' => 'aktif',
        ]);

        $advokat = User::factory()->create([
            'nama'        => 'Advokat Chat, S.H.',
            'role'        => 'advokat',
            'status_akun' => 'aktif',
        ]);

        ProfilAdvokat::create([
            'user_id'           => $advokat->id,
            'no_kta'            => 'KTA-' . $advokat->id,
            'no_bas'            => 'BAS-' . $advokat->id,
            'tarif_konsultasi'  => 150000,
            'kuota_probono'     => 2,
            'tersedia'          => true,
            'status_verifikasi' => ProfilAdvokat::STATUS_TERVERIFIKASI,
        ]);

        return [$warga, $advokat, $bidang];
    }

    private function buatKonsultasi(User $warga, User $advokat, BidangHukum $bidang, string $status): Konsultasi
    {
        return Konsultasi::create([
            'masyarakat_id' => $warga->id,
            'advokat_id'    => $advokat->id,
            'bidang_id'     => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif'         => 150000,
            'judul'         => 'Sengketa PHK Sepihak',
            'kronologi'     => 'Kronologi lengkap pemutusan hubungan kerja sepihak untuk uji ruang chat.',
            'status'        => $status,
        ]);
    }

    public function test_tamu_diarahkan_ke_login_saat_mengakses_endpoint_chat(): void
    {
        $this->get(route('konsultasi.chat', 1))->assertRedirect(route('login'));
        $this->post(route('konsultasi.chat.kirim', 1), ['isi' => 'Halo'])->assertRedirect(route('login'));
        $this->get(route('konsultasi.chat.lampiran', [1, 1]))->assertRedirect(route('login'));
    }

    public function test_gerbang_ruang_chat_memblokir_status_belum_berlangsung_dan_membuka_berlangsung_serta_arsip_selesai(): void
    {
        [$warga, $advokat, $bidang] = $this->buatParaPihak();

        $statusTertutup = [
            Konsultasi::STATUS_MENUNGGU_PEMBAYARAN,
            Konsultasi::STATUS_DIAJUKAN,
            Konsultasi::STATUS_DITOLAK,
            Konsultasi::STATUS_DIBATALKAN,
        ];

        foreach ($statusTertutup as $status) {
            $konsultasi = $this->buatKonsultasi($warga, $advokat, $bidang, $status);

            $this->actingAs($warga)
                ->get(route('konsultasi.chat', $konsultasi->id))
                ->assertRedirect(route('konsultasi.show', $konsultasi->id))
                ->assertSessionHas('error');

            $this->actingAs($advokat)
                ->get(route('konsultasi.chat', $konsultasi->id))
                ->assertRedirect(route('konsultasi.show', $konsultasi->id))
                ->assertSessionHas('error');
        }

        // Status berlangsung -> chat aktif (isReadOnly = false) & form kirim pesan tampil
        $berlangsung = $this->buatKonsultasi($warga, $advokat, $bidang, Konsultasi::STATUS_BERLANGSUNG);
        $this->assertTrue($berlangsung->chatTerbuka());
        $this->assertTrue($berlangsung->chatBisaDibaca());

        $this->actingAs($warga)
            ->get(route('konsultasi.chat', $berlangsung->id))
            ->assertOk()
            ->assertViewHas('isReadOnly', false)
            ->assertSee(route('konsultasi.chat.kirim', $berlangsung->id), false)
            ->assertDontSee('Arsip (Read-Only)');

        // Status selesai -> ruang chat terbuka dalam mode arsip read-only
        $selesai = $this->buatKonsultasi($warga, $advokat, $bidang, Konsultasi::STATUS_SELESAI);
        $this->assertFalse($selesai->chatTerbuka());
        $this->assertTrue($selesai->chatBisaDibaca());

        $this->actingAs($warga)
            ->get(route('konsultasi.chat', $selesai->id))
            ->assertOk()
            ->assertViewHas('isReadOnly', true)
            ->assertSee('Arsip (Read-Only)')
            ->assertSee('Ruang pesan dikunci dalam mode baca (read-only).')
            ->assertDontSee(route('konsultasi.chat.kirim', $selesai->id), false);
    }

    public function test_masyarakat_dan_advokat_dapat_berkirim_pesan_teks_dua_arah_saat_berlangsung(): void
    {
        [$warga, $advokat, $bidang] = $this->buatParaPihak();
        $konsultasi = $this->buatKonsultasi($warga, $advokat, $bidang, Konsultasi::STATUS_BERLANGSUNG);

        $this->actingAs($warga)
            ->from(route('konsultasi.chat', $konsultasi->id))
            ->post(route('konsultasi.chat.kirim', $konsultasi->id), [
                'isi' => 'Selamat pagi, saya ingin menanyakan hak pesangon saya.',
            ])
            ->assertRedirect(route('konsultasi.chat', $konsultasi->id));

        $this->actingAs($advokat)
            ->from(route('konsultasi.chat', $konsultasi->id))
            ->post(route('konsultasi.chat.kirim', $konsultasi->id), [
                'isi' => 'Selamat pagi, silakan kirimkan salinan kontrak kerja Anda.',
            ])
            ->assertRedirect(route('konsultasi.chat', $konsultasi->id));

        $this->assertDatabaseHas('pesan_konsultasi', [
            'konsultasi_id' => $konsultasi->id,
            'pengirim_id'   => $warga->id,
            'isi'           => 'Selamat pagi, saya ingin menanyakan hak pesangon saya.',
            'lampiran'      => null,
        ]);

        $this->assertDatabaseHas('pesan_konsultasi', [
            'konsultasi_id' => $konsultasi->id,
            'pengirim_id'   => $advokat->id,
            'isi'           => 'Selamat pagi, silakan kirimkan salinan kontrak kerja Anda.',
            'lampiran'      => null,
        ]);

        $this->actingAs($warga)
            ->get(route('konsultasi.chat', $konsultasi->id))
            ->assertOk()
            ->assertSee('Selamat pagi, saya ingin menanyakan hak pesangon saya.')
            ->assertSee('Selamat pagi, silakan kirimkan salinan kontrak kerja Anda.');
    }

    public function test_pengiriman_pesan_mendukung_lampiran_saja_dan_teks_dengan_lampiran_ke_disk_private(): void
    {
        Storage::fake('private');

        [$warga, $advokat, $bidang] = $this->buatParaPihak();
        $konsultasi = $this->buatKonsultasi($warga, $advokat, $bidang, Konsultasi::STATUS_BERLANGSUNG);

        // Kirim lampiran PDF saja tanpa isi teks
        $pdf = UploadedFile::fake()->createWithContent('kontrak-kerja.pdf', "%PDF-1.4\nisi kontrak");
        $this->actingAs($warga)
            ->from(route('konsultasi.chat', $konsultasi->id))
            ->post(route('konsultasi.chat.kirim', $konsultasi->id), [
                'lampiran' => $pdf,
            ])
            ->assertRedirect(route('konsultasi.chat', $konsultasi->id));

        // Kirim teks beserta gambar JPG (dengan fallback PNG bila GD tidak tersedia) oleh advokat
        $gambar = function_exists('imagecreatetruecolor')
            ? UploadedFile::fake()->image('ringkasan.jpg')
            : UploadedFile::fake()->createWithContent(
                'ringkasan.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
            );
        $this->actingAs($advokat)
            ->from(route('konsultasi.chat', $konsultasi->id))
            ->post(route('konsultasi.chat.kirim', $konsultasi->id), [
                'isi'      => 'Berikut ringkasan pasal terkait.',
                'lampiran' => $gambar,
            ])
            ->assertRedirect(route('konsultasi.chat', $konsultasi->id));

        $pesanList = PesanKonsultasi::where('konsultasi_id', $konsultasi->id)->orderBy('id')->get();
        $this->assertCount(2, $pesanList);

        $this->assertSame('', $pesanList[0]->isi);
        $this->assertNotNull($pesanList[0]->lampiran);
        Storage::disk('private')->assertExists($pesanList[0]->lampiran);
        $this->assertStringStartsWith("dokumen/chat/{$konsultasi->id}/", $pesanList[0]->lampiran);

        $this->assertSame('Berikut ringkasan pasal terkait.', $pesanList[1]->isi);
        $this->assertNotNull($pesanList[1]->lampiran);
        Storage::disk('private')->assertExists($pesanList[1]->lampiran);

        $this->actingAs($advokat)
            ->get(route('konsultasi.chat', $konsultasi->id))
            ->assertOk()
            ->assertSee(route('konsultasi.chat.lampiran', [$konsultasi->id, $pesanList[0]->id]), false)
            ->assertSee(route('konsultasi.chat.lampiran', [$konsultasi->id, $pesanList[1]->id]), false);
    }

    public function test_validasi_kirim_pesan_menolak_kosong_terlalu_panjang_dan_lampiran_tidak_valid(): void
    {
        Storage::fake('private');

        [$warga, $advokat, $bidang] = $this->buatParaPihak();
        $konsultasi = $this->buatKonsultasi($warga, $advokat, $bidang, Konsultasi::STATUS_BERLANGSUNG);

        // Kosong tanpa teks maupun lampiran
        $this->actingAs($warga)
            ->post(route('konsultasi.chat.kirim', $konsultasi->id), [])
            ->assertSessionHasErrors('isi');

        // Teks melebihi 3000 karakter
        $this->actingAs($warga)
            ->post(route('konsultasi.chat.kirim', $konsultasi->id), [
                'isi' => str_repeat('a', 3001),
            ])
            ->assertSessionHasErrors('isi');

        // Format file tidak didukung
        $this->actingAs($warga)
            ->post(route('konsultasi.chat.kirim', $konsultasi->id), [
                'lampiran' => UploadedFile::fake()->create('script.txt', 10, 'text/plain'),
            ])
            ->assertSessionHasErrors('lampiran');

        // Ukuran file melebihi 5120 KB
        $this->actingAs($warga)
            ->post(route('konsultasi.chat.kirim', $konsultasi->id), [
                'lampiran' => UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf'),
            ])
            ->assertSessionHasErrors('lampiran');

        $this->assertDatabaseCount('pesan_konsultasi', 0);
        $this->assertEmpty(Storage::disk('private')->allFiles());
    }

    public function test_kirim_pesan_ditolak_saat_konsultasi_selesai_atau_tidak_berlangsung(): void
    {
        Storage::fake('private');

        [$warga, $advokat, $bidang] = $this->buatParaPihak();

        foreach ([
            Konsultasi::STATUS_SELESAI,
            Konsultasi::STATUS_DIAJUKAN,
            Konsultasi::STATUS_MENUNGGU_PEMBAYARAN,
            Konsultasi::STATUS_DITOLAK,
            Konsultasi::STATUS_DIBATALKAN,
        ] as $status) {
            $konsultasi = $this->buatKonsultasi($warga, $advokat, $bidang, $status);

            $this->actingAs($warga)
                ->from(route('konsultasi.show', $konsultasi->id))
                ->post(route('konsultasi.chat.kirim', $konsultasi->id), [
                    'isi' => 'Pesan saat sesi tidak berlangsung.',
                ])
                ->assertRedirect(route('konsultasi.show', $konsultasi->id))
                ->assertSessionHas('error');

            $this->actingAs($advokat)
                ->from(route('konsultasi.show', $konsultasi->id))
                ->post(route('konsultasi.chat.kirim', $konsultasi->id), [
                    'isi' => 'Balasan advokat saat sesi tidak berlangsung.',
                ])
                ->assertRedirect(route('konsultasi.show', $konsultasi->id))
                ->assertSessionHas('error');
        }

        $this->assertDatabaseCount('pesan_konsultasi', 0);
    }

    public function test_unduh_lampiran_pesan_mengamankan_header_mendukung_arsip_selesai_dan_menangani_kasus_hilang(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        [$warga, $advokat, $bidang] = $this->buatParaPihak();
        $konsultasi = $this->buatKonsultasi($warga, $advokat, $bidang, Konsultasi::STATUS_SELESAI);
        $konsultasiLain = $this->buatKonsultasi($warga, $advokat, $bidang, Konsultasi::STATUS_BERLANGSUNG);

        $path = "dokumen/chat/{$konsultasi->id}/arsip-bukti.pdf";
        Storage::disk('private')->put($path, "%PDF-1.4\nisi arsip bukti");

        $pesanDenganLampiran = PesanKonsultasi::create([
            'konsultasi_id' => $konsultasi->id,
            'pengirim_id'   => $warga->id,
            'isi'           => 'Lampiran arsip',
            'lampiran'      => $path,
        ]);

        $pesanTanpaLampiran = PesanKonsultasi::create([
            'konsultasi_id' => $konsultasi->id,
            'pengirim_id'   => $advokat->id,
            'isi'           => 'Hanya pesan teks.',
            'lampiran'      => null,
        ]);

        $pesanKonsultasiLain = PesanKonsultasi::create([
            'konsultasi_id' => $konsultasiLain->id,
            'pengirim_id'   => $warga->id,
            'isi'           => 'Pesan konsultasi berbeda.',
            'lampiran'      => $path,
        ]);

        // Advokat & warga tetap dapat membuka lampiran chat saat konsultasi berstatus selesai (mode arsip)
        $response = $this->actingAs($advokat)
            ->get(route('konsultasi.chat.lampiran', [$konsultasi->id, $pesanDenganLampiran->id]));

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringStartsWith('inline;', (string) $response->headers->get('Content-Disposition'));

        // Pesan tanpa lampiran -> 404
        $this->actingAs($warga)
            ->get(route('konsultasi.chat.lampiran', [$konsultasi->id, $pesanTanpaLampiran->id]))
            ->assertNotFound();

        // Pesan yang bukan milik konsultasi target -> 404 (scope konsultasi_id)
        $this->actingAs($warga)
            ->get(route('konsultasi.chat.lampiran', [$konsultasi->id, $pesanKonsultasiLain->id]))
            ->assertNotFound();

        // File fisik hilang dari storage -> redirect back dengan flash error
        Storage::disk('private')->delete($path);
        $this->actingAs($warga)
            ->from(route('konsultasi.chat', $konsultasi->id))
            ->get(route('konsultasi.chat.lampiran', [$konsultasi->id, $pesanDenganLampiran->id]))
            ->assertRedirect(route('konsultasi.chat', $konsultasi->id))
            ->assertSessionHas('error');
    }
}
