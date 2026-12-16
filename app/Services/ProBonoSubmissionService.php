<?php

namespace App\Services;

use App\Models\User;
use App\Models\VerifikasiEkonomi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ProBonoSubmissionService
{
    public const STATUS_BERHASIL = 'berhasil';
    public const STATUS_DIBLOKIR = 'diblokir';
    public const STATUS_GAGAL    = 'gagal';

    /**
     * Mengajukan berkas verifikasi ekonomi oleh warga secara atomik dan idempoten.
     */
    public function ajukan(User $user, UploadedFile $dokumen): string
    {
        $newPath = null;

        try {
            $blocked = DB::transaction(function () use ($user, $dokumen, &$newPath): bool {
                $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

                $query = VerifikasiEkonomi::where('user_id', $lockedUser->id)->latest('id');
                $existing = $query->lockForUpdate()->first();

                if ($this->pengajuanSedangAktif($lockedUser, $existing)) {
                    return true;
                }

                $newPath = $dokumen->store("verifikasi-ekonomi/{$lockedUser->id}", 'local');
                if (! $newPath) {
                    throw new RuntimeException('Gagal menyimpan dokumen verifikasi ekonomi.');
                }

                VerifikasiEkonomi::create([
                    'user_id' => $lockedUser->id,
                    'dokumen' => $newPath,
                    'status' => VerifikasiEkonomiService::STATUS_PENDING,
                ]);

                $lockedUser->update(['status_ekonomi' => VerifikasiEkonomiService::STATUS_PENDING]);

                return false;
            });
        } catch (Throwable $exception) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }
            report($exception);

            return self::STATUS_GAGAL;
        }

        return $blocked ? self::STATUS_DIBLOKIR : self::STATUS_BERHASIL;
    }

    /**
     * Menghitung ringkasan statistik pengajuan verifikasi ekonomi berdasarkan record terbaru per user.
     *
     * @return array{totalPending: int, totalProBono: int, totalReguler: int}
     */
    public function hitungStatistikAntrean(): array
    {
        if (! Schema::hasTable('verifikasi_ekonomi')) {
            return [
                'totalPending' => 0,
                'totalProBono' => 0,
                'totalReguler' => 0,
            ];
        }

        $latestIdsSubquery = VerifikasiEkonomi::query()
            ->selectRaw('MAX(id)')
            ->groupBy('user_id');

        return [
            'totalPending' => $this->hitungStatusTerbaru($latestIdsSubquery, VerifikasiEkonomiService::STATUS_PENDING),
            'totalProBono' => $this->hitungStatusTerbaru($latestIdsSubquery, VerifikasiEkonomiService::STATUS_PRO_BONO),
            'totalReguler' => $this->hitungStatusTerbaru($latestIdsSubquery, VerifikasiEkonomiService::STATUS_REGULER),
        ];
    }

    private function pengajuanSedangAktif(User $user, ?VerifikasiEkonomi $existing): bool
    {
        $statusAktif = [
            VerifikasiEkonomiService::STATUS_PENDING,
            VerifikasiEkonomiService::STATUS_PRO_BONO,
        ];

        return ($existing && in_array($existing->status, $statusAktif, true))
            || in_array($user->status_ekonomi, $statusAktif, true);
    }

    private function hitungStatusTerbaru($latestIdsSubquery, string $status): int
    {
        return VerifikasiEkonomi::query()
            ->whereIn('id', (clone $latestIdsSubquery))
            ->where('status', $status)
            ->count();
    }
}
