<?php

namespace Tests\Feature;

use App\Models\BidangHukum;
use App\Models\DokumenAdvokat;
use App\Models\Konsultasi;
use App\Models\Notifikasi;
use App\Models\Pembayaran;
use App\Models\PesanKonsultasi;
use App\Models\ProfilAdvokat;
use App\Models\User;
use App\Models\VerifikasiEkonomi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditKeamananIdorTest extends TestCase
{
    use RefreshDatabase;

    private function buatWarga(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'nama'           => 'Warga Uji',
            'role'           => 'masyarakat',
            'status_akun'    => 'aktif',
            'status_ekonomi' => 'reguler',
        ], $overrides));
    }

    private function buatAdmin(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'nama'        => 'Admin Uji',
            'role'        => 'admin',
            'status_akun' => 'aktif',
        ], $overrides));
    }

    private function buatAdvokat(array $userOverrides = [], array $profilOverrides = []): array
    {
        $user = User::factory()->create(array_merge([
            'nama'        => 'Advokat Uji, S.H.',
            'role'        => 'advokat',
            'status_akun' => 'aktif',
        ], $userOverrides));

        $profil = ProfilAdvokat::create(array_merge([
            'user_id'           => $user->id,
            'no_kta'            => 'KTA-' . $user->id,
            'no_bas'            => 'BAS-' . $user->id,
            'tarif_konsultasi'  => 175000,
            'kuota_probono'     => 3,
            'tersedia'          => true,
            'status_verifikasi' => ProfilAdvokat::STATUS_TERVERIFIKASI,
        ], $profilOverrides));

        return [$user, $profil];
    }

    public function test_idor_konsultasi_chat_lampiran_dan_aksi_pengguna_lain_ditolak_403(): void
    {
        Storage::fake('private');

        $wargaPemilik = $this->buatWarga(['nama' => 'Warga Pemilik']);
        $wargaLain = $this->buatWarga(['nama' => 'Warga Pengintip']);
        [$advokatPemilik] = $this->buatAdvokat(['nama' => 'Advokat Pemilik, S.H.']);
        [$advokatLain] = $this->buatAdvokat(['nama' => 'Advokat Lain, S.H.']);
        $admin = $this->buatAdmin();
        $bidang = BidangHukum::create(['nama' => 'Hukum Perdata']);

        $lampiranPath = "dokumen/kasus/{$wargaPemilik->id}/bukti.pdf";
        Storage::disk('private')->put($lampiranPath, '%PDF-1.4 bukti rahasia');

        $konsultasi = Konsultasi::create([
            'masyarakat_id' => $wargaPemilik->id,
            'advokat_id'    => $advokatPemilik->id,
            'bidang_id'     => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif'         => 175000,
            'judul'         => 'Sengketa Kontrak Kerja',
            'kronologi'     => 'Kronologi lengkap sengketa kontrak kerja antara pihak terkait.',
            'lampiran'      => [[
                'nama_asli' => 'bukti.pdf',
                'path'      => $lampiranPath,
                'ukuran'    => 24,
                'ekstensi'  => 'pdf',
            ]],
            'status'        => Konsultasi::STATUS_BERLANGSUNG,
        ]);

        // Pihak ketiga (warga lain & advokat lain) ditolak 403 di seluruh endpoint konsultasi
        foreach ([$wargaLain, $advokatLain] as $penyusup) {
            $this->actingAs($penyusup)->get(route('konsultasi.show', $konsultasi->id))->assertForbidden();
            $this->actingAs($penyusup)->get(route('konsultasi.chat', $konsultasi->id))->assertForbidden();
            $this->actingAs($penyusup)->post(route('konsultasi.chat.kirim', $konsultasi->id), ['isi' => 'Pesan ilegal'])->assertForbidden();
            $this->actingAs($penyusup)->get(route('konsultasi.lampiran.unduh', [$konsultasi->id, 0]))->assertForbidden();
            $this->actingAs($penyusup)->post(route('konsultasi.batal', $konsultasi->id))->assertForbidden();
            $this->actingAs($penyusup)->post(route('konsultasi.selesaikan', $konsultasi->id))->assertForbidden();
            $this->actingAs($penyusup)->post(route('konsultasi.ulasan', $konsultasi->id), ['rating' => 1])->assertForbidden();
        }

        // Advokat lain tidak boleh melihat atau menanggapi rute konsultasi advokat milik advokat lain
        $this->actingAs($advokatLain)->get(route('advokat.konsultasi.show', $konsultasi->id))->assertForbidden();
        $this->actingAs($advokatLain)->post(route('advokat.konsultasi.terima', $konsultasi->id))->assertForbidden();
        $this->actingAs($advokatLain)->post(route('advokat.konsultasi.tolak', $konsultasi->id))->assertForbidden();

        // Warga pemilik tidak boleh mengakses aksi khusus advokat (terima/tolak/selesaikan)
        $this->actingAs($wargaPemilik)->post(route('konsultasi.selesaikan', $konsultasi->id))->assertForbidden();
        $this->actingAs($wargaPemilik)->post(route('advokat.konsultasi.terima', $konsultasi->id))->assertForbidden();

        // Admin bukan pihak percakapan chat (FR-11: akses chat dibatasi hanya masyarakat & advokat terlibat)
        $this->actingAs($admin)->get(route('konsultasi.chat', $konsultasi->id))->assertForbidden();
        $this->actingAs($admin)->post(route('konsultasi.chat.kirim', $konsultasi->id), ['isi' => 'Admin ikut chat'])->assertForbidden();
    }

    public function test_idor_dokumen_verifikasi_advokat_dan_pro_bono_ditolak_403(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        [$advokat1, $profil1] = $this->buatAdvokat(['nama' => 'Advokat Satu, S.H.']);
        [$advokat2] = $this->buatAdvokat(['nama' => 'Advokat Dua, S.H.']);
        $warga1 = $this->buatWarga(['nama' => 'Warga Satu']);
        $warga2 = $this->buatWarga(['nama' => 'Warga Dua']);

        $dokPath = "dokumen-advokat/{$profil1->id}/kta.pdf";
        Storage::disk('private')->put($dokPath, '%PDF-1.4 kta rahasia');

        $dokumenAdvokat = DokumenAdvokat::create([
            'profil_advokat_id' => $profil1->id,
            'jenis'             => 'KTA',
            'file'              => $dokPath,
            'status'            => 'pending',
        ]);

        $ekonomiPath = "verifikasi-ekonomi/{$warga1->id}/sktm.pdf";
        Storage::disk('local')->put($ekonomiPath, '%PDF-1.4 sktm rahasia');

        $verifikasiEkonomi = VerifikasiEkonomi::create([
            'user_id' => $warga1->id,
            'dokumen' => $ekonomiPath,
            'status'  => 'pending',
        ]);

        // Advokat lain tidak boleh preview dokumen milik advokat1
        $this->actingAs($advokat2)
            ->get(route('advokat.dokumen.preview', $dokumenAdvokat->id))
            ->assertForbidden();

        // Warga & advokat tidak boleh mengakses endpoint dokumen admin (advokat maupun pro bono)
        foreach ([$warga1, $warga2, $advokat1, $advokat2] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get(route('admin.dokumen.preview', $dokumenAdvokat->id))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.dokumen.unduh', $dokumenAdvokat->id))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.verifikasi-probono.dokumen', $verifikasiEkonomi->id))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.verifikasi-probono.unduh', $verifikasiEkonomi->id))->assertForbidden();
        }
    }

    public function test_idor_transaksi_pembayaran_dan_notifikasi_milik_pengguna_lain_ditolak_403(): void
    {
        $wargaPemilik = $this->buatWarga(['nama' => 'Warga Pembayar']);
        $wargaLain = $this->buatWarga(['nama' => 'Warga Lain']);
        [$advokat] = $this->buatAdvokat();
        $admin = $this->buatAdmin();
        $bidang = BidangHukum::create(['nama' => 'Hukum Bisnis']);

        $konsultasi = Konsultasi::create([
            'masyarakat_id' => $wargaPemilik->id,
            'advokat_id'    => $advokat->id,
            'bidang_id'     => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif'         => 175000,
            'judul'         => 'Konsultasi Usaha',
            'kronologi'     => 'Kronologi lengkap permasalahan perizinan usaha mikro.',
            'status'        => Konsultasi::STATUS_MENUNGGU_PEMBAYARAN,
            'batas_bayar'   => now()->addHours(24),
        ]);

        $pembayaran = Pembayaran::create([
            'konsultasi_id' => $konsultasi->id,
            'order_id'      => 'KSL-AUDIT-001',
            'jumlah'        => 175000,
            'gross_amount'  => 175000,
            'status'        => 'pending',
            'snap_token'    => 'snap-token-rahasia',
        ]);

        // Pembayaran hanya boleh diakses warga pemilik konsultasi
        foreach ([$wargaLain, $advokat, $admin] as $pihakLain) {
            $this->actingAs($pihakLain)->get(route('pembayaran.show', $konsultasi->id))->assertForbidden();
            $this->actingAs($pihakLain)->post(route('pembayaran.inisialisasi', $konsultasi->id))->assertForbidden();
            $this->actingAs($pihakLain)->get(route('pembayaran.status', $pembayaran->id))->assertForbidden();
            $this->actingAs($pihakLain)->post(route('pembayaran.batal', $pembayaran->id))->assertForbidden();
        }

        // Notifikasi milik wargaPemilik tidak boleh dibaca oleh wargaLain
        $notifikasi = Notifikasi::create([
            'user_id' => $wargaPemilik->id,
            'tipe'    => 'pembayaran_berhasil',
            'judul'   => 'Notifikasi Privat',
            'isi'     => 'Detail transaksi privat.',
            'tautan'  => route('konsultasi.show', $konsultasi->id),
        ]);

        $this->actingAs($wargaLain)
            ->post(route('notifikasi.baca', $notifikasi->id))
            ->assertForbidden();

        $this->assertNull($notifikasi->fresh()->dibaca_pada);
    }

    public function test_registrasi_dengan_manipulasi_role_admin_ditolak_dan_tidak_membuat_admin(): void
    {
        $response = $this->post('/register', [
            'nama'                  => 'Penyerang Admin',
            'email'                 => 'penyerang.admin@konsulaw.test',
            'no_hp'                 => '081234567899',
            'role'                  => 'admin',
            'status_akun'           => 'aktif',
            'status_ekonomi'        => 'pro_bono',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('role');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', [
            'email' => 'penyerang.admin@konsulaw.test',
        ]);
        $this->assertSame(0, User::where('role', 'admin')->count());
    }

    public function test_akun_nonaktif_ditolak_di_rute_terautentikasi_dan_hilang_dari_direktori_publik(): void
    {
        $wargaNonaktif = $this->buatWarga(['nama' => 'Warga Nonaktif', 'status_akun' => 'nonaktif']);
        [$advokatNonaktif, $profilAdvokatNonaktif] = $this->buatAdvokat(
            ['nama' => 'Advokat Nonaktif, S.H.', 'status_akun' => 'nonaktif'],
            ['tersedia' => true, 'status_verifikasi' => ProfilAdvokat::STATUS_TERVERIFIKASI]
        );
        [$advokatAktif] = $this->buatAdvokat(
            ['nama' => 'Advokat Aktif, S.H.', 'status_akun' => 'aktif'],
            ['tersedia' => true, 'status_verifikasi' => ProfilAdvokat::STATUS_TERVERIFIKASI]
        );
        $adminNonaktif = $this->buatAdmin(['status_akun' => 'nonaktif']);

        // 1. Akun nonaktif tidak muncul di beranda, direktori publik, dan detail publik (404)
        $this->get(route('home'))
            ->assertOk()
            ->assertSee($advokatAktif->nama)
            ->assertDontSee($advokatNonaktif->nama);

        $this->get(route('advokat.index'))
            ->assertOk()
            ->assertSee($advokatAktif->nama)
            ->assertDontSee($advokatNonaktif->nama);

        $this->get(route('advokat.show', $profilAdvokatNonaktif->id))
            ->assertNotFound();

        // 2. Sesi aktif milik akun nonaktif ditolak di seluruh rute terautentikasi oleh EnsureUserIsActive
        $this->actingAs($wargaNonaktif)->get(route('profil.index'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($wargaNonaktif)->get(route('masyarakat.profil.edit'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($wargaNonaktif)->get(route('notifikasi.index'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($advokatNonaktif)->get(route('advokat.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($advokatNonaktif)->get(route('advokat.konsultasi.index'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($adminNonaktif)->get(route('admin.verifikasi-probono.index'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($adminNonaktif)->get(route('admin.laporan.index'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_konsultasi_belum_dibayar_tidak_tampil_ke_advokat_dan_profil_pending_404(): void
    {
        $warga = $this->buatWarga();
        [$advokatAktif] = $this->buatAdvokat(['nama' => 'Advokat Penerima, S.H.']);
        [, $profilPending] = $this->buatAdvokat(
            ['nama' => 'Advokat Pending, S.H.'],
            ['status_verifikasi' => ProfilAdvokat::STATUS_PENDING]
        );
        $bidang = BidangHukum::create(['nama' => 'Hukum Pidana']);

        $konsultasiBelumBayar = Konsultasi::create([
            'masyarakat_id' => $warga->id,
            'advokat_id'    => $advokatAktif->id,
            'bidang_id'     => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif'         => 175000,
            'judul'         => 'Permintaan Belum Lunas Rahasia',
            'kronologi'     => 'Kronologi lengkap kasus sebelum pembayaran selesai.',
            'status'        => Konsultasi::STATUS_MENUNGGU_PEMBAYARAN,
            'batas_bayar'   => now()->addHours(24),
        ]);

        // Advokat tidak boleh melihat detail konsultasi yang masih menunggu_pembayaran (S16)
        $this->actingAs($advokatAktif)
            ->get(route('advokat.konsultasi.show', $konsultasiBelumBayar->id))
            ->assertNotFound();

        // Profil advokat yang masih pending tidak boleh diakses publik (S16)
        $this->get(route('advokat.show', $profilPending->id))
            ->assertNotFound();
    }

    public function test_celah_hasil_audit_probono_nonaktif_lampiran_chat_dan_validasi_tarif_tertutup(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $wargaNonaktif = $this->buatWarga(['status_akun' => 'nonaktif']);
        $wargaPemilik = $this->buatWarga(['nama' => 'Warga Pemilik Chat']);
        $wargaLain = $this->buatWarga(['nama' => 'Warga Pengintip Chat']);
        [$advokat] = $this->buatAdvokat(['nama' => 'Advokat Chat, S.H.']);
        $bidang = BidangHukum::create(['nama' => 'Hukum Perdata']);

        // 1. Akun nonaktif ditolak di GET/POST /pro-bono dan GET /konsultasi/ajukan
        $file = UploadedFile::fake()->create('sktm.pdf', 50, 'application/pdf');
        $this->actingAs($wargaNonaktif)->get(route('pro-bono.create'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($wargaNonaktif)->post(route('pro-bono.store'), ['dokumen' => $file])->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseCount('verifikasi_ekonomi', 0);

        $this->actingAs($wargaNonaktif)->get(route('konsultasi.create'))->assertRedirect(route('login'));
        $this->assertGuest();

        // 2. Lampiran pesan chat dilayani melalui rute privat berotorisasi & tombol Selesaikan hanya tampil untuk advokat
        $konsultasi = Konsultasi::create([
            'masyarakat_id' => $wargaPemilik->id,
            'advokat_id'    => $advokat->id,
            'bidang_id'     => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif'         => 175000,
            'judul'         => 'Diskusi Kontrak',
            'kronologi'     => 'Kronologi lengkap kasus diskusi kontrak untuk pengujian.',
            'status'        => Konsultasi::STATUS_BERLANGSUNG,
        ]);

        $chatPath = "dokumen/chat/{$konsultasi->id}/lampiran-chat.pdf";
        Storage::disk('private')->put($chatPath, '%PDF-1.4 isi lampiran chat privat');

        $pesan = PesanKonsultasi::create([
            'konsultasi_id' => $konsultasi->id,
            'pengirim_id'   => $wargaPemilik->id,
            'isi'           => 'Berikut dokumen lampiran.',
            'lampiran'      => $chatPath,
        ]);

        // Masyarakat melihat link rute lampiran privat & TIDAK melihat tombol Selesaikan Konsultasi
        $this->actingAs($wargaPemilik)
            ->get(route('konsultasi.chat', $konsultasi->id))
            ->assertOk()
            ->assertSee(route('konsultasi.chat.lampiran', [$konsultasi->id, $pesan->id]), false)
            ->assertDontSee('Selesaikan Konsultasi');

        // Advokat melihat tombol Selesaikan Konsultasi & dapat mengunduh lampiran chat
        $this->actingAs($advokat)
            ->get(route('konsultasi.chat', $konsultasi->id))
            ->assertOk()
            ->assertSee('Selesaikan Konsultasi');

        $this->actingAs($wargaPemilik)
            ->get(route('konsultasi.chat.lampiran', [$konsultasi->id, $pesan->id]))
            ->assertOk();

        // Pihak lain ditolak 403 saat mengakses lampiran chat
        $this->actingAs($wargaLain)
            ->get(route('konsultasi.chat.lampiran', [$konsultasi->id, $pesan->id]))
            ->assertForbidden();

        // 3. Validasi tarif_konsultasi menolak angka negatif maupun melebihi batas
        $this->actingAs($advokat)
            ->put(route('advokat.profil.tarif-ketersediaan'), [
                'tarif_konsultasi' => -5000,
                'ketersediaan'     => 1,
            ])
            ->assertSessionHasErrors('tarif_konsultasi');

        $this->actingAs($advokat)
            ->put(route('advokat.profil.tarif-ketersediaan'), [
                'tarif_konsultasi' => 200000000,
                'ketersediaan'     => 1,
            ])
            ->assertSessionHasErrors('tarif_konsultasi');
    }

    public function test_kuota_pro_bono_negatif_atau_di_bawah_terpakai_ditolak(): void
    {
        [$advokat, $profil] = $this->buatAdvokat([], [
            'kuota_probono'  => 5,
            'kuota_terpakai' => 3,
        ]);

        $this->actingAs($advokat)
            ->put(route('advokat.kuota.update'), [
                'kuota_probono' => -1,
            ])
            ->assertSessionHasErrors('kuota_probono');

        $this->actingAs($advokat)
            ->put(route('advokat.kuota.update'), [
                'kuota_probono' => 2,
            ])
            ->assertSessionHasErrors('kuota_probono');

        $this->assertSame(5, $profil->fresh()->kuota_probono);
    }
}
