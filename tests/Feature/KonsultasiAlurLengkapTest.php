<?php

namespace Tests\Feature;

use App\Models\BidangHukum;
use App\Models\Konsultasi;
use App\Models\Notifikasi;
use App\Models\Pembayaran;
use App\Models\ProfilAdvokat;
use App\Models\Ulasan;
use App\Models\User;
use App\Models\VerifikasiEkonomi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KonsultasiAlurLengkapTest extends TestCase
{
    use RefreshDatabase;

    private function buatWarga(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'nama'           => 'Warga Konsultasi',
            'role'           => 'masyarakat',
            'status_akun'    => 'aktif',
            'status_ekonomi' => 'reguler',
        ], $overrides));
    }

    private function buatAdvokat(array $userOverrides = [], array $profilOverrides = []): array
    {
        $bidang = BidangHukum::firstOrCreate(['nama' => 'Hukum Perdata']);

        $advokat = User::factory()->create(array_merge([
            'nama'        => 'Advokat Konsultasi, S.H.',
            'role'        => 'advokat',
            'status_akun' => 'aktif',
        ], $userOverrides));

        $profil = ProfilAdvokat::create(array_merge([
            'user_id'           => $advokat->id,
            'no_kta'            => 'KTA-' . $advokat->id,
            'no_bas'            => 'BAS-' . $advokat->id,
            'tarif_konsultasi'  => 175000,
            'kuota_probono'     => 3,
            'kuota_terpakai'    => 0,
            'tersedia'          => true,
            'status_verifikasi' => ProfilAdvokat::STATUS_TERVERIFIKASI,
        ], $profilOverrides));

        $profil->bidangHukum()->attach([$bidang->id]);

        return [$advokat, $profil, $bidang];
    }

    private function buatKonsultasi(User $warga, User $advokat, BidangHukum $bidang, array $overrides = []): Konsultasi
    {
        return Konsultasi::create(array_merge([
            'masyarakat_id' => $warga->id,
            'advokat_id'    => $advokat->id,
            'bidang_id'     => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif'         => 175000,
            'judul'         => 'Sengketa Kontrak Sewa',
            'kronologi'     => 'Kronologi lengkap sengketa kontrak sewa minimal tiga puluh karakter.',
            'status'        => Konsultasi::STATUS_DIAJUKAN,
        ], $overrides));
    }

    public function test_halaman_pengajuan_konsultasi_memeriksa_tamu_peran_advokat_param_dan_duplikasi_sesi(): void
    {
        $warga = $this->buatWarga();
        $admin = User::factory()->create(['role' => 'admin', 'status_akun' => 'aktif']);
        [$advokatAktif, , $bidang] = $this->buatAdvokat();
        [$advokatPending] = $this->buatAdvokat(
            ['nama' => 'Advokat Pending, S.H.'],
            ['status_verifikasi' => ProfilAdvokat::STATUS_PENDING]
        );
        [$advokatTidakTersedia] = $this->buatAdvokat(
            ['nama' => 'Advokat Sibuk, S.H.'],
            ['tersedia' => false]
        );

        // Tamu diarahkan ke halaman login dengan pesan error
        $this->get(route('konsultasi.create'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        // Advokat & Admin diarahkan ke beranda
        $this->actingAs($advokatAktif)
            ->get(route('konsultasi.create'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->get(route('konsultasi.create'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error');

        // Parameter ?advokat yang belum terverifikasi atau tidak tersedia diarahkan ulang ke create tanpa pilihan
        $this->actingAs($warga)
            ->get(route('konsultasi.create', ['advokat' => $advokatPending->id]))
            ->assertRedirect(route('konsultasi.create'))
            ->assertSessionHas('error');

        $this->actingAs($warga)
            ->get(route('konsultasi.create', ['advokat' => $advokatTidakTersedia->id]))
            ->assertRedirect(route('konsultasi.create'))
            ->assertSessionHas('error');

        // Parameter ?advokat valid menampilkan advokat terpilih pada formulir
        $this->actingAs($warga)
            ->get(route('konsultasi.create', ['advokat' => $advokatAktif->id]))
            ->assertOk()
            ->assertViewHas('advokatTerpilih', fn ($chosen) => $chosen && (int) $chosen->id === (int) $advokatAktif->id)
            ->assertSee($advokatAktif->nama);

        // Jika warga sudah punya konsultasi aktif dengan advokat tsb, diarahkan langsung ke show
        $aktif = $this->buatKonsultasi($warga, $advokatAktif, $bidang, ['status' => Konsultasi::STATUS_DIAJUKAN]);
        $this->actingAs($warga)
            ->get(route('konsultasi.create', ['advokat' => $advokatAktif->id]))
            ->assertRedirect(route('konsultasi.show', $aktif->id))
            ->assertSessionHas('error');
    }

    public function test_pengajuan_konsultasi_memvalidasi_peran_kronologi_batas_tiga_pending_dan_draf_pro_bono(): void
    {
        $warga = $this->buatWarga(['status_ekonomi' => 'reguler']);
        [$advokat, $profil, $bidang] = $this->buatAdvokat();
        [$advokatTidakTersedia] = $this->buatAdvokat(['nama' => 'Advokat Tutup, S.H.'], ['tersedia' => false]);

        // Role selain masyarakat ditolak 403 saat POST store
        $this->actingAs($advokat)
            ->post(route('konsultasi.store'), [])
            ->assertForbidden();

        // Kronologi kurang dari 30 karakter ditolak validasi
        $this->actingAs($warga)
            ->post(route('konsultasi.store'), [
                'advokat_id'    => $advokat->id,
                'bidang_id'     => $bidang->id,
                'jenis_layanan' => 'reguler',
                'judul'         => 'Terlalu Singkat',
                'kronologi'     => 'Pendek saja',
            ])
            ->assertSessionHasErrors('kronologi');

        // Advokat yang sedang tidak menerima konsultasi ditolak
        $this->actingAs($warga)
            ->post(route('konsultasi.store'), [
                'advokat_id'    => $advokatTidakTersedia->id,
                'bidang_id'     => $bidang->id,
                'jenis_layanan' => 'reguler',
                'judul'         => 'Advokat Tidak Aktif',
                'kronologi'     => 'Kronologi lengkap perkara minimal tiga puluh karakter untuk validasi.',
            ])
            ->assertSessionHas('error');

        // Warga reguler memilih jalur pro_bono -> draf tersimpan di session & redirect ke tab status-layanan
        $this->actingAs($warga)
            ->post(route('konsultasi.store'), [
                'advokat_id'       => $advokat->id,
                'bidang_id'        => $bidang->id,
                'jenis_layanan'    => 'pro_bono',
                'judul'            => 'Butuh Bantuan Gratis',
                'kronologi'        => 'Kronologi perkara warga tidak mampu minimal tiga puluh karakter.',
                'pertanyaan_hukum' => 'Apakah saya berhak atas pendampingan pro bono?',
            ])
            ->assertRedirect(route('masyarakat.profil.edit', ['tab' => 'status-layanan']))
            ->assertSessionHas('error')
            ->assertSessionHas('draf_konsultasi', fn ($draf) => $draf['judul'] === 'Butuh Bantuan Gratis');

        // Advokat tanpa tarif reguler (> 0) ditolak
        $profil->update(['tarif_konsultasi' => 0]);
        $this->actingAs($warga)
            ->post(route('konsultasi.store'), [
                'advokat_id'    => $advokat->id,
                'bidang_id'     => $bidang->id,
                'jenis_layanan' => 'reguler',
                'judul'         => 'Tarif Nol',
                'kronologi'     => 'Kronologi perkara reguler minimal tiga puluh karakter untuk validasi.',
            ])
            ->assertSessionHas('error');
        $profil->update(['tarif_konsultasi' => 175000]);

        // Maksimal 3 konsultasi reguler menunggu pembayaran per pengguna
        for ($i = 1; $i <= 3; $i++) {
            [$advLain] = $this->buatAdvokat(['nama' => "Advokat {$i}, S.H."]);
            $this->buatKonsultasi($warga, $advLain, $bidang, [
                'status'      => Konsultasi::STATUS_MENUNGGU_PEMBAYARAN,
                'batas_bayar' => now()->addHours(24),
            ]);
        }

        $this->actingAs($warga)
            ->post(route('konsultasi.store'), [
                'advokat_id'    => $advokat->id,
                'bidang_id'     => $bidang->id,
                'jenis_layanan' => 'reguler',
                'judul'         => 'Pengajuan Keempat',
                'kronologi'     => 'Kronologi pengajuan keempat minimal tiga puluh karakter untuk validasi.',
            ])
            ->assertSessionHas('error');

        $this->assertSame(3, Konsultasi::where('masyarakat_id', $warga->id)->count());
    }

    public function test_pengajuan_ganda_ke_advokat_yang_sama_diarahkan_ke_sesi_aktif(): void
    {
        $warga = $this->buatWarga();
        [$advokat, , $bidang] = $this->buatAdvokat();

        $aktif = $this->buatKonsultasi($warga, $advokat, $bidang, [
            'status' => Konsultasi::STATUS_BERLANGSUNG,
        ]);

        $this->actingAs($warga)
            ->post(route('konsultasi.store'), [
                'advokat_id'    => $advokat->id,
                'bidang_id'     => $bidang->id,
                'jenis_layanan' => 'reguler',
                'judul'         => 'Duplikasi Konsultasi',
                'kronologi'     => 'Kronologi pengajuan ganda minimal tiga puluh karakter untuk uji duplikat.',
            ])
            ->assertRedirect(route('konsultasi.show', $aktif->id))
            ->assertSessionHas('error');

        $this->assertSame(1, Konsultasi::where('masyarakat_id', $warga->id)->count());
    }

    public function test_lampiran_kasus_dibatasi_tiga_berkas_dan_dapat_diunduh_oleh_pemilik_serta_advokat(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $warga = $this->buatWarga();
        [$advokat, , $bidang] = $this->buatAdvokat();

        $berkasKeempat = [
            UploadedFile::fake()->createWithContent('bukti-1.pdf', "%PDF-1.4\nbukti 1"),
            UploadedFile::fake()->createWithContent('bukti-2.pdf', "%PDF-1.4\nbukti 2"),
            UploadedFile::fake()->createWithContent('bukti-3.pdf', "%PDF-1.4\nbukti 3"),
            UploadedFile::fake()->createWithContent('bukti-4.pdf', "%PDF-1.4\nbukti 4"),
        ];

        $this->actingAs($warga)
            ->post(route('konsultasi.store'), [
                'advokat_id'    => $advokat->id,
                'bidang_id'     => $bidang->id,
                'jenis_layanan' => 'reguler',
                'judul'         => 'Perkara Dengan Lampiran',
                'kronologi'     => 'Kronologi lengkap perkara dengan empat berkas lampiran untuk uji batas tiga.',
                'lampiran'      => $berkasKeempat,
            ])
            ->assertRedirect();

        $konsultasi = Konsultasi::firstOrFail();
        $this->assertCount(3, $konsultasi->lampiran);
        $this->assertCount(3, Storage::disk('private')->allFiles("dokumen/kasus/{$warga->id}"));
        Storage::disk('private')->assertExists($konsultasi->lampiran[0]['path']);

        // Pemilik & advokat tertuju dapat mengunduh lampiran kasus yang sah
        $this->actingAs($warga)
            ->get(route('konsultasi.lampiran.unduh', [$konsultasi->id, 0]))
            ->assertOk();

        $this->actingAs($advokat)
            ->get(route('konsultasi.lampiran.unduh', [$konsultasi->id, 2]))
            ->assertOk();

        // Indeks di luar batas mengembalikan pesan error
        $this->actingAs($warga)
            ->from(route('konsultasi.show', $konsultasi->id))
            ->get(route('konsultasi.lampiran.unduh', [$konsultasi->id, 9]))
            ->assertRedirect(route('konsultasi.show', $konsultasi->id))
            ->assertSessionHas('error');

        // Jika file fisik hilang, mengembalikan pesan error
        Storage::disk('private')->delete($konsultasi->lampiran[1]['path']);
        $this->actingAs($warga)
            ->from(route('konsultasi.show', $konsultasi->id))
            ->get(route('konsultasi.lampiran.unduh', [$konsultasi->id, 1]))
            ->assertRedirect(route('konsultasi.show', $konsultasi->id))
            ->assertSessionHas('error');
    }

    public function test_advokat_menerima_konsultasi_reguler_lunas_dan_menolak_jika_belum_lunas_atau_sudah_diproses(): void
    {
        $warga = $this->buatWarga();
        [$advokat, , $bidang] = $this->buatAdvokat();

        $belumLunas = $this->buatKonsultasi($warga, $advokat, $bidang, [
            'jenis_layanan' => 'reguler',
            'status'        => Konsultasi::STATUS_DIAJUKAN,
        ]);

        // Reguler tanpa pembayaran lunas ditolak saat diterima advokat
        $this->actingAs($advokat)
            ->post(route('advokat.konsultasi.terima', $belumLunas->id))
            ->assertSessionHas('error');
        $this->assertSame(Konsultasi::STATUS_DIAJUKAN, $belumLunas->fresh()->status);

        // Tambahkan pembayaran berstatus lunas -> advokat dapat menerima
        Pembayaran::create([
            'konsultasi_id' => $belumLunas->id,
            'order_id'      => 'KSL-REG-LUNAS-1',
            'jumlah'        => 175000,
            'gross_amount'  => 175000,
            'status'        => 'lunas',
        ]);

        $this->actingAs($advokat)
            ->post(route('advokat.konsultasi.terima', $belumLunas->id))
            ->assertRedirect(route('konsultasi.chat', $belumLunas->id))
            ->assertSessionHas('success');

        $belumLunas->refresh();
        $this->assertSame(Konsultasi::STATUS_BERLANGSUNG, $belumLunas->status);
        $this->assertNotNull($belumLunas->diterima_at);

        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $warga->id,
            'tipe'    => 'konsultasi_diterima',
            'tautan'  => route('konsultasi.chat', $belumLunas->id),
        ]);

        // Terima ulang ditolak karena status sudah bukan diajukan
        $this->actingAs($advokat)
            ->post(route('advokat.konsultasi.terima', $belumLunas->id))
            ->assertSessionHas('error');
    }

    public function test_advokat_menerima_konsultasi_pro_bono_menambah_kuota_dan_menolak_bila_status_atau_kuota_invalid(): void
    {
        $warga = $this->buatWarga(['status_ekonomi' => 'pro_bono']);
        VerifikasiEkonomi::create([
            'user_id' => $warga->id,
            'dokumen' => 'verifikasi-ekonomi/sktm.pdf',
            'status'  => 'pro_bono',
        ]);
        [$advokat, $profil, $bidang] = $this->buatAdvokat([], ['kuota_probono' => 1, 'kuota_terpakai' => 0]);

        $proBono = $this->buatKonsultasi($warga, $advokat, $bidang, [
            'jenis_layanan' => 'pro_bono',
            'tarif'         => 0,
            'status'        => Konsultasi::STATUS_DIAJUKAN,
        ]);

        // Jika status ekonomi warga dicabut sebelum advokat menerima -> ditolak & kuota tetap 0
        $warga->update(['status_ekonomi' => 'reguler']);
        VerifikasiEkonomi::create([
            'user_id' => $warga->id,
            'dokumen' => 'verifikasi-ekonomi/sktm.pdf',
            'status'  => 'reguler',
        ]);

        $this->actingAs($advokat)
            ->post(route('advokat.konsultasi.terima', $proBono->id))
            ->assertSessionHas('error');
        $this->assertSame(Konsultasi::STATUS_DIAJUKAN, $proBono->fresh()->status);
        $this->assertSame(0, (int) $profil->fresh()->kuota_terpakai);

        // Kembalikan status pro_bono tetapi kuota sudah habis -> ditolak
        $warga->update(['status_ekonomi' => 'pro_bono']);
        VerifikasiEkonomi::create([
            'user_id' => $warga->id,
            'dokumen' => 'verifikasi-ekonomi/sktm.pdf',
            'status'  => 'pro_bono',
        ]);
        $profil->update(['kuota_terpakai' => 1]);

        $this->actingAs($advokat)
            ->post(route('advokat.konsultasi.terima', $proBono->id))
            ->assertSessionHas('error');
        $this->assertSame(Konsultasi::STATUS_DIAJUKAN, $proBono->fresh()->status);

        // Kuota tersedia kembali -> diterima & kuota_terpakai bertambah menjadi 1
        $profil->update(['kuota_terpakai' => 0]);

        $this->actingAs($advokat)
            ->post(route('advokat.konsultasi.terima', $proBono->id))
            ->assertRedirect(route('konsultasi.chat', $proBono->id))
            ->assertSessionHas('success');

        $this->assertSame(Konsultasi::STATUS_BERLANGSUNG, $proBono->fresh()->status);
        $this->assertSame(1, (int) $profil->fresh()->kuota_terpakai);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $warga->id,
            'tipe'    => 'konsultasi_diterima',
        ]);
    }

    public function test_advokat_menolak_konsultasi_menyimpan_alasan_kirim_notifikasi_dan_kuota_pro_bono_tetap_utuh(): void
    {
        $warga = $this->buatWarga(['status_ekonomi' => 'pro_bono']);
        [$advokat, $profil, $bidang] = $this->buatAdvokat([], ['kuota_probono' => 2, 'kuota_terpakai' => 0]);

        $konsultasi = $this->buatKonsultasi($warga, $advokat, $bidang, [
            'jenis_layanan' => 'pro_bono',
            'tarif'         => 0,
            'status'        => Konsultasi::STATUS_DIAJUKAN,
        ]);

        // Validasi alasan_penolakan maksimal 200 karakter
        $this->actingAs($advokat)
            ->post(route('advokat.konsultasi.tolak', $konsultasi->id), [
                'alasan_penolakan' => str_repeat('a', 201),
            ])
            ->assertSessionHasErrors('alasan_penolakan');

        $this->actingAs($advokat)
            ->post(route('advokat.konsultasi.tolak', $konsultasi->id), [
                'alasan_penolakan' => 'Jadwal persidangan sedang penuh minggu ini.',
            ])
            ->assertRedirect(route('advokat.dashboard'))
            ->assertSessionHas('success');

        $konsultasi->refresh();
        $this->assertSame(Konsultasi::STATUS_DITOLAK, $konsultasi->status);
        $this->assertSame('Jadwal persidangan sedang penuh minggu ini.', $konsultasi->alasan_penolakan);
        $this->assertSame(0, (int) $profil->fresh()->kuota_terpakai);

        $notif = Notifikasi::where('user_id', $warga->id)
            ->where('tipe', 'konsultasi_ditolak')
            ->firstOrFail();
        $this->assertStringContainsString('Jadwal persidangan sedang penuh minggu ini.', $notif->isi);

        // Tidak dapat ditolak lagi setelah berstatus ditolak
        $this->actingAs($advokat)
            ->post(route('advokat.konsultasi.tolak', $konsultasi->id))
            ->assertSessionHas('error');
    }

    public function test_daftar_konsultasi_advokat_dan_detail_memfilter_tab_serta_menyembunyikan_menunggu_pembayaran(): void
    {
        $warga = $this->buatWarga();
        [$advokat, , $bidang] = $this->buatAdvokat();

        $this->buatKonsultasi($warga, $advokat, $bidang, ['judul' => 'Kasus Belum Bayar', 'status' => Konsultasi::STATUS_MENUNGGU_PEMBAYARAN]);
        $kDiajukan = $this->buatKonsultasi($warga, $advokat, $bidang, ['judul' => 'Kasus Masuk', 'status' => Konsultasi::STATUS_DIAJUKAN]);
        $kBerlangsung = $this->buatKonsultasi($warga, $advokat, $bidang, ['judul' => 'Kasus Aktif', 'status' => Konsultasi::STATUS_BERLANGSUNG]);
        $this->buatKonsultasi($warga, $advokat, $bidang, ['judul' => 'Kasus Selesai', 'status' => Konsultasi::STATUS_SELESAI]);
        $this->buatKonsultasi($warga, $advokat, $bidang, ['judul' => 'Kasus Ditolak', 'status' => Konsultasi::STATUS_DITOLAK]);

        // Tab default / tidak valid jatuh ke 'masuk'
        $this->actingAs($advokat)
            ->get(route('advokat.konsultasi.index', ['tab' => 'tidak-ada']))
            ->assertOk()
            ->assertViewHas('tab', 'masuk')
            ->assertViewHas('counts', [
                'masuk'       => 1,
                'berlangsung' => 1,
                'selesai'     => 1,
                'ditolak'     => 1,
            ])
            ->assertSee('Kasus Masuk')
            ->assertDontSee('Kasus Belum Bayar')
            ->assertDontSee('Kasus Aktif');

        $this->actingAs($advokat)
            ->get(route('advokat.konsultasi.index', ['tab' => 'berlangsung']))
            ->assertOk()
            ->assertSee('Kasus Aktif')
            ->assertDontSee('Kasus Masuk');

        $this->actingAs($advokat)
            ->get(route('advokat.konsultasi.index', ['tab' => 'selesai']))
            ->assertOk()
            ->assertSee('Kasus Selesai');

        $this->actingAs($advokat)
            ->get(route('advokat.konsultasi.index', ['tab' => 'ditolak']))
            ->assertOk()
            ->assertSee('Kasus Ditolak');

        // Halaman detail advokat untuk diajukan & berlangsung dapat dibuka 200
        $this->actingAs($advokat)->get(route('advokat.konsultasi.show', $kDiajukan->id))->assertOk();
        $this->actingAs($advokat)->get(route('advokat.konsultasi.show', $kBerlangsung->id))->assertOk();
    }

    public function test_advokat_menyelesaikan_konsultasi_dan_warga_memberi_ulasan_satu_kali_beserta_notifikasi(): void
    {
        $warga = $this->buatWarga();
        [$advokat, , $bidang] = $this->buatAdvokat();

        $diajukan = $this->buatKonsultasi($warga, $advokat, $bidang, ['status' => Konsultasi::STATUS_DIAJUKAN]);

        // Tidak dapat menyelesaikan sebelum berlangsung
        $this->actingAs($advokat)
            ->post(route('konsultasi.selesaikan', $diajukan->id))
            ->assertSessionHas('error');

        $berlangsung = $this->buatKonsultasi($warga, $advokat, $bidang, ['status' => Konsultasi::STATUS_BERLANGSUNG]);

        // Warga tidak dapat memberi ulasan sebelum konsultasi selesai
        $this->actingAs($warga)
            ->post(route('konsultasi.ulasan', $berlangsung->id), ['rating' => 5])
            ->assertSessionHas('error');

        // Advokat menyelesaikan sesi berlangsung -> selesai + notifikasi ke warga
        $this->actingAs($advokat)
            ->post(route('konsultasi.selesaikan', $berlangsung->id))
            ->assertRedirect(route('konsultasi.show', $berlangsung->id))
            ->assertSessionHas('success');

        $berlangsung->refresh();
        $this->assertSame(Konsultasi::STATUS_SELESAI, $berlangsung->status);
        $this->assertNotNull($berlangsung->selesai_at);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $warga->id,
            'tipe'    => 'konsultasi_selesai',
            'tautan'  => route('konsultasi.show', $berlangsung->id),
        ]);

        // Validasi rating di luar 1..5 ditolak
        $this->actingAs($warga)
            ->post(route('konsultasi.ulasan', $berlangsung->id), ['rating' => 6])
            ->assertSessionHasErrors('rating');
        $this->actingAs($warga)
            ->post(route('konsultasi.ulasan', $berlangsung->id), ['rating' => 0])
            ->assertSessionHasErrors('rating');

        // Ulasan sah disimpan + memicu notifikasi ulasan_baru ke advokat
        $this->actingAs($warga)
            ->post(route('konsultasi.ulasan', $berlangsung->id), [
                'rating'   => 5,
                'komentar' => 'Penjelasan hukum jelas dan membantu langkah selanjutnya.',
            ])
            ->assertRedirect(route('konsultasi.show', $berlangsung->id))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('ulasan', [
            'konsultasi_id'   => $berlangsung->id,
            'masyarakat_id'   => $warga->id,
            'advokat_id'      => $advokat->id,
            'rating'          => 5,
            'status_moderasi' => 'disetujui',
        ]);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $advokat->id,
            'tipe'    => 'ulasan_baru',
            'tautan'  => route('advokat.profil.edit', ['tab' => 'ulasan']),
        ]);

        // Ulasan ganda pada konsultasi yang sama ditolak
        $this->actingAs($warga)
            ->post(route('konsultasi.ulasan', $berlangsung->id), [
                'rating'   => 4,
                'komentar' => 'Mencoba kirim ulasan kedua.',
            ])
            ->assertSessionHas('error');

        $this->assertSame(1, Ulasan::where('konsultasi_id', $berlangsung->id)->count());
    }
}
