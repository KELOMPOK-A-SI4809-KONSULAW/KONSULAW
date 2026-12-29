<?php

namespace Tests\Feature;

use App\Models\BidangHukum;
use App\Models\Konsultasi;
use App\Models\PesanKonsultasi;
use App\Models\ProfilAdvokat;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LogikaChatRatingGuardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: User, 2: ProfilAdvokat, 3: BidangHukum}
     */
    private function buatParaPihak(): array
    {
        $bidang = BidangHukum::firstOrCreate(['nama' => 'Hukum Perdata']);

        $warga = User::factory()->create([
            'nama'        => 'Warga LAW32',
            'role'        => 'masyarakat',
            'status_akun' => 'aktif',
        ]);

        $advokat = User::factory()->create([
            'nama'        => 'Advokat LAW32, S.H.',
            'role'        => 'advokat',
            'status_akun' => 'aktif',
        ]);

        $profil = ProfilAdvokat::create([
            'user_id'           => $advokat->id,
            'no_kta'            => 'KTA-L32-' . $advokat->id,
            'no_bas'            => 'BAS-L32-' . $advokat->id,
            'tarif_konsultasi'  => 150000,
            'kuota_probono'     => 3,
            'tersedia'          => true,
            'status_verifikasi' => ProfilAdvokat::STATUS_TERVERIFIKASI,
        ]);

        return [$warga, $advokat, $profil, $bidang];
    }

    private function buatKonsultasi(User $warga, User $advokat, BidangHukum $bidang, string $status): Konsultasi
    {
        return Konsultasi::create([
            'masyarakat_id' => $warga->id,
            'advokat_id'    => $advokat->id,
            'bidang_id'     => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif'         => 150000,
            'judul'         => 'Konsultasi Uji LAW-32',
            'kronologi'     => 'Kronologi lengkap perkara hukum untuk pengujian modul chat dan rating.',
            'status'        => $status,
        ]);
    }

    public function test_endpoint_json_polling_chat_mengembalikan_pesan_setelah_last_id_maks_50_dan_status_sesi(): void
    {
        Storage::fake('private');

        [$warga, $advokat, , $bidang] = $this->buatParaPihak();
        $konsultasi = $this->buatKonsultasi($warga, $advokat, $bidang, Konsultasi::STATUS_BERLANGSUNG);

        $lampiranPath = "dokumen/chat/{$konsultasi->id}/perjanjian.pdf";
        Storage::disk('private')->put($lampiranPath, "%PDF-1.4\nisi berkas");

        $pesanAwal = PesanKonsultasi::create([
            'konsultasi_id' => $konsultasi->id,
            'pengirim_id'   => $warga->id,
            'isi'           => 'Pesan awal dari warga',
            'lampiran'      => null,
        ]);

        $pesanBaru = PesanKonsultasi::create([
            'konsultasi_id' => $konsultasi->id,
            'pengirim_id'   => $advokat->id,
            'isi'           => 'Balasan advokat beserta lampiran',
            'lampiran'      => $lampiranPath,
        ]);

        // Halaman chat memuat endpoint JS polling dan tidak menampilkan Arsip saat berlangsung
        $this->actingAs($warga)
            ->get(route('konsultasi.chat', $konsultasi->id))
            ->assertOk()
            ->assertSee(route('konsultasi.chat.pesan', $konsultasi->id), false)
            ->assertSee('pollIntervalMs = 4000', false);

        // Polling dengan after=pesanAwal hanya mengembalikan pesanBaru & tautan rute privat
        $response = $this->actingAs($warga)
            ->getJson(route('konsultasi.chat.pesan', ['id' => $konsultasi->id, 'after' => $pesanAwal->id]));

        $response->assertOk()
            ->assertJson([
                'status'       => Konsultasi::STATUS_BERLANGSUNG,
                'is_read_only' => false,
                'last_id'      => $pesanBaru->id,
            ])
            ->assertJsonCount(1, 'pesan');

        $item = $response->json('pesan.0');
        $this->assertSame($pesanBaru->id, $item['id']);
        $this->assertFalse($item['is_me']);
        $this->assertSame('Balasan advokat beserta lampiran', $item['isi']);
        $this->assertSame(route('konsultasi.chat.lampiran', [$konsultasi->id, $pesanBaru->id]), $item['lampiran_url']);
        $this->assertStringNotContainsString('/storage/', (string) $item['lampiran_url']);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        // Batas maksimal 50 pesan per panggilan polling (sesuai docs/skenario_alur.md)
        for ($i = 1; $i <= 55; $i++) {
            PesanKonsultasi::create([
                'konsultasi_id' => $konsultasi->id,
                'pengirim_id'   => $advokat->id,
                'isi'           => "Pesan urutan {$i}",
            ]);
        }

        $this->actingAs($warga)
            ->getJson(route('konsultasi.chat.pesan', ['id' => $konsultasi->id, 'after' => $pesanBaru->id]))
            ->assertOk()
            ->assertJsonCount(50, 'pesan');
    }

    public function test_kirim_pesan_via_json_ajax_tanpa_reload_dan_menolak_saat_selesai(): void
    {
        Storage::fake('private');

        [$warga, $advokat, , $bidang] = $this->buatParaPihak();
        $konsultasi = $this->buatKonsultasi($warga, $advokat, $bidang, Konsultasi::STATUS_BERLANGSUNG);

        $file = UploadedFile::fake()->createWithContent('bukti-chat.pdf', "%PDF-1.4\nbukti rahasia");

        $response = $this->actingAs($warga)
            ->postJson(route('konsultasi.chat.kirim', $konsultasi->id), [
                'isi'      => 'Saya lampirkan surat perjanjian terbaru.',
                'lampiran' => $file,
            ]);

        $response->assertCreated()
            ->assertJsonPath('pesan.is_me', true)
            ->assertJsonPath('pesan.isi', 'Saya lampirkan surat perjanjian terbaru.');

        $pesanId = (int) $response->json('pesan.id');
        $this->assertSame(
            route('konsultasi.chat.lampiran', [$konsultasi->id, $pesanId]),
            $response->json('pesan.lampiran_url')
        );

        $pesanTersimpan = PesanKonsultasi::findOrFail($pesanId);
        Storage::disk('private')->assertExists($pesanTersimpan->lampiran);

        // Setelah advokat menyelesaikan konsultasi, kirim via JSON mengembalikan 422 + is_read_only = true
        $konsultasi->update(['status' => Konsultasi::STATUS_SELESAI, 'selesai_at' => now()]);

        $this->actingAs($warga)
            ->postJson(route('konsultasi.chat.kirim', $konsultasi->id), [
                'isi' => 'Pesan setelah selesai',
            ])
            ->assertStatus(422)
            ->assertJsonPath('is_read_only', true);

        $this->assertSame(1, PesanKonsultasi::where('konsultasi_id', $konsultasi->id)->count());
    }

    public function test_otorisasi_polling_chat_dan_lampiran_privat_mematuhi_konsultasi_policy(): void
    {
        Storage::fake('private');

        [$warga, $advokat, , $bidang] = $this->buatParaPihak();
        $wargaLain = User::factory()->create(['role' => 'masyarakat', 'status_akun' => 'aktif']);
        $advokatLain = User::factory()->create(['role' => 'advokat', 'status_akun' => 'aktif']);
        $admin = User::factory()->create(['role' => 'admin', 'status_akun' => 'aktif']);

        $konsultasi = $this->buatKonsultasi($warga, $advokat, $bidang, Konsultasi::STATUS_BERLANGSUNG);
        $path = "dokumen/chat/{$konsultasi->id}/rahasia.pdf";
        Storage::disk('private')->put($path, "%PDF-1.4\nrahasia");

        $pesan = PesanKonsultasi::create([
            'konsultasi_id' => $konsultasi->id,
            'pengirim_id'   => $warga->id,
            'isi'           => 'Dokumen privat',
            'lampiran'      => $path,
        ]);

        // Tamu ditolak (401 untuk JSON, 302 untuk web)
        $this->getJson(route('konsultasi.chat.pesan', $konsultasi->id))->assertUnauthorized();
        $this->get(route('konsultasi.chat.lampiran', [$konsultasi->id, $pesan->id]))->assertRedirect(route('login'));

        // Pihak lain dan admin ditolak 403 oleh KonsultasiPolicy
        foreach ([$wargaLain, $advokatLain, $admin] as $penyusup) {
            $this->actingAs($penyusup)
                ->getJson(route('konsultasi.chat.pesan', $konsultasi->id))
                ->assertForbidden();

            $this->actingAs($penyusup)
                ->get(route('konsultasi.chat.lampiran', [$konsultasi->id, $pesan->id]))
                ->assertForbidden();
        }

        // Konsultasi belum berlangsung/selesai -> polling ditolak 403
        $belumAktif = $this->buatKonsultasi($warga, $advokat, $bidang, Konsultasi::STATUS_DIAJUKAN);
        $this->actingAs($warga)
            ->getJson(route('konsultasi.chat.pesan', $belumAktif->id))
            ->assertForbidden();

        // Kedua pihak sah dapat mengakses lampiran privat dengan header keamanan
        foreach ([$warga, $advokat] as $pihakSah) {
            $res = $this->actingAs($pihakSah)
                ->get(route('konsultasi.chat.lampiran', [$konsultasi->id, $pesan->id]));

            $res->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
        }
    }

    public function test_tombol_dan_aksi_selesaikan_konsultasi_hanya_untuk_advokat(): void
    {
        [$warga, $advokat, , $bidang] = $this->buatParaPihak();
        $advokatLain = User::factory()->create(['role' => 'advokat', 'status_akun' => 'aktif']);
        $konsultasi = $this->buatKonsultasi($warga, $advokat, $bidang, Konsultasi::STATUS_BERLANGSUNG);

        // Masyarakat tidak melihat tombol maupun form selesaikan konsultasi
        $this->actingAs($warga)
            ->get(route('konsultasi.chat', $konsultasi->id))
            ->assertOk()
            ->assertDontSee('Selesaikan Konsultasi')
            ->assertDontSee(route('konsultasi.selesaikan', $konsultasi->id), false);

        // Masyarakat & advokat lain ditolak 403 jika memaksa POST ke endpoint selesaikan
        $this->actingAs($warga)->post(route('konsultasi.selesaikan', $konsultasi->id))->assertForbidden();
        $this->actingAs($advokatLain)->post(route('konsultasi.selesaikan', $konsultasi->id))->assertForbidden();
        $this->assertSame(Konsultasi::STATUS_BERLANGSUNG, $konsultasi->fresh()->status);

        // Advokat pemilik melihat tombol & dapat menyelesaikan konsultasi
        $this->actingAs($advokat)
            ->get(route('konsultasi.chat', $konsultasi->id))
            ->assertOk()
            ->assertSee('Selesaikan Konsultasi')
            ->assertSee(route('konsultasi.selesaikan', $konsultasi->id), false);

        $this->actingAs($advokat)
            ->post(route('konsultasi.selesaikan', $konsultasi->id))
            ->assertRedirect(route('konsultasi.show', $konsultasi->id))
            ->assertSessionHas('success');

        $this->assertSame(Konsultasi::STATUS_SELESAI, $konsultasi->fresh()->status);

        // Polling segera melaporkan is_read_only = true agar layar warga terkunci tanpa reload manual
        $this->actingAs($warga)
            ->getJson(route('konsultasi.chat.pesan', $konsultasi->id))
            ->assertOk()
            ->assertJson([
                'status'       => Konsultasi::STATUS_SELESAI,
                'is_read_only' => true,
            ]);
    }

    public function test_profil_advokat_rating_rata_diperbarui_otomatis_saat_ulasan_baru_disimpan(): void
    {
        [$warga1, $advokat, $profil, $bidang] = $this->buatParaPihak();
        $warga2 = User::factory()->create(['nama' => 'Warga Kedua', 'role' => 'masyarakat', 'status_akun' => 'aktif']);
        $warga3 = User::factory()->create(['nama' => 'Warga Ketiga', 'role' => 'masyarakat', 'status_akun' => 'aktif']);

        $this->assertSame('0.00', number_format((float) $profil->fresh()->rating_rata, 2, '.', ''));

        // 1. Warga 1 memberi ulasan rating 5 melalui endpoint -> rating_rata otomatis 5.00
        $k1 = $this->buatKonsultasi($warga1, $advokat, $bidang, Konsultasi::STATUS_SELESAI);
        $this->actingAs($warga1)
            ->post(route('konsultasi.ulasan', $k1->id), [
                'rating'   => 5,
                'komentar' => 'Sangat jelas dan ramah.',
            ])
            ->assertRedirect(route('konsultasi.show', $k1->id));

        $this->assertSame('5.00', number_format((float) $profil->fresh()->rating_rata, 2, '.', ''));

        // 2. Warga 2 memberi ulasan rating 4 melalui endpoint -> rating_rata otomatis (5 + 4) / 2 = 4.50
        $k2 = $this->buatKonsultasi($warga2, $advokat, $bidang, Konsultasi::STATUS_SELESAI);
        $this->actingAs($warga2)
            ->post(route('konsultasi.ulasan', $k2->id), [
                'rating'   => 4,
                'komentar' => 'Cukup membantu.',
            ])
            ->assertRedirect(route('konsultasi.show', $k2->id));

        $this->assertSame('4.50', number_format((float) $profil->fresh()->rating_rata, 2, '.', ''));

        // 3. Penyimpanan record Ulasan langsung (via Observer) juga otomatis menghitung ulang -> (5 + 4 + 3) / 3 = 4.00
        $k3 = $this->buatKonsultasi($warga3, $advokat, $bidang, Konsultasi::STATUS_SELESAI);
        $ulasan3 = Ulasan::create([
            'konsultasi_id'   => $k3->id,
            'masyarakat_id'   => $warga3->id,
            'advokat_id'      => $advokat->id,
            'rating'          => 3,
            'komentar'        => 'Standar.',
            'status_moderasi' => Ulasan::STATUS_DISETUJUI,
        ]);

        $this->assertSame('4.00', number_format((float) $profil->fresh()->rating_rata, 2, '.', ''));

        // 4. Ulasan ditolak tidak ikut dihitung & penghapusan ulasan mengembalikan rata-rata ke 4.50
        $ulasan3->update(['status_moderasi' => Ulasan::STATUS_DITOLAK]);
        $this->assertSame('4.50', number_format((float) $profil->fresh()->rating_rata, 2, '.', ''));

        $ulasan3->delete();
        $this->assertSame('4.50', number_format((float) $profil->fresh()->rating_rata, 2, '.', ''));
    }
}
