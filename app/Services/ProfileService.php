<?php

namespace App\Services;

use App\Models\Konsultasi;
use App\Models\User;
use App\Models\VerifikasiEkonomi;
use App\Models\Wilayah;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProfileService
{
    private const ATURAN_FOTO = [
        'image',
        'mimes:jpeg,png,jpg,webp',
        'mimetypes:image/jpeg,image/png,image/webp',
        'max:2048',
    ];

    /**
     * Menghitung dua huruf inisial nama pengguna untuk fallback avatar.
     */
    public function hitungInisial(User $user, string $fallback = 'US'): string
    {
        $namaUser = $user->nama ?? $user->name ?? 'Pengguna';
        $bagianNama = preg_split('/\s+/', trim($namaUser)) ?: [];
        $huruf1 = mb_substr($bagianNama[0] ?? mb_substr($fallback, 0, 1), 0, 1);
        $huruf2 = mb_substr($bagianNama[1] ?? mb_substr($fallback, 1, 1), 0, 1);

        return mb_strtoupper($huruf1 . $huruf2);
    }

    /**
     * Mengambil daftar wilayah kabupaten/kota dan provinsi yang tersedia untuk pilihan domisili.
     */
    public function daftarWilayahAktif(): Collection
    {
        return Wilayah::whereIn('tingkat', ['kabupaten_kota', 'provinsi'])
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    public function dataDasborMasyarakat(User $user, ?string $statusFilter, string $tabAktif): array
    {
        $verifikasiEkonomi = Schema::hasTable('verifikasi_ekonomi')
            ? VerifikasiEkonomi::where('user_id', $user->id)->latest('id')->first()
            : null;

        $ringkasanKonsultasi = $this->muatRingkasanKonsultasi($user->id, $statusFilter);

        return array_merge([
            'user' => $user,
            'inisial' => $this->hitungInisial($user, 'MY'),
            'tabAktif' => $tabAktif,
            'wilayahList' => $this->daftarWilayahAktif(),
            'verifikasiEkonomi' => $verifikasiEkonomi,
            'adaDraf' => session()->has('draf_konsultasi'),
        ], $ringkasanKonsultasi);
    }

    /**
     * @param array<string, mixed> $opsi
     */
    public function perbaruiInfoUmumDariRequest(Request $request, array $opsi = []): void
    {
        $denganNik = (bool) ($opsi['dengan_nik'] ?? false);
        $denganAlamat = (bool) ($opsi['dengan_alamat'] ?? false);
        $maxHp = (int) ($opsi['max_no_hp'] ?? 20);

        $rules = [
            'nama' => ['required', 'string', 'max:255'],
            'no_hp' => ['required', 'string', 'max:' . $maxHp],
            'wilayah_id' => ['nullable', 'exists:wilayah,id'],
            'foto_profil' => array_merge(['nullable'], self::ATURAN_FOTO),
        ];

        if ($denganNik) {
            $rules['nik'] = ['nullable', 'numeric', 'digits:16'];
        }
        if ($denganAlamat) {
            $rules['alamat'] = ['nullable', 'string', 'max:500'];
        }

        $validated = $request->validate($rules, $this->pesanValidasiInfoUmum($opsi));
        $kolom = array_values(array_filter([
            'nama',
            'no_hp',
            'wilayah_id',
            $denganNik ? 'nik' : null,
            $denganAlamat ? 'alamat' : null,
        ]));

        $updateData = Arr::only($validated, $kolom);
        foreach ($kolom as $field) {
            if (isset($updateData[$field]) && is_string($updateData[$field])) {
                $trimmed = trim($updateData[$field]);
                $updateData[$field] = ($trimmed === '' && in_array($field, ['nik', 'alamat'], true))
                    ? null
                    : $trimmed;
            }
        }
        $user = $request->user();

        if ($request->hasFile('foto_profil')) {
            $updateData['foto_profil'] = $this->simpanFileAvatar($user, $request->file('foto_profil'));
        }

        $user->update($updateData);
    }

    /**
     * Memvalidasi dan menyimpan foto profil baru pengguna ke disk publik.
     */
    public function perbaruiFotoDariRequest(Request $request, string $pesanRequired = 'Silakan pilih berkas foto.'): void
    {
        $request->validate([
            'foto_profil' => array_merge(['required'], self::ATURAN_FOTO),
        ], [
            'foto_profil.required' => $pesanRequired,
            'foto_profil.image' => 'Berkas harus berupa gambar.',
            'foto_profil.mimes' => 'Format gambar harus JPG, PNG, atau WebP.',
            'foto_profil.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        $user = $request->user();
        $path = $this->simpanFileAvatar($user, $request->file('foto_profil'));
        $user->update(['foto_profil' => $path]);
    }

    /**
     * Menghapus berkas foto profil lama dan mengosongkan kolom foto_profil pengguna.
     */
    public function hapusFotoProfil(User $user): void
    {
        $this->hapusAvatarLama($user);
        $user->update(['foto_profil' => null]);
    }

    /**
     * Memvalidasi kata sandi saat ini dan memperbarui kata sandi baru pengguna.
     */
    public function perbaruiPasswordDariRequest(Request $request, bool $cekManual = false): bool
    {
        $currentRule = $cekManual ? ['required', 'string'] : ['required', 'current_password'];

        $validated = $request->validate([
            'current_password' => $currentRule,
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak cocok.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user = $request->user();
        if ($cekManual && ! Hash::check((string) ($validated['current_password'] ?? ''), $user->password)) {
            return false;
        }

        $user->update([
            'password' => Hash::make((string) $request->input('password')),
        ]);

        return true;
    }

    private function simpanFileAvatar(User $user, UploadedFile $file): string
    {
        $this->hapusAvatarLama($user);

        return $file->store('avatars', 'public');
    }

    private function hapusAvatarLama(User $user): void
    {
        if ($user->foto_profil && Storage::disk('public')->exists($user->foto_profil)) {
            Storage::disk('public')->delete($user->foto_profil);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function muatRingkasanKonsultasi(int $userId, ?string $statusFilter): array
    {
        if (! Schema::hasTable('konsultasi')) {
            return [
                'daftarKonsultasi' => collect(),
                'totalBerjalan' => 0,
                'totalSelesai' => 0,
            ];
        }

        $query = Konsultasi::with(['advokat.profilAdvokat', 'bidangHukum', 'pembayaran', 'ulasan'])
            ->where('masyarakat_id', $userId);

        if ($statusFilter && $statusFilter !== 'semua') {
            $query->where('status', $statusFilter);
        }

        $totalBerjalan = Konsultasi::where('masyarakat_id', $userId)
            ->whereIn('status', ['menunggu_pembayaran', 'diajukan', 'berlangsung'])
            ->count();

        $totalSelesai = Konsultasi::where('masyarakat_id', $userId)
            ->where('status', 'selesai')
            ->count();

        return [
            'daftarKonsultasi' => $query->latest('created_at')->get(),
            'totalBerjalan' => $totalBerjalan,
            'totalSelesai' => $totalSelesai,
        ];
    }

    /**
     * @param array<string, mixed> $opsi
     * @return array<string, string>
     */
    private function pesanValidasiInfoUmum(array $opsi): array
    {
        return [
            'nama.required' => (string) ($opsi['pesan_nama'] ?? 'Nama lengkap wajib diisi.'),
            'nik.digits' => 'NIK harus berjumlah tepat 16 digit angka.',
            'nik.numeric' => 'NIK hanya boleh berupa karakter angka.',
            'no_hp.required' => (string) ($opsi['pesan_no_hp'] ?? 'Nomor handphone / WhatsApp wajib diisi.'),
            'wilayah_id.exists' => 'Wilayah yang dipilih tidak valid.',
            'alamat.max' => 'Alamat maksimal terdiri dari 500 karakter.',
            'foto_profil.image' => 'File foto profil harus berupa gambar.',
            'foto_profil.mimes' => 'Format foto harus JPG, PNG, atau WebP.',
            'foto_profil.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
