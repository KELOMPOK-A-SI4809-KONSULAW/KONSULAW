<?php

namespace App\Http\Controllers\Advokat;

use App\Http\Controllers\Controller;
use App\Models\ProfilAdvokat;
use App\Services\ProfilAdvokatService;
use App\Services\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profileService,
        private readonly ProfilAdvokatService $profilAdvokatService
    ) {}

    /**
     * Menampilkan halaman Profil Saya advokat (multi-tab).
     */
    public function edit(Request $request): View
    {
        $user = $request->user() ?? auth()->user();
        $tabAktif = (string) $request->get('tab', 'informasi-pribadi');
        $data = $this->profilAdvokatService->dataHalamanProfil($user, $tabAktif, $this->profileService);

        return view('advokat.profil', $data);
    }

    /**
     * Simpan perubahan Tab Informasi Pribadi.
     */
    public function updateInfoPribadi(Request $request): RedirectResponse
    {
        $this->profileService->perbaruiInfoUmumDariRequest($request, [
            'max_no_hp' => 30,
            'pesan_nama' => 'Nama lengkap beserta gelar wajib diisi.',
            'pesan_no_hp' => 'Nomor HP/WhatsApp aktif wajib diisi.',
        ]);

        return redirect()->route('advokat.profil.edit', ['tab' => 'informasi-pribadi'])
            ->with('success', 'Informasi pribadi berhasil diperbarui.');
    }

    /**
     * Unggah atau perbarui foto profil secara instan.
     */
    public function updateFoto(Request $request): RedirectResponse
    {
        $this->profileService->perbaruiFotoDariRequest($request, 'Silakan pilih file foto terlebih dahulu.');

        return back()->with('success', 'Foto profil berhasil diperbarui.');
    }

    /**
     * Hapus foto profil pengguna.
     */
    public function hapusFoto(Request $request): RedirectResponse
    {
        $this->profileService->hapusFotoProfil($request->user());

        return back()->with('success', 'Foto profil berhasil dihapus.');
    }

    /**
     * Simpan perubahan Tab Data Profesional.
     */
    public function updateDataProfesional(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'no_kta' => ['required', 'string', 'max:100'],
            'no_bas' => ['required', 'string', 'max:100'],
            'pengalaman' => ['required', 'integer', 'min:0', 'max:50'],
            'biografi' => ['nullable', 'string', 'max:500'],
            'nama_organisasi' => ['nullable', 'string', 'max:200'],
        ], [
            'no_kta.required' => 'Nomor KTA (Kartu Tanda Anggota) wajib diisi.',
            'no_bas.required' => 'Nomor Berita Acara Sumpah wajib diisi.',
            'pengalaman.required' => 'Tahun pengalaman wajib diisi.',
            'pengalaman.integer' => 'Pengalaman harus berupa angka tahun.',
        ]);

        $kredensialBerubah = $this->profilAdvokatService->simpanDataProfesional($request->user(), $validated);
        $pesan = $kredensialBerubah
            ? 'Data profesional diperbarui. Karena No. KTA atau No. BAS diubah, status akun Anda kembali menjadi Menunggu Verifikasi dan profil sementara keluar dari direktori hingga disetujui ulang.'
            : 'Data profesional berhasil disimpan.';

        return redirect()->route('advokat.profil.edit', ['tab' => 'data-profesional'])
            ->with('success', $pesan);
    }

    /**
     * Simpan perubahan Tab Bidang & Wilayah.
     */
    public function updateBidangWilayah(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bidang_hukum_ids' => ['required', 'array', 'min:1'],
            'bidang_hukum_ids.*' => ['exists:bidang_hukum,id'],
            'wilayah_ids' => ['required', 'array', 'min:1'],
            'wilayah_ids.*' => ['exists:wilayah,id'],
        ], [
            'bidang_hukum_ids.required' => 'Pilih minimal satu bidang keahlian hukum.',
            'wilayah_ids.required' => 'Pilih minimal satu wilayah praktik.',
        ]);

        $this->profilAdvokatService->simpanBidangWilayah(
            $request->user(),
            $validated['bidang_hukum_ids'],
            $validated['wilayah_ids']
        );

        return redirect()->route('advokat.profil.edit', ['tab' => 'bidang-wilayah'])
            ->with('success', 'Bidang keahlian dan wilayah praktik berhasil diperbarui.');
    }

    /**
     * Upload dokumen verifikasi (KTA / BAS / Ijazah).
     */
    public function uploadDokumen(Request $request): RedirectResponse
    {
        $user = $request->user();
        $profil = $this->profilAdvokatService->dapatkanAtauBuatProfil($user);

        if ($profil->status_verifikasi === ProfilAdvokat::STATUS_PENDING) {
            if ($request->expectsJson()) {
                abort(403, 'Dokumen tidak dapat diubah saat pengajuan sedang diperiksa admin.');
            }

            return redirect()->route('advokat.profil.edit', ['tab' => 'dokumen-verifikasi'])
                ->with('error', 'Dokumen tidak dapat diubah karena pengajuan verifikasi Anda sedang diperiksa admin.');
        }

        $validated = $this->profilAdvokatService->validasiUploadDokumen($request);
        $wasTerverifikasi = $this->profilAdvokatService->simpanDokumenVerifikasi(
            $user,
            $profil,
            $validated['jenis'],
            $request->file('file')
        );

        return $this->responsUploadDokumen($validated['jenis'], $wasTerverifikasi);
    }

    private function responsUploadDokumen(string $jenis, ?bool $wasTerverifikasi): RedirectResponse
    {
        $redirect = redirect()->route('advokat.profil.edit', ['tab' => 'dokumen-verifikasi']);
        if ($wasTerverifikasi === null) {
            return $redirect->with('error', 'Gagal menyimpan berkas ke server. Silakan coba unggah ulang.');
        }

        $pesan = $wasTerverifikasi
            ? "Dokumen {$jenis} berhasil diperbarui. Status verifikasi Anda kembali menjadi Menunggu Pemeriksaan dan profil sementara tidak tampil di direktori hingga disetujui ulang."
            : "Dokumen {$jenis} berhasil diunggah.";

        return $redirect->with('success', $pesan);
    }

    /**
     * Kirim profil untuk diverifikasi admin.
     */
    public function kirimVerifikasi(Request $request): RedirectResponse
    {
        $profil = $request->user()->profilAdvokat;
        $statusBoleh = [ProfilAdvokat::STATUS_BELUM_DIAJUKAN, ProfilAdvokat::STATUS_DITOLAK];

        if (! $profil || ! in_array($profil->status_verifikasi, $statusBoleh, true)) {
            return redirect()->route('advokat.profil.edit', ['tab' => 'dokumen-verifikasi'])
                ->with('error', 'Pengajuan verifikasi hanya dapat dikirim saat status Belum Diajukan atau Ditolak.');
        }

        if (! $profil->siapDikirim()) {
            return redirect()->route('advokat.profil.edit', ['tab' => 'dokumen-verifikasi'])
                ->with('error', 'Lengkapi semua data profesional, bidang, wilayah, dan ketiga dokumen terlebih dahulu sebelum mengirim verifikasi.');
        }

        $this->profilAdvokatService->kirimUntukVerifikasi($profil);

        return redirect()->route('advokat.profil.edit', ['tab' => 'dokumen-verifikasi'])
            ->with('success', 'Profil berhasil dikirim! Admin akan memeriksa dokumen Anda. Anda akan menerima notifikasi hasilnya.');
    }

    /**
     * Preview dokumen milik advokat sendiri secara inline dari disk private.
     */
    public function previewDokumen(Request $request, int $id): BinaryFileResponse
    {
        $preview = $this->profilAdvokatService->siapkanPreviewDokumen($id, $request->user()->id);

        $response = response()->file($preview['path'], $preview['headers']);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store', true);

        return $response;
    }

    /**
     * Simpan Tarif & Ketersediaan.
     */
    public function updateTarifKetersediaan(Request $request): RedirectResponse
    {
        $request->merge(['ketersediaan' => $request->boolean('ketersediaan')]);

        $validated = $request->validate([
            'tarif_konsultasi' => ['required', 'integer', 'min:0', 'max:100000000'],
            'ketersediaan' => ['required', 'boolean'],
            'catatan_pembayaran' => ['nullable', 'string', 'max:500'],
        ], [
            'tarif_konsultasi.required' => 'Tarif konsultasi wajib diisi.',
            'tarif_konsultasi.integer' => 'Tarif harus berupa angka bulat.',
            'tarif_konsultasi.min' => 'Tarif konsultasi tidak boleh kurang dari 0.',
            'tarif_konsultasi.max' => 'Tarif konsultasi maksimal Rp 100.000.000.',
        ]);

        $this->profilAdvokatService->simpanTarifKetersediaan(
            $request->user(),
            (int) $validated['tarif_konsultasi'],
            (bool) $validated['ketersediaan']
        );

        return redirect()->route('advokat.profil.edit', ['tab' => 'tarif-ketersediaan'])
            ->with('success', 'Tarif dan ketersediaan berhasil diperbarui.');
    }

    /**
     * Simpan Kuota Pro Bono.
     */
    public function updateKuota(Request $request): RedirectResponse
    {
        $terpakai = $this->profilAdvokatService->simpanKuotaDariRequest($request);
        if ($terpakai !== null) {
            return back()->withInput()->withErrors([
                'kuota_probono' => 'Total kuota tidak boleh lebih kecil daripada kuota yang sudah terpakai bulan ini.',
            ]);
        }

        return redirect()->route('advokat.profil.edit', ['tab' => 'kuota-probono'])
            ->with('success', 'Kuota pro bono berhasil diperbarui.');
    }

    /**
     * Ganti password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        if (! $this->profileService->perbaruiPasswordDariRequest($request, true)) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.'])
                ->withInput()
                ->with('tab_active', 'keamanan-akun');
        }

        return redirect()->route('advokat.profil.edit', ['tab' => 'keamanan-akun'])
            ->with('success', 'Kata sandi berhasil diperbarui.');
    }

    /**
     * (Lama) Update profil lengkap sekaligus — tetap dipertahankan untuk kompatibilitas.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'no_kta' => ['required', 'string', 'max:100'],
            'no_bas' => ['nullable', 'string', 'max:100'],
            'tahun_mulai_praktik' => ['required', 'integer', 'min:1970', 'max:' . date('Y')],
            'tarif_konsultasi' => ['required', 'numeric', 'min:0'],
            'biografi' => ['required', 'string', 'min:20', 'max:2000'],
            'bidang_hukum_ids' => ['required', 'array', 'min:1'],
            'bidang_hukum_ids.*' => ['exists:bidang_hukum,id'],
            'wilayah_ids' => ['nullable', 'array'],
            'wilayah_ids.*' => ['exists:wilayah,id'],
        ]);

        $this->profilAdvokatService->simpanProfilLengkap($request->user(), $validated);

        return redirect()->route('advokat.profil.edit')
            ->with('success', 'Profil profesional berhasil diperbarui!');
    }
}
