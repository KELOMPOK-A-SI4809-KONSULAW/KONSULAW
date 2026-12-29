<?php

namespace App\Services;

use App\Models\BidangHukum;
use App\Models\KamusHukum;
use App\Models\Peraturan;
use App\Support\RingkasanPeraturanPdf;
use Database\Seeders\EdukasiHukumSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class EdukasiHukumService
{
    /**
     * Memeriksa apakah tabel edukasi (kamus_hukum & peraturan) sudah tersedia di database.
     */
    public function tabelTersedia(): bool
    {
        try {
            DB::connection()->getPdo();

            return Schema::hasTable('kamus_hukum') && Schema::hasTable('peraturan');
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Menentukan apakah tampilan publik harus menggunakan data database atau fallback bawaan.
     * Di lingkungan testing (PHPUnit), selalu menggunakan database agar empty state dapat diuji.
     */
    public function gunakanDatabaseUntukPublik(): bool
    {
        if (! $this->tabelTersedia()) {
            return false;
        }

        if (app()->runningUnitTests()) {
            return true;
        }

        try {
            return KamusHukum::query()->exists() || Peraturan::query()->exists();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Mengambil daftar bidang hukum untuk filter.
     *
     * @return Collection<int, object>
     */
    public function ambilDaftarBidang(): Collection
    {
        try {
            if (Schema::hasTable('bidang_hukum')) {
                $bidangDb = BidangHukum::query()->orderBy('nama')->get();
                if ($bidangDb->isNotEmpty()) {
                    return $bidangDb;
                }
            }
        } catch (Throwable) {
            // Gunakan daftar bidang default
        }

        return collect(['Pertanahan', 'Perdata', 'Ketenagakerjaan', 'Keluarga & Waris', 'Pidana', 'Bisnis & UMKM'])
            ->values()
            ->map(fn (string $nama, int $index) => (object) [
                'id' => $index + 1,
                'nama' => $nama,
            ]);
    }

    /**
     * Mengambil data lengkap halaman publik Kamus Hukum & Direktori Peraturan (LAW-16 / FR-14).
     *
     * @param  array<string, mixed>  $filter
     * @return array<string, mixed>
     */
    public function ambilDataPublik(array $filter = []): array
    {
        $kriteria = $this->normalisasiFilter($filter);
        $bidangList = $this->ambilDaftarBidang();

        $hasil = $this->gunakanDatabaseUntukPublik()
            ? $this->ambilDataDariDatabase($kriteria)
            : $this->ambilDataDariFallback($kriteria);

        return array_merge([
            'kataKunci' => $kriteria->kataKunci,
            'bidangFilter' => $kriteria->bidangFilter,
            'kategori' => $kriteria->kategori,
            'huruf' => $kriteria->huruf,
            'bidangList' => $bidangList,
            'totalBidang' => $bidangList->count(),
        ], $hasil);
    }

    /**
     * Menyiapkan konten PDF dan nama berkas yang aman untuk dilihat (inline) atau diunduh (attachment).
     *
     * @return array{filename: string, content: string, path: ?string}|null
     */
    public function siapkanDokumenPdf(int $id): ?array
    {
        $peraturan = $this->cariPeraturanPublik($id);
        if (! $peraturan) {
            return null;
        }

        $slug = Str::slug($peraturan->nomor_tahun . '-' . Str::limit($peraturan->judul, 45, ''));
        $filename = ($slug !== '' ? $slug : 'peraturan-' . $id) . '.pdf';
        $filePath = $peraturan->file_pdf_path;

        if ($filePath && Storage::disk('public')->exists($filePath)) {
            return [
                'filename' => $filename,
                'content' => Storage::disk('public')->get($filePath),
                'path' => Storage::disk('public')->path($filePath),
            ];
        }

        return [
            'filename' => $filename,
            'content' => $this->buatPdfRingkasan($peraturan, $peraturan->updated_at?->format('d/m/Y')),
            'path' => null,
        ];
    }

    /**
     * Menyimpan file PDF peraturan ke disk public dengan nama acak aman (LAW-17).
     */
    public function simpanPdfPeraturan(UploadedFile $file): string
    {
        $namaFile = Str::uuid()->toString() . '.pdf';

        return $file->storeAs('peraturan-pdf', $namaFile, 'public');
    }

    /**
     * Menghapus file PDF peraturan lama dari disk public bila tersedia.
     */
    public function hapusPdfPeraturan(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Menormalisasi parameter pencarian dan filter publik menjadi objek kriteria.
     *
     * @param  array<string, mixed>  $filter
     */
    private function normalisasiFilter(array $filter): object
    {
        $bidangFilter = trim((string) Arr::get($filter, 'bidang', ''));
        if ($bidangFilter === 'semua') {
            $bidangFilter = '';
        }

        $kategoriRaw = (string) Arr::get($filter, 'kategori', 'semua');
        $kategori = in_array($kategoriRaw, ['semua', 'kamus', 'peraturan'], true) ? $kategoriRaw : 'semua';

        $huruf = strtoupper(trim((string) Arr::get($filter, 'huruf', '')));
        if (! preg_match('/^[A-Z]$/', $huruf)) {
            $huruf = '';
        }

        return (object) [
            'kataKunci' => trim((string) Arr::get($filter, 'q', '')),
            'bidangFilter' => $bidangFilter,
            'kategori' => $kategori,
            'huruf' => $huruf,
        ];
    }

    /**
     * Mengambil daftar kamus, peraturan, dan indeks huruf publik dari database.
     *
     * @return array<string, mixed>
     */
    private function ambilDataDariDatabase(object $kriteria): array
    {
        $kamusQuery = $this->terapkanFilterQuery(KamusHukum::query(), $kriteria, 'istilah');
        if ($kriteria->huruf !== '') {
            $kamusQuery->where('istilah', 'like', $kriteria->huruf . '%');
        }

        $kamusList = $kamusQuery->get()->map(fn (KamusHukum $kamus) => $kamus->toPublikObject());
        $peraturanQuery = $this->terapkanFilterQuery(Peraturan::query(), $kriteria, 'nomor_tahun');
        $peraturanList = $peraturanQuery->get()->map(fn (Peraturan $peraturan) => $peraturan->toPublikObject());
        $istilahList = KamusHukum::query()->orderBy('istilah')->pluck('istilah');

        return [
            'kamusList' => $kamusList,
            'peraturanList' => $peraturanList,
            'peraturanPerBidang' => $peraturanList->groupBy('bidang_nama')->sortKeys(),
            'hurufTersedia' => $this->ekstrakHurufAwal($istilahList),
            'totalKamus' => KamusHukum::query()->count(),
            'totalPeraturan' => Peraturan::query()->count(),
        ];
    }

    /**
     * Menerapkan relasi bidang, pencarian kata kunci, filter bidang, dan pengurutan bersama.
     */
    private function terapkanFilterQuery(Builder $query, object $kriteria, string $kolomUrut): Builder
    {
        $bidangFilter = $kriteria->bidangFilter;

        $query->with('bidangHukum')
            ->cari($kriteria->kataKunci)
            ->orderBy($kolomUrut);

        if ($bidangFilter !== '') {
            $query->whereHas('bidangHukum', function (Builder $subQuery) use ($bidangFilter): void {
                $subQuery->where('nama', $bidangFilter)
                    ->orWhere('bidang_hukum.id', $bidangFilter);
            });
        }

        return $query;
    }

    /**
     * Mengambil data kamus dan peraturan dari data bawaan seeder ketika database belum terisi.
     *
     * @return array<string, mixed>
     */
    private function ambilDataDariFallback(object $kriteria): array
    {
        $allKamus = EdukasiHukumSeeder::defaultKamusObjects();
        $allPeraturan = EdukasiHukumSeeder::defaultPeraturanObjects();
        $peraturanList = EdukasiHukumSeeder::saringPeraturanFallback($kriteria);

        return [
            'kamusList' => EdukasiHukumSeeder::saringKamusFallback($kriteria),
            'peraturanList' => $peraturanList,
            'peraturanPerBidang' => $peraturanList->groupBy('bidang_nama')->sortKeys(),
            'hurufTersedia' => $this->ekstrakHurufAwal($allKamus->pluck('istilah')),
            'totalKamus' => $allKamus->count(),
            'totalPeraturan' => $allPeraturan->count(),
        ];
    }

    /**
     * Mengekstrak daftar huruf awal A-Z unik dan terurut dari sekumpulan istilah hukum.
     *
     * @param  iterable<int, string>  $daftarIstilah
     * @return Collection<int, string>
     */
    private function ekstrakHurufAwal(iterable $daftarIstilah): Collection
    {
        $hurufUnik = [];

        foreach ($daftarIstilah as $istilah) {
            $awal = strtoupper(mb_substr(trim((string) $istilah), 0, 1));
            if (preg_match('/^[A-Z]$/', $awal) === 1) {
                $hurufUnik[$awal] = true;
            }
        }

        ksort($hurufUnik);

        return collect(array_keys($hurufUnik));
    }

    /**
     * Mencari metadata peraturan dari database atau fallback bawaan berdasarkan ID.
     */
    private function cariPeraturanPublik(int $id): ?object
    {
        if ($this->gunakanDatabaseUntukPublik()) {
            $model = Peraturan::query()->with('bidangHukum')->find($id);

            return $model?->toPublikObject();
        }

        return EdukasiHukumSeeder::cariPeraturanFallback($id);
    }

    /**
     * Membangun konten PDF ringkasan dinamis sebagai fallback ketika PDF unggahan belum tersedia.
     */
    private function buatPdfRingkasan(object $peraturan, ?string $tanggal): string
    {
        return RingkasanPeraturanPdf::generate(
            $peraturan->nomor_tahun,
            $peraturan->judul,
            $peraturan->bidang_nama,
            $peraturan->ringkasan_awam,
            $tanggal
        );
    }
}
