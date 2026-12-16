<?php

namespace App\Http\Controllers\Advokat;

use App\Http\Controllers\Controller;
use App\Services\ProfilAdvokatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KuotaController extends Controller
{
    public function __construct(
        private readonly ProfilAdvokatService $profilAdvokatService
    ) {}

    /**
     * Menampilkan halaman khusus Kuota Pro Bono Advokat (S06 & baselineui.md).
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $profil = $this->profilAdvokatService->dapatkanAtauBuatProfil($user);

        return view('advokat.kuota', compact('user', 'profil'));
    }

    /**
     * Memperbarui total kuota Pro Bono bulanan (tidak boleh di bawah kuota terpakai).
     */
    public function update(Request $request): RedirectResponse
    {
        $terpakai = $this->profilAdvokatService->simpanKuotaDariRequest($request);
        if ($terpakai !== null) {
            return back()->withInput()->withErrors([
                'kuota_probono' => "Total kuota tidak boleh lebih kecil daripada kuota yang sudah terpakai bulan ini ({$terpakai}).",
            ]);
        }

        return redirect()->route('advokat.kuota.edit')
            ->with('success', 'Kuota Pro Bono berhasil diperbarui.');
    }
}
