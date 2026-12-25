<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $role = 'masyarakat', array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'nama'        => 'Pengguna ' . ucfirst($role),
            'role'        => $role,
            'status_akun' => 'aktif',
        ], $overrides));
    }

    private function buatNotifikasi(User $user, array $overrides = []): Notifikasi
    {
        $createdAt = $overrides['created_at'] ?? null;
        $updatedAt = $overrides['updated_at'] ?? null;
        unset($overrides['created_at'], $overrides['updated_at']);

        $notif = Notifikasi::create(array_merge([
            'user_id' => $user->id,
            'tipe'    => 'info_umum',
            'judul'   => 'Notifikasi Uji',
            'isi'     => 'Isi pemberitahuan sistem.',
            'tautan'  => null,
        ], $overrides));

        if ($createdAt !== null || $updatedAt !== null) {
            Notifikasi::where('id', $notif->id)->update([
                'created_at' => $createdAt ?? $notif->created_at,
                'updated_at' => $updatedAt ?? $createdAt ?? $notif->updated_at,
            ]);
            $notif->refresh();
        }

        return $notif;
    }

    public function test_tamu_diarahkan_ke_login_saat_mengakses_rute_notifikasi(): void
    {
        $this->get(route('notifikasi.index'))->assertRedirect(route('login'));
        $this->get(route('notifikasi.jumlah'))->assertRedirect(route('login'));
        $this->getJson(route('notifikasi.jumlah'))->assertUnauthorized();
        $this->post(route('notifikasi.baca', 1))->assertRedirect(route('login'));
        $this->post(route('notifikasi.baca-semua'))->assertRedirect(route('login'));
    }

    public function test_halaman_notifikasi_menampilkan_empty_state_dan_mengisolasi_daftar_antar_pengguna(): void
    {
        $warga = $this->buatPengguna('masyarakat');
        $wargaLain = $this->buatPengguna('masyarakat', ['nama' => 'Pengguna Lain']);

        $this->actingAs($warga)
            ->get(route('notifikasi.index'))
            ->assertOk()
            ->assertSee('Belum ada notifikasi')
            ->assertSee('Semua notifikasi sudah dibaca.');

        $this->buatNotifikasi($warga, ['judul' => 'Notif Baru Satu', 'isi' => 'Pesan belum dibaca 1']);
        $this->buatNotifikasi($warga, ['judul' => 'Notif Baru Dua', 'isi' => 'Pesan belum dibaca 2']);
        $this->buatNotifikasi($warga, [
            'judul'       => 'Notif Lama Dibaca',
            'isi'         => 'Pesan sudah dibaca',
            'dibaca_pada' => now()->subHour(),
        ]);
        $this->buatNotifikasi($wargaLain, ['judul' => 'Notif Rahasia Milik Lain', 'isi' => 'Tidak boleh bocor']);

        $this->actingAs($warga)
            ->get(route('notifikasi.index'))
            ->assertOk()
            ->assertSee('Ada 2 notifikasi belum dibaca.')
            ->assertSee('Tandai semua dibaca')
            ->assertSee('Notif Baru Satu')
            ->assertSee('Notif Baru Dua')
            ->assertSee('Notif Lama Dibaca')
            ->assertDontSee('Notif Rahasia Milik Lain');
    }

    public function test_halaman_notifikasi_mendukung_paginasi_lima_belas_item_per_halaman(): void
    {
        $warga = $this->buatPengguna('masyarakat');
        $waktuDasar = now()->subHours(2);

        for ($i = 1; $i <= 18; $i++) {
            $kode = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $this->buatNotifikasi($warga, [
                'judul'      => "Notif Urutan {$kode}",
                'created_at' => $waktuDasar->copy()->addMinutes($i),
                'updated_at' => $waktuDasar->copy()->addMinutes($i),
            ]);
        }

        // Halaman 1 memuat 15 notifikasi terbaru (18..04)
        $this->actingAs($warga)
            ->get(route('notifikasi.index'))
            ->assertOk()
            ->assertViewHas('notifikasiList', fn ($paginator) => $paginator->count() === 15
                && $paginator->pluck('judul')->contains('Notif Urutan 18')
                && $paginator->pluck('judul')->contains('Notif Urutan 04')
                && ! $paginator->pluck('judul')->contains('Notif Urutan 03'))
            ->assertSee('Notif Urutan 18')
            ->assertSee('Notif Urutan 04')
            ->assertDontSee('Notif Urutan 03');

        // Halaman 2 memuat 3 notifikasi terlama (03..01)
        $this->actingAs($warga)
            ->get(route('notifikasi.index', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('notifikasiList', fn ($paginator) => $paginator->count() === 3
                && $paginator->pluck('judul')->contains('Notif Urutan 03')
                && $paginator->pluck('judul')->contains('Notif Urutan 01')
                && ! $paginator->pluck('judul')->contains('Notif Urutan 18'))
            ->assertSee('Notif Urutan 03')
            ->assertSee('Notif Urutan 01');
    }

    public function test_endpoint_polling_jumlah_mengembalikan_json_belum_dibaca_dan_berkurang_saat_dibaca(): void
    {
        $warga = $this->buatPengguna('masyarakat');
        $wargaLain = $this->buatPengguna('masyarakat');

        $n1 = $this->buatNotifikasi($warga, ['judul' => 'Polling 1']);
        $this->buatNotifikasi($warga, ['judul' => 'Polling 2']);
        $this->buatNotifikasi($warga, ['judul' => 'Polling Sudah Baca', 'dibaca_pada' => now()]);
        $this->buatNotifikasi($wargaLain, ['judul' => 'Milik Orang Lain']);

        $this->actingAs($warga)
            ->getJson(route('notifikasi.jumlah'))
            ->assertOk()
            ->assertExactJson(['jumlah' => 2]);

        $this->actingAs($warga)->post(route('notifikasi.baca', $n1->id));

        $this->actingAs($warga)
            ->getJson(route('notifikasi.jumlah'))
            ->assertOk()
            ->assertExactJson(['jumlah' => 1]);

        $this->actingAs($warga)->post(route('notifikasi.baca-semua'));

        $this->actingAs($warga)
            ->getJson(route('notifikasi.jumlah'))
            ->assertOk()
            ->assertExactJson(['jumlah' => 0]);

        $this->actingAs($wargaLain)
            ->getJson(route('notifikasi.jumlah'))
            ->assertOk()
            ->assertExactJson(['jumlah' => 1]);
    }

    public function test_membaca_notifikasi_tanpa_tautan_mengarahkan_ke_index_idempoten_dan_404_jika_tidak_ada(): void
    {
        $warga = $this->buatPengguna('masyarakat');

        $notif = $this->buatNotifikasi($warga, [
            'judul'  => 'Tanpa Tautan',
            'tautan' => null,
        ]);

        $this->actingAs($warga)
            ->post(route('notifikasi.baca', $notif->id))
            ->assertRedirect(route('notifikasi.index'));

        $waktuBacaPertama = now()->subDay()->startOfSecond();
        $notif->update(['dibaca_pada' => $waktuBacaPertama]);

        $this->travel(10)->minutes();

        $this->actingAs($warga)
            ->post(route('notifikasi.baca', $notif->id))
            ->assertRedirect(route('notifikasi.index'));

        $this->assertSame(
            $waktuBacaPertama->toDateTimeString(),
            $notif->fresh()->dibaca_pada->toDateTimeString()
        );

        $this->actingAs($warga)
            ->post(route('notifikasi.baca', 999999))
            ->assertNotFound();
    }

    public function test_tandai_semua_dibaca_tidak_mengubah_notifikasi_milik_pengguna_lain(): void
    {
        $wargaA = $this->buatPengguna('masyarakat');
        $wargaB = $this->buatPengguna('masyarakat');

        $a1 = $this->buatNotifikasi($wargaA, ['judul' => 'A1']);
        $a2 = $this->buatNotifikasi($wargaA, ['judul' => 'A2']);
        $b1 = $this->buatNotifikasi($wargaB, ['judul' => 'B1']);

        $this->actingAs($wargaA)
            ->from(route('notifikasi.index'))
            ->post(route('notifikasi.baca-semua'))
            ->assertRedirect(route('notifikasi.index'))
            ->assertSessionHas('success');

        $this->assertNotNull($a1->fresh()->dibaca_pada);
        $this->assertNotNull($a2->fresh()->dibaca_pada);
        $this->assertNull($b1->fresh()->dibaca_pada);
    }

    public function test_navbar_composer_menampilkan_badge_dan_maksimal_lima_notifikasi_terbaru(): void
    {
        $warga = $this->buatPengguna('masyarakat');
        $waktuDasar = now()->subHours(2);

        for ($i = 1; $i <= 7; $i++) {
            $this->buatNotifikasi($warga, [
                'judul'      => "Dropdown Item {$i}",
                'created_at' => $waktuDasar->copy()->addMinutes($i),
                'updated_at' => $waktuDasar->copy()->addMinutes($i),
            ]);
        }

        $response = $this->actingAs($warga)->get(route('home'));
        $response->assertOk()
            ->assertSee('Dropdown Item 7')
            ->assertSee('Dropdown Item 3')
            ->assertDontSee('Dropdown Item 2')
            ->assertDontSee('Dropdown Item 1');

        // Pastikan badge angka unread pada tombol lonceng navbar menampilkan 7
        $this->assertMatchesRegularExpression('/id="notif-bell-btn"[\s\S]*?>\s*7\s*<\/span>/', $response->getContent());

        // Jika lebih dari 99 unread, badge menampilkan 99+
        for ($i = 8; $i <= 105; $i++) {
            $this->buatNotifikasi($warga, ['judul' => "Extra {$i}"]);
        }

        $response99Plus = $this->actingAs($warga)->get(route('home'));
        $response99Plus->assertOk()
            ->assertSee('99+');
    }

    public function test_notifikasi_service_mengirim_menghitung_dan_menandai_dibaca_secara_langsung(): void
    {
        $service = app(NotifikasiService::class);
        $advokat = $this->buatPengguna('advokat');

        $notif = $service->kirim(
            $advokat,
            'konsultasi_masuk',
            'Judul Service',
            'Isi pesan dari NotifikasiService.',
            '/konsultasi/1'
        );

        $this->assertDatabaseHas('notifikasi', [
            'id'      => $notif->id,
            'user_id' => $advokat->id,
            'tipe'    => 'konsultasi_masuk',
            'judul'   => 'Judul Service',
            'tautan'  => '/konsultasi/1',
        ]);
        $this->assertFalse($notif->sudahDibaca());
        $this->assertSame(1, $service->jumlahBelumDibaca($advokat));

        $this->assertTrue($service->tandaiDibaca($notif));
        $this->assertTrue($notif->fresh()->sudahDibaca());
        $this->assertSame(0, $service->jumlahBelumDibaca($advokat));

        $service->kirim($advokat, 'ulasan_baru', 'Ulasan 1', 'Ada ulasan.');
        $service->kirim($advokat, 'ulasan_baru', 'Ulasan 2', 'Ada ulasan kedua.');
        $this->assertSame(2, $service->jumlahBelumDibaca($advokat));
        $this->assertSame(2, $service->tandaiSemuaDibaca($advokat));
        $this->assertSame(0, $service->jumlahBelumDibaca($advokat));
    }
}
