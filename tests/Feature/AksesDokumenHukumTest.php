<?php

namespace Tests\Feature;

use App\Models\BidangHukum;
use App\Models\DokumenAdvokat;
use App\Models\Konsultasi;
use App\Models\Peraturan;
use App\Models\PesanKonsultasi;
use App\Models\ProfilAdvokat;
use App\Models\User;
use App\Models\VerifikasiEkonomi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AksesDokumenHukumTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $role, array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'nama'        => 'Pengguna ' . ucfirst($role),
            'role'        => $role,
            'status_akun' => 'aktif',
        ], $overrides));
    }

    private function buatAdvokatDenganDokumen(array $userOverrides = []): array
    {
        $advokat = $this->buatPengguna('advokat', $userOverrides);
        $profil = ProfilAdvokat::create([
            'user_id'           => $advokat->id,
            'no_kta'            => 'KTA-DOC-' . $advokat->id,
            'no_bas'            => 'BAS-DOC-' . $advokat->id,
            'tarif_konsultasi'  => 150000,
            'kuota_probono'     => 2,
            'tersedia'          => true,
            'status_verifikasi' => ProfilAdvokat::STATUS_PENDING,
        ]);

        $path = "dokumen/advokat/{$advokat->id}/kta.pdf";
        Storage::disk('private')->put($path, "%PDF-1.4\ndokumen kta rahasia");

        $dokumen = DokumenAdvokat::create([
            'profil_advokat_id' => $profil->id,
            'jenis'             => 'KTA',
            'file'              => $path,
            'status'            => 'pending',
        ]);

        return [$advokat, $profil, $dokumen, $path];
    }

    public function test_dokumen_peraturan_publik_dapat_dilihat_dan_diunduh_semua_peran_serta_fallback_saat_file_dihapus(): void
    {
        Storage::fake('public');

        $bidang = BidangHukum::create(['nama' => 'Hukum Tata Negara']);
        $warga = $this->buatPengguna('masyarakat');
        $advokat = $this->buatPengguna('advokat');
        $admin = $this->buatPengguna('admin');

        $pdfResmi = "%PDF-1.4\n%PDF Peraturan Resmi\n%%EOF";
        Storage::disk('public')->put('peraturan-pdf/uu-test.pdf', $pdfResmi);

        $peraturan = Peraturan::create([
            'bidang_hukum_id' => $bidang->id,
            'nomor_tahun'     => 'UU No. 12 Tahun 2011',
            'judul'           => 'Pembentukan Peraturan Perundang-undangan',
            'ringkasan_awam'  => 'Mengatur tata cara penyusunan peraturan perundang-undangan di Indonesia.',
            'file_pdf_path'   => 'peraturan-pdf/uu-test.pdf',
        ]);

        foreach ([null, $warga, $advokat, $admin] as $aktor) {
            $reqLihat = $aktor ? $this->actingAs($aktor) : $this;
            $lihat = $reqLihat->get(route('kamus.peraturan.pdf', $peraturan->id));
            $lihat->assertOk()
                ->assertHeader('Content-Type', 'application/pdf')
                ->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringStartsWith('inline;', (string) $lihat->headers->get('Content-Disposition'));
            $this->assertSame($pdfResmi, $lihat->getContent());

            $reqUnduh = $aktor ? $this->actingAs($aktor) : $this;
            $unduh = $reqUnduh->get(route('kamus.peraturan.unduh', $peraturan->id));
            $unduh->assertOk()
                ->assertHeader('Content-Type', 'application/pdf')
                ->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringStartsWith('attachment;', (string) $unduh->headers->get('Content-Disposition'));
        }

        // Jika file fisik dihapus dari disk public, layanan fallback ke ringkasan PDF tergenerasi
        Storage::disk('public')->delete('peraturan-pdf/uu-test.pdf');
        $fallback = $this->get(route('kamus.peraturan.pdf', $peraturan->id));
        $fallback->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $fallback->getContent());

        // ID peraturan tidak ditemukan -> 404
        $this->get(route('kamus.peraturan.unduh', 999999))->assertNotFound();
    }

    public function test_dokumen_privat_tidak_dapat_diakses_melalui_url_publik_secara_langsung(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $paths = [
            'verifikasi-ekonomi/1/sktm-rahasia.pdf',
            'dokumen/advokat/2/kta-rahasia.pdf',
            'dokumen-advokat/3/bas-rahasia.pdf',
            'dokumen/kasus/4/bukti-perkara.pdf',
            'dokumen/chat/5/lampiran-chat.pdf',
        ];

        foreach ($paths as $path) {
            Storage::disk('private')->put($path, "%PDF-1.4\nisi rahasia");

            $statusStorage = $this->get('/storage/' . $path)->getStatusCode();
            $this->assertContains($statusStorage, [403, 404]);
            $this->get('/private/' . $path)->assertNotFound();
            $this->get('/app/private/' . $path)->assertNotFound();
        }
    }

    public function test_matriks_otorisasi_dokumen_verifikasi_advokat_pada_rute_advokat_dan_admin(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        [$advokatPemilik, , $dokumen, $path] = $this->buatAdvokatDenganDokumen();
        [$advokatLain] = $this->buatAdvokatDenganDokumen(['nama' => 'Advokat Lain']);
        [$advokatNonaktif, , $dokumenNonaktif] = $this->buatAdvokatDenganDokumen(['status_akun' => 'nonaktif']);
        $warga = $this->buatPengguna('masyarakat');
        $admin = $this->buatPengguna('admin');
        $adminNonaktif = $this->buatPengguna('admin', ['status_akun' => 'nonaktif']);

        // 1. Rute preview milik advokat (/advokat/dokumen/{id}/preview)
        $this->get(route('advokat.dokumen.preview', $dokumen->id))->assertRedirect(route('login'));
        $this->actingAs($warga)->get(route('advokat.dokumen.preview', $dokumen->id))->assertForbidden();
        $this->actingAs($admin)->get(route('advokat.dokumen.preview', $dokumen->id))->assertForbidden();
        $this->actingAs($advokatLain)->get(route('advokat.dokumen.preview', $dokumen->id))->assertForbidden();

        $this->actingAs($advokatNonaktif)->get(route('advokat.dokumen.preview', $dokumenNonaktif->id))->assertRedirect(route('login'));
        $this->assertGuest();

        $resOwner = $this->actingAs($advokatPemilik)
            ->get(route('advokat.dokumen.preview', $dokumen->id));
        $resOwner->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('private', strtolower((string) $resOwner->headers->get('Cache-Control')));
        $this->assertStringContainsString('no-store', strtolower((string) $resOwner->headers->get('Cache-Control')));
        $this->assertStringStartsWith('inline;', (string) $resOwner->headers->get('Content-Disposition'));

        // ID dokumen tidak ada -> 404
        $this->actingAs($advokatPemilik)->get(route('advokat.dokumen.preview', 999999))->assertNotFound();

        // 2. Rute admin preview & unduh dokumen advokat (/admin/dokumen-advokat/{id}/...)
        auth()->logout();
        $this->get(route('admin.dokumen.preview', $dokumen->id))->assertRedirect(route('login'));
        $this->get(route('admin.dokumen.unduh', $dokumen->id))->assertRedirect(route('login'));
        $this->actingAs($warga)->get(route('admin.dokumen.preview', $dokumen->id))->assertForbidden();
        $this->actingAs($advokatPemilik)->get(route('admin.dokumen.preview', $dokumen->id))->assertForbidden();
        $this->actingAs($advokatPemilik)->get(route('admin.dokumen.unduh', $dokumen->id))->assertForbidden();
        $this->actingAs($adminNonaktif)->get(route('admin.dokumen.preview', $dokumen->id))->assertRedirect(route('login'));
        $this->assertGuest();

        $resAdminPreview = $this->actingAs($admin)->get(route('admin.dokumen.preview', $dokumen->id));
        $resAdminPreview->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('private', strtolower((string) $resAdminPreview->headers->get('Cache-Control')));
        $this->assertStringContainsString('no-store', strtolower((string) $resAdminPreview->headers->get('Cache-Control')));
        $this->assertStringStartsWith('inline;', (string) $resAdminPreview->headers->get('Content-Disposition'));

        $resAdminUnduh = $this->actingAs($admin)->get(route('admin.dokumen.unduh', $dokumen->id));
        $resAdminUnduh->assertOk();
        $this->assertStringStartsWith('attachment;', (string) $resAdminUnduh->headers->get('Content-Disposition'));

        // 3. Jika file fisik dihapus -> 404 pada preview & flash error pada unduh
        Storage::disk('private')->delete($path);
        $this->actingAs($advokatPemilik)->get(route('advokat.dokumen.preview', $dokumen->id))->assertNotFound();
        $this->actingAs($admin)->get(route('admin.dokumen.preview', $dokumen->id))->assertNotFound();
        $this->actingAs($admin)
            ->from(route('admin.verifikasi.index'))
            ->get(route('admin.dokumen.unduh', $dokumen->id))
            ->assertRedirect(route('admin.verifikasi.index'))
            ->assertSessionHas('error');
    }

    public function test_matriks_otorisasi_dokumen_ekonomi_pro_bono_dan_penanganan_file_dihapus(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $wargaPemilik = $this->buatPengguna('masyarakat', ['status_ekonomi' => 'pending']);
        $wargaLain = $this->buatPengguna('masyarakat');
        $advokat = $this->buatPengguna('advokat');
        $admin = $this->buatPengguna('admin');
        $adminNonaktif = $this->buatPengguna('admin', ['status_akun' => 'nonaktif']);

        $path = "verifikasi-ekonomi/{$wargaPemilik->id}/sktm-uji.pdf";
        Storage::disk('local')->put($path, "%PDF-1.4\nsktm warga");

        $verifikasi = VerifikasiEkonomi::create([
            'user_id' => $wargaPemilik->id,
            'dokumen' => $path,
            'status'  => 'pending',
        ]);

        // Tamu & admin nonaktif ditolak ke login
        $this->get(route('admin.verifikasi-probono.dokumen', $verifikasi->id))->assertRedirect(route('login'));
        $this->get(route('admin.verifikasi-probono.unduh', $verifikasi->id))->assertRedirect(route('login'));
        $this->actingAs($adminNonaktif)->get(route('admin.verifikasi-probono.dokumen', $verifikasi->id))->assertRedirect(route('login'));
        $this->assertGuest();

        // Masyarakat (termasuk pemilik berkas) & advokat ditolak 403 dari endpoint admin dokumen ekonomi
        foreach ([$wargaPemilik, $wargaLain, $advokat] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get(route('admin.verifikasi-probono.dokumen', $verifikasi->id))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.verifikasi-probono.unduh', $verifikasi->id))->assertForbidden();
        }

        // Admin aktif dapat preview dan unduh dengan header keamanan privat
        $resPreview = $this->actingAs($admin)->get(route('admin.verifikasi-probono.dokumen', $verifikasi->id));
        $resPreview->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', strtolower((string) $resPreview->headers->get('Cache-Control')));
        $this->assertStringStartsWith('inline;', (string) $resPreview->headers->get('Content-Disposition'));

        $resUnduh = $this->actingAs($admin)->get(route('admin.verifikasi-probono.unduh', $verifikasi->id));
        $resUnduh->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('attachment;', (string) $resUnduh->headers->get('Content-Disposition'));

        // File tidak ditemukan setelah dihapus -> 404 pada preview, redirect error pada unduh
        Storage::disk('local')->delete($path);
        $this->actingAs($admin)->get(route('admin.verifikasi-probono.dokumen', $verifikasi->id))->assertNotFound();
        $this->actingAs($admin)
            ->from(route('admin.verifikasi-probono.show', $verifikasi->id))
            ->get(route('admin.verifikasi-probono.unduh', $verifikasi->id))
            ->assertRedirect(route('admin.verifikasi-probono.show', $verifikasi->id))
            ->assertSessionHas('error');
    }

    public function test_matriks_otorisasi_lampiran_kasus_dan_lampiran_chat_termasuk_pemisahan_role_admin(): void
    {
        Storage::fake('private');
        Storage::fake('local');

        $bidang = BidangHukum::create(['nama' => 'Hukum Keluarga']);
        $wargaPemilik = $this->buatPengguna('masyarakat', ['nama' => 'Warga Pemilik']);
        $wargaLain = $this->buatPengguna('masyarakat', ['nama' => 'Warga Lain']);
        $wargaNonaktif = $this->buatPengguna('masyarakat', ['status_akun' => 'nonaktif']);
        $advokatTertuju = $this->buatPengguna('advokat', ['nama' => 'Advokat Tertuju, S.H.']);
        $advokatLain = $this->buatPengguna('advokat', ['nama' => 'Advokat Lain, S.H.']);
        $admin = $this->buatPengguna('admin');

        $kasusPath = "dokumen/kasus/{$wargaPemilik->id}/akta.pdf";
        Storage::disk('private')->put($kasusPath, "%PDF-1.4\nakta kasus privat");

        $konsultasi = Konsultasi::create([
            'masyarakat_id' => $wargaPemilik->id,
            'advokat_id'    => $advokatTertuju->id,
            'bidang_id'     => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif'         => 150000,
            'judul'         => 'Uji Akses Lampiran',
            'kronologi'     => 'Kronologi lengkap perkara keluarga untuk pengujian matriks akses lampiran.',
            'lampiran'      => [[
                'nama_asli' => 'akta.pdf',
                'path'      => $kasusPath,
                'ukuran'    => 24,
                'ekstensi'  => 'pdf',
            ]],
            'status'        => Konsultasi::STATUS_BERLANGSUNG,
        ]);

        $chatPath = "dokumen/chat/{$konsultasi->id}/bukti-chat.pdf";
        Storage::disk('private')->put($chatPath, "%PDF-1.4\nbukti chat privat");
        $pesan = PesanKonsultasi::create([
            'konsultasi_id' => $konsultasi->id,
            'pengirim_id'   => $wargaPemilik->id,
            'isi'           => 'Terlampir bukti chat.',
            'lampiran'      => $chatPath,
        ]);

        // Konsultasi kedua milik pengguna lain untuk menguji IDOR silang pesanId
        $konsultasiLain = Konsultasi::create([
            'masyarakat_id' => $wargaLain->id,
            'advokat_id'    => $advokatLain->id,
            'bidang_id'     => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif'         => 150000,
            'judul'         => 'Konsultasi Lain',
            'kronologi'     => 'Kronologi konsultasi pihak lain untuk uji IDOR parameter pesan.',
            'status'        => Konsultasi::STATUS_BERLANGSUNG,
        ]);
        $pesanLain = PesanKonsultasi::create([
            'konsultasi_id' => $konsultasiLain->id,
            'pengirim_id'   => $wargaLain->id,
            'isi'           => 'Lampiran rahasia lain.',
            'lampiran'      => "dokumen/chat/{$konsultasiLain->id}/rahasia.pdf",
        ]);

        // Tamu & akun nonaktif ditolak ke login
        $this->get(route('konsultasi.lampiran.unduh', [$konsultasi->id, 0]))->assertRedirect(route('login'));
        $this->get(route('konsultasi.chat.lampiran', [$konsultasi->id, $pesan->id]))->assertRedirect(route('login'));
        $this->actingAs($wargaNonaktif)->get(route('konsultasi.lampiran.unduh', [$konsultasi->id, 0]))->assertRedirect(route('login'));
        $this->assertGuest();

        // Lampiran kasus (KonsultasiPolicy::view) mengizinkan pemilik, advokat tertuju, dan admin
        foreach ([$wargaPemilik, $advokatTertuju, $admin] as $berhak) {
            $this->actingAs($berhak)
                ->get(route('konsultasi.lampiran.unduh', [$konsultasi->id, 0]))
                ->assertOk();
        }
        foreach ([$wargaLain, $advokatLain] as $tanpaHak) {
            $this->actingAs($tanpaHak)
                ->get(route('konsultasi.lampiran.unduh', [$konsultasi->id, 0]))
                ->assertForbidden();
        }

        // Lampiran pesan chat (KonsultasiPolicy::chat) mengizinkan hanya masyarakat pemilik & advokat tertuju (admin ditolak 403)
        foreach ([$wargaPemilik, $advokatTertuju] as $peserta) {
            $this->actingAs($peserta)
                ->get(route('konsultasi.chat.lampiran', [$konsultasi->id, $pesan->id]))
                ->assertOk();
        }
        foreach ([$wargaLain, $advokatLain, $admin] as $bukanPeserta) {
            $this->actingAs($bukanPeserta)
                ->get(route('konsultasi.chat.lampiran', [$konsultasi->id, $pesan->id]))
                ->assertForbidden();
        }

        // Cross-consultation IDOR parameter pesanId -> 404
        $this->actingAs($wargaPemilik)
            ->get(route('konsultasi.chat.lampiran', [$konsultasi->id, $pesanLain->id]))
            ->assertNotFound();
    }
}
