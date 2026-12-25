<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLaporanRequest;
use App\Services\LaporanService;
use Illuminate\Http\RedirectResponse;

class LaporanController extends Controller
{
    public function __construct(
        private readonly LaporanService $laporanService
    ) {}

    /**
     * Simpan laporan pelanggaran yang dikirim oleh masyarakat.
     */
    public function store(StoreLaporanRequest $request): RedirectResponse
    {
        $this->laporanService->buat($request->user(), $request->validated());

        return back()->with('success', 'Laporan Anda telah dikirim dan akan ditinjau tim administrator.');
    }
}
