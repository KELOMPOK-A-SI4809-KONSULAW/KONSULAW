<?php

namespace App\Services;

use App\Models\Konsultasi;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminPenggunaService
{
    public const STATUS_VALID = ['aktif', 'nonaktif'];
    public const ROLE_VALID = ['masyarakat', 'advokat', 'admin'];

    public function __construct(
        private readonly NotifikasiService $notifikasiService
    ) {}

    /**
     * Mengambil data lengkap halaman Manajemen Pengguna Admin (/admin/pengguna).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function dataHalamanPengguna(array $filters): array
    {
        $kataKunci = trim((string) ($filters['q'] ?? ''));
        $filterRole = trim((string) ($filters['role'] ?? 'semua'));
        $filterStatus = trim((string) ($filters['status'] ?? 'semua'));

        if (! in_array($filterRole, self::ROLE_VALID, true)) {
            $filterRole = 'semua';
        }
        if (! in_array($filterStatus, self::STATUS_VALID, true)) {
            $filterStatus = 'semua';
        }

        $query = User::query()->with('wilayah');

        if (Schema::hasTable('konsultasi')) {
            $query->withCount([
                'konsultasiMasyarakat as konsultasi_warga_berlangsung_count' => fn (Builder $q) => $q->where('status', Konsultasi::STATUS_BERLANGSUNG),
                'konsultasiAdvokat as konsultasi_advokat_berlangsung_count' => fn (Builder $q) => $q->where('status', Konsultasi::STATUS_BERLANGSUNG),
            ]);
        }

        if ($filterRole !== 'semua') {
            $query->where('role', $filterRole);
        }

        if ($filterStatus !== 'semua') {
            $query->where('status_akun', $filterStatus);
        }

        if ($kataKunci !== '') {
            $pola = '%' . $kataKunci . '%';
            $query->where(function (Builder $sub) use ($pola) {
                $sub->where('nama', 'like', $pola)
                    ->orWhere('email', 'like', $pola)
                    ->orWhere('no_hp', 'like', $pola);
            });
        }

        return [
            'kataKunci' => $kataKunci,
            'filterRole' => $filterRole,
            'filterStatus' => $filterStatus,
            'totalUser' => User::count(),
            'totalAktif' => User::where('status_akun', 'aktif')->count(),
            'totalNonaktif' => User::where('status_akun', '!=', 'aktif')->count(),
            'totalMasyarakat' => User::where('role', 'masyarakat')->count(),
            'totalAdvokat' => User::where('role', 'advokat')->count(),
            'daftarPengguna' => $query->latest('id')->paginate(15)->withQueryString(),
        ];
    }

    /**
     * Mengubah status akun pengguna (aktif <-> nonaktif) secara atomik sesuai S12 & UC-28.
     *
     * @return array{user: User, diubah: bool, konsultasi_berlangsung: array<int, int>}
     *
     * @throws DomainException
     */
    public function ubahStatusAkun(User $admin, int $targetUserId, string $statusBaru): array
    {
        if ($admin->role !== 'admin' || $admin->status_akun !== 'aktif') {
            throw new DomainException('Hanya administrator aktif yang dapat mengubah status akun pengguna.');
        }

        if (! in_array($statusBaru, self::STATUS_VALID, true)) {
            throw new DomainException('Status akun tujuan tidak valid.');
        }

        if ($admin->id === $targetUserId) {
            throw new DomainException('Anda tidak dapat menonaktifkan atau mengubah status akun administrator Anda sendiri.');
        }

        return DB::transaction(function () use ($targetUserId, $statusBaru): array {
            /** @var User $target */
            $target = User::whereKey($targetUserId)->lockForUpdate()->firstOrFail();

            if ($target->status_akun === $statusBaru) {
                return [
                    'user' => $target,
                    'diubah' => false,
                    'konsultasi_berlangsung' => [],
                ];
            }

            $target->update(['status_akun' => $statusBaru]);

            $konsultasiBerlangsung = [];

            if ($statusBaru === 'nonaktif') {
                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $target->id)->delete();
                }

                if (Schema::hasTable('konsultasi')) {
                    $konsultasiBerlangsung = Konsultasi::query()
                        ->where('status', Konsultasi::STATUS_BERLANGSUNG)
                        ->where(function (Builder $q) use ($target) {
                            $q->where('masyarakat_id', $target->id)
                                ->orWhere('advokat_id', $target->id);
                        })
                        ->pluck('id')
                        ->map(fn ($id) => (int) $id)
                        ->all();
                }

                if ($konsultasiBerlangsung !== [] && Schema::hasTable('notifikasi')) {
                    $daftarId = implode(', ', array_map(fn (int $id) => '#' . $id, $konsultasiBerlangsung));
                    $namaTarget = $target->nama ?? $target->email;
                    $adminAktifList = User::where('role', 'admin')
                        ->where('status_akun', 'aktif')
                        ->get();

                    foreach ($adminAktifList as $penerimaAdmin) {
                        $this->notifikasiService->kirim(
                            $penerimaAdmin,
                            'akun_nonaktif_konsultasi',
                            'Akun Nonaktif Memiliki Konsultasi Berlangsung',
                            "Akun {$namaTarget} ({$target->role}) dinonaktifkan saat memiliki konsultasi berlangsung ({$daftarId}). Diperlukan penanganan manual.",
                            route('admin.pengguna.index', ['status' => 'nonaktif'])
                        );
                    }
                }
            }

            if (Schema::hasTable('notifikasi')) {
                $judul = $statusBaru === 'nonaktif'
                    ? 'Status Akun Dinonaktifkan'
                    : 'Akun Diaktifkan Kembali';
                $isi = $statusBaru === 'nonaktif'
                    ? 'Akun Anda dinonaktifkan oleh administrator Konsulaw. Hubungi layanan bantuan untuk informasi lebih lanjut.'
                    : 'Akun Anda telah diaktifkan kembali oleh administrator dan dapat digunakan seperti semula.';

                $this->notifikasiService->kirim(
                    $target,
                    'status_akun',
                    $judul,
                    $isi,
                    route('notifikasi.index')
                );
            }

            return [
                'user' => $target->fresh(),
                'diubah' => true,
                'konsultasi_berlangsung' => $konsultasiBerlangsung,
            ];
        });
    }
}
