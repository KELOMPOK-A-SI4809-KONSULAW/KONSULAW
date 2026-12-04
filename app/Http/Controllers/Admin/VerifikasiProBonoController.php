<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VerifikasiEkonomi;
use App\Services\VerifikasiEkonomiService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VerifikasiProBonoController extends Controller
{
    public function __construct(
        private readonly VerifikasiEkonomiService $verifikasiService
    ) {}

    /**
     * Mengarahkan landing admin (/admin) ke halaman utama Verifikasi Pro Bono.
     */
    public function redirectHome(): RedirectResponse
    {
        session()->reflash();

        return redirect()->route('admin.verifikasi-probono.index');
    }

    /**
     * Menampilkan antrean & riwayat pemeriksaan dokumen ekonomi masyarakat (LAW-11).
     */
    public function index(Request $request): View
    {
        $latestIdsSubquery = VerifikasiEkonomi::query()
            ->selectRaw('MAX(id)')
            ->groupBy('user_id');

        $totalPending = VerifikasiEkonomi::query()
            ->whereIn('id', (clone $latestIdsSubquery))
            ->where('status', VerifikasiEkonomiService::STATUS_PENDING)
            ->count();

        $totalProBono = VerifikasiEkonomi::query()
            ->whereIn('id', (clone $latestIdsSubquery))
            ->where('status', VerifikasiEkonomiService::STATUS_PRO_BONO)
            ->count();

        $totalReguler = VerifikasiEkonomi::query()
            ->whereIn('id', (clone $latestIdsSubquery))
            ->where('status', VerifikasiEkonomiService::STATUS_REGULER)
            ->count();

        // Antrean hanya memuat record terbaru per user yang berstatus pending (paling lama dahulu).
        $antrean = VerifikasiEkonomi::with(['user.wilayah', 'pemeriksa'])
            ->whereIn('id', (clone $latestIdsSubquery))
            ->where('status', VerifikasiEkonomiService::STATUS_PENDING)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->paginate(10, ['*'], 'antrean_page')
            ->withQueryString();

        $filterStatus = $request->get('status', 'semua');
        if (! in_array($filterStatus, ['semua', 'pro_bono', 'reguler', 'pending'], true)) {
            $filterStatus = 'semua';
        }

        $riwayatQuery = VerifikasiEkonomi::with(['user.wilayah', 'pemeriksa'])
            ->where(function ($query) {
                $query->whereIn('status', [
                    VerifikasiEkonomiService::STATUS_PRO_BONO,
                    VerifikasiEkonomiService::STATUS_REGULER,
                ])->orWhere(function ($sub) {
                    $sub->where('status', VerifikasiEkonomiService::STATUS_PENDING)
                        ->whereNotNull('diperiksa_oleh');
                });
            });

        if ($filterStatus === 'pro_bono') {
            $riwayatQuery->where('status', VerifikasiEkonomiService::STATUS_PRO_BONO);
        } elseif ($filterStatus === 'reguler') {
            $riwayatQuery->where('status', VerifikasiEkonomiService::STATUS_REGULER);
        } elseif ($filterStatus === 'pending') {
            $riwayatQuery->where('status', VerifikasiEkonomiService::STATUS_PENDING)
                ->whereNotNull('diperiksa_oleh');
        }

        $riwayat = $riwayatQuery
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'riwayat_page')
            ->withQueryString();

        $riwayatUserIds = $riwayat->getCollection()->pluck('user_id')->unique()->filter()->values();
        $latestIdPerUser = $riwayatUserIds->isEmpty()
            ? collect()
            : VerifikasiEkonomi::query()
                ->whereIn('user_id', $riwayatUserIds)
                ->selectRaw('user_id, MAX(id) as max_id')
                ->groupBy('user_id')
                ->pluck('max_id', 'user_id');

        return view('admin.verifikasi-pro-bono.index', compact(
            'totalPending',
            'totalProBono',
            'totalReguler',
            'antrean',
            'riwayat',
            'filterStatus',
            'latestIdPerUser'
        ));
    }

    /**
     * Menampilkan detail pengajuan, preview dokumen privat, dan panel keputusan admin.
     */
    public function show(int $id): View
    {
        $verifikasi = VerifikasiEkonomi::with(['user.wilayah', 'pemeriksa'])->findOrFail($id);

        $latestId = VerifikasiEkonomi::where('user_id', $verifikasi->user_id)->max('id');
        $isTerbaru = $latestId !== null && (int) $latestId === (int) $verifikasi->id;
        $recordTerbaru = $isTerbaru
            ? $verifikasi
            : VerifikasiEkonomi::with('pemeriksa')->find($latestId);

        $berkasMeta = $this->verifikasiService->deteksiTipeBerkas($verifikasi);
        $adaBerkasRusak = ! $berkasMeta['dapat_dibuka'];
        $formatTidakDidukung = $berkasMeta['dapat_dibuka'] && ! $berkasMeta['format_didukung'];

        $isPeninjauanUlang = $verifikasi->status === VerifikasiEkonomiService::STATUS_PENDING
            && $verifikasi->diperiksa_oleh !== null;

        $riwayatWarga = VerifikasiEkonomi::with('pemeriksa')
            ->where('user_id', $verifikasi->user_id)
            ->orderByDesc('id')
            ->get();

        return view('admin.verifikasi-pro-bono.show', compact(
            'verifikasi',
            'isTerbaru',
            'recordTerbaru',
            'berkasMeta',
            'adaBerkasRusak',
            'formatTidakDidukung',
            'isPeninjauanUlang',
            'riwayatWarga'
        ));
    }

    /**
     * Menetapkan pengajuan terbaru berstatus pending menjadi Pro Bono.
     */
    public function setujui(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ], [
            'catatan_admin.max' => 'Catatan admin maksimal 500 karakter.',
        ]);

        try {
            $hasil = $this->verifikasiService->setujui(
                $id,
                $request->user(),
                $validated['catatan_admin'] ?? null
            );
        } catch (DomainException $e) {
            return redirect()->route('admin.verifikasi-probono.show', $id)
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $namaWarga = $hasil->user->nama ?? $hasil->user->name ?? 'Masyarakat';

        return redirect()->route('admin.verifikasi-probono.index')
            ->with('success', "Status ekonomi {$namaWarga} berhasil ditetapkan menjadi Pro Bono.");
    }

    /**
     * Menetapkan pengajuan terbaru berstatus pending menjadi Reguler dengan catatan wajib.
     */
    public function tolak(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_admin' => ['required', 'string', 'max:500'],
        ], [
            'catatan_admin.required' => 'Catatan alasan penetapan status Reguler wajib diisi.',
            'catatan_admin.max'      => 'Catatan admin maksimal 500 karakter.',
        ]);

        try {
            $hasil = $this->verifikasiService->tolak(
                $id,
                $request->user(),
                $validated['catatan_admin']
            );
        } catch (DomainException $e) {
            return redirect()->route('admin.verifikasi-probono.show', $id)
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $namaWarga = $hasil->user->nama ?? $hasil->user->name ?? 'Masyarakat';

        return redirect()->route('admin.verifikasi-probono.index')
            ->with('success', "Status ekonomi {$namaWarga} ditetapkan menjadi Reguler.");
    }

    /**
     * Mengembalikan status Pro Bono terbaru ke antrean Pending untuk peninjauan ulang.
     */
    public function pending(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_admin' => ['required', 'string', 'max:500'],
        ], [
            'catatan_admin.required' => 'Catatan alasan pengembalian ke Pending wajib diisi.',
            'catatan_admin.max'      => 'Catatan admin maksimal 500 karakter.',
        ]);

        try {
            $hasil = $this->verifikasiService->kembalikanKePending(
                $id,
                $request->user(),
                $validated['catatan_admin']
            );
        } catch (DomainException $e) {
            return redirect()->route('admin.verifikasi-probono.show', $id)
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $namaWarga = $hasil->user->nama ?? $hasil->user->name ?? 'Masyarakat';

        return redirect()->route('admin.verifikasi-probono.index')
            ->with('success', "Status ekonomi {$namaWarga} dikembalikan ke antrean Pending untuk peninjauan ulang.");
    }

    /**
     * Preview dokumen ekonomi secara inline dengan header keamanan (PDF, JPEG, PNG).
     */
    public function previewDokumen(int $id): BinaryFileResponse
    {
        $verifikasi = VerifikasiEkonomi::findOrFail($id);
        $disk = $this->verifikasiService->resolveDisk($verifikasi);

        if (! $disk) {
            abort(404, 'Berkas dokumen ekonomi tidak ditemukan di penyimpanan server.');
        }

        $meta = $this->verifikasiService->deteksiTipeBerkas($verifikasi);
        $fullPath = $disk->path($verifikasi->dokumen);
        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));

        if (! $meta['format_didukung'] || ! in_array($meta['mime'], VerifikasiEkonomiService::ALLOWED_MIMES, true)) {
            abort(415, 'Format berkas tidak didukung untuk pratinjau langsung. Silakan unduh berkas.');
        }

        $mimeType = $meta['mime'];
        $filename = "Dokumen_Ekonomi_{$verifikasi->user_id}_{$verifikasi->id}" . ($ext ? ".{$ext}" : '');

        $response = response()->file($fullPath, [
            'Content-Type'           => $mimeType,
            'Content-Disposition'    => 'inline; filename="' . $filename . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store', true);

        return $response;
    }

    /**
     * Mengunduh berkas dokumen ekonomi dari penyimpanan privat.
     */
    public function unduhDokumen(int $id): BinaryFileResponse|RedirectResponse
    {
        $verifikasi = VerifikasiEkonomi::findOrFail($id);
        $disk = $this->verifikasiService->resolveDisk($verifikasi);

        if (! $disk) {
            return back()->with('error', 'Berkas dokumen ekonomi tidak ditemukan di media penyimpanan server.');
        }

        $fullPath = $disk->path($verifikasi->dokumen);
        $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
        $filename = "Dokumen_Ekonomi_{$verifikasi->user_id}_{$verifikasi->id}" . ($ext ? ".{$ext}" : '');

        $response = response()->download($fullPath, $filename, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store', true);

        return $response;
    }
}
