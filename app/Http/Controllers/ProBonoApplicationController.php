<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VerifikasiEkonomi;
use App\Services\VerifikasiEkonomiService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ProBonoApplicationController extends Controller
{
    public function create(): View
    {
        $verifikasi = auth()->check()
            ? VerifikasiEkonomi::where('user_id', auth()->id())
                ->latest('id')
                ->first()
            : null;

        return view('pro_bono.create', compact('verifikasi'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (!$user) {
            return back()->withErrors([
                'auth' => 'Silakan login terlebih dahulu.',
            ]);
        }

        if ($user->role !== 'masyarakat') {
            return back()->withErrors([
                'auth' => 'Hanya masyarakat yang dapat mengajukan verifikasi ekonomi.',
            ]);
        }

        if ($user->status_akun !== 'aktif') {
            return back()->withErrors([
                'auth' => 'Akun Anda tidak aktif. Silakan hubungi layanan bantuan Konsulaw.',
            ]);
        }

        $validated = $request->validate([
            'dokumen' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value instanceof UploadedFile && ! VerifikasiEkonomiService::dokumenUnggahanValid($value)) {
                        $fail('Dokumen bukti ekonomi kosong atau isi berkas tidak sesuai format PDF, JPG, JPEG, atau PNG.');
                    }
                },
            ],
        ]);

        $newPath = null;

        try {
            $blocked = DB::transaction(function () use ($user, $validated, &$newPath): bool {
                $lockedUser = User::whereKey($user->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $existing = VerifikasiEkonomi::where('user_id', $lockedUser->id)
                    ->latest('id')
                    ->lockForUpdate()
                    ->first();

                if (
                    ($existing && in_array($existing->status, ['pending', 'pro_bono'], true))
                    || in_array($lockedUser->status_ekonomi, ['pending', 'pro_bono'], true)
                ) {
                    return true;
                }

                $newPath = $validated['dokumen']->store(
                    "verifikasi-ekonomi/{$lockedUser->id}",
                    'local'
                );

                if (! $newPath) {
                    throw new RuntimeException('Gagal menyimpan dokumen verifikasi ekonomi.');
                }

                VerifikasiEkonomi::create([
                    'user_id' => $lockedUser->id,
                    'dokumen' => $newPath,
                    'status'  => 'pending',
                ]);

                $lockedUser->update([
                    'status_ekonomi' => 'pending',
                ]);

                return false;
            });
        } catch (Throwable $exception) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }

            report($exception);

            return back()->with(
                'error',
                'Terjadi kesalahan saat menyimpan pengajuan. Silakan coba lagi.'
            );
        }

        if ($blocked) {
            return back()->with(
                'error',
                'Pengajuan sebelumnya masih diproses atau sudah disetujui.'
            );
        }

        return redirect()
            ->route('pro-bono.create')
            ->with('success', 'Pengajuan berhasil dikirim dan menunggu pemeriksaan admin.');
    }
}
