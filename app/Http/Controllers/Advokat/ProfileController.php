<?php

namespace App\Http\Controllers\Advokat;

use App\Http\Controllers\Controller;
use App\Models\BidangHukum;
use App\Models\DokumenAdvokat;
use App\Models\ProfilAdvokat;
use App\Models\Wilayah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProfileController extends Controller
{
    /**
     * Menampilkan halaman Profil Saya advokat (multi-tab).
     */
    public function edit(Request $request): View
    {
        $user = $request->user() ?? auth()->user();

        // Buat profil draft jika belum ada (first-time login)
        $profil = $user->profilAdvokat ?? ProfilAdvokat::firstOrCreate(
            ['user_id' => $user->id],
            [
                'status_verifikasi' => 'belum_diajukan',
                'ketersediaan'      => true,
                'kuota_probono'     => 0,
                'tarif_konsultasi'  => 0,
            ]
        );

        // Reload relasi
        $profil->load(['bidangHukum', 'wilayahPraktik', 'dokumen', 'ulasan.masyarakat']);

        $daftarBidang      = BidangHukum::orderBy('nama')->get();
        $selectedBidangIds = $profil->bidangHukum->pluck('id')->toArray();

        $daftarWilayah     = Wilayah::whereIn('tingkat', ['kabupaten_kota', 'provinsi'])
            ->orderBy('tingkat')->orderBy('nama')->get();
        $selectedWilayahIds = $profil->wilayahPraktik->pluck('id')->toArray();

        // Hitung dokumen per jenis
        $dokumenMap = $profil->dokumen->keyBy('jenis');

        // Kelengkapan
        $persen = $profil->persentaseKelengkapan();

        // Rating rata-rata
        $ratingAvg    = $profil->ulasan->avg('rating');
        $jumlahUlasan = $profil->ulasan->count();

        // Tab aktif (dari query param atau default)
        $tabAktif = $request->get('tab', 'informasi-pribadi');

        return view('advokat.profil', compact(
            'user', 'profil', 'persen',
            'daftarBidang', 'selectedBidangIds',
            'daftarWilayah', 'selectedWilayahIds',
            'dokumenMap', 'ratingAvg', 'jumlahUlasan',
            'tabAktif'
        ));
    }

    /**
     * Simpan perubahan Tab Informasi Pribadi.
     */
    public function updateInfoPribadi(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'nama'        => ['required', 'string', 'max:255'],
            'no_hp'       => ['required', 'string', 'max:30'],
            'wilayah_id'  => ['nullable', 'exists:wilayah,id'],
            'foto_profil' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ], [
            'nama.required'     => 'Nama lengkap beserta gelar wajib diisi.',
            'no_hp.required'    => 'Nomor HP/WhatsApp aktif wajib diisi.',
            'foto_profil.image' => 'File foto profil harus berupa gambar.',
            'foto_profil.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'foto_profil.max'   => 'Ukuran foto maksimal 2 MB.',
        ]);

        $updateData = [
            'nama'       => $validated['nama'],
            'no_hp'      => $validated['no_hp'],
            'wilayah_id' => $validated['wilayah_id'] ?? null,
        ];

        if ($request->hasFile('foto_profil')) {
            if ($user->foto_profil && Storage::disk('public')->exists($user->foto_profil)) {
                Storage::disk('public')->delete($user->foto_profil);
            }
            $updateData['foto_profil'] = $request->file('foto_profil')->store('avatars', 'public');
        }

        $user->update($updateData);

        return redirect()->route('advokat.profil.edit', ['tab' => 'informasi-pribadi'])
            ->with('success', 'Informasi pribadi berhasil diperbarui.');
    }

    /**
     * Unggah atau perbarui foto profil secara instan.
     */
    public function updateFoto(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'foto_profil' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ], [
            'foto_profil.required' => 'Silakan pilih file foto terlebih dahulu.',
            'foto_profil.image'    => 'File yang diunggah harus berupa gambar.',
            'foto_profil.mimes'    => 'Format foto harus JPG, PNG, atau WebP.',
            'foto_profil.max'      => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        if ($user->foto_profil && Storage::disk('public')->exists($user->foto_profil)) {
            Storage::disk('public')->delete($user->foto_profil);
        }

        $path = $request->file('foto_profil')->store('avatars', 'public');
        $user->update(['foto_profil' => $path]);

        return back()->with('success', 'Foto profil berhasil diperbarui.');
    }

    /**
     * Hapus foto profil pengguna.
     */
    public function hapusFoto(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->foto_profil && Storage::disk('public')->exists($user->foto_profil)) {
            Storage::disk('public')->delete($user->foto_profil);
        }

        $user->update(['foto_profil' => null]);

        return back()->with('success', 'Foto profil berhasil dihapus.');
    }

    /**
     * Simpan perubahan Tab Data Profesional.
     */
    public function updateDataProfesional(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'no_kta'              => ['required', 'string', 'max:100'],
            'no_bas'              => ['required', 'string', 'max:100'],
            'pengalaman'          => ['required', 'integer', 'min:0', 'max:50'],
            'biografi'            => ['nullable', 'string', 'max:500'],
            'nama_organisasi'     => ['nullable', 'string', 'max:200'],
        ], [
            'no_kta.required'     => 'Nomor KTA (Kartu Tanda Anggota) wajib diisi.',
            'no_bas.required'     => 'Nomor Berita Acara Sumpah wajib diisi.',
            'pengalaman.required' => 'Tahun pengalaman wajib diisi.',
            'pengalaman.integer'  => 'Pengalaman harus berupa angka tahun.',
        ]);

        $profil = $user->profilAdvokat;
        $kredensialBerubah = $profil
            && $profil->isTerverifikasi()
            && ($profil->no_kta !== $validated['no_kta'] || $profil->no_bas !== $validated['no_bas']);

        $payload = [
            'no_kta'          => $validated['no_kta'],
            'no_lisensi'      => $validated['no_kta'],
            'no_bas'          => $validated['no_bas'],
            'pengalaman'      => $validated['pengalaman'] . ' tahun',
            'biografi'        => $validated['biografi'] ?? null,
            'nama_organisasi' => $validated['nama_organisasi'] ?? null,
        ];

        if ($kredensialBerubah) {
            $payload['status_verifikasi']  = ProfilAdvokat::STATUS_PENDING;
            $payload['diajukan_pada']      = now();
            $payload['catatan_verifikasi'] = null;
        }

        $user->profilAdvokat()->updateOrCreate(
            ['user_id' => $user->id],
            $payload
        );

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
        $user = $request->user();

        $validated = $request->validate([
            'bidang_hukum_ids'   => ['required', 'array', 'min:1'],
            'bidang_hukum_ids.*' => ['exists:bidang_hukum,id'],
            'wilayah_ids'        => ['required', 'array', 'min:1'],
            'wilayah_ids.*'      => ['exists:wilayah,id'],
        ], [
            'bidang_hukum_ids.required' => 'Pilih minimal satu bidang keahlian hukum.',
            'wilayah_ids.required'      => 'Pilih minimal satu wilayah praktik.',
        ]);

        $profil = $user->profilAdvokat()->firstOrCreate(
            ['user_id' => $user->id],
            ['status_verifikasi' => 'belum_diajukan', 'ketersediaan' => true]
        );

        $profil->bidangHukum()->sync($validated['bidang_hukum_ids']);
        $profil->wilayahPraktik()->sync($validated['wilayah_ids']);

        return redirect()->route('advokat.profil.edit', ['tab' => 'bidang-wilayah'])
            ->with('success', 'Bidang keahlian dan wilayah praktik berhasil diperbarui.');
    }

    /**
     * Upload dokumen verifikasi (KTA / BAS / Ijazah).
     */
    public function uploadDokumen(Request $request): RedirectResponse
    {
        $user = $request->user();

        $profil = $user->profilAdvokat()->firstOrCreate(
            ['user_id' => $user->id],
            ['status_verifikasi' => ProfilAdvokat::STATUS_BELUM_DIAJUKAN, 'ketersediaan' => true]
        );

        if ($profil->status_verifikasi === ProfilAdvokat::STATUS_PENDING) {
            if ($request->expectsJson()) {
                abort(403, 'Dokumen tidak dapat diubah saat pengajuan sedang diperiksa admin.');
            }

            return redirect()->route('advokat.profil.edit', ['tab' => 'dokumen-verifikasi'])
                ->with('error', 'Dokumen tidak dapat diubah karena pengajuan verifikasi Anda sedang diperiksa admin.');
        }

        $validated = $request->validate([
            'jenis' => ['required', 'in:KTA,BAS,Ijazah'],
            'file'  => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'mimetypes:application/pdf,image/jpeg,image/png',
                'max:5120',
            ],
        ], [
            'jenis.required'   => 'Jenis dokumen wajib dipilih (KTA, BAS, atau Ijazah).',
            'jenis.in'         => 'Jenis dokumen tidak valid. Pilih KTA, BAS, atau Ijazah.',
            'file.required'    => 'Berkas dokumen wajib dipilih sebelum mengunggah.',
            'file.file'        => 'Unggahan harus berupa berkas yang valid.',
            'file.mimes'       => 'Format berkas tidak didukung. Unggah berkas berformat PDF, JPG, atau PNG.',
            'file.mimetypes'   => 'Tipe berkas tidak valid. Pastikan berkas asli berformat PDF, JPG, atau PNG.',
            'file.max'         => 'Ukuran berkas melebihi 5 MB. Kompres atau pilih berkas yang lebih kecil.',
        ]);

        // Simpan file baru terlebih dahulu sebelum menghapus file lama
        $newPath = $request->file('file')->store(
            'dokumen/advokat/' . $user->id,
            'private'
        );

        if (! $newPath) {
            return redirect()->route('advokat.profil.edit', ['tab' => 'dokumen-verifikasi'])
                ->with('error', 'Gagal menyimpan berkas ke server. Silakan coba unggah ulang.');
        }

        $existing = DokumenAdvokat::where('profil_advokat_id', $profil->id)
            ->where('jenis', $validated['jenis'])
            ->first();
        $oldPath = $existing?->file;

        $wasTerverifikasi = $profil->isTerverifikasi();

        DB::transaction(function () use ($profil, $validated, $newPath, $wasTerverifikasi) {
            DokumenAdvokat::updateOrCreate(
                ['profil_advokat_id' => $profil->id, 'jenis' => $validated['jenis']],
                ['file' => $newPath, 'status' => 'pending', 'catatan_admin' => null]
            );

            if ($wasTerverifikasi) {
                $profil->update([
                    'status_verifikasi'  => ProfilAdvokat::STATUS_PENDING,
                    'diajukan_pada'      => now(),
                    'catatan_verifikasi' => null,
                ]);
            }
        });

        if ($oldPath && $oldPath !== $newPath && Storage::disk('private')->exists($oldPath)) {
            Storage::disk('private')->delete($oldPath);
        }

        $pesan = $wasTerverifikasi
            ? "Dokumen {$validated['jenis']} berhasil diperbarui. Status verifikasi Anda kembali menjadi Menunggu Pemeriksaan dan profil sementara tidak tampil di direktori hingga disetujui ulang."
            : "Dokumen {$validated['jenis']} berhasil diunggah.";

        return redirect()->route('advokat.profil.edit', ['tab' => 'dokumen-verifikasi'])
            ->with('success', $pesan);
    }

    /**
     * Kirim profil untuk diverifikasi admin.
     */
    public function kirimVerifikasi(Request $request): RedirectResponse
    {
        $user   = $request->user();
        $profil = $user->profilAdvokat;

        if (! $profil || ! in_array($profil->status_verifikasi, [ProfilAdvokat::STATUS_BELUM_DIAJUKAN, ProfilAdvokat::STATUS_DITOLAK], true)) {
            return redirect()->route('advokat.profil.edit', ['tab' => 'dokumen-verifikasi'])
                ->with('error', 'Pengajuan verifikasi hanya dapat dikirim saat status Belum Diajukan atau Ditolak.');
        }

        if (! $profil->siapDikirim()) {
            return redirect()->route('advokat.profil.edit', ['tab' => 'dokumen-verifikasi'])
                ->with('error', 'Lengkapi semua data profesional, bidang, wilayah, dan ketiga dokumen terlebih dahulu sebelum mengirim verifikasi.');
        }

        DB::transaction(function () use ($profil) {
            $profil->update([
                'status_verifikasi'  => ProfilAdvokat::STATUS_PENDING,
                'diajukan_pada'      => now(),
                'catatan_verifikasi' => null,
            ]);

            DokumenAdvokat::where('profil_advokat_id', $profil->id)
                ->where('status', 'tidak_valid')
                ->update([
                    'status'        => 'pending',
                    'catatan_admin' => null,
                ]);
        });

        return redirect()->route('advokat.profil.edit', ['tab' => 'dokumen-verifikasi'])
            ->with('success', 'Profil berhasil dikirim! Admin akan memeriksa dokumen Anda. Anda akan menerima notifikasi hasilnya.');
    }

    /**
     * Preview dokumen milik advokat sendiri secara inline dari disk private.
     */
    public function previewDokumen(Request $request, int $id): BinaryFileResponse
    {
        $dokumen = DokumenAdvokat::with('profilAdvokat')->findOrFail($id);

        if (! $dokumen->profilAdvokat || $dokumen->profilAdvokat->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses dokumen ini.');
        }

        $disk = Storage::disk('private');
        if (! $disk->exists($dokumen->file)) {
            abort(404, 'Berkas dokumen tidak ditemukan di penyimpanan server.');
        }

        $fullPath = $disk->path($dokumen->file);
        $mimeType = $disk->mimeType($dokumen->file) ?: 'application/octet-stream';
        $ext      = pathinfo($fullPath, PATHINFO_EXTENSION);
        $filename = "Dokumen_{$dokumen->jenis}" . ($ext ? ".{$ext}" : '');

        return response()->file($fullPath, [
            'Content-Type'           => $mimeType,
            'Content-Disposition'    => 'inline; filename="' . $filename . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, no-store',
        ]);
    }

    /**
     * Simpan Tarif & Ketersediaan.
     */
    public function updateTarifKetersediaan(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->merge(['ketersediaan' => $request->boolean('ketersediaan')]);

        $validated = $request->validate([
            'tarif_konsultasi'   => ['required', 'integer', 'min:0', 'max:100000000'],
            'ketersediaan'       => ['required', 'boolean'],
            'catatan_pembayaran' => ['nullable', 'string', 'max:500'],
        ], [
            'tarif_konsultasi.required' => 'Tarif konsultasi wajib diisi.',
            'tarif_konsultasi.integer'  => 'Tarif harus berupa angka bulat.',
            'tarif_konsultasi.min'      => 'Tarif konsultasi tidak boleh kurang dari 0.',
            'tarif_konsultasi.max'      => 'Tarif konsultasi maksimal Rp 100.000.000.',
        ]);

        $user->profilAdvokat()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'tarif_konsultasi' => $validated['tarif_konsultasi'],
                'tersedia'         => $validated['ketersediaan'],
                'ketersediaan'     => $validated['ketersediaan'],
            ]
        );

        return redirect()->route('advokat.profil.edit', ['tab' => 'tarif-ketersediaan'])
            ->with('success', 'Tarif dan ketersediaan berhasil diperbarui.');
    }

    /**
     * Simpan Kuota Pro Bono.
     */
    public function updateKuota(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'kuota_probono' => ['required', 'integer', 'min:0', 'max:100'],
        ], [
            'kuota_probono.required' => 'Kuota pro bono wajib diisi.',
            'kuota_probono.integer'  => 'Kuota harus berupa angka bulat.',
            'kuota_probono.max'      => 'Kuota maksimal 100 kasus per bulan.',
        ]);

        $profil = $user->profilAdvokat;
        if ($validated['kuota_probono'] < (int) ($profil?->kuota_terpakai ?? 0)) {
            return back()->withInput()->withErrors([
                'kuota_probono' => 'Total kuota tidak boleh lebih kecil daripada kuota yang sudah terpakai bulan ini.',
            ]);
        }

        $user->profilAdvokat()->updateOrCreate(
            ['user_id' => $user->id],
            ['kuota_probono' => $validated['kuota_probono']]
        );

        return redirect()->route('advokat.profil.edit', ['tab' => 'kuota-probono'])
            ->with('success', 'Kuota pro bono berhasil diperbarui.');
    }

    /**
     * Ganti password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password'      => ['required', 'string'],
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required'         => 'Kata sandi baru wajib diisi.',
            'password.min'              => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed'        => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        if (!Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.'])
                ->withInput()->with('tab_active', 'keamanan-akun');
        }

        $user->update(['password' => Hash::make($validated['password'])]);

        return redirect()->route('advokat.profil.edit', ['tab' => 'keamanan-akun'])
            ->with('success', 'Kata sandi berhasil diperbarui.');
    }

    /**
     * (Lama) Update profil lengkap sekaligus — tetap dipertahankan untuk kompatibilitas.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'no_kta'              => ['required', 'string', 'max:100'],
            'no_bas'              => ['nullable', 'string', 'max:100'],
            'tahun_mulai_praktik' => ['required', 'integer', 'min:1970', 'max:' . date('Y')],
            'tarif_konsultasi'    => ['required', 'numeric', 'min:0'],
            'biografi'            => ['required', 'string', 'min:20', 'max:2000'],
            'bidang_hukum_ids'   => ['required', 'array', 'min:1'],
            'bidang_hukum_ids.*' => ['exists:bidang_hukum,id'],
            'wilayah_ids'        => ['nullable', 'array'],
            'wilayah_ids.*'      => ['exists:wilayah,id'],
        ]);

        $profil = $user->profilAdvokat()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'no_kta'              => $validated['no_kta'],
                'no_lisensi'          => $validated['no_kta'],
                'no_bas'              => $validated['no_bas'] ?? null,
                'tahun_mulai_praktik' => $validated['tahun_mulai_praktik'],
                'tarif_konsultasi'    => $validated['tarif_konsultasi'],
                'biografi'            => $validated['biografi'],
                'pengalaman'          => $validated['biografi'],
            ]
        );

        $profil->bidangHukum()->sync($validated['bidang_hukum_ids']);
        $profil->wilayahPraktik()->sync($validated['wilayah_ids'] ?? []);

        return redirect()->route('advokat.profil.edit')
            ->with('success', 'Profil profesional berhasil diperbarui!');
    }
}
