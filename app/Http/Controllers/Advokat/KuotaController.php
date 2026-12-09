<?php

namespace App\Http\Controllers\Advokat;

use App\Http\Controllers\Controller;
use App\Models\ProfilAdvokat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KuotaController extends Controller
{
    /**
     * Menampilkan halaman khusus Kuota Pro Bono Advokat (S06 & baselineui.md).
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $profil = $user->profilAdvokat ?? ProfilAdvokat::firstOrCreate(
            ['user_id' => $user->id],
            [
                'status_verifikasi' => ProfilAdvokat::STATUS_BELUM_DIAJUKAN,
                'tersedia'          => true,
                'ketersediaan'      => true,
                'kuota_probono'     => 0,
                'kuota_terpakai'    => 0,
                'tarif_konsultasi'  => 0,
            ]
        );

        return view('advokat.kuota', compact('user', 'profil'));
    }

    /**
     * Memperbarui total kuota Pro Bono bulanan (tidak boleh di bawah kuota terpakai).
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'kuota_probono' => ['required', 'integer', 'min:0', 'max:100'],
        ], [
            'kuota_probono.required' => 'Total kuota pro bono wajib diisi.',
            'kuota_probono.integer'  => 'Total kuota pro bono harus berupa angka bulat.',
            'kuota_probono.min'      => 'Total kuota pro bono minimal 0.',
            'kuota_probono.max'      => 'Total kuota pro bono maksimal 100 per bulan.',
        ]);

        $profil = $user->profilAdvokat;
        $terpakai = (int) ($profil?->kuota_terpakai ?? 0);

        if ($validated['kuota_probono'] < $terpakai) {
            return back()->withInput()->withErrors([
                'kuota_probono' => "Total kuota tidak boleh lebih kecil daripada kuota yang sudah terpakai bulan ini ({$terpakai}).",
            ]);
        }

        $user->profilAdvokat()->updateOrCreate(
            ['user_id' => $user->id],
            ['kuota_probono' => (int) $validated['kuota_probono']]
        );

        return redirect()->route('advokat.kuota.edit')
            ->with('success', 'Kuota Pro Bono berhasil diperbarui.');
    }
}
