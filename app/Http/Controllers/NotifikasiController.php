<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Services\NotifikasiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService
    ) {}

    /**
     * Tampilkan daftar seluruh notifikasi milik pengguna yang login.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $notifikasiList = Notifikasi::where('user_id', $user->id)
            ->latest('created_at')
            ->paginate(15);

        $jumlahBelumDibaca = $this->notifikasiService->jumlahBelumDibaca($user);

        return view('notifikasi.index', compact('notifikasiList', 'jumlahBelumDibaca'));
    }

    /**
     * Tandai satu notifikasi sebagai dibaca lalu arahkan ke tautannya.
     */
    public function baca(Request $request, int $id): RedirectResponse
    {
        $notifikasi = Notifikasi::findOrFail($id);

        if ((int) $notifikasi->user_id !== (int) $request->user()?->id) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses notifikasi ini.');
        }

        $this->notifikasiService->tandaiDibaca($notifikasi);

        return redirect($notifikasi->tautan ?: route('notifikasi.index'));
    }

    /**
     * Tandai seluruh notifikasi milik pengguna sebagai dibaca.
     */
    public function bacaSemua(Request $request): RedirectResponse
    {
        $this->notifikasiService->tandaiSemuaDibaca($request->user());

        return back()->with('success', 'Semua notifikasi telah ditandai dibaca.');
    }

    /**
     * Ambil jumlah notifikasi belum dibaca untuk polling lonceng (S15).
     */
    public function jumlah(Request $request): JsonResponse
    {
        return response()->json([
            'jumlah' => $this->notifikasiService->jumlahBelumDibaca($request->user()),
        ]);
    }
}
