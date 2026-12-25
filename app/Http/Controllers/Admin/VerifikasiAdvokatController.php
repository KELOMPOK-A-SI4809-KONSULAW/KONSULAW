<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DokumenAdvokat;
use App\Models\ProfilAdvokat;
use App\Services\VerifikasiAdvokatService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VerifikasiAdvokatController extends Controller
{
    public function __construct(
        private readonly VerifikasiAdvokatService $verifikasiService
    ) {}

    /**
     * Halaman khusus antrean & riwayat verifikasi advokat (D2).
     */
    public function index(Request $request): View
    {
        $totalMenunggu     = ProfilAdvokat::where('status_verifikasi', ProfilAdvokat::STATUS_PENDING)->count();
        $totalTerverifikasi = ProfilAdvokat::terverifikasi()->count();
        $totalDitolak      = ProfilAdvokat::where('status_verifikasi', ProfilAdvokat::STATUS_DITOLAK)->count();

        // Antrean diurutkan paling lama diajukan dulu (D6)
        $antrean = ProfilAdvokat::with(['user.wilayah', 'dokumen'])
            ->withCount('dokumen')
            ->where('status_verifikasi', ProfilAdvokat::STATUS_PENDING)
            ->orderByRaw('COALESCE(diajukan_pada, created_at) ASC')
            ->paginate(10, ['*'], 'antrean_page')
            ->withQueryString();

        $filterStatus = $request->get('status', 'semua');
        $riwayatQuery = ProfilAdvokat::with(['user.wilayah', 'diverifikasiOleh'])
            ->whereIn('status_verifikasi', [
                ProfilAdvokat::STATUS_TERVERIFIKASI,
                ProfilAdvokat::STATUS_DITOLAK,
            ]);

        if (in_array($filterStatus, [ProfilAdvokat::STATUS_TERVERIFIKASI, ProfilAdvokat::STATUS_DITOLAK], true)) {
            $riwayatQuery->where('status_verifikasi', $filterStatus);
        }

        $riwayat = $riwayatQuery
            ->orderByRaw('COALESCE(diverifikasi_pada, updated_at) DESC')
            ->paginate(10, ['*'], 'riwayat_page')
            ->withQueryString();

        return view('admin.verifikasi.index', compact(
            'totalMenunggu',
            'totalTerverifikasi',
            'totalDitolak',
            'antrean',
            'riwayat',
            'filterStatus'
        ));
    }

    /**
     * Halaman detail & preview dokumen legalitas advokat (D2, D7).
     */
    public function show(int $id): View
    {
        $profil = ProfilAdvokat::with([
            'user.wilayah',
            'dokumen',
            'bidangHukum',
            'wilayahPraktik',
            'diverifikasiOleh',
        ])->findOrFail($id);

        $dokumenMap = $profil->dokumen->keyBy('jenis');
        $dokumenCards = [];
        $adaBerkasRusak = false;

        foreach (VerifikasiAdvokatService::JENIS_DOKUMEN_WAJIB as $jenis) {
            $dok = $dokumenMap->get($jenis);
            $disk = $dok ? $this->verifikasiService->resolveDisk($dok) : null;
            $dapatDibuka = $disk !== null;

            if (! $dok || ! $dapatDibuka) {
                $adaBerkasRusak = true;
            }

            $mime = $dapatDibuka ? ($disk->mimeType($dok->file) ?: '') : '';
            $isPdf = $mime === 'application/pdf' || ($dok && str_ends_with(strtolower($dok->file), '.pdf'));
            $isImage = str_starts_with($mime, 'image/') || ($dok && preg_match('/\.(jpe?g|png)$/i', $dok->file));

            $dokumenCards[$jenis] = [
                'model'        => $dok,
                'dapat_dibuka' => $dapatDibuka,
                'is_pdf'       => $isPdf,
                'is_image'     => $isImage,
            ];
        }

        return view('admin.verifikasi.show', compact(
            'profil',
            'dokumenCards',
            'adaBerkasRusak'
        ));
    }

    /**
     * Setujui verifikasi advokat.
     */
    public function setujui(Request $request, int $id): RedirectResponse
    {
        try {
            $profil = $this->verifikasiService->setujui($id, $request->user());
        } catch (DomainException $e) {
            return redirect()->route('admin.verifikasi.show', $id)
                ->with('error', $e->getMessage());
        }

        $namaAdvokat = $profil->user->nama ?? $profil->user->name ?? 'Advokat';

        return redirect()->route('admin.verifikasi.index')
            ->with('success', "Verifikasi {$namaAdvokat} disetujui! Profil kini tampil di direktori dengan badge Terverifikasi.");
    }

    /**
     * Tolak verifikasi advokat dengan alasan wajib & pilihan dokumen bermasalah (D3).
     */
    public function tolak(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_penolakan'     => ['required', 'string', 'min:10', 'max:1000'],
            'dokumen_bermasalah'   => ['nullable', 'array'],
            'dokumen_bermasalah.*' => ['in:KTA,BAS,Ijazah'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi agar advokat mengetahui bagian yang perlu diperbaiki.',
            'alasan_penolakan.min'      => 'Alasan penolakan minimal 10 karakter.',
            'alasan_penolakan.max'      => 'Alasan penolakan maksimal 1000 karakter.',
        ]);

        try {
            $profil = $this->verifikasiService->tolak($id, $request->user(), [
                'alasan'             => $validated['alasan_penolakan'],
                'dokumen_bermasalah' => $validated['dokumen_bermasalah'] ?? [],
            ]);
        } catch (DomainException $e) {
            return redirect()->route('admin.verifikasi.show', $id)
                ->with('error', $e->getMessage());
        }

        $namaAdvokat = $profil->user->nama ?? $profil->user->name ?? 'Advokat';

        return redirect()->route('admin.verifikasi.index')
            ->with('success', "Pengajuan verifikasi {$namaAdvokat} ditolak dan notifikasi perbaikan telah dikirim.");
    }

    /**
     * Preview dokumen inline di browser admin dengan header keamanan (D7).
     */
    public function previewDokumen(int $id): BinaryFileResponse
    {
        $dokumen = DokumenAdvokat::findOrFail($id);
        $disk = $this->verifikasiService->resolveDisk($dokumen);

        if (! $disk) {
            abort(404, 'Berkas dokumen tidak ditemukan di penyimpanan server.');
        }

        $fullPath = $disk->path($dokumen->file);
        $mimeType = $disk->mimeType($dokumen->file) ?: 'application/octet-stream';
        $ext      = pathinfo($fullPath, PATHINFO_EXTENSION);
        $filename = "Dokumen_{$dokumen->jenis}_{$dokumen->profil_advokat_id}" . ($ext ? ".{$ext}" : '');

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
     * Unduh dokumen kualifikasi advokat.
     */
    public function unduhDokumen(int $id): BinaryFileResponse|RedirectResponse
    {
        $dokumen = DokumenAdvokat::findOrFail($id);
        $disk = $this->verifikasiService->resolveDisk($dokumen);

        if (! $disk) {
            return back()->with('error', 'Berkas dokumen tidak ditemukan di media penyimpanan server.');
        }

        $fullPath = $disk->path($dokumen->file);
        $ext      = pathinfo($fullPath, PATHINFO_EXTENSION);
        $filename = "Dokumen_{$dokumen->jenis}_{$dokumen->profil_advokat_id}" . ($ext ? ".{$ext}" : '');

        return response()->download($fullPath, $filename);
    }
}
