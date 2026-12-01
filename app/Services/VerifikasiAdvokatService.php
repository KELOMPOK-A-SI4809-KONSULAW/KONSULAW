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
            $profil = ProfilAdvokat::with(['user', 'dokumen'])
                ->lockForUpdate()
                ->findOrFail($profilId);

            if ($profil->status_verifikasi !== ProfilAdvokat::STATUS_PENDING) {
                throw new DomainException('Pengajuan ini sudah diproses.');
            }

            $dokumenMap = $profil->dokumen->keyBy('jenis');
            foreach (self::JENIS_DOKUMEN_WAJIB as $jenis) {
                $dok = $dokumenMap->get($jenis);
                if (! $dok || ! $this->dokumenDapatDibuka($dok)) {
                    throw new DomainException("Berkas {$jenis} tidak lengkap atau tidak dapat dibuka. Gunakan Tolak dengan catatan perbaikan.");
                }
            }

            $profil->update([
                'status_verifikasi'  => ProfilAdvokat::STATUS_TERVERIFIKASI,
                'catatan_verifikasi' => null,
                'diverifikasi_oleh'  => $admin->id,
                'diverifikasi_pada'  => now(),
                'ketersediaan'       => true,
            ]);

            DokumenAdvokat::where('profil_advokat_id', $profil->id)
                ->update([
                    'status'        => 'valid',
                    'catatan_admin' => 'Dokumen sah dan diverifikasi oleh Administrator pada ' . now()->translatedFormat('d F Y H:i'),
                ]);

            $this->notifikasiService->kirimVerifikasiAdvokatDisetujui($profil->user);

            return $profil->fresh(['user', 'dokumen', 'diverifikasiOleh']);
        });
    }

    /**
     * Tolak pengajuan verifikasi advokat beserta alasan dan penandaan dokumen bermasalah (D3).
     *
     * @param  array<int, string>  $dokumenBermasalah
     * @throws DomainException
     */
    public function tolak(int $profilId, User $admin, string $alasan, array $dokumenBermasalah = []): ProfilAdvokat
    {
        return DB::transaction(function () use ($profilId, $admin, $alasan, $dokumenBermasalah) {
            $profil = ProfilAdvokat::with(['user', 'dokumen'])
                ->lockForUpdate()
                ->findOrFail($profilId);

            if ($profil->status_verifikasi !== ProfilAdvokat::STATUS_PENDING) {
                throw new DomainException('Pengajuan ini sudah diproses.');
            }

            $profil->update([
                'status_verifikasi'  => ProfilAdvokat::STATUS_DITOLAK,
                'catatan_verifikasi' => $alasan,
                'diverifikasi_oleh'  => $admin->id,
                'diverifikasi_pada'  => now(),
            ]);

            $bermasalah = array_values(array_intersect(self::JENIS_DOKUMEN_WAJIB, $dokumenBermasalah));

            if (empty($bermasalah)) {
                DokumenAdvokat::where('profil_advokat_id', $profil->id)
                    ->update([
                        'status'        => 'tidak_valid',
                        'catatan_admin' => $alasan,
                    ]);
            } else {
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

        if (Storage::disk('private')->exists($dokumen->file)) {
            return Storage::disk('private');
        }

        if (Storage::disk('local')->exists($dokumen->file)) {
            return Storage::disk('local');
        }

        return null;
    }
}
