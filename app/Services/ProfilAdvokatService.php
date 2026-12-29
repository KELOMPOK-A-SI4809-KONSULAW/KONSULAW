<?php

namespace App\Services;

use App\Models\BidangHukum;
use App\Models\DokumenAdvokat;
use App\Models\ProfilAdvokat;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProfilAdvokatService
{
    /**
     * Menyelaraskan atribut tersedia dan ketersediaan pada model ProfilAdvokat sebelum disimpan.
     */
    public function sinkronkanKetersediaan(ProfilAdvokat $profil): void
    {
        $dirtyTersedia = $profil->isDirty('tersedia');
        $dirtyKetersediaan = $profil->isDirty('ketersediaan');
        $attrs = $profil->getAttributes();

        $nilai = $this->tentukanNilaiKetersediaan(
            $dirtyTersedia,
            $dirtyKetersediaan,
            $attrs['tersedia'] ?? null,
            $attrs['ketersediaan'] ?? null
        );

        if ($nilai === null) {
            return;
        }

        $profil->setAttribute('tersedia', $nilai);
        $profil->setAttribute('ketersediaan', $nilai);
    }

    /**
     * Menghitung persentase kelengkapan profil advokat berdasarkan 4 komponen wajib (0-100).
     */
    public function hitungPersentaseKelengkapan(ProfilAdvokat $profil): int
    {
        $skor = 0;
        if ($this->lengkapInfoPribadi($profil)) {
            $skor += 25;
        }
        if ($this->lengkapDataProfesional($profil)) {
            $skor += 25;
        }
        if ($this->lengkapBidangWilayah($profil)) {
            $skor += 25;
        }
        if ($this->lengkapDokumen($profil)) {
            $skor += 25;
        }

        return $skor;
    }

    /**
     * Mengambil profil advokat milik pengguna atau membuat profil awal jika belum tersedia.
     */
    public function dapatkanAtauBuatProfil(User $user): ProfilAdvokat
    {
        if ($user->profilAdvokat) {
            return $user->profilAdvokat;
        }

        return ProfilAdvokat::firstOrCreate(
            ['user_id' => $user->id],
            [
                'status_verifikasi' => ProfilAdvokat::STATUS_BELUM_DIAJUKAN,
                'tersedia' => true,
                'ketersediaan' => true,
                'kuota_probono' => 0,
                'kuota_terpakai' => 0,
                'tarif_konsultasi' => 0,
            ]
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function dataHalamanProfil(User $user, string $tabAktif, ProfileService $profileService): array
    {
        $profil = $this->dapatkanAtauBuatProfil($user);
        $profil->load(['bidangHukum', 'wilayahPraktik', 'dokumen', 'ulasan.masyarakat']);

        return [
            'user' => $user,
            'profil' => $profil,
            'persen' => $profil->persentaseKelengkapan(),
            'daftarBidang' => BidangHukum::orderBy('nama')->get(),
            'selectedBidangIds' => $profil->bidangHukum->pluck('id')->all(),
            'daftarWilayah' => $profileService->daftarWilayahAktif(),
            'selectedWilayahIds' => $profil->wilayahPraktik->pluck('id')->all(),
            'dokumenMap' => $profil->dokumen->keyBy('jenis'),
            'ratingAvg' => $profil->ulasan->avg('rating'),
            'jumlahUlasan' => $profil->ulasan->count(),
            'tabAktif' => $tabAktif,
        ];
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function simpanDataProfesional(User $user, array $validated): bool
    {
        $profil = $user->profilAdvokat;
        $noKta = trim((string) ($validated['no_kta'] ?? ''));
        $noBas = trim((string) ($validated['no_bas'] ?? ''));
        $biografi = isset($validated['biografi']) && trim((string) $validated['biografi']) !== ''
            ? trim((string) $validated['biografi'])
            : null;
        $namaOrganisasi = isset($validated['nama_organisasi']) && trim((string) $validated['nama_organisasi']) !== ''
            ? trim((string) $validated['nama_organisasi'])
            : null;
        $kredensialBerubah = $profil
            && $profil->isTerverifikasi()
            && ($profil->no_kta !== $noKta || $profil->no_bas !== $noBas);

        $payload = [
            'no_kta' => $noKta,
            'no_lisensi' => $noKta,
            'no_bas' => $noBas,
            'pengalaman' => max(0, (int) ($validated['pengalaman'] ?? 0)) . ' tahun',
            'biografi' => $biografi,
            'nama_organisasi' => $namaOrganisasi,
        ];

        if ($kredensialBerubah) {
            $payload['status_verifikasi'] = ProfilAdvokat::STATUS_PENDING;
            $payload['diajukan_pada'] = now();
            $payload['catatan_verifikasi'] = null;
        }

        $user->profilAdvokat()->updateOrCreate(['user_id' => $user->id], $payload);

        return $kredensialBerubah;
    }

    /**
     * @param array<int, int|string> $bidangIds
     * @param array<int, int|string> $wilayahIds
     */
    public function simpanBidangWilayah(User $user, array $bidangIds, array $wilayahIds): void
    {
        $profil = $this->dapatkanAtauBuatProfil($user);
        $profil->bidangHukum()->sync($bidangIds);
        $profil->wilayahPraktik()->sync($wilayahIds);
    }

    /**
     * @return array{jenis: string}
     */
    public function validasiUploadDokumen(Request $request): array
    {
        $validated = $request->validate([
            'jenis' => ['required', 'in:KTA,BAS,Ijazah'],
            'file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'mimetypes:application/pdf,image/jpeg,image/png',
                'max:5120',
            ],
        ], [
            'jenis.required' => 'Jenis dokumen wajib dipilih (KTA, BAS, atau Ijazah).',
            'jenis.in' => 'Jenis dokumen tidak valid. Pilih KTA, BAS, atau Ijazah.',
            'file.required' => 'Berkas dokumen wajib dipilih sebelum mengunggah.',
            'file.file' => 'Unggahan harus berupa berkas yang valid.',
            'file.mimes' => 'Format berkas tidak didukung. Unggah berkas berformat PDF, JPG, atau PNG.',
            'file.mimetypes' => 'Tipe berkas tidak valid. Pastikan berkas asli berformat PDF, JPG, atau PNG.',
            'file.max' => 'Ukuran berkas melebihi 5 MB. Kompres atau pilih berkas yang lebih kecil.',
        ]);

        return ['jenis' => (string) $validated['jenis']];
    }

    /**
     * @return array{path: string, headers: array<string, string>}
     */
    public function siapkanPreviewDokumen(int $dokumenId, int $userId): array
    {
        $dokumen = DokumenAdvokat::with('profilAdvokat')->findOrFail($dokumenId);

        if (! $dokumen->profilAdvokat || $dokumen->profilAdvokat->user_id !== $userId) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses dokumen ini.');
        }

        $disk = Storage::disk('private');
        if (! $disk->exists($dokumen->file)) {
            abort(404, 'Berkas dokumen tidak ditemukan di penyimpanan server.');
        }

        $fullPath = $disk->path($dokumen->file);
        $mimeType = $disk->mimeType($dokumen->file) ?: 'application/octet-stream';
        $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
        $filename = "Dokumen_{$dokumen->jenis}" . ($ext ? ".{$ext}" : '');

        return [
            'path' => $fullPath,
            'headers' => [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
        ];
    }

    /**
     * Menyimpan dokumen legalitas advokat ke disk privat dan mereset status jika sebelumnya terverifikasi.
     */
    public function simpanDokumenVerifikasi(
        User $user,
        ProfilAdvokat $profil,
        string $jenis,
        UploadedFile $file
    ): ?bool {
        $newPath = $file->store('dokumen/advokat/' . $user->id, 'private');
        if (! $newPath) {
            return null;
        }

        $existing = DokumenAdvokat::where('profil_advokat_id', $profil->id)
            ->where('jenis', $jenis)
            ->first();
        $oldPath = $existing?->file;
        $wasTerverifikasi = $profil->isTerverifikasi();

        DB::transaction(function () use ($profil, $jenis, $newPath, $wasTerverifikasi): void {
            DokumenAdvokat::updateOrCreate(
                ['profil_advokat_id' => $profil->id, 'jenis' => $jenis],
                ['file' => $newPath, 'status' => 'pending', 'catatan_admin' => null]
            );

            if ($wasTerverifikasi) {
                $profil->update([
                    'status_verifikasi' => ProfilAdvokat::STATUS_PENDING,
                    'diajukan_pada' => now(),
                    'catatan_verifikasi' => null,
                ]);
            }
        });

        if ($oldPath && $oldPath !== $newPath && Storage::disk('private')->exists($oldPath)) {
            Storage::disk('private')->delete($oldPath);
        }

        return $wasTerverifikasi;
    }

    /**
     * Mengirimkan pengajuan verifikasi profil advokat ke antrean pemeriksaan admin.
     */
    public function kirimUntukVerifikasi(ProfilAdvokat $profil): void
    {
        DB::transaction(function () use ($profil): void {
            $profil->update([
                'status_verifikasi' => ProfilAdvokat::STATUS_PENDING,
                'diajukan_pada' => now(),
                'catatan_verifikasi' => null,
            ]);

            DokumenAdvokat::where('profil_advokat_id', $profil->id)
                ->where('status', 'tidak_valid')
                ->update([
                    'status' => 'pending',
                    'catatan_admin' => null,
                ]);
        });
    }

    /**
     * Memperbarui tarif konsultasi reguler dan status ketersediaan layanan advokat.
     */
    public function simpanTarifKetersediaan(User $user, int $tarif, bool $ketersediaan): void
    {
        $user->profilAdvokat()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'tarif_konsultasi' => $tarif,
                'tersedia' => $ketersediaan,
                'ketersediaan' => $ketersediaan,
            ]
        );
    }

    public function simpanKuotaDariRequest(Request $request): ?int
    {
        $validated = $request->validate([
            'kuota_probono' => ['required', 'integer', 'min:0', 'max:100'],
        ], [
            'kuota_probono.required' => 'Kuota pro bono wajib diisi.',
            'kuota_probono.integer' => 'Kuota harus berupa angka bulat.',
            'kuota_probono.min' => 'Total kuota pro bono minimal 0.',
            'kuota_probono.max' => 'Kuota maksimal 100 kasus per bulan.',
        ]);

        return $this->perbaruiKuotaProBono(
            $request->user(),
            (int) $validated['kuota_probono']
        );
    }

    /**
     * Memperbarui batas kuota pro bono bulanan; mengembalikan jumlah terpakai jika kuota baru tidak valid.
     */
    public function perbaruiKuotaProBono(User $user, int $kuotaBaru): ?int
    {
        $terpakai = max(0, (int) ($user->profilAdvokat?->kuota_terpakai ?? 0));
        if ($kuotaBaru < 0 || $kuotaBaru < $terpakai) {
            return $terpakai;
        }

        $user->profilAdvokat()->updateOrCreate(
            ['user_id' => $user->id],
            ['kuota_probono' => $kuotaBaru]
        );

        return null;
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function simpanProfilLengkap(User $user, array $validated): void
    {
        $noKta = (string) ($validated['no_kta'] ?? '');
        $biografi = (string) ($validated['biografi'] ?? '');

        $profil = $user->profilAdvokat()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'no_kta' => $noKta,
                'no_lisensi' => $noKta,
                'no_bas' => $validated['no_bas'] ?? null,
                'tahun_mulai_praktik' => $validated['tahun_mulai_praktik'] ?? null,
                'tarif_konsultasi' => $validated['tarif_konsultasi'] ?? 0,
                'biografi' => $biografi,
                'pengalaman' => $biografi,
            ]
        );

        $profil->bidangHukum()->sync($validated['bidang_hukum_ids'] ?? []);
        $profil->wilayahPraktik()->sync($validated['wilayah_ids'] ?? []);
    }

    private function tentukanNilaiKetersediaan(
        bool $dirtyTersedia,
        bool $dirtyKetersediaan,
        mixed $tersedia,
        mixed $ketersediaan
    ): ?bool {
        if ($dirtyTersedia && ! $dirtyKetersediaan) {
            return (bool) $tersedia;
        }
        if ($dirtyKetersediaan && ! $dirtyTersedia) {
            return (bool) $ketersediaan;
        }
        if ($tersedia === null && $ketersediaan !== null) {
            return (bool) $ketersediaan;
        }
        if ($ketersediaan === null && $tersedia !== null) {
            return (bool) $tersedia;
        }

        return null;
    }

    private function lengkapInfoPribadi(ProfilAdvokat $profil): bool
    {
        $user = $profil->user;

        return ! empty($user?->nama ?? $user?->name)
            && ! empty($user?->no_hp)
            && ! empty($user?->wilayah_id);
    }

    private function lengkapDataProfesional(ProfilAdvokat $profil): bool
    {
        return ! empty($profil->no_kta)
            && ! empty($profil->no_bas)
            && (! empty($profil->pengalaman) || ! empty($profil->tahun_mulai_praktik));
    }

    private function lengkapBidangWilayah(ProfilAdvokat $profil): bool
    {
        return $profil->bidangHukum()->exists()
            && $profil->wilayahPraktik()->exists();
    }

    private function lengkapDokumen(ProfilAdvokat $profil): bool
    {
        $jenisDokumen = $profil->dokumen()->pluck('jenis')->all();

        return in_array('KTA', $jenisDokumen, true)
            && in_array('BAS', $jenisDokumen, true)
            && in_array('Ijazah', $jenisDokumen, true);
    }
}
