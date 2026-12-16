<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VerifikasiEkonomi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProBonoApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_pro_bono_form(): void
    {
        $response = $this->get('/pro-bono');

        $response->assertOk();
        $response->assertSee('Pengajuan Status Pro Bono');
    }

    public function test_guest_cannot_submit_pro_bono_application(): void
    {
        $response = $this->post('/pro-bono', []);

        $response->assertRedirect();
        $response->assertSessionHasErrors('auth');
    }

    public function test_authenticated_user_can_submit_document(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['status_akun' => 'aktif']);

        $file = UploadedFile::fake()->createWithContent(
            'bukti.pdf',
            "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF"
        );

        $response = $this->actingAs($user)
            ->from('/pro-bono')
            ->post('/pro-bono', [
                'dokumen' => $file,
            ]);

        $response->assertRedirect(route('pro-bono.create'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('verifikasi_ekonomi', [
            'user_id' => $user->id,
            'status' => 'pending',
        ]);

        $verifikasi = VerifikasiEkonomi::where(
            'user_id',
            $user->id
        )->firstOrFail();

        Storage::disk('local')->assertExists(
            $verifikasi->dokumen
        );

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'status_ekonomi' => 'pending',
        ]);
    }

    public function test_unsupported_document_type_is_rejected(): void
    {
        $user = User::factory()->create(['status_akun' => 'aktif']);

        $file = UploadedFile::fake()->create(
            'dokumen.txt',
            10,
            'text/plain'
        );

        $response = $this->actingAs($user)
            ->from('/pro-bono')
            ->post('/pro-bono', [
                'dokumen' => $file,
            ]);

        $response->assertRedirect('/pro-bono');
        $response->assertSessionHasErrors('dokumen');

        $this->assertDatabaseCount('verifikasi_ekonomi', 0);
    }

    public function test_valid_jpg_jpeg_and_png_documents_are_accepted(): void
    {
        Storage::fake('local');

        $berkasValid = [
            UploadedFile::fake()->image('ktp-sktm.jpg'),
            UploadedFile::fake()->image('kartu-kis.jpeg'),
            UploadedFile::fake()->image('kartu-kks.png'),
        ];

        foreach ($berkasValid as $file) {
            $user = User::factory()->create(['status_akun' => 'aktif']);

            $response = $this->actingAs($user)
                ->from('/pro-bono')
                ->post('/pro-bono', ['dokumen' => $file]);

            $response->assertRedirect(route('pro-bono.create'));
            $response->assertSessionHas('success');

            $verifikasi = VerifikasiEkonomi::where('user_id', $user->id)->firstOrFail();
            $this->assertSame('pending', $verifikasi->status);
            Storage::disk('local')->assertExists($verifikasi->dokumen);
        }
    }

    public function test_empty_and_spoofed_documents_are_rejected_before_storing(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['status_akun' => 'aktif']);

        $berkasTidakValid = [
            UploadedFile::fake()->createWithContent('kosong.pdf', ''),
            UploadedFile::fake()->createWithContent('kosong.jpg', ''),
            UploadedFile::fake()->createWithContent('palsu.pdf', 'teks biasa bukan pdf'),
            UploadedFile::fake()->createWithContent('palsu.jpg', "%PDF-1.4\nbukan jpeg"),
            UploadedFile::fake()->createWithContent('palsu.jpeg', '<html>bukan jpeg</html>'),
            UploadedFile::fake()->createWithContent('palsu.png', 'bukan png'),
        ];

        foreach ($berkasTidakValid as $file) {
            $response = $this->actingAs($user)
                ->from('/pro-bono')
                ->post('/pro-bono', ['dokumen' => $file]);

            $response->assertRedirect('/pro-bono');
            $response->assertSessionHasErrors('dokumen');
        }

        $this->assertDatabaseCount('verifikasi_ekonomi', 0);
        $this->assertEmpty(Storage::disk('local')->allFiles());
        $this->assertSame('reguler', $user->fresh()->status_ekonomi);
    }

    public function test_inactive_user_cannot_submit_pro_bono_application(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['status_akun' => 'nonaktif']);
        $file = UploadedFile::fake()->createWithContent(
            'bukti.pdf',
            "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF"
        );

        $response = $this->actingAs($user)
            ->post('/pro-bono', ['dokumen' => $file]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('verifikasi_ekonomi', 0);
        $this->assertEmpty(Storage::disk('local')->allFiles());
    }
}