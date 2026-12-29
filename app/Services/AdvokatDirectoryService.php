<?php

namespace App\Services;

use App\Models\BidangHukum;
use App\Models\Konsultasi;
use App\Models\Laporan;
use App\Models\ProfilAdvokat;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class AdvokatDirectoryService
{
    private const PER_HALAMAN = 9;

    private const STATUS_KONSULTASI_AKTIF = [
        'menunggu_pembayaran',
        'diajukan',
        'berlangsung',
    ];

    private const STATUS_ULASAN_DISETUJUI = 'disetujui';

    private const KATA_KUNCI_POPULER = [
        'Sengketa tanah',
        'Waris',
        'PHK',
        'Perdata',
        'Pidana',
        'UMKM',
    ];

    /**
     * Menyiapkan seluruh data untuk halaman Beranda (LAW-13 & LAW-30).
     *
     * @return array<string, mixed>
     */
    public function dataBeranda(Request $request): array
    {
        if (! Schema::hasTable('profil_advokat')) {
            return [
                'advokatList'      => collect(),
                'bidangHukumList'  => collect(),
                'wilayahList'      => collect(),
                'kataKunciPopuler' => self::KATA_KUNCI_POPULER,
            ];
        }

        $query = $this->queryDasarPublik();
        $query->with(['user.wilayah', 'bidangHukum', 'wilayahPraktik']);
        $query->withCount('ulasanDisetujui');
        $query->withAvg('ulasanDisetujui', 'rating');

        $kataKunci = trim((string) $request->input('q', ''));
        if ($kataKunci !== '') {
            $this->terapkanFilterKataKunci($query, $kataKunci);
        }

        $this->terapkanFilterUmum($query, $request);
        $this->terapkanPengurutan($query, $request->input('urutkan'), false);

        $opsi = $this->ambilOpsiFilter(false);

        return [
            'advokatList'      => $query->get(),
            'bidangHukumList'  => $opsi['bidangHukumList'],
            'wilayahList'      => $opsi['wilayahList'],
            'kataKunciPopuler' => self::KATA_KUNCI_POPULER,
        ];
    }

    /**
     * Menyiapkan seluruh data untuk halaman Direktori Advokat (LAW-14 & LAW-15).
     *
     * @return array<string, mixed>
     */
    public function dataDirektori(Request $request): array
    {
        if (! Schema::hasTable('profil_advokat')) {
            return $this->dataDirektoriKosong();
        }

        $baseQuery = $this->queryDasarPublik();
        $totalTerverifikasi = (clone $baseQuery)->count();
        $totalProBonoTersedia = $this->hitungAdvokatProBono($baseQuery);

        $query = clone $baseQuery;
        $query->with(['user.wilayah', 'bidangHukum', 'wilayahPraktik']);
        $query->withCount('ulasanDisetujui');
        $query->withAvg('ulasanDisetujui', 'rating');

        $this->terapkanFilterDirektori($query, $request);
        $this->terapkanPengurutan($query, $request->input('urutkan'), true);

        $advokatList = $query->paginate(self::PER_HALAMAN);
        $advokatList->withQueryString();

        $opsi = $this->ambilOpsiFilter(true);

        return [
            'advokatList'          => $advokatList,
            'bidangHukumList'      => $opsi['bidangHukumList'],
            'wilayahList'          => $opsi['wilayahList'],
            'totalTerverifikasi'   => $totalTerverifikasi,
            'totalProBonoTersedia' => $totalProBonoTersedia,
        ];
    }

    /**
     * Menyiapkan seluruh data untuk halaman Detail Profil Advokat (LAW-15).
     *
     * @return array<string, mixed>
     */
    public function dataDetail(int $profilAdvokatId, ?User $pengguna): array
    {
        $advokat = $this->muatDetailAdvokat($profilAdvokatId);
        $ulasanList = $advokat->ulasanDisetujui;
        $totalUlasan = $ulasanList->count();
        $ratingAvg = $totalUlasan > 0 ? round((float) $ulasanList->avg('rating'), 1) : null;

        $ulasanIds = $ulasanList->pluck('id')->all();
        $sudahLaporAdvokat = false;
        $ulasanSudahDilaporkanIds = [];

        if ($pengguna && $pengguna->role === 'masyarakat' && Schema::hasTable('laporan')) {
            $laporanAktif = Laporan::where('pelapor_id', $pengguna->id)
                ->aktif()
                ->where(function (Builder $q) use ($advokat, $ulasanIds) {
                    $q->where(function (Builder $sub) use ($advokat) {
                        $sub->where('target_tipe', Laporan::TARGET_ADVOKAT)
                            ->where('target_id', $advokat->id);
                    });
                    if (! empty($ulasanIds)) {
                        $q->orWhere(function (Builder $sub) use ($ulasanIds) {
                            $sub->where('target_tipe', Laporan::TARGET_ULASAN)
                                ->whereIn('target_id', $ulasanIds);
                        });
                    }
                })
                ->get(['target_tipe', 'target_id']);

            $sudahLaporAdvokat = $laporanAktif->contains(
                fn (Laporan $l) => $l->target_tipe === Laporan::TARGET_ADVOKAT && (int) $l->target_id === (int) $advokat->id
            );
            $ulasanSudahDilaporkanIds = $laporanAktif
                ->where('target_tipe', Laporan::TARGET_ULASAN)
                ->pluck('target_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        return [
            'advokat'                  => $advokat,
            'ulasanList'               => $ulasanList,
            'totalUlasan'              => $totalUlasan,
            'ratingAvg'                => $ratingAvg,
            'distribusiRating'         => $this->hitungDistribusiRating($ulasanList),
            'konsultasiAktif'          => $this->cariKonsultasiAktif($advokat, $pengguna),
            'advokatSerupa'            => $this->ambilAdvokatSerupa($advokat),
            'sudahLaporAdvokat'        => $sudahLaporAdvokat,
            'ulasanSudahDilaporkanIds' => $ulasanSudahDilaporkanIds,
        ];
    }

    private function queryDasarPublik(): Builder
    {
        $query = ProfilAdvokat::query();
        $query->terverifikasi();
        $query->where('tersedia', true);

        return $query;
    }

    private function hitungAdvokatProBono(Builder $baseQuery): int
    {
        $proBonoQuery = clone $baseQuery;
        $proBonoQuery->whereColumn('kuota_probono', '>', 'kuota_terpakai');

        return $proBonoQuery->count();
    }

    /**
     * @return array<string, mixed>
     */
    private function dataDirektoriKosong(): array
    {
        return [
            'advokatList'          => new LengthAwarePaginator([], 0, self::PER_HALAMAN),
            'bidangHukumList'      => collect(),
            'wilayahList'          => collect(),
            'totalTerverifikasi'   => 0,
            'totalProBonoTersedia' => 0,
        ];
    }

    private function terapkanFilterUmum(Builder $query, Request $request): void
    {
        $bidang = (string) $request->input('bidang', '');
        if ($bidang !== '' && $bidang !== 'semua') {
            $this->terapkanFilterBidang($query, $bidang);
        }

        if ($request->boolean('pro_bono')) {
            $query->whereColumn('kuota_probono', '>', 'kuota_terpakai');
        }

        $wilayah = (string) $request->input('wilayah', '');
        if ($wilayah !== '') {
            $this->terapkanFilterWilayah($query, $wilayah);
        }
    }

    private function terapkanFilterDirektori(Builder $query, Request $request): void
    {
        $kataKunci = trim((string) $request->input('q', ''));
        if ($kataKunci !== '') {
            $this->terapkanFilterKataKunci($query, $kataKunci);
        }

        $this->terapkanFilterUmum($query, $request);

        if ($request->filled('rating_min')) {
            $ratingMinimum = max(0.0, min(5.0, (float) $request->input('rating_min')));
            if ($ratingMinimum > 0) {
                $this->terapkanFilterRatingMinimum($query, $ratingMinimum);
            }
        }

        if ($request->boolean('tersedia')) {
            $query->where('tersedia', true);
        }
    }

    private function terapkanFilterKataKunci(Builder $query, string $kataKunci): void
    {
        $pola = '%' . $kataKunci . '%';

        $query->where(function (Builder $kataKunciQuery) use ($pola) {
            $kataKunciQuery->where('biografi', 'like', $pola);
            $kataKunciQuery->orWhere('pengalaman', 'like', $pola);
            $kataKunciQuery->orWhere('nama_organisasi', 'like', $pola);
            $kataKunciQuery->orWhereHas('user', function (Builder $userQuery) use ($pola) {
                $userQuery->where('nama', 'like', $pola);
            });
            $kataKunciQuery->orWhereHas('bidangHukum', function (Builder $bidangQuery) use ($pola) {
                $bidangQuery->where('nama', 'like', $pola);
            });
            $kataKunciQuery->orWhereHas('wilayahPraktik', function (Builder $wilayahQuery) use ($pola) {
                $wilayahQuery->where('nama', 'like', $pola);
            });
        });
    }

    private function terapkanFilterWilayah(Builder $query, string $nilaiWilayah): void
    {
        $pola = '%' . $nilaiWilayah . '%';
        $isNumericId = ctype_digit($nilaiWilayah);

        $query->where(function (Builder $filterQuery) use ($nilaiWilayah, $pola, $isNumericId) {
            $filterQuery->whereHas('wilayahPraktik', function (Builder $wilayahQuery) use ($nilaiWilayah, $pola, $isNumericId) {
                if ($isNumericId) {
                    $wilayahQuery->where('wilayah.id', (int) $nilaiWilayah)
                        ->orWhere('wilayah.nama', 'like', $pola);
                } else {
                    $wilayahQuery->where('wilayah.nama', 'like', $pola);
                }
            });
            $filterQuery->orWhereHas('user', function (Builder $userQuery) use ($nilaiWilayah, $pola, $isNumericId) {
                if ($isNumericId) {
                    $userQuery->where('wilayah_id', (int) $nilaiWilayah)
                        ->orWhereHas('wilayah', function (Builder $domisiliQuery) use ($pola) {
                            $domisiliQuery->where('nama', 'like', $pola);
                        });
                } else {
                    $userQuery->whereHas('wilayah', function (Builder $domisiliQuery) use ($pola) {
                        $domisiliQuery->where('nama', 'like', $pola);
                    });
                }
            });
        });
    }

    private function terapkanFilterBidang(Builder $query, string $nilaiBidang): void
    {
        $isNumericId = ctype_digit($nilaiBidang);

        $query->whereHas('bidangHukum', function (Builder $bidangQuery) use ($nilaiBidang, $isNumericId) {
            if ($isNumericId) {
                $bidangQuery->where('bidang_hukum.id', (int) $nilaiBidang)
                    ->orWhere('bidang_hukum.nama', $nilaiBidang);
            } else {
                $bidangQuery->where('bidang_hukum.nama', $nilaiBidang);
            }
        });
    }

    private function terapkanFilterRatingMinimum(Builder $query, float $ratingMinimum): void
    {
        $nilaiMin = number_format($ratingMinimum, 2, '.', '');
        $subquery = '(select avg(ulasan.rating) from ulasan where ulasan.advokat_id = profil_advokat.user_id and ulasan.status_moderasi = ?)';
        $query->whereRaw("{$subquery} >= {$nilaiMin}", [self::STATUS_ULASAN_DISETUJUI]);
    }

    private function terapkanPengurutan(Builder $query, ?string $urutkan, bool $modeDirektori): void
    {
        $pilihan = $urutkan ?? 'terbaru';

        if ($pilihan === 'tarif_terendah') {
            $query->orderBy('tarif_konsultasi', 'asc');
            return;
        }

        if ($pilihan === 'tarif_tertinggi') {
            $query->orderBy('tarif_konsultasi', 'desc');
            return;
        }

        if ($modeDirektori && $pilihan === 'rating_tertinggi') {
            $query->orderByRaw('COALESCE(ulasan_disetujui_avg_rating, 0) DESC');
            $query->orderByDesc('ulasan_disetujui_count');
            return;
        }

        if ($modeDirektori && $pilihan === 'pro_bono_terbanyak') {
            $query->orderByRaw('(kuota_probono - kuota_terpakai) DESC');
            $query->orderByDesc('tersedia');
            return;
        }

        if ($modeDirektori) {
            $query->orderByDesc('tersedia');
        }

        $query->latest('id');
    }

    /**
     * @return array{bidangHukumList: Collection, wilayahList: Collection}
     */
    private function ambilOpsiFilter(bool $hanyaWilayahUtama): array
    {
        $bidangHukumList = Schema::hasTable('bidang_hukum')
            ? BidangHukum::orderBy('nama')->get()
            : collect();

        $wilayahList = collect();
        if (Schema::hasTable('wilayah')) {
            $wilayahList = $hanyaWilayahUtama
                ? Wilayah::whereIn('tingkat', ['provinsi', 'kabupaten_kota'])->orderBy('nama')->get()
                : Wilayah::orderBy('nama')->get();

            if ($wilayahList->isEmpty()) {
                $wilayahList = Wilayah::orderBy('nama')->get();
            }
        }

        return [
            'bidangHukumList' => $bidangHukumList,
            'wilayahList'     => $wilayahList,
        ];
    }

    private function muatDetailAdvokat(int $profilAdvokatId): ProfilAdvokat
    {
        $query = $this->queryDasarPublik();
        $query->with([
            'user.wilayah',
            'bidangHukum',
            'wilayahPraktik',
            'ulasanDisetujui' => function ($ulasanQuery) {
                $ulasanQuery->with('masyarakat.wilayah');
                $ulasanQuery->latest('id');
            },
        ]);

        return $query->findOrFail($profilAdvokatId);
    }

    /**
     * @return array<int, array{jumlah: int, persen: int}>
     */
    private function hitungDistribusiRating(Collection $ulasanList): array
    {
        $totalUlasan = $ulasanList->count();
        $distribusi = [];

        for ($bintang = 5; $bintang >= 1; $bintang--) {
            $jumlah = $ulasanList->where('rating', $bintang)->count();
            $persen = $totalUlasan > 0 ? (int) round(($jumlah / $totalUlasan) * 100) : 0;
            $distribusi[$bintang] = [
                'jumlah' => $jumlah,
                'persen' => $persen,
            ];
        }

        return $distribusi;
    }

    private function cariKonsultasiAktif(ProfilAdvokat $advokat, ?User $pengguna): ?Konsultasi
    {
        if (! $pengguna || $pengguna->role !== 'masyarakat' || ! Schema::hasTable('konsultasi')) {
            return null;
        }

        $query = Konsultasi::where('masyarakat_id', $pengguna->id);
        $query->where('advokat_id', $advokat->user_id);
        $query->whereIn('status', self::STATUS_KONSULTASI_AKTIF);
        $query->latest('id');

        return $query->first();
    }

    private function ambilAdvokatSerupa(ProfilAdvokat $advokat): Collection
    {
        $bidangIds = $advokat->bidangHukum->modelKeys();

        $query = $this->queryDasarPublik();
        $query->where('id', '!=', $advokat->id);
        if (! empty($bidangIds)) {
            $query->whereHas('bidangHukum', function (Builder $bidangQuery) use ($bidangIds) {
                $bidangQuery->whereIn('bidang_hukum.id', $bidangIds);
            });
        }
        $query->with(['user.wilayah', 'bidangHukum', 'wilayahPraktik']);
        $query->withCount('ulasanDisetujui');
        $query->withAvg('ulasanDisetujui', 'rating');
        $query->take(3);

        return $query->get();
    }
}
