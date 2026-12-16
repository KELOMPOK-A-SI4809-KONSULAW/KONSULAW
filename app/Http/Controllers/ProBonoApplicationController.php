<?php

namespace App\Http\Controllers;

use App\Models\VerifikasiEkonomi;
use App\Services\ProBonoSubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProBonoApplicationController extends Controller
{
    public function __construct(
        private readonly ProBonoSubmissionService $proBonoSubmissionService
    ) {}

    public function create(): View
    {
        $verifikasi = auth()->check()
            ? VerifikasiEkonomi::where('user_id', auth()->id())->latest('id')->first()
            : null;

        return view('pro_bono.create', compact('verifikasi'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            return back()->withErrors(['auth' => 'Silakan login terlebih dahulu.']);
        }
        if ($user->role !== 'masyarakat') {
            return back()->withErrors(['auth' => 'Hanya masyarakat yang dapat mengajukan verifikasi ekonomi.']);
        }
        if ($user->status_akun !== 'aktif') {
            return back()->withErrors(['auth' => 'Akun Anda tidak aktif. Silakan hubungi layanan bantuan Konsulaw.']);
        }

        $request->validate([
            'dokumen' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $hasil = $this->proBonoSubmissionService->ajukan($user, $request->file('dokumen'));
        if ($hasil === ProBonoSubmissionService::STATUS_GAGAL) {
            return back()->with('error', 'Terjadi kesalahan saat menyimpan pengajuan. Silakan coba lagi.');
        }
        if ($hasil === ProBonoSubmissionService::STATUS_DIBLOKIR) {
            return back()->with('error', 'Pengajuan sebelumnya masih diproses atau sudah disetujui.');
        }

        return redirect()
            ->route('pro-bono.create')
            ->with('success', 'Pengajuan berhasil dikirim dan menunggu pemeriksaan admin.');
    }
}
