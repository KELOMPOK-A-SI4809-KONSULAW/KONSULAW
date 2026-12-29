<?php

namespace App\Http\Controllers;

use App\Services\EdukasiHukumService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class KamusHukumController extends Controller
{
    public function __construct(
        private readonly EdukasiHukumService $edukasiService
    ) {}

    /**
     * Menampilkan halaman publik Kamus Hukum Populer & Direktori Peraturan (LAW-16 / FR-14).
     */
    public function index(Request $request): View
    {
        $data = $this->edukasiService->ambilDataPublik(
            $request->query('q'),
            $request->query('bidang'),
            $request->query('kategori', 'semua'),
            $request->query('huruf')
        );

        return view('kamus.index', $data);
    }

    /**
     * Alias rute /kamus sesuai skenario_alur.md S13.
     */
    public function redirectKamus(Request $request): RedirectResponse
    {
        return redirect()->route('kamus.index', $request->query());
    }

    /**
     * Menampilkan halaman publik khusus Daftar Peraturan Perundang-undangan (/peraturan — S13 & baselineui.md).
     */
    public function peraturan(Request $request): View
    {
        $data = $this->edukasiService->ambilDataPublik(
            $request->query('q'),
            $request->query('bidang'),
            'peraturan',
            null
        );

        return view('peraturan.index', $data);
    }

    /**
     * Menampilkan dokumen PDF peraturan secara inline di browser/modal (LAW-16 / FR-14).
     */
    public function lihatPdf(int $id): Response
    {
        $dokumen = $this->edukasiService->siapkanDokumenPdf($id);
        if (! $dokumen) {
            abort(404, 'Dokumen peraturan tidak ditemukan.');
        }

        return response($dokumen['content'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $dokumen['filename'] . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Mengunduh dokumen PDF peraturan sebagai lampiran (LAW-16 / FR-14).
     */
    public function unduhPdf(int $id): Response
    {
        $dokumen = $this->edukasiService->siapkanDokumenPdf($id);
        if (! $dokumen) {
            abort(404, 'Dokumen peraturan tidak ditemukan.');
        }

        return response($dokumen['content'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $dokumen['filename'] . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
