<?php

namespace App\Services;

use App\Models\DokumenAdvokat;
use App\Models\ProfilAdvokat;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminProfileService
{
    public function __construct(
        private readonly ProfileService $profileService,
        private readonly ProBonoAdminQueryService $proBonoQueryService,
        private readonly VerifikasiEkonomiService $verifikasiEkonomiService
    ) {}

    public function prosesKeputusanProBono(Request $request, int $id, string $aksi): void
    {
        $wajib = $aksi !== 'setujui';
        $pesanRequired = $aksi === 'tolak'
            ? 'Catatan alasan penolakan wajib diisi.'
            : 'Catatan alasan pengembalian ke Pending wajib diisi.';

        $catatan = $this->proBonoQueryService->validasiCatatanRequest($request, $wajib, $pesanRequired);
        $admin = $request->user();

        if ($aksi === 'setujui') {
            $this->verifikasiEkonomiService->setujui($id, $admin, $catatan);
            return;
        }
        if ($aksi === 'tolak') {
            $this->verifikasiEkonomiService->tolak($id, $admin, (string) $catatan);
            return;
        }

        $this->verifikasiEkonomiService->kembalikanKePending($id, $admin, (string) $catatan);
    }

    /**
     * @return array<string, mixed>
     */
    public function dataHalamanProfil(User $user, string $tabAktif): array
    {
        $proBonoStats = $this->proBonoQueryService->hitungStatistikAntrean();

        $riwayatQuery = ProfilAdvokat::with(['user.wilayah', 'dokumen', 'bidangHukum'])
            ->whereIn('status_verifikasi', [
                ProfilAdvokat::STATUS_TERVERIFIKASI,
                ProfilAdvokat::STATUS_DITOLAK,
            ]);

        return [
            'user' => $user,
            'inisial' => $this->profileService->hitungInisial($user, 'AD'),
            'tabAktif' => $tabAktif,
            'totalAdvokatPending' => ProfilAdvokat::where('status_verifikasi', ProfilAdvokat::STATUS_PENDING)->count(),
            'totalAdvokatAktif' => ProfilAdvokat::terverifikasi()->count(),
            'totalAdvokatDitolak' => ProfilAdvokat::where('status_verifikasi', ProfilAdvokat::STATUS_DITOLAK)->count(),
            'totalProBonoPending' => $proBonoStats['totalPending'],
            'totalProBonoAktif' => $proBonoStats['totalProBono'],
            'totalProBonoReguler' => $proBonoStats['totalReguler'],
            'totalMasyarakat' => User::where('role', 'masyarakat')->count(),
            'totalAdvokat' => User::where('role', 'advokat')->count(),
            'totalUser' => User::count(),
            'antreanAdvokat' => ProfilAdvokat::with(['user.wilayah', 'dokumen', 'bidangHukum', 'wilayahPraktik'])
                ->where('status_verifikasi', ProfilAdvokat::STATUS_PENDING)
                ->latest('updated_at')
                ->get(),
            'riwayatVerifikasi' => $riwayatQuery->latest('updated_at')->take(15)->get(),
            'daftarPengguna' => User::with('wilayah')->latest('id')->paginate(10),
            'daftarWilayah' => $this->profileService->daftarWilayahAktif(),
        ];
    }

    public function setujuiAdvokat(int $id): string
    {
        return $this->perbaruiStatusVerifikasiAdvokat(
            $id,
            ProfilAdvokat::STATUS_TERVERIFIKASI,
            null,
            'valid',
            'Dokumen sah dan diverifikasi oleh Administrator pada ' . now()->translatedFormat('d F Y H:i'),
            true
        );
    }

    public function tolakAdvokat(int $id, string $alasan): string
    {
        return $this->perbaruiStatusVerifikasiAdvokat(
            $id,
            ProfilAdvokat::STATUS_DITOLAK,
            $alasan,
            'tidak_valid',
            $alasan,
            false
        );
    }

    /**
     * @return array{path: string, filename: string}|null
     */
    public function resolveDokumenUntukUnduh(int $id): ?array
    {
        $dokumen = DokumenAdvokat::findOrFail($id);

        $disk = Storage::disk('private')->exists($dokumen->file)
            ? Storage::disk('private')
            : (Storage::disk('local')->exists($dokumen->file) ? Storage::disk('local') : null);

        if (! $disk) {
            return null;
        }

        $fullPath = $disk->path($dokumen->file);
        $ext = pathinfo($fullPath, PATHINFO_EXTENSION);

        return [
            'path' => $fullPath,
            'filename' => "Dokumen_{$dokumen->jenis}_{$dokumen->profil_advokat_id}.{$ext}",
        ];
    }

    private function perbaruiStatusVerifikasiAdvokat(
        int $id,
        string $statusProfil,
        ?string $catatanProfil,
        string $statusDokumen,
        string $catatanDokumen,
        bool $tandaiTersedia
    ): string {
        $profil = ProfilAdvokat::with('user')->findOrFail($id);

        $dataProfil = [
            'status_verifikasi' => $statusProfil,
            'catatan_verifikasi' => $catatanProfil,
        ];
        if ($tandaiTersedia) {
            $dataProfil['ketersediaan'] = true;
        }

        $profil->update($dataProfil);

        DokumenAdvokat::where('profil_advokat_id', $profil->id)->update([
            'status' => $statusDokumen,
            'catatan_admin' => $catatanDokumen,
        ]);

        return $profil->user->nama ?? $profil->user->name ?? 'Advokat';
    }
}
