<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    /**
     * Mengarahkan pengguna ke halaman profil sesuai peran akun masing-masing.
     */
    public function index(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        return match ($user->role) {
            'advokat'    => redirect()->route('advokat.profil.edit'),
            'masyarakat' => redirect()->route('masyarakat.profil.edit'),
            'admin'      => redirect()->route('admin.profil.edit'),
            default      => redirect('/'),
        };
    }
}
