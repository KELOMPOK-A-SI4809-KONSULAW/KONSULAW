<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminProfileService;
use App\Services\ProfileService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profileService,
        private readonly AdminProfileService $adminProfileService
    ) {}

    /**
     * Menampilkan halaman Pengelolaan Profil & Pusat Kendali Administrator.
     * Sesuai Proposal Kelompok A_Sdg 16: FR-01, FR-02, FR-03, FR-04, FR-15, FR-16.
     */
    public function edit(Request $request): View
    {
        $user = $request->user() ?? auth()->user();
        $tabAktif = (string) $request->get('tab', 'informasi-pribadi');
        $data = $this->adminProfileService->dataHalamanProfil($user, $tabAktif);

        return view('admin.profil', $data);
    }

    /**
     * Memperbarui informasi data diri dan kontak administrator.
     */
    public function updateInfo(Request $request): RedirectResponse
    {
        $this->profileService->perbaruiInfoUmumDariRequest($request, [
            'dengan_alamat' => true,
            'max_no_hp' => 30,
            'pesan_nama' => 'Nama administrator wajib diisi.',
            'pesan_no_hp' => 'Nomor kontak / WhatsApp wajib diisi.',
        ]);

        return redirect()->route('admin.profil.edit', ['tab' => 'informasi-pribadi'])
            ->with('success', 'Informasi profil administrator berhasil diperbarui.');
    }

    /**
     * Memperbarui foto profil administrator secara instan.
     */
    public function updateFoto(Request $request): RedirectResponse
    {
        $this->profileService->perbaruiFotoDariRequest($request, 'Silakan pilih berkas gambar terlebih dahulu.');

        return back()->with('success', 'Foto profil administrator berhasil diperbarui.');
    }

    /**
     * Menghapus foto profil administrator.
     */
    public function hapusFoto(Request $request): RedirectResponse
    {
        $this->profileService->hapusFotoProfil($request->user());

        return back()->with('success', 'Foto profil berhasil dihapus.');
    }

    /**
     * Memperbarui kata sandi akun administrator.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $this->profileService->perbaruiPasswordDariRequest($request);

        return redirect()->route('admin.profil.edit', ['tab' => 'keamanan'])
            ->with('success', 'Kata sandi akun administrator berhasil diperbarui.');
    }

    /**
     * Setujui Verifikasi Advokat (Use Case C Hal 26 Proposal: Standard in Process Langkah 6-8).
     */
    public function setujuiAdvokat(int $id): RedirectResponse
    {
        $namaAdvokat = $this->adminProfileService->setujuiAdvokat($id);

        return redirect()->route('admin.profil.edit', ['tab' => 'verifikasi-advokat'])
            ->with('success', "Verifikasi berhasil disetujui! Akun {$namaAdvokat} kini resmi berstatus Terverifikasi dan langsung tampil di Direktori Advokat Konsulaw.");
    }

    /**
     * Tolak Verifikasi Advokat (Use Case C Hal 26 Proposal: Alternative Processes Langkah 6-9).
     */
    public function tolakAdvokat(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan verifikasi wajib diisi untuk panduan perbaikan advokat.',
            'alasan_penolakan.min' => 'Alasan penolakan minimal 5 karakter.',
            'alasan_penolakan.max' => 'Alasan penolakan maksimal 1000 karakter.',
        ]);

        $alasan = (string) $validated['alasan_penolakan'];
        $namaAdvokat = $this->adminProfileService->tolakAdvokat($id, $alasan);

        return redirect()->route('admin.profil.edit', ['tab' => 'verifikasi-advokat'])
            ->with('success', "Pengajuan verifikasi {$namaAdvokat} telah ditolak dengan catatan alasan perbaikan: \"{$alasan}\".");
    }

    /**
     * Unduh / Pratinjau Dokumen Kualifikasi Advokat dari penyimpanan privat (TR-04 / FR-03).
     */
    public function unduhDokumen(int $id): BinaryFileResponse|RedirectResponse
    {
        $berkas = $this->adminProfileService->resolveDokumenUntukUnduh($id);
        if (! $berkas) {
            return back()->with('error', 'Berkas dokumen tidak ditemukan di media penyimpanan server.');
        }

        return response()->download($berkas['path'], $berkas['filename']);
    }

    /**
     * Setujui Verifikasi Status Ekonomi Masyarakat untuk Layanan Pro Bono (FR-04, PBI-09).
     */
    public function setujuiProBono(Request $request, int $id): RedirectResponse
    {
        return $this->prosesKeputusanProBono($request, $id, [
            'aksi' => 'setujui',
            'pesan' => 'Status ekonomi masyarakat berhasil diverifikasi dan disetujui untuk akses Layanan Pro Bono!',
        ]);
    }

    /**
     * Tolak Verifikasi Status Ekonomi Masyarakat (FR-04).
     */
    public function tolakProBono(Request $request, int $id): RedirectResponse
    {
        return $this->prosesKeputusanProBono($request, $id, [
            'aksi' => 'tolak',
            'pesan' => 'Pengajuan verifikasi status ekonomi ditetapkan sebagai Reguler.',
        ]);
    }

    /**
     * Kembalikan status Pro Bono ke antrean Pending untuk peninjauan ulang (FR-04).
     */
    public function pendingProBono(Request $request, int $id): RedirectResponse
    {
        return $this->prosesKeputusanProBono($request, $id, [
            'aksi' => 'pending',
            'pesan' => 'Status pengajuan dikembalikan menjadi Pending.',
        ]);
    }

    /**
     * @param array{aksi: string, pesan: string} $konfig
     */
    private function prosesKeputusanProBono(Request $request, int $id, array $konfig): RedirectResponse
    {
        if (! Schema::hasTable('verifikasi_ekonomi')) {
            return back()->with('error', 'Tabel verifikasi ekonomi belum tersedia.');
        }

        try {
            $this->adminProfileService->prosesKeputusanProBono($request, $id, $konfig['aksi']);
        } catch (DomainException $e) {
            return redirect()->route('admin.profil.edit', ['tab' => 'verifikasi-probono'])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('admin.profil.edit', ['tab' => 'verifikasi-probono'])
            ->with('success', $konfig['pesan']);
    }
}
