<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Konsultasi;
use App\Models\Laporan;
use App\Models\ProfilAdvokat;
use App\Models\Ulasan;
use App\Services\NotifikasiService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModerasiController extends Controller
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService
    ) {}

    /**
     * Menampilkan halaman antrean laporan pengguna & moderasi ulasan admin (FR-15 / PBI-08 / S12).
     */
    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['laporan', 'ulasan'], true)
            ? (string) $request->query('tab')
            : 'laporan';

        $filterStatus = (string) $request->query('status', 'semua');
        if (! in_array($filterStatus, array_merge(['semua'], Laporan::STATUSES), true)) {
            $filterStatus = 'semua';
        }

        $filterTipe = (string) $request->query('target_tipe', 'semua');
        if (! in_array($filterTipe, array_merge(['semua'], Laporan::TARGET_TIPES), true)) {
            $filterTipe = 'semua';
        }

        $filterModerasi = (string) $request->query('status_moderasi', 'semua');
        if (! in_array($filterModerasi, array_merge(['semua'], Ulasan::STATUSES), true)) {
            $filterModerasi = 'semua';
        }

        $kataKunci = trim((string) $request->query('q', ''));
        $tabelSiap = Schema::hasTable('laporan') && Schema::hasTable('ulasan');

        if (! $tabelSiap) {
            return view('admin.laporan.index', [
                'tab' => $tab,
                'tabelSiap' => false,
                'filterStatus' => $filterStatus,
                'filterTipe' => $filterTipe,
                'filterModerasi' => $filterModerasi,
                'kataKunci' => $kataKunci,
                'totalBaru' => 0,
                'totalDiproses' => 0,
                'totalSelesai' => 0,
                'totalUlasanDitolak' => 0,
                'laporanList' => new LengthAwarePaginator([], 0, 12),
                'ulasanList' => new LengthAwarePaginator([], 0, 12),
            ]);
        }

        $statistik = $this->bangunStatistik();
        $laporanList = $this->muatDaftarLaporan($filterStatus, $filterTipe, $kataKunci);
        $ulasanList = $this->muatDaftarUlasan($filterModerasi, $kataKunci);

        return view('admin.laporan.index', array_merge($statistik, [
            'tab' => $tab,
            'tabelSiap' => true,
            'filterStatus' => $filterStatus,
            'filterTipe' => $filterTipe,
            'filterModerasi' => $filterModerasi,
            'kataKunci' => $kataKunci,
            'laporanList' => $laporanList,
            'ulasanList' => $ulasanList,
        ]));
    }

    /**
     * Menindaklanjuti laporan pengguna dan menyinkronkan moderasi ulasan bila dipilih (S12).
     */
    public function tindakLanjut(Request $request, int $id): RedirectResponse
    {
        if (! Schema::hasTable('laporan')) {
            return redirect()->route('admin.laporan.index')
                ->with('error', 'Tabel laporan belum dimigrasi. Jalankan migrasi database terlebih dahulu.');
        }

        $validated = $request->validate([
            'status'      => ['required', Rule::in(Laporan::STATUSES)],
            'aksi_ulasan' => ['nullable', Rule::in(['pertahankan', 'sembunyikan'])],
        ], [
            'status.required' => 'Status tindak lanjut laporan wajib dipilih.',
            'status.in'       => 'Status tindak lanjut laporan tidak valid.',
            'aksi_ulasan.in'  => 'Pilihan tindakan moderasi ulasan tidak valid.',
        ]);

        $admin = $request->user();
        $laporan = null;
        $statusBerubah = false;
        $ulasanDisembunyikan = false;

        DB::transaction(function () use ($id, $validated, $admin, &$laporan, &$statusBerubah, &$ulasanDisembunyikan): void {
            $laporan = Laporan::with('pelapor')
                ->whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            $statusSebelumnya = $laporan->status;
            $statusBerubah = $statusSebelumnya !== $validated['status'];

            $laporan->update([
                'status'         => $validated['status'],
                'ditangani_oleh' => $admin?->id,
            ]);

            if (
                $laporan->target_tipe === Laporan::TARGET_ULASAN
                && ($validated['aksi_ulasan'] ?? null) === 'sembunyikan'
                && Schema::hasTable('ulasan')
            ) {
                $ulasan = Ulasan::whereKey($laporan->target_id)->lockForUpdate()->first();
                if ($ulasan && $ulasan->status_moderasi !== Ulasan::STATUS_DITOLAK) {
                    $ulasan->update(['status_moderasi' => Ulasan::STATUS_DITOLAK]);
                    Ulasan::sinkronkanRatingAdvokat((int) $ulasan->advokat_id);
                    $ulasanDisembunyikan = true;
                }
            }
        });

        if (
            $laporan
            && $statusBerubah
            && in_array($laporan->status, [Laporan::STATUS_DIPROSES, Laporan::STATUS_SELESAI], true)
        ) {
            $this->kirimNotifikasiTindakLanjut($laporan);
        }

        $pesan = $ulasanDisembunyikan
            ? 'Laporan berhasil ditindaklanjuti, ulasan disembunyikan dari publik, dan rata-rata rating advokat telah diperbarui.'
            : 'Status tindak lanjut laporan berhasil diperbarui.';

        return redirect()
            ->route('admin.laporan.index', ['tab' => 'laporan'])
            ->with('success', $pesan);
    }

    /**
     * Memperbarui status moderasi ulasan secara langsung oleh admin (FR-15).
     */
    public function moderasiUlasan(Request $request, int $id): RedirectResponse
    {
        if (! Schema::hasTable('ulasan')) {
            return redirect()->route('admin.laporan.index', ['tab' => 'ulasan'])
                ->with('error', 'Tabel ulasan belum dimigrasi. Jalankan migrasi database terlebih dahulu.');
        }

        $validated = $request->validate([
            'status_moderasi'         => ['required', Rule::in(Ulasan::STATUSES)],
            'tandai_laporan_selesai'  => ['nullable', 'boolean'],
        ], [
            'status_moderasi.required' => 'Status moderasi ulasan wajib dipilih.',
            'status_moderasi.in'       => 'Status moderasi ulasan tidak valid.',
        ]);

        $admin = $request->user();
        $laporanDiselesaikan = new EloquentCollection();

        $ulasan = DB::transaction(function () use ($id, $validated, $admin, &$laporanDiselesaikan): Ulasan {
            $ulasan = Ulasan::whereKey($id)->lockForUpdate()->firstOrFail();
            $ulasan->update([
                'status_moderasi' => $validated['status_moderasi'],
            ]);

            Ulasan::sinkronkanRatingAdvokat((int) $ulasan->advokat_id);

            if (! empty($validated['tandai_laporan_selesai']) && Schema::hasTable('laporan')) {
                $laporanAktif = Laporan::with('pelapor')
                    ->where('target_tipe', Laporan::TARGET_ULASAN)
                    ->where('target_id', $ulasan->id)
                    ->aktif()
                    ->lockForUpdate()
                    ->get();

                if ($laporanAktif->isNotEmpty()) {
                    Laporan::whereIn('id', $laporanAktif->pluck('id'))
                        ->update([
                            'status'         => Laporan::STATUS_SELESAI,
                            'ditangani_oleh' => $admin?->id,
                        ]);

                    $laporanAktif->each(function (Laporan $item) use ($admin): void {
                        $item->status = Laporan::STATUS_SELESAI;
                        $item->ditangani_oleh = $admin?->id;
                    });
                    $laporanDiselesaikan = $laporanAktif;
                }
            }

            return $ulasan;
        });

        foreach ($laporanDiselesaikan as $laporan) {
            $this->kirimNotifikasiTindakLanjut($laporan);
        }

        return redirect()
            ->route('admin.laporan.index', ['tab' => 'ulasan'])
            ->with('success', "Status moderasi ulasan diperbarui menjadi {$ulasan->labelStatusModerasi()} dan rata-rata rating advokat telah disinkronkan.");
    }

    /**
     * @return array<string, int>
     */
    private function bangunStatistik(): array
    {
        return [
            'totalBaru'          => Laporan::baru()->count(),
            'totalDiproses'      => Laporan::diproses()->count(),
            'totalSelesai'       => Laporan::selesai()->count(),
            'totalUlasanDitolak' => Ulasan::ditolak()->count(),
        ];
    }

    private function muatDaftarLaporan(string $filterStatus, string $filterTipe, string $kataKunci): LengthAwarePaginator
    {
        $query = Laporan::query()
            ->with(['pelapor.wilayah', 'petugas'])
            ->orderByRaw("CASE WHEN status = 'baru' THEN 0 WHEN status = 'diproses' THEN 1 ELSE 2 END ASC")
            ->orderByDesc('id');

        if ($filterStatus !== 'semua') {
            $query->status($filterStatus);
        }

        if ($filterTipe !== 'semua') {
            $query->targetTipe($filterTipe);
        }

        if ($kataKunci !== '') {
            $query->where(function ($sub) use ($kataKunci): void {
                $sub->where('alasan', 'like', '%' . $kataKunci . '%')
                    ->orWhereHas('pelapor', function ($pq) use ($kataKunci): void {
                        $pq->where('nama', 'like', '%' . $kataKunci . '%')
                            ->orWhere('email', 'like', '%' . $kataKunci . '%');
                    });
            });
        }

        $paginator = $query->paginate(12, ['*'], 'laporan_page')->withQueryString();
        $this->lampirkanTarget($paginator->getCollection());

        return $paginator;
    }

    private function muatDaftarUlasan(string $filterModerasi, string $kataKunci): LengthAwarePaginator
    {
        $query = Ulasan::query()
            ->with(['masyarakat', 'advokat', 'konsultasi'])
            ->withCount(['laporan as jumlah_laporan_aktif' => fn ($q) => $q->aktif()])
            ->orderByDesc('jumlah_laporan_aktif')
            ->orderByDesc('id');

        if ($filterModerasi !== 'semua') {
            $query->statusModerasi($filterModerasi);
        }

        if ($kataKunci !== '') {
            $query->where(function ($sub) use ($kataKunci): void {
                $sub->where('komentar', 'like', '%' . $kataKunci . '%')
                    ->orWhereHas('masyarakat', fn ($mq) => $mq->where('nama', 'like', '%' . $kataKunci . '%'))
                    ->orWhereHas('advokat', fn ($aq) => $aq->where('nama', 'like', '%' . $kataKunci . '%'));
            });
        }

        return $query->paginate(12, ['*'], 'ulasan_page')->withQueryString();
    }

    /**
     * Memuat model target secara massal agar terhindar dari query N+1 di daftar laporan.
     */
    private function lampirkanTarget(EloquentCollection $laporanCollection): void
    {
        if ($laporanCollection->isEmpty()) {
            return;
        }

        $advokatIds = $laporanCollection
            ->where('target_tipe', Laporan::TARGET_ADVOKAT)
            ->pluck('target_id')
            ->filter()
            ->unique()
            ->values();

        $layananIds = $laporanCollection
            ->where('target_tipe', Laporan::TARGET_LAYANAN)
            ->pluck('target_id')
            ->filter()
            ->unique()
            ->values();

        $ulasanIds = $laporanCollection
            ->where('target_tipe', Laporan::TARGET_ULASAN)
            ->pluck('target_id')
            ->filter()
            ->unique()
            ->values();

        $advokatByProfilId = $advokatIds->isEmpty()
            ? collect()
            : ProfilAdvokat::with('user')->whereIn('id', $advokatIds)->get()->keyBy('id');

        $sisaAdvokatUserIds = $advokatIds->diff($advokatByProfilId->keys())->values();
        $advokatByUserId = $sisaAdvokatUserIds->isEmpty()
            ? collect()
            : ProfilAdvokat::with('user')->whereIn('user_id', $sisaAdvokatUserIds)->get()->keyBy('user_id');

        $konsultasiMap = $layananIds->isEmpty()
            ? collect()
            : Konsultasi::with(['masyarakat', 'advokat'])->whereIn('id', $layananIds)->get()->keyBy('id');

        $ulasanMap = $ulasanIds->isEmpty()
            ? collect()
            : Ulasan::with(['masyarakat', 'advokat', 'konsultasi'])->whereIn('id', $ulasanIds)->get()->keyBy('id');

        foreach ($laporanCollection as $laporan) {
            $target = match ($laporan->target_tipe) {
                Laporan::TARGET_ADVOKAT => $advokatByProfilId->get($laporan->target_id)
                    ?? $advokatByUserId->get($laporan->target_id),
                Laporan::TARGET_LAYANAN => $konsultasiMap->get($laporan->target_id),
                Laporan::TARGET_ULASAN  => $ulasanMap->get($laporan->target_id),
                default                 => null,
            };

            $laporan->setAttribute('target_detail', $target);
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
            'laporan_ditindaklanjuti',
            'Pembaruan Status Laporan',
            $isi,
            route('notifikasi.index')
        );
    }
}
