<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VerifikasiEkonomi;
use App\Services\ProBonoAdminQueryService;
use App\Services\VerifikasiEkonomiService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VerifikasiProBonoController extends Controller
{
    public function __construct(
        private readonly VerifikasiEkonomiService $verifikasiService,
        private readonly ProBonoAdminQueryService $queryService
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
        $data = $this->queryService->dataHalamanIndex((string) $request->get('status', 'semua'));

        return view('admin.verifikasi-pro-bono.index', $data);
    }

    /**
     * Menampilkan detail pengajuan, preview dokumen privat, dan panel keputusan admin.
     */
    public function show(int $id): View
    {
        $data = $this->queryService->dataHalamanDetail($id, $this->verifikasiService);

        return view('admin.verifikasi-pro-bono.show', $data);
    }

    /**
     * Menetapkan pengajuan terbaru berstatus pending menjadi Pro Bono.
     */
    public function setujui(Request $request, int $id): RedirectResponse
    {
        return $this->prosesKeputusan($request, $id, [
            'wajib' => false,
            'aksi' => fn (?string $catatan) => $this->verifikasiService->setujui($id, $request->user(), $catatan),
            'sukses' => 'Status ekonomi %s berhasil ditetapkan menjadi Pro Bono.',
        ]);
    }

    /**
     * Menetapkan pengajuan terbaru berstatus pending menjadi Reguler dengan catatan wajib.
     */
    public function tolak(Request $request, int $id): RedirectResponse
    {
        return $this->prosesKeputusan($request, $id, [
            'wajib' => true,
            'required_msg' => 'Catatan alasan penetapan status Reguler wajib diisi.',
            'aksi' => fn (?string $catatan) => $this->verifikasiService->tolak($id, $request->user(), (string) $catatan),
            'sukses' => 'Status ekonomi %s ditetapkan menjadi Reguler.',
        ]);
    }

    /**
     * Mengembalikan status Pro Bono terbaru ke antrean Pending untuk peninjauan ulang.
     */
    public function pending(Request $request, int $id): RedirectResponse
    {
        return $this->prosesKeputusan($request, $id, [
            'wajib' => true,
            'required_msg' => 'Catatan alasan pengembalian ke Pending wajib diisi.',
            'aksi' => fn (?string $catatan) => $this->verifikasiService->kembalikanKePending($id, $request->user(), (string) $catatan),
            'sukses' => 'Status ekonomi %s dikembalikan ke antrean Pending untuk peninjauan ulang.',
        ]);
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

        $filename = $this->namaBerkasEkonomi($verifikasi, $ext);
        $response = response()->file($fullPath, [
            'Content-Type' => $meta['mime'],
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);

        return $this->tandaiResponsPrivat($response);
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
        $filename = $this->namaBerkasEkonomi($verifikasi, $ext);

        $response = response()->download($fullPath, $filename, [
            'X-Content-Type-Options' => 'nosniff',
        ]);

        return $this->tandaiResponsPrivat($response);
    }

    /**
     * @param array{wajib: bool, required_msg?: string, aksi: callable, sukses: string} $opsi
     */
    private function prosesKeputusan(Request $request, int $id, array $opsi): RedirectResponse
    {
        $catatan = $this->queryService->validasiCatatanRequest(
            $request,
            (bool) ($opsi['wajib'] ?? false),
            (string) ($opsi['required_msg'] ?? 'Catatan wajib diisi.')
        );

        try {
            $hasil = ($opsi['aksi'])($catatan);
        } catch (DomainException $e) {
            return redirect()->route('admin.verifikasi-probono.show', $id)
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $namaWarga = $hasil->user->nama ?? $hasil->user->name ?? 'Masyarakat';

        return redirect()->route('admin.verifikasi-probono.index')
            ->with('success', sprintf($opsi['sukses'], $namaWarga));
    }

    private function namaBerkasEkonomi(VerifikasiEkonomi $verifikasi, string $ext): string
    {
        return "Dokumen_Ekonomi_{$verifikasi->user_id}_{$verifikasi->id}" . ($ext ? ".{$ext}" : '');
    }

    private function tandaiResponsPrivat(BinaryFileResponse $response): BinaryFileResponse
    {
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store', true);

        return $response;
    }
}
