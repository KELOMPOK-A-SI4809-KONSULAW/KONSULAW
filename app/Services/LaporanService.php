<?php

namespace App\Services;

use App\Models\Konsultasi;
use App\Models\Laporan;
use App\Models\ProfilAdvokat;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LaporanService
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService
    ) {}

    /**
     * Buat laporan baru oleh masyarakat secara atomik beserta notifikasi ke admin aktif.
     *
     * @param  array<string, mixed>  $data
     * @throws ValidationException
     */
    public function buat(User $pelapor, array $data): Laporan
    {
        $targetTipe = (string) $data['target_tipe'];
        $targetId   = (int) $data['target_id'];
        $alasan     = trim((string) $data['alasan']);

        return DB::transaction(function () use ($pelapor, $targetTipe, $targetId, $alasan) {
            User::whereKey($pelapor->id)->lockForUpdate()->firstOrFail();

            $this->validasiTarget($pelapor, $targetTipe, $targetId);
            $this->pastikanTidakDuplikat($pelapor->id, $targetTipe, $targetId);

            $laporan = Laporan::create([
                'pelapor_id'     => $pelapor->id,
                'ditangani_oleh' => null,
                'target_tipe'    => $targetTipe,
                'target_id'      => $targetId,
                'alasan'         => $alasan,
                'status'         => Laporan::STATUS_BARU,
            ]);

            $this->kirimNotifikasiAdmin($laporan);

            return $laporan;
        });
    }

    /**
     * @throws ValidationException
     */
    private function validasiTarget(User $pelapor, string $targetTipe, int $targetId): void
    {
        match ($targetTipe) {
            Laporan::TARGET_ADVOKAT => $this->validasiTargetAdvokat($targetId),
            Laporan::TARGET_LAYANAN => $this->validasiTargetLayanan($pelapor, $targetId),
            Laporan::TARGET_ULASAN  => $this->validasiTargetUlasan($pelapor, $targetId),
            default                 => abort(404, 'Target laporan tidak ditemukan.'),
        };
    }

    private function validasiTargetAdvokat(int $profilId): void
    {
        $profil = ProfilAdvokat::with('user')->find($profilId);

        if (
            ! $profil
            || ! $profil->isTerverifikasi()
            || ! $profil->tersedia
            || ! $profil->user
            || $profil->user->status_akun !== 'aktif'
        ) {
            abort(404, 'Profil advokat yang dilaporkan tidak ditemukan.');
        }
    }

    private function validasiTargetLayanan(User $pelapor, int $konsultasiId): void
    {
        $konsultasi = Konsultasi::find($konsultasiId);
        if (! $konsultasi) {
            abort(404, 'Layanan konsultasi yang dilaporkan tidak ditemukan.');
        }

        if ((int) $konsultasi->masyarakat_id !== (int) $pelapor->id) {
            abort(403, 'Anda tidak memiliki izin untuk melaporkan layanan konsultasi ini.');
        }
    }

    /**
     * @throws ValidationException
     */
    private function validasiTargetUlasan(User $pelapor, int $ulasanId): void
    {
        $ulasan = Ulasan::find($ulasanId);
        if (! $ulasan || ! $ulasan->isDisetujui()) {
            abort(404, 'Ulasan yang dilaporkan tidak ditemukan.');
        }

        if ((int) $ulasan->masyarakat_id === (int) $pelapor->id) {
            throw ValidationException::withMessages([
                'alasan' => ['Anda tidak dapat melaporkan ulasan yang Anda tulis sendiri.'],
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function pastikanTidakDuplikat(int $pelaporId, string $targetTipe, int $targetId): void
    {
        $sudahAda = Laporan::where('pelapor_id', $pelaporId)
            ->where('target_tipe', $targetTipe)
            ->where('target_id', $targetId)
            ->aktif()
            ->exists();

        if ($sudahAda) {
            throw ValidationException::withMessages([
                'alasan' => ['Anda sudah melaporkan target ini sebelumnya dan laporan Anda masih diproses administrator.'],
            ]);
        }
    }

    private function kirimNotifikasiAdmin(Laporan $laporan): void
    {
        $adminAktif = User::where('role', 'admin')
            ->where('status_akun', 'aktif')
            ->get();

        foreach ($adminAktif as $admin) {
            $this->notifikasiService->kirimLaporanBaruKeAdmin($admin, $laporan);
        }
    }
}
