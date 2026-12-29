<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminPenggunaService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public function __construct(
        private readonly AdminPenggunaService $penggunaService
    ) {}

    /**
     * Menampilkan halaman Manajemen Akun Pengguna Admin (/admin/pengguna — UC-28 / S12 / baselineui.md).
     */
    public function index(Request $request): View
    {
        $data = $this->penggunaService->dataHalamanPengguna($request->query());

        return view('admin.pengguna.index', $data);
    }

    /**
     * Menonaktifkan atau mengaktifkan kembali akun pengguna (PATCH /admin/pengguna/{id}/status — UC-28 / S12).
     */
    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'status_akun' => ['required', 'string', Rule::in(AdminPenggunaService::STATUS_VALID)],
        ], [
            'status_akun.required' => 'Status akun tujuan wajib ditentukan.',
            'status_akun.in' => 'Status akun hanya boleh bernilai aktif atau nonaktif.',
        ]);

        try {
            $hasil = $this->penggunaService->ubahStatusAkun(
                $request->user(),
                $id,
                (string) $validated['status_akun']
            );
        } catch (DomainException $e) {
            return $this->redirectKembali($request)->with('error', $e->getMessage());
        }

        $nama = $hasil['user']->nama ?? $hasil['user']->email;

        if (! $hasil['diubah']) {
            return $this->redirectKembali($request)
                ->with('success', "Status akun {$nama} sudah berada pada status {$hasil['user']->status_akun}.");
        }

        $pesan = $hasil['user']->status_akun === 'nonaktif'
            ? "Akun {$nama} berhasil dinonaktifkan. Akses login dan sesi aktif telah dicabut."
            : "Akun {$nama} berhasil diaktifkan kembali.";

        if ($hasil['konsultasi_berlangsung'] !== []) {
            $jumlahAktif = count($hasil['konsultasi_berlangsung']);
            $pesan .= " Perhatian: akun ini memiliki {$jumlahAktif} konsultasi berlangsung yang ditandai untuk penanganan manual.";
        }

        return $this->redirectKembali($request)->with('success', $pesan);
    }

    private function redirectKembali(Request $request): RedirectResponse
    {
        if ($request->input('sumber') === 'profil') {
            return redirect()->route('admin.profil.edit', ['tab' => 'manajemen-pengguna']);
        }

        return redirect()->route('admin.pengguna.index');
    }
}
