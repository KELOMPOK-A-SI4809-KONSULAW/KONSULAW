<?php

namespace App\Services;

use App\Models\Konsultasi;
use App\Models\Laporan;
use App\Models\ProfilAdvokat;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ModerasiService
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService
    ) {}

    /**
     * Menyiapkan data statistik, daftar laporan, dan daftar ulasan untuk panel moderasi admin.
     *
     * @param array<string, mixed> $queryParams
     * @return array<string, mixed>
     */
    public function dataHalamanModerasi(array $queryParams): array
    {
        $filters = $this->normalisasiFilter($queryParams);
        $tabelSiap = Schema::hasTable('laporan') && Schema::hasTable('ulasan');

        if (! $tabelSiap) {
            return array_merge($filters, $this->dataKosongModerasi());
        }

        return array_merge($filters, $this->bangunStatistik(), [
            'tabelSiap' => true,
            'laporanList' => $this->muatDaftarLaporan($filters),
            'ulasanList' => $this->muatDaftarUlasan($filters),
        ]);
    }

    /**
     * Memperbarui status tindak lanjut laporan dan menyembunyikan ulasan terkait bila diminta.
     *
     * @param array<string, mixed> $validated
     * @throws AuthorizationException
     */
    public function tindakLanjutLaporan(int $id, array $validated, ?User $admin): bool
    {
        $this->pastikanAdminAktif($admin);

        $laporan = null;
        $statusBerubah = false;
        $ulasanDisembunyikan = false;

        DB::transaction(function () use ($id, $validated, $admin, &$laporan, &$statusBerubah, &$ulasanDisembunyikan): void {
            $query = Laporan::with('pelapor')->whereKey($id);
            $laporan = $query->lockForUpdate()->firstOrFail();

            $statusBerubah = $laporan->status !== $validated['status'];
            $laporan->update([
                'status' => $validated['status'],
                'ditangani_oleh' => $admin?->id,
            ]);

            $ulasanDisembunyikan = $this->sembunyikanUlasanJikaDiminta($laporan, $validated);
        });

        $this->kirimNotifikasiJikaBerubah($laporan, $statusBerubah);

        return $ulasanDisembunyikan;
    }

    /**
     * Mengubah status moderasi ulasan secara langsung dan menyinkronkan rating rata-rata advokat.
     *
     * @param array<string, mixed> $validated
     * @throws AuthorizationException
     */
    public function moderasiUlasanLangsung(int $id, array $validated, ?User $admin): Ulasan
    {
        $this->pastikanAdminAktif($admin);

        $laporanDiselesaikan = new EloquentCollection();

        $ulasan = DB::transaction(function () use ($id, $validated, $admin, &$laporanDiselesaikan): Ulasan {
            $ulasan = Ulasan::whereKey($id)->lockForUpdate()->firstOrFail();
            $ulasan->update(['status_moderasi' => $validated['status_moderasi']]);
            Ulasan::sinkronkanRatingAdvokat((int) $ulasan->advokat_id);

            if (! empty($validated['tandai_laporan_selesai']) && Schema::hasTable('laporan')) {
                $laporanDiselesaikan = $this->selesaikanLaporanAktifUlasan($ulasan->id, $admin);
            }

            return $ulasan;
        });

        foreach ($laporanDiselesaikan as $laporan) {
            $this->kirimNotifikasiTindakLanjut($laporan);
        }

        return $ulasan;
    }

    /**
     * @param array<string, mixed> $queryParams
     * @return array<string, string>
     */
    private function normalisasiFilter(array $queryParams): array
    {
        $tab = (string) ($queryParams['tab'] ?? 'laporan');
        $status = (string) ($queryParams['status'] ?? 'semua');
        $tipe = (string) ($queryParams['target_tipe'] ?? 'semua');
        $moderasi = (string) ($queryParams['status_moderasi'] ?? 'semua');

        return [
            'tab' => in_array($tab, ['laporan', 'ulasan'], true) ? $tab : 'laporan',
            'filterStatus' => in_array($status, array_merge(['semua'], Laporan::STATUSES), true) ? $status : 'semua',
            'filterTipe' => in_array($tipe, array_merge(['semua'], Laporan::TARGET_TIPES), true) ? $tipe : 'semua',
            'filterModerasi' => in_array($moderasi, array_merge(['semua'], Ulasan::STATUSES), true) ? $moderasi : 'semua',
            'kataKunci' => trim((string) ($queryParams['q'] ?? '')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dataKosongModerasi(): array
    {
        return [
            'tabelSiap' => false,
            'totalBaru' => 0,
            'totalDiproses' => 0,
            'totalSelesai' => 0,
            'totalUlasanDitolak' => 0,
            'laporanList' => new LengthAwarePaginator([], 0, 12),
            'ulasanList' => new LengthAwarePaginator([], 0, 12),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function bangunStatistik(): array
    {
        return [
            'totalBaru' => Laporan::baru()->count(),
            'totalDiproses' => Laporan::diproses()->count(),
            'totalSelesai' => Laporan::selesai()->count(),
            'totalUlasanDitolak' => Ulasan::ditolak()->count(),
        ];
    }

    /**
     * @param array<string, string> $filters
     */
    private function muatDaftarLaporan(array $filters): LengthAwarePaginator
    {
        $query = Laporan::query()->with(['pelapor.wilayah', 'petugas']);
        $query->orderByRaw("CASE WHEN status = 'baru' THEN 0 WHEN status = 'diproses' THEN 1 ELSE 2 END ASC")
            ->orderByDesc('id');

        if ($filters['filterStatus'] !== 'semua') {
            $query->status($filters['filterStatus']);
        }
        if ($filters['filterTipe'] !== 'semua') {
            $query->targetTipe($filters['filterTipe']);
        }
        if ($filters['kataKunci'] !== '') {
            $this->terapkanPencarianLaporan($query, $filters['kataKunci']);
        }

        $paginator = $query->paginate(12, ['*'], 'laporan_page')->withQueryString();
        $this->lampirkanTarget($paginator->getCollection());

        return $paginator;
    }

    private function terapkanPencarianLaporan($query, string $kataKunci): void
    {
        $query->where(function ($sub) use ($kataKunci): void {
            $sub->where('alasan', 'like', '%' . $kataKunci . '%')
                ->orWhereHas('pelapor', function ($pq) use ($kataKunci): void {
                    $pq->where('nama', 'like', '%' . $kataKunci . '%')
                        ->orWhere('email', 'like', '%' . $kataKunci . '%');
                });
        });
    }

    /**
     * @param array<string, string> $filters
     */
    private function muatDaftarUlasan(array $filters): LengthAwarePaginator
    {
        $query = Ulasan::query()->with(['masyarakat', 'advokat', 'konsultasi']);
        $query->withCount(['laporan as jumlah_laporan_aktif' => fn ($q) => $q->aktif()]);
        $query->orderByDesc('jumlah_laporan_aktif')->orderByDesc('id');

        if ($filters['filterModerasi'] !== 'semua') {
            $query->statusModerasi($filters['filterModerasi']);
        }
        if ($filters['kataKunci'] !== '') {
            $this->terapkanPencarianUlasan($query, $filters['kataKunci']);
        }

        return $query->paginate(12, ['*'], 'ulasan_page')->withQueryString();
    }

    private function terapkanPencarianUlasan($query, string $kataKunci): void
    {
        $kata = '%' . $kataKunci . '%';
        $query->where(function ($sub) use ($kata): void {
            $sub->where('komentar', 'like', $kata)
                ->orWhereHas('masyarakat', fn ($mq) => $mq->where('nama', 'like', $kata))
                ->orWhereHas('advokat', fn ($aq) => $aq->where('nama', 'like', $kata));
        });
    }

    private function lampirkanTarget(EloquentCollection $laporanCollection): void
    {
        if ($laporanCollection->isEmpty()) {
            return;
        }

        $advokatMap = $this->muatTargetMap(
            $this->kumpulkanTargetIds($laporanCollection, Laporan::TARGET_ADVOKAT),
            fn (Collection $ids) => ProfilAdvokat::with('user')->whereIn('id', $ids)->get()
        );
        $konsultasiMap = $this->muatTargetMap(
            $this->kumpulkanTargetIds($laporanCollection, Laporan::TARGET_LAYANAN),
            fn (Collection $ids) => Konsultasi::with(['masyarakat', 'advokat'])->whereIn('id', $ids)->get()
        );
        $ulasanMap = $this->muatTargetMap(
            $this->kumpulkanTargetIds($laporanCollection, Laporan::TARGET_ULASAN),
            fn (Collection $ids) => Ulasan::with(['masyarakat', 'advokat', 'konsultasi'])->whereIn('id', $ids)->get()
        );

        foreach ($laporanCollection as $laporan) {
            $target = match ($laporan->target_tipe) {
                Laporan::TARGET_ADVOKAT => $advokatMap->get($laporan->target_id),
                Laporan::TARGET_LAYANAN => $konsultasiMap->get($laporan->target_id),
                Laporan::TARGET_ULASAN => $ulasanMap->get($laporan->target_id),
                default => null,
            };
            $laporan->setAttribute('target_detail', $target);
        }
    }

    private function kumpulkanTargetIds(EloquentCollection $koleksi, string $tipe): Collection
    {
        $filtered = $koleksi->where('target_tipe', $tipe);
        $plucked = $filtered->pluck('target_id')->filter();

        return $plucked->unique()->values();
    }

    private function muatTargetMap(Collection $ids, callable $loader): Collection
    {
        if ($ids->isEmpty()) {
            return collect();
        }

        return $loader($ids)->keyBy('id');
    }

    /**
     * @param array<string, mixed> $validated
     */
    private function sembunyikanUlasanJikaDiminta(Laporan $laporan, array $validated): bool
    {
        $mintaSembunyikan = ($validated['aksi_ulasan'] ?? null) === 'sembunyikan';
        if ($laporan->target_tipe !== Laporan::TARGET_ULASAN || ! $mintaSembunyikan || ! Schema::hasTable('ulasan')) {
            return false;
        }

        $ulasan = Ulasan::whereKey($laporan->target_id)->lockForUpdate()->first();
        if (! $ulasan || $ulasan->status_moderasi === Ulasan::STATUS_DITOLAK) {
            return false;
        }

        $ulasan->update(['status_moderasi' => Ulasan::STATUS_DITOLAK]);
        Ulasan::sinkronkanRatingAdvokat((int) $ulasan->advokat_id);

        return true;
    }

    private function selesaikanLaporanAktifUlasan(int $ulasanId, ?User $admin): EloquentCollection
    {
        $query = Laporan::with('pelapor')
            ->where('target_tipe', Laporan::TARGET_ULASAN)
            ->where('target_id', $ulasanId);
        $laporanAktif = $query->aktif()->lockForUpdate()->get();

        if ($laporanAktif->isEmpty()) {
            return $laporanAktif;
        }

        Laporan::whereIn('id', $laporanAktif->pluck('id'))->update([
            'status' => Laporan::STATUS_SELESAI,
            'ditangani_oleh' => $admin?->id,
        ]);

        $laporanAktif->each(function (Laporan $item) use ($admin): void {
            $item->status = Laporan::STATUS_SELESAI;
            $item->ditangani_oleh = $admin?->id;
        });

        return $laporanAktif;
    }

    private function kirimNotifikasiJikaBerubah(?Laporan $laporan, bool $statusBerubah): void
    {
        $statusNotifikasi = [Laporan::STATUS_DIPROSES, Laporan::STATUS_SELESAI];
        if ($laporan && $statusBerubah && in_array($laporan->status, $statusNotifikasi, true)) {
            $this->kirimNotifikasiTindakLanjut($laporan);
        }
    }

    private function kirimNotifikasiTindakLanjut(Laporan $laporan): void
    {
        if (! Schema::hasTable('notifikasi') || ! $laporan->pelapor) {
            return;
        }

        $isi = $laporan->isSelesai()
            ? "Laporan Anda terkait {$laporan->labelTargetTipe()} telah selesai ditinjau dan ditindaklanjuti oleh tim administrator."
            : "Laporan Anda terkait {$laporan->labelTargetTipe()} sedang dalam peninjauan oleh tim administrator.";

        $this->notifikasiService->kirim(
            $laporan->pelapor,
            \App\Models\Notifikasi::TIPE_LAPORAN_DITINDAKLANJUTI,
            'Pembaruan Status Laporan',
            $isi,
            route('notifikasi.index')
        );
    }

    /**
     * @throws AuthorizationException
     */
    private function pastikanAdminAktif(?User $admin): void
    {
        if (! $admin || $admin->role !== 'admin' || $admin->status_akun !== 'aktif') {
            throw new AuthorizationException('Hanya administrator aktif yang dapat melakukan moderasi.');
        }
    }
}
