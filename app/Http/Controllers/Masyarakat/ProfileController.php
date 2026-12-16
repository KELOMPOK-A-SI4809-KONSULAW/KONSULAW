<?php

namespace App\Http\Controllers\Masyarakat;

use App\Http\Controllers\Controller;
use App\Services\ProBonoSubmissionService;
use App\Services\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profileService,
        private readonly ProBonoSubmissionService $proBonoSubmissionService
    ) {}

    /**
     * Menampilkan formulir pengelolaan data diri dan dasbor masyarakat (B4).
     */
    public function edit(Request $request): View
    {
        $statusFilter = $request->filled('status') ? (string) $request->status : null;
        $tabAktif = (string) $request->get('tab', 'informasi-pribadi');
        $data = $this->profileService->dataDasborMasyarakat($request->user(), $statusFilter, $tabAktif);

        return view('masyarakat.profil', $data);
    }

    /**
     * Memperbarui informasi data diri masyarakat.
     */
    public function update(Request $request): RedirectResponse
    {
        $this->profileService->perbaruiInfoUmumDariRequest($request, [
            'dengan_nik' => true,
            'dengan_alamat' => true,
            'max_no_hp' => 20,
        ]);

        return redirect()->route('masyarakat.profil.edit', ['tab' => 'informasi-pribadi'])
            ->with('success', 'Data profil Anda berhasil diperbarui!');
    }

    /**
     * Unggah foto profil instan.
     */
    public function updateFoto(Request $request): RedirectResponse
    {
        $this->profileService->perbaruiFotoDariRequest($request, 'Silakan pilih berkas foto.');

        return back()->with('success', 'Foto profil berhasil diperbarui.');
    }

    /**
     * Hapus foto profil.
     */
    public function hapusFoto(Request $request): RedirectResponse
    {
        $this->profileService->hapusFotoProfil($request->user());

        return back()->with('success', 'Foto profil berhasil dihapus.');
    }

    /**
     * Mengajukan dokumen verifikasi ekonomi untuk akses Pro Bono (B4.3).
     */
    public function ajukanVerifikasiEkonomi(Request $request): RedirectResponse
    {
        $request->validate([
            'dokumen' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'dokumen.required' => 'Dokumen bukti ekonomi (SKTM / KIS / KKS) wajib diunggah.',
            'dokumen.mimes' => 'Format berkas harus PDF, JPG, JPEG, atau PNG.',
            'dokumen.max' => 'Ukuran berkas maksimal 5 MB.',
        ]);

        $hasil = $this->proBonoSubmissionService->ajukan($request->user(), $request->file('dokumen'));
        $redirect = redirect()->route('masyarakat.profil.edit', ['tab' => 'status-layanan']);

        if ($hasil === ProBonoSubmissionService::STATUS_GAGAL) {
            return $redirect->with('error', 'Terjadi kesalahan saat menyimpan pengajuan. Silakan coba lagi.');
        }

        if ($hasil === ProBonoSubmissionService::STATUS_DIBLOKIR) {
            return $redirect->with('error', 'Pengajuan sebelumnya masih diproses atau sudah disetujui.');
        }

        return $redirect->with('success', 'Dokumen verifikasi berhasil dikirim. Tim administrator akan memeriksa permohonan Anda.');
    }

    /**
     * Memperbarui kata sandi pengguna masyarakat.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $this->profileService->perbaruiPasswordDariRequest($request);

        return redirect()->route('masyarakat.profil.edit', ['tab' => 'keamanan'])
            ->with('success', 'Kata sandi akun berhasil diperbarui.');
    }
}
