<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Konsultasi;
use App\Models\Laporan;
use App\Models\Pembayaran;
use App\Models\ProfilAdvokat;
use App\Models\User;
use App\Services\ProBonoAdminQueryService;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ProBonoAdminQueryService $proBonoQueryService
    ) {}

    /**
     * Menampilkan Dashboard Administrator dengan 4 kartu KPI tertaut (S14 / LAW-28 / baselineui.md).
     */
    public function index(): View
    {
        $advokatPendingLengkap = $this->hitungAdvokatPendingLengkap();
        $advokatPendingTotal = Schema::hasTable('profil_advokat')
            ? ProfilAdvokat::where('status_verifikasi', ProfilAdvokat::STATUS_PENDING)->count()
            : 0;

        $proBonoStats = $this->proBonoQueryService->hitungStatistikAntrean();
        $proBonoPending = (int) ($proBonoStats['totalPending'] ?? 0);

        $laporanBaru = Schema::hasTable('laporan')
            ? Laporan::where('status', Laporan::STATUS_BARU)->count()
            : 0;

        [$pembayaranLunasHariIni, $nominalLunasHariIni] = $this->hitungPembayaranLunasHariIni();

        $totalUser = User::count();
        $totalMasyarakat = User::where('role', 'masyarakat')->count();
        $totalAdvokat = User::where('role', 'advokat')->count();
        $totalUserNonaktif = User::where('status_akun', '!=', 'aktif')->count();

        $antreanAdvokatTerbaru = Schema::hasTable('profil_advokat')
            ? ProfilAdvokat::with(['user.wilayah', 'dokumen'])
                ->where('status_verifikasi', ProfilAdvokat::STATUS_PENDING)
                ->orderByRaw('COALESCE(diajukan_pada, created_at) ASC')
                ->take(5)
                ->get()
            : collect();

        $laporanTerbaru = Schema::hasTable('laporan')
            ? Laporan::with('pelapor')
                ->where('status', Laporan::STATUS_BARU)
                ->latest('created_at')
                ->take(5)
                ->get()
            : collect();

        $konsultasiBerlangsungAkunNonaktif = Schema::hasTable('konsultasi')
            ? Konsultasi::where('status', Konsultasi::STATUS_BERLANGSUNG)
                ->where(function ($query) {
                    $query->whereHas('masyarakat', fn ($u) => $u->where('status_akun', '!=', 'aktif'))
                        ->orWhereHas('advokat', fn ($u) => $u->where('status_akun', '!=', 'aktif'));
                })
                ->count()
            : 0;

        return view('admin.dashboard', compact(
            'advokatPendingLengkap',
            'advokatPendingTotal',
            'proBonoPending',
            'laporanBaru',
            'pembayaranLunasHariIni',
            'nominalLunasHariIni',
            'totalUser',
            'totalMasyarakat',
            'totalAdvokat',
            'totalUserNonaktif',
            'antreanAdvokatTerbaru',
            'laporanTerbaru',
            'konsultasiBerlangsungAkunNonaktif'
        ));
    }

    /**
     * Menghitung advokat berstatus pending yang telah melengkapi 3 dokumen wajib (Ijazah, BAS, KTA) sesuai S14.
     */
    private function hitungAdvokatPendingLengkap(): int
    {
        if (! Schema::hasTable('profil_advokat') || ! Schema::hasTable('dokumen_advokat')) {
            return 0;
        }

        return ProfilAdvokat::query()
            ->where('status_verifikasi', ProfilAdvokat::STATUS_PENDING)
            ->whereHas('dokumen', fn ($q) => $q->whereRaw('LOWER(jenis) = ?', ['ijazah']))
            ->whereHas('dokumen', fn ($q) => $q->whereRaw('LOWER(jenis) = ?', ['bas']))
            ->whereHas('dokumen', fn ($q) => $q->whereRaw('LOWER(jenis) = ?', ['kta']))
            ->count();
    }

    /**
     * Menghitung jumlah & nominal pembayaran berstatus lunas pada hari ini (zona Asia/Jakarta).
     *
     * @return array{0: int, 1: int}
     */
    private function hitungPembayaranLunasHariIni(): array
    {
        if (! Schema::hasTable('pembayaran')) {
            return [0, 0];
        }

        $awalHari = now('Asia/Jakarta')->startOfDay();
        $akhirHari = now('Asia/Jakarta')->endOfDay();

        $query = Pembayaran::query()
            ->where('status', 'lunas')
            ->where(function ($sub) use ($awalHari, $akhirHari) {
                $sub->whereBetween('paid_at', [$awalHari, $akhirHari])
                    ->orWhere(function ($fallback) use ($awalHari, $akhirHari) {
                        $fallback->whereNull('paid_at')
                            ->whereBetween('dibayar_pada', [$awalHari, $akhirHari]);
                    })
                    ->orWhere(function ($fallbackUpdate) use ($awalHari, $akhirHari) {
                        $fallbackUpdate->whereNull('paid_at')
                            ->whereNull('dibayar_pada')
                            ->whereBetween('updated_at', [$awalHari, $akhirHari]);
                    });
            });

        $jumlah = (clone $query)->count();
        $nominal = (int) (clone $query)
            ->selectRaw('COALESCE(SUM(CASE WHEN gross_amount > 0 THEN gross_amount ELSE jumlah END), 0) as total')
            ->value('total');

        return [$jumlah, $nominal];
    }
}
