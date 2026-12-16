<?php

namespace App\Services;

use App\Models\DokumenAdvokat;
use App\Models\ProfilAdvokat;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class VerifikasiAdvokatService
{
    public const JENIS_DOKUMEN_WAJIB = ['Ijazah', 'BAS', 'KTA'];

    private const DISK_KANDIDAT = ['private', 'local'];

    public function __construct(
        private readonly NotifikasiService $notifikasiService
    ) {}

    /**
     * Setujui pengajuan verifikasi advokat secara atomik.
     *
     * @throws DomainException
     */
    public function setujui(int $profilId, User $admin): ProfilAdvokat
    {
        return DB::transaction(function () use ($profilId, $admin) {
            $profil = $this->kunciPengajuanPending($profilId);
            $this->pastikanSemuaDokumenValid($profil);

            $this->catatKeputusan($profil, $admin, [
                'status_verifikasi'  => ProfilAdvokat::STATUS_TERVERIFIKASI,
                'catatan_verifikasi' => null,
                'ketersediaan'       => true,
            ]);

            $this->tandaiSemuaDokumen($profil, 'valid', 'Dokumen sah dan diverifikasi oleh Administrator pada ' . now()->translatedFormat('d F Y H:i'));
            $this->notifikasiService->kirimVerifikasiAdvokatDisetujui($profil->user);

            return $profil->fresh(['user', 'dokumen', 'diverifikasiOleh']);
        });
    }

    /**
     * Tolak pengajuan verifikasi advokat beserta alasan dan penandaan dokumen bermasalah (D3).
     *
     * @param  array{alasan: string, dokumen_bermasalah?: array<int, string>}  $detailPenolakan
     * @throws DomainException
     */
    public function tolak(int $profilId, User $admin, array $detailPenolakan): ProfilAdvokat
    {
        $alasan = $detailPenolakan['alasan'];
        $dokumenBermasalah = $detailPenolakan['dokumen_bermasalah'] ?? [];

        return DB::transaction(function () use ($profilId, $admin, $alasan, $dokumenBermasalah) {
            $profil = $this->kunciPengajuanPending($profilId);

            $this->catatKeputusan($profil, $admin, [
                'status_verifikasi'  => ProfilAdvokat::STATUS_DITOLAK,
                'catatan_verifikasi' => $alasan,
            ]);
            $this->perbaruiDokumenPenolakan($profil, $alasan, $dokumenBermasalah);
            $this->notifikasiService->kirimVerifikasiAdvokatDitolak($profil->user, $alasan);

            return $profil->fresh(['user', 'dokumen', 'diverifikasiOleh']);
        });
    }

    /**
     * Periksa apakah berkas dokumen tersedia di disk penyimpanan privat.
     */
    public function dokumenDapatDibuka(DokumenAdvokat $dokumen): bool
    {
        return $this->resolveDisk($dokumen) !== null;
    }

    /**
     * Temukan disk tempat berkas dokumen disimpan (private, fallback local untuk data lama).
     */
    public function resolveDisk(DokumenAdvokat $dokumen): ?Filesystem
    {
        if (empty($dokumen->file)) {
            return null;
        }

        foreach (self::DISK_KANDIDAT as $namaDisk) {
            $disk = Storage::disk($namaDisk);
            if ($disk->exists($dokumen->file)) {
                return $disk;
            }
        }

        return null;
    }

    /**
     * Kunci baris profil dengan lockForUpdate dan pastikan statusnya masih pending.
     *
     * @throws DomainException
     */
    private function kunciPengajuanPending(int $profilId): ProfilAdvokat
    {
        $profil = ProfilAdvokat::with(['user', 'dokumen'])
            ->lockForUpdate()
            ->findOrFail($profilId);

        if ($profil->status_verifikasi !== ProfilAdvokat::STATUS_PENDING) {
            throw new DomainException('Pengajuan ini sudah diproses.');
        }

        return $profil;
    }

    /**
     * Pastikan ketiga berkas legalitas tersedia dan dapat dibuka dari disk.
     *
     * @throws DomainException
     */
    private function pastikanSemuaDokumenValid(ProfilAdvokat $profil): void
    {
        $dokumenMap = $profil->dokumen->keyBy('jenis');

        foreach (self::JENIS_DOKUMEN_WAJIB as $jenis) {
            $dok = $dokumenMap->get($jenis);
            if (! $dok || ! $this->dokumenDapatDibuka($dok)) {
                throw new DomainException("Berkas {$jenis} tidak lengkap atau tidak dapat dibuka. Gunakan Tolak dengan catatan perbaikan.");
            }
        }
    }

    /**
     * Simpan status keputusan admin beserta metadata audit verifikasi.
     *
     * @param  array<string, mixed>  $atribut
     */
    private function catatKeputusan(ProfilAdvokat $profil, User $admin, array $atribut): void
    {
        $profil->update(array_merge($atribut, [
            'diverifikasi_oleh' => $admin->id,
            'diverifikasi_pada' => now(),
        ]));
    }

    /**
     * Perbarui status seluruh dokumen milik profil advokat.
     */
    private function tandaiSemuaDokumen(ProfilAdvokat $profil, string $status, ?string $catatanAdmin): void
    {
        DokumenAdvokat::where('profil_advokat_id', $profil->id)->update([
            'status'        => $status,
            'catatan_admin' => $catatanAdmin,
        ]);
    }

    /**
     * Tandai dokumen bermasalah saat penolakan; jika tidak ada yang dicentang, semua ditandai tidak valid.
     *
     * @param  array<int, string>  $dokumenBermasalah
     */
    private function perbaruiDokumenPenolakan(ProfilAdvokat $profil, string $alasan, array $dokumenBermasalah): void
    {
        $bermasalah = array_values(array_intersect(self::JENIS_DOKUMEN_WAJIB, $dokumenBermasalah));

        if (empty($bermasalah)) {
            $this->tandaiSemuaDokumen($profil, 'tidak_valid', $alasan);
            return;
        }

        DokumenAdvokat::where('profil_advokat_id', $profil->id)
            ->whereIn('jenis', $bermasalah)
            ->update([
                'status'        => 'tidak_valid',
                'catatan_admin' => $alasan,
            ]);

        DokumenAdvokat::where('profil_advokat_id', $profil->id)
            ->whereNotIn('jenis', $bermasalah)
            ->update([
                'status'        => 'valid',
                'catatan_admin' => null,
            ]);
    }
}
