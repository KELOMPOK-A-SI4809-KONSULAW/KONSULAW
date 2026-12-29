<?php

namespace App\Services;

use App\Models\VerifikasiEkonomi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ProBonoAdminQueryService
{
    public function __construct(
        private readonly ProBonoSubmissionService $submissionService
    ) {}

    /**
     * @return array{totalPending: int, totalProBono: int, totalReguler: int}
     */
    public function hitungStatistikAntrean(): array
    {
        return $this->submissionService->hitungStatistikAntrean();
    }

    public function validasiCatatanRequest(
        Request $request,
        bool $wajib,
        string $pesanRequired = 'Catatan wajib diisi.'
    ): ?string {
        if (is_string($request->input('catatan_admin'))) {
            $trimmed = trim($request->input('catatan_admin'));
            $request->merge(['catatan_admin' => $trimmed === '' ? null : $trimmed]);
        }

        $rules = [$wajib ? 'required' : 'nullable', 'string', 'max:500'];
        $messages = ['catatan_admin.max' => 'Catatan admin maksimal 500 karakter.'];
        if ($wajib) {
            $messages['catatan_admin.required'] = $pesanRequired;
        }

        $validated = $request->validate(['catatan_admin' => $rules], $messages);

        return $validated['catatan_admin'] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function dataHalamanIndex(string $filterStatus): array
    {
        $statistik = $this->submissionService->hitungStatistikAntrean();
        $filterValid = $this->normalisasiFilterStatus($filterStatus);

        $antrean = $this->muatAntreanPending();
        $riwayat = $this->muatRiwayat($filterValid);
        $latestIdPerUser = $this->ambilLatestIdPerUser($riwayat);

        return array_merge($statistik, [
            'antrean' => $antrean,
            'riwayat' => $riwayat,
            'filterStatus' => $filterValid,
            'latestIdPerUser' => $latestIdPerUser,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function dataHalamanDetail(int $id, VerifikasiEkonomiService $verifikasiService): array
    {
        $verifikasi = VerifikasiEkonomi::with(['user.wilayah', 'pemeriksa'])->findOrFail($id);
        $latestId = VerifikasiEkonomi::where('user_id', $verifikasi->user_id)->max('id');
        $isTerbaru = $latestId !== null && (int) $latestId === (int) $verifikasi->id;
        $recordTerbaru = $isTerbaru ? $verifikasi : VerifikasiEkonomi::with('pemeriksa')->find($latestId);

        $berkasMeta = $verifikasiService->deteksiTipeBerkas($verifikasi);
        $adaBerkasRusak = ! ($berkasMeta['dapat_dibuka'] ?? false);
        $formatTidakDidukung = ! $adaBerkasRusak && ! ($berkasMeta['format_didukung'] ?? false);

        $riwayatWarga = VerifikasiEkonomi::with('pemeriksa')
            ->where('user_id', $verifikasi->user_id)
            ->orderByDesc('id')
            ->get();

        return [
            'verifikasi' => $verifikasi,
            'isTerbaru' => $isTerbaru,
            'recordTerbaru' => $recordTerbaru,
            'berkasMeta' => $berkasMeta,
            'adaBerkasRusak' => $adaBerkasRusak,
            'formatTidakDidukung' => $formatTidakDidukung,
            'isPeninjauanUlang' => $verifikasi->status === VerifikasiEkonomiService::STATUS_PENDING
                && $verifikasi->diperiksa_oleh !== null,
            'riwayatWarga' => $riwayatWarga,
        ];
    }

    private function normalisasiFilterStatus(string $filterStatus): string
    {
        $diizinkan = ['semua', 'pro_bono', 'reguler', 'pending'];

        return in_array($filterStatus, $diizinkan, true) ? $filterStatus : 'semua';
    }

    private function muatAntreanPending(): LengthAwarePaginator
    {
        $latestIdsSubquery = VerifikasiEkonomi::query()
            ->selectRaw('MAX(id)')
            ->groupBy('user_id');

        $query = VerifikasiEkonomi::with(['user.wilayah', 'pemeriksa'])
            ->whereIn('id', $latestIdsSubquery)
            ->where('status', VerifikasiEkonomiService::STATUS_PENDING);

        $query->orderBy('created_at', 'asc')->orderBy('id', 'asc');

        return $query->paginate(10, ['*'], 'antrean_page')->withQueryString();
    }

    private function muatRiwayat(string $filterStatus): LengthAwarePaginator
    {
        $riwayatQuery = VerifikasiEkonomi::with(['user.wilayah', 'pemeriksa'])
            ->where(function ($query): void {
                $query->whereIn('status', [
                    VerifikasiEkonomiService::STATUS_PRO_BONO,
                    VerifikasiEkonomiService::STATUS_REGULER,
                ])->orWhere(function ($sub): void {
                    $sub->where('status', VerifikasiEkonomiService::STATUS_PENDING)
                        ->whereNotNull('diperiksa_oleh');
                });
            });

        $this->terapkanFilterRiwayat($riwayatQuery, $filterStatus);
        $paginator = $riwayatQuery->orderByDesc('id')->paginate(10, ['*'], 'riwayat_page');

        return $paginator->withQueryString();
    }

    private function terapkanFilterRiwayat($query, string $filterStatus): void
    {
        if ($filterStatus === 'pro_bono') {
            $query->where('status', VerifikasiEkonomiService::STATUS_PRO_BONO);
        } elseif ($filterStatus === 'reguler') {
            $query->where('status', VerifikasiEkonomiService::STATUS_REGULER);
        } elseif ($filterStatus === 'pending') {
            $query->where('status', VerifikasiEkonomiService::STATUS_PENDING)
                ->whereNotNull('diperiksa_oleh');
        }
    }

    private function ambilLatestIdPerUser(LengthAwarePaginator $riwayat): Collection
    {
        $userIds = $riwayat->getCollection()->pluck('user_id');
        $riwayatUserIds = $userIds->unique()->filter()->values();

        if ($riwayatUserIds->isEmpty()) {
            return collect();
        }

        $query = VerifikasiEkonomi::query()
            ->whereIn('user_id', $riwayatUserIds)
            ->selectRaw('user_id, MAX(id) as max_id');

        return $query->groupBy('user_id')->pluck('max_id', 'user_id');
    }
}
