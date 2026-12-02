<?php

namespace App\Http\Controllers;

use App\Models\BidangHukum;
use App\Models\Konsultasi;
use App\Models\ProfilAdvokat;
use App\Models\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdvokatController extends Controller
{
    /**
     * Menampilkan halaman Direktori Advokat Terverifikasi dengan pencarian & filter lengkap (LAW-14 & LAW-15).
     */
    public function index(Request $request): View
    {
        if (! Schema::hasTable('profil_advokat')) {
            $advokatList = new LengthAwarePaginator([], 0, 9);
            $bidangHukumList = collect();
            $wilayahList = collect();
            $totalTerverifikasi = 0;
            $totalProBonoTersedia = 0;

            return view('advokat.index', compact(
                'advokatList',
                'bidangHukumList',
                'wilayahList',
                'totalTerverifikasi',
                'totalProBonoTersedia'
            ));
        }

        // Direktori publik hanya memuat advokat yang terverifikasi, akunnya aktif,
        // dan sedang membuka layanan (flowbisnis.md aturan direktori).
        $baseQuery = ProfilAdvokat::query()
            ->terverifikasi()
            ->where('ketersediaan', true);

        $totalTerverifikasi = (clone $baseQuery)->count();
        $totalProBonoTersedia = (clone $baseQuery)
            ->where('ketersediaan', true)
            ->whereColumn('kuota_probono', '>', 'kuota_terpakai')
            ->count();

        $query = (clone $baseQuery)
            ->with(['user.wilayah', 'bidangHukum', 'wilayahPraktik', 'ulasanDisetujui'])
            ->withCount('ulasanDisetujui')
            ->withAvg('ulasanDisetujui', 'rating');

        // 1. Pencarian kata kunci (nama advokat, biografi, pengalaman, organisasi, bidang, wilayah)
        if ($request->filled('q')) {
            $keyword = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($keyword) {
                $sub->where('biografi', 'like', '%' . $keyword . '%')
                    ->orWhere('pengalaman', 'like', '%' . $keyword . '%')
                    ->orWhere('nama_organisasi', 'like', '%' . $keyword . '%')
                    ->orWhereHas('user', function ($uq) use ($keyword) {
                        $uq->where('nama', 'like', '%' . $keyword . '%')
                           ->orWhere('name', 'like', '%' . $keyword . '%');
                    })
                    ->orWhereHas('bidangHukum', function ($bq) use ($keyword) {
                        $bq->where('nama', 'like', '%' . $keyword . '%');
                    })
                    ->orWhereHas('wilayahPraktik', function ($wq) use ($keyword) {
                        $wq->where('nama', 'like', '%' . $keyword . '%');
                    });
            });
        }

        // 2. Filter wilayah praktik / domisili
        if ($request->filled('wilayah')) {
            $wilayahVal = $request->input('wilayah');
            $query->where(function ($q) use ($wilayahVal) {
                $q->whereHas('wilayahPraktik', function ($wq) use ($wilayahVal) {
                    $wq->where('wilayah.id', $wilayahVal)
                       ->orWhere('wilayah.nama', 'like', '%' . $wilayahVal . '%');
                })->orWhereHas('user', function ($uq) use ($wilayahVal) {
                    $uq->where('wilayah_id', $wilayahVal)
                       ->orWhereHas('wilayah', function ($uwq) use ($wilayahVal) {
                           $uwq->where('nama', 'like', '%' . $wilayahVal . '%');
                       });
                });
            });
        }

        // 3. Filter bidang keahlian
        if ($request->filled('bidang') && $request->input('bidang') !== 'semua') {
            $bidangVal = $request->input('bidang');
            $query->whereHas('bidangHukum', function ($bq) use ($bidangVal) {
                $bq->where('bidang_hukum.id', $bidangVal)
                   ->orWhere('bidang_hukum.nama', $bidangVal);
            });
        }

        // 4. Filter rating minimum (hanya dari ulasan berstatus 'disetujui')
        if ($request->filled('rating_min')) {
            $ratingMin = max(0.0, min(5.0, (float) $request->input('rating_min')));
            if ($ratingMin > 0) {
                $nilaiMin = number_format($ratingMin, 2, '.', '');
                $query->whereRaw(
                    "(select avg(ulasan.rating) from ulasan where ulasan.advokat_id = profil_advokat.user_id and ulasan.status_moderasi = ?) >= {$nilaiMin}",
                    ['disetujui']
                );
            }
        }

        // 5. Filter ketersediaan kuota Pro Bono
        if ($request->boolean('pro_bono')) {
            $query->whereColumn('kuota_probono', '>', 'kuota_terpakai');
        }

        // 6. Filter hanya advokat yang sedang membuka layanan (FR-06)
        if ($request->boolean('tersedia')) {
            $query->where('ketersediaan', true);
        }

        // 7. Pengurutan hasil
        switch ($request->input('urutkan')) {
            case 'rating_tertinggi':
                $query->orderByRaw('COALESCE(ulasan_disetujui_avg_rating, 0) DESC')
                      ->orderByDesc('ulasan_disetujui_count');
                break;
            case 'tarif_terendah':
                $query->orderBy('tarif_konsultasi', 'asc');
                break;
            case 'tarif_tertinggi':
                $query->orderBy('tarif_konsultasi', 'desc');
                break;
            case 'pro_bono_terbanyak':
                $query->orderByRaw('(kuota_probono - kuota_terpakai) DESC')
                      ->orderByDesc('ketersediaan');
                break;
            default:
                $query->orderByDesc('ketersediaan')
                      ->latest('id');
                break;
        }

        $advokatList = $query->paginate(9)->withQueryString();

        $bidangHukumList = Schema::hasTable('bidang_hukum')
            ? BidangHukum::orderBy('nama')->get()
            : collect();

        $wilayahList = Schema::hasTable('wilayah')
            ? Wilayah::whereIn('tingkat', ['provinsi', 'kabupaten_kota'])->orderBy('nama')->get()
            : collect();

        if ($wilayahList->isEmpty() && Schema::hasTable('wilayah')) {
            $wilayahList = Wilayah::orderBy('nama')->get();
        }

        return view('advokat.index', compact(
            'advokatList',
            'bidangHukumList',
            'wilayahList',
            'totalTerverifikasi',
            'totalProBonoTersedia'
        ));
    }

    /**
     * Menampilkan halaman Detail Profil Advokat Terverifikasi publik (LAW-15 / FR-05).
     */
    public function show(Request $request, int $id): View
    {
        $advokat = ProfilAdvokat::query()
            ->terverifikasi()
            ->where('ketersediaan', true)
            ->with([
                'user.wilayah',
                'bidangHukum',
                'wilayahPraktik',
                'ulasanDisetujui' => function ($q) {
                    $q->with('masyarakat.wilayah')->latest('id');
                },
            ])
            ->findOrFail($id);

        $ulasanList = $advokat->ulasanDisetujui;
        $totalUlasan = $ulasanList->count();
        $ratingAvg = $totalUlasan > 0 ? round((float) $ulasanList->avg('rating'), 1) : null;

        // Distribusi bintang 5 -> 1
        $distribusiRating = [];
        for ($bintang = 5; $bintang >= 1; $bintang--) {
            $jumlah = $ulasanList->where('rating', $bintang)->count();
            $distribusiRating[$bintang] = [
                'jumlah' => $jumlah,
                'persen' => $totalUlasan > 0 ? (int) round(($jumlah / $totalUlasan) * 100) : 0,
            ];
        }

        // Cek apakah pengguna login (masyarakat) sudah memiliki konsultasi aktif dengan advokat ini (B5 README)
        $konsultasiAktif = null;
        if ($request->user() && $request->user()->role === 'masyarakat' && Schema::hasTable('konsultasi')) {
            $konsultasiAktif = Konsultasi::where('masyarakat_id', $request->user()->id)
                ->where('advokat_id', $advokat->user_id)
                ->whereIn('status', ['menunggu_pembayaran', 'diajukan', 'berlangsung'])
                ->latest('id')
                ->first();
        }

        // Rekomendasi advokat terverifikasi lainnya dengan bidang keahlian serupa
        $bidangIds = $advokat->bidangHukum->pluck('id')->toArray();
        $advokatSerupa = ProfilAdvokat::query()
            ->terverifikasi()
            ->where('ketersediaan', true)
            ->where('id', '!=', $advokat->id)
            ->when(! empty($bidangIds), function ($q) use ($bidangIds) {
                $q->whereHas('bidangHukum', fn ($bq) => $bq->whereIn('bidang_hukum.id', $bidangIds));
            })
            ->with(['user.wilayah', 'bidangHukum', 'wilayahPraktik', 'ulasanDisetujui'])
            ->take(3)
            ->get();

        return view('advokat.show', compact(
            'advokat',
            'ulasanList',
            'totalUlasan',
            'ratingAvg',
            'distribusiRating',
            'konsultasiAktif',
            'advokatSerupa'
        ));
    }
}
