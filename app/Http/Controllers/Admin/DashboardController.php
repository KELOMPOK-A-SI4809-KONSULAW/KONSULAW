<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\ProfilAdvokat;
use App\Models\User;
use App\Models\VerifikasiEkonomi;
use App\Services\VerifikasiEkonomiService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $ringkasan = [
            'advokat_terverifikasi' => ProfilAdvokat::where('status_verifikasi', ProfilAdvokat::STATUS_TERVERIFIKASI)->count(),
            'advokat_pending' => ProfilAdvokat::where('status_verifikasi', ProfilAdvokat::STATUS_PENDING)->count(),
            'laporan_baru' => Laporan::baru()->count(),
            'laporan_diproses' => Laporan::diproses()->count(),
            'total_pengguna' => User::count(),
            'pro_bono_pending' => VerifikasiEkonomi::whereIn('id', function ($query) {
                $query->selectRaw('MAX(id)')->from('verifikasi_ekonomi')->groupBy('user_id');
            })->where('status', VerifikasiEkonomiService::STATUS_PENDING)->count(),
        ];

        return view('admin.dashboard', compact('ringkasan'));
    }
}
