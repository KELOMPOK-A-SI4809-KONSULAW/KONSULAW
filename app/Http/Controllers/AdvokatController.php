<?php

namespace App\Http\Controllers;

use App\Models\ProfilAdvokat;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdvokatController extends Controller
{
    /**
     * Menampilkan halaman Direktori Advokat Terverifikasi publik (LAW-14 / FR-05).
     */
    public function index(Request $request): View
    {
        if (! Schema::hasTable('profil_advokat')) {
            $advokatList = new LengthAwarePaginator([], 0, 9);
            $totalTerverifikasi = 0;
            $totalProBonoTersedia = 0;

            return view('advokat.index', compact(
                'advokatList',
                'totalTerverifikasi',
                'totalProBonoTersedia'
            ));
        }

        $baseQuery = ProfilAdvokat::query()->terverifikasi();

        $totalTerverifikasi = (clone $baseQuery)->count();
        $totalProBonoTersedia = (clone $baseQuery)
            ->where('ketersediaan', true)
            ->where('kuota_probono', '>', 0)
            ->count();

        $advokatList = (clone $baseQuery)
            ->with(['user.wilayah', 'bidangHukum', 'wilayahPraktik', 'ulasan'])
            ->orderByDesc('ketersediaan')
            ->latest('id')
            ->paginate(9)
            ->withQueryString();

        return view('advokat.index', compact(
            'advokatList',
            'totalTerverifikasi',
            'totalProBonoTersedia'
        ));
    }
}
