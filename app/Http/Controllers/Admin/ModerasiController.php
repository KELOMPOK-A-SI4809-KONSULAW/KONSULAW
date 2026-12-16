<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\Ulasan;
use App\Services\ModerasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModerasiController extends Controller
{
    public function __construct(
        private readonly ModerasiService $moderasiService
    ) {}

    /**
     * Menampilkan halaman antrean laporan pengguna & moderasi ulasan admin (FR-15 / PBI-08 / S12).
     */
    public function index(Request $request): View
    {
        $data = $this->moderasiService->dataHalamanModerasi($request->query());

        return view('admin.laporan.index', $data);
    }

    /**
     * Menindaklanjuti laporan pengguna dan menyinkronkan moderasi ulasan bila dipilih (S12).
     */
    public function tindakLanjut(Request $request, int $id): RedirectResponse
    {
        if (! Schema::hasTable('laporan')) {
            return redirect()->route('admin.laporan.index')
                ->with('error', 'Tabel laporan belum dimigrasi. Jalankan migrasi database terlebih dahulu.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(Laporan::STATUSES)],
            'aksi_ulasan' => ['nullable', Rule::in(['pertahankan', 'sembunyikan'])],
        ], [
            'status.required' => 'Status tindak lanjut laporan wajib dipilih.',
            'status.in' => 'Status tindak lanjut laporan tidak valid.',
            'aksi_ulasan.in' => 'Pilihan tindakan moderasi ulasan tidak valid.',
        ]);

        $ulasanDisembunyikan = $this->moderasiService->tindakLanjutLaporan($id, $validated, $request->user());
        $pesan = $ulasanDisembunyikan
            ? 'Laporan berhasil ditindaklanjuti, ulasan disembunyikan dari publik, dan rata-rata rating advokat telah diperbarui.'
            : 'Status tindak lanjut laporan berhasil diperbarui.';

        return redirect()
            ->route('admin.laporan.index', ['tab' => 'laporan'])
            ->with('success', $pesan);
    }

    /**
     * Memperbarui status moderasi ulasan secara langsung oleh admin (FR-15).
     */
    public function moderasiUlasan(Request $request, int $id): RedirectResponse
    {
        if (! Schema::hasTable('ulasan')) {
            return redirect()->route('admin.laporan.index', ['tab' => 'ulasan'])
                ->with('error', 'Tabel ulasan belum dimigrasi. Jalankan migrasi database terlebih dahulu.');
        }

        $validated = $request->validate([
            'status_moderasi' => ['required', Rule::in(Ulasan::STATUSES)],
            'tandai_laporan_selesai' => ['nullable', 'boolean'],
        ], [
            'status_moderasi.required' => 'Status moderasi ulasan wajib dipilih.',
            'status_moderasi.in' => 'Status moderasi ulasan tidak valid.',
        ]);

        $ulasan = $this->moderasiService->moderasiUlasanLangsung($id, $validated, $request->user());

        return redirect()
            ->route('admin.laporan.index', ['tab' => 'ulasan'])
            ->with('success', "Status moderasi ulasan diperbarui menjadi {$ulasan->labelStatusModerasi()} dan rata-rata rating advokat telah disinkronkan.");
    }
}
