<?php

namespace Tests\Feature;

use App\Models\BidangHukum;
use App\Models\Konsultasi;
use App\Models\ProfilAdvokat;
use App\Models\Ulasan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PerformaDanQaHalamanTest extends TestCase
{
    use RefreshDatabase;

    private function seedDataAdvokat(int $jumlah = 15): void
    {
        $bidang = BidangHukum::firstOrCreate(['nama' => 'Hukum Pertanahan']);
        $wilayah = Wilayah::firstOrCreate(['nama' => 'Kota Bandung', 'tingkat' => 'kabupaten_kota']);
        $warga = User::factory()->create([
            'nama' => 'Warga Penguji',
            'role' => 'masyarakat',
            'status_akun' => 'aktif',
        ]);

        for ($i = 1; $i <= $jumlah; $i++) {
            $advokat = User::factory()->create([
                'nama' => "Advokat Penguji {$i} SH",
                'role' => 'advokat',
                'status_akun' => 'aktif',
                'wilayah_id' => $wilayah->id,
                'foto_profil' => "profil/advokat-{$i}.jpg",
            ]);

            $profil = ProfilAdvokat::create([
                'user_id' => $advokat->id,
                'tarif_konsultasi' => 150000 + ($i * 10000),
                'kuota_probono' => 3,
                'kuota_terpakai' => 1,
                'tersedia' => true,
                'status_verifikasi' => 'terverifikasi',
                'biografi' => "Advokat berpengalaman menangani sengketa tanah dan waris ke-{$i}.",
            ]);
            $profil->bidangHukum()->attach($bidang->id);
            $profil->wilayahPraktik()->attach($wilayah->id);

            $konsultasi = Konsultasi::create([
                'masyarakat_id' => $warga->id,
                'advokat_id' => $advokat->id,
                'bidang_id' => $bidang->id,
                'jenis_layanan' => 'pro_bono',
                'tarif' => 0,
                'judul' => "Kasus Uji {$i}",
                'kronologi' => 'Kronologi singkat untuk pengujian performa dan agregasi ulasan.',
                'status' => 'selesai',
            ]);

            Ulasan::create([
                'konsultasi_id' => $konsultasi->id,
                'masyarakat_id' => $warga->id,
                'advokat_id' => $advokat->id,
                'rating' => 5,
                'komentar' => 'Sangat membantu dan responsif.',
                'status_moderasi' => 'disetujui',
            ]);
        }
    }

    public function test_beranda_memuat_dibawah_3_detik_dan_bebas_n_plus_1_query(): void
    {
        $this->seedDataAdvokat(15);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $mulai = microtime(true);

        $response = $this->get(route('home'));

        $durasiMs = (microtime(true) - $mulai) * 1000;
        $jumlahQuery = count(DB::getQueryLog());
        DB::disableQueryLog();

        $response->assertOk()
            ->assertSee('width=device-width, initial-scale=1.0', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee('decoding="async"', false)
            ->assertSee('min-h-[44px]', false);

        // NFR-02: Waktu muat beranda harus di bawah 3 detik (3000 ms)
        $this->assertLessThan(3000, $durasiMs, "Waktu muat beranda melebihi 3 detik: {$durasiMs} ms");

        // Bebas N+1 query: meskipun ada 15 advokat + ulasan, total query tetap konstan (<= 12)
        $this->assertLessThanOrEqual(12, $jumlahQuery, "Terdeteksi potensi N+1 query pada beranda: {$jumlahQuery} query");
    }

    public function test_pencarian_direktori_memuat_dibawah_3_detik_dan_bebas_n_plus_1_query(): void
    {
        $this->seedDataAdvokat(15);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $mulai = microtime(true);

        $response = $this->get(route('advokat.index', [
            'q' => 'sengketa tanah',
            'pro_bono' => 1,
            'urutkan' => 'tarif_terendah',
        ]));

        $durasiMs = (microtime(true) - $mulai) * 1000;
        $jumlahQuery = count(DB::getQueryLog());
        DB::disableQueryLog();

        $response->assertOk()
            ->assertSee('Advokat Penguji 1 SH')
            ->assertSee('loading="lazy"', false)
            ->assertSee('decoding="async"', false);

        // NFR-02 & NFR-06: Waktu muat halaman pencarian harus di bawah 3 detik (3000 ms)
        $this->assertLessThan(3000, $durasiMs, "Waktu muat pencarian melebihi 3 detik: {$durasiMs} ms");

        // Bebas N+1 query: query konstan meski banyak advokat & ulasan
        $this->assertLessThanOrEqual(15, $jumlahQuery, "Terdeteksi potensi N+1 query pada pencarian: {$jumlahQuery} query");
    }
}
