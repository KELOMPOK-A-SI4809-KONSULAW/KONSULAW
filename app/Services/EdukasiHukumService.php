<?php

namespace App\Services;

use App\Models\BidangHukum;
use App\Models\KamusHukum;
use App\Models\Peraturan;
use App\Support\RingkasanPeraturanPdf;
use Database\Seeders\EdukasiHukumSeeder;
use Illuminate\Http\UploadedFile;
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
     * @return array<string, mixed>
     */
    public function ambilDataPublik(?string $kataKunci, ?string $bidangFilter, ?string $kategori, ?string $huruf): array
    {
        $kataKunci = trim((string) $kataKunci);
        $bidangFilter = trim((string) $bidangFilter);
        if ($bidangFilter === 'semua') {
            $bidangFilter = '';
        }

        $kategori = in_array($kategori, ['semua', 'kamus', 'peraturan'], true) ? $kategori : 'semua';
        $huruf = strtoupper(trim((string) $huruf));
        if (! preg_match('/^[A-Z]$/', $huruf)) {
            $huruf = '';
        }

        $bidangList = $this->ambilDaftarBidang();

        if ($this->gunakanDatabaseUntukPublik()) {
            $totalKamus = KamusHukum::query()->count();
            $totalPeraturan = Peraturan::query()->count();

            $kamusQuery = KamusHukum::query()
                ->with('bidangHukum')
                ->cari($kataKunci)
                ->orderBy('istilah');

            if ($bidangFilter !== '') {
                $kamusQuery->whereHas('bidangHukum', function ($q) use ($bidangFilter) {
                    $q->where('nama', $bidangFilter)->orWhere('bidang_hukum.id', $bidangFilter);
                });
            }

            if ($huruf !== '') {
                $kamusQuery->where('istilah', 'like', $huruf . '%');
            }

            $kamusList = $kamusQuery->get()->map(fn (KamusHukum $k) => (object) [
                'id' => $k->id,
                'istilah' => $k->istilah,
                'arti_awam' => $k->arti_awam,
                'contoh' => $k->contoh,
                'bidang_nama' => $k->bidangHukum?->nama ?? 'Umum',
                'updated_at' => $k->updated_at,
            ]);

            $peraturanQuery = Peraturan::query()
                ->with('bidangHukum')
                ->cari($kataKunci)
                ->orderBy('nomor_tahun');

            if ($bidangFilter !== '') {
                $peraturanQuery->whereHas('bidangHukum', function ($q) use ($bidangFilter) {
                    $q->where('nama', $bidangFilter)->orWhere('bidang_hukum.id', $bidangFilter);
                });
            }

            $peraturanList = $peraturanQuery->get()->map(fn (Peraturan $p) => (object) [
                'id' => $p->id,
                'judul' => $p->judul,
                'nomor_tahun' => $p->nomor_tahun,
                'ringkasan_awam' => $p->ringkasan_awam,
                'bidang_nama' => $p->bidangHukum?->nama ?? 'Umum',
                'file_pdf_path' => $p->file_pdf_path,
                'punya_pdf_upload' => $p->file_pdf_path && Storage::disk('public')->exists($p->file_pdf_path),
                'updated_at' => $p->updated_at,
            ]);

            $hurufTersedia = KamusHukum::query()
                ->orderBy('istilah')
                ->pluck('istilah')
                ->map(fn (string $istilah) => strtoupper(mb_substr(trim($istilah), 0, 1)))
                ->filter(fn (string $c) => preg_match('/^[A-Z]$/', $c) === 1)
                ->unique()
                ->values();
        } else {
            $allKamus = collect(EdukasiHukumSeeder::defaultKamus())->map(fn (array $item) => (object) [
                'id' => $item['id'],
                'istilah' => $item['istilah'],
                'arti_awam' => $item['arti_awam'],
                'contoh' => $item['contoh'],
                'bidang_nama' => $item['bidang'],
                'updated_at' => null,
            ]);

            $allPeraturan = collect(EdukasiHukumSeeder::defaultPeraturan())->map(fn (array $item) => (object) [
                'id' => $item['id'],
                'judul' => $item['judul'],
                'nomor_tahun' => $item['nomor_tahun'],
                'ringkasan_awam' => $item['ringkasan_awam'],
                'bidang_nama' => $item['bidang'],
                'file_pdf_path' => $item['file_pdf_path'],
                'punya_pdf_upload' => false,
                'updated_at' => null,
            ]);

            $totalKamus = $allKamus->count();
            $totalPeraturan = $allPeraturan->count();

            $hurufTersedia = $allKamus
                ->map(fn ($item) => strtoupper(mb_substr(trim($item->istilah), 0, 1)))
                ->filter(fn (string $c) => preg_match('/^[A-Z]$/', $c) === 1)
                ->unique()
                ->sort()
                ->values();

            $kamusList = $allKamus
                ->filter(function ($item) use ($kataKunci, $bidangFilter, $huruf) {
                    if ($bidangFilter !== '' && mb_strtolower($item->bidang_nama) !== mb_strtolower($bidangFilter)) {
                        return false;
                    }
                    if ($huruf !== '' && strtoupper(mb_substr(trim($item->istilah), 0, 1)) !== $huruf) {
                        return false;
                    }
                    if ($kataKunci !== '') {
                        $haystack = $item->istilah . ' ' . $item->arti_awam . ' ' . ($item->contoh ?? '') . ' ' . $item->bidang_nama;

                        return mb_stripos($haystack, $kataKunci) !== false;
                    }

                    return true;
                })
                ->sortBy('istilah')
                ->values();

            $peraturanList = $allPeraturan
                ->filter(function ($item) use ($kataKunci, $bidangFilter) {
                    if ($bidangFilter !== '' && mb_strtolower($item->bidang_nama) !== mb_strtolower($bidangFilter)) {
                        return false;
                    }
                    if ($kataKunci !== '') {
                        $haystack = $item->nomor_tahun . ' ' . $item->judul . ' ' . $item->ringkasan_awam . ' ' . $item->bidang_nama;

                        return mb_stripos($haystack, $kataKunci) !== false;
                    }

                    return true;
                })
                ->values();
        }

        // Kelompokkan direktori peraturan per Bidang Hukum (sesuai deskripsi LAW-16)
        $peraturanPerBidang = $peraturanList->groupBy('bidang_nama')->sortKeys();

        return [
            'kataKunci' => $kataKunci,
            'bidangFilter' => $bidangFilter,
            'kategori' => $kategori,
            'huruf' => $huruf,
            'bidangList' => $bidangList,
            'kamusList' => $kamusList,
            'peraturanList' => $peraturanList,
            'peraturanPerBidang' => $peraturanPerBidang,
            'hurufTersedia' => $hurufTersedia,
            'totalKamus' => $totalKamus,
            'totalPeraturan' => $totalPeraturan,
            'totalBidang' => $bidangList->count(),
        ];
    }

    /**
     * Menyiapkan konten PDF dan nama berkas yang aman untuk dilihat (inline) atau diunduh (attachment).
     *
     * @return array{filename: string, content: string, path: ?string}|null
     */
    public function siapkanDokumenPdf(int $id): ?array
    {
        $peraturan = null;

        if ($this->gunakanDatabaseUntukPublik()) {
            $model = Peraturan::query()->with('bidangHukum')->find($id);
            if (! $model) {
                return null;
            }

            $peraturan = (object) [
                'id' => $model->id,
                'nomor_tahun' => $model->nomor_tahun,
                'judul' => $model->judul,
                'bidang_nama' => $model->bidangHukum?->nama ?? 'Umum',
                'ringkasan_awam' => $model->ringkasan_awam,
                'file_pdf_path' => $model->file_pdf_path,
                'updated_at' => $model->updated_at,
            ];
        } else {
            $item = collect(EdukasiHukumSeeder::defaultPeraturan())->firstWhere('id', $id);
            if (! $item) {
                return null;
            }

            $peraturan = (object) [
                'id' => $item['id'],
                'nomor_tahun' => $item['nomor_tahun'],
                'judul' => $item['judul'],
                'bidang_nama' => $item['bidang'],
                'ringkasan_awam' => $item['ringkasan_awam'],
                'file_pdf_path' => $item['file_pdf_path'],
                'updated_at' => null,
            ];
        }

        $slug = Str::slug($peraturan->nomor_tahun . '-' . Str::limit($peraturan->judul, 45, ''));
        $filename = ($slug !== '' ? $slug : 'peraturan-' . $peraturan->id) . '.pdf';

        // Prioritas 1: File PDF yang diunggah Admin (LAW-17) pada disk public
        if ($peraturan->file_pdf_path && Storage::disk('public')->exists($peraturan->file_pdf_path)) {
            return [
                'filename' => $filename,
                'content' => Storage::disk('public')->get($peraturan->file_pdf_path),
                'path' => Storage::disk('public')->path($peraturan->file_pdf_path),
            ];
        }

        // Prioritas 2: Ringkasan PDF peraturan yang digenerasi dinamis agar tombol Lihat/Unduh PDF selalu valid
        $tanggal = $peraturan->updated_at?->format('d/m/Y');
        $pdfBytes = RingkasanPeraturanPdf::generate(
            $peraturan->nomor_tahun,
            $peraturan->judul,
            $peraturan->bidang_nama,
            $peraturan->ringkasan_awam,
            $tanggal
        );

        return [
            'filename' => $filename,
            'content' => $pdfBytes,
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
}
