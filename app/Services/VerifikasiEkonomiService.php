<?php

namespace App\Services;

use App\Models\User;
use App\Models\VerifikasiEkonomi;
use DomainException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;

class VerifikasiEkonomiService
{
    public const STATUS_PENDING  = 'pending';
    public const STATUS_PRO_BONO = 'pro_bono';
    public const STATUS_REGULER  = 'reguler';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PRO_BONO,
        self::STATUS_REGULER,
    ];

    public const TIPE_NOTIFIKASI_STATUS_EKONOMI = 'status_ekonomi';

    public const ALLOWED_MIMES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
    ];

    public const ALLOWED_EXTENSIONS = [
        'pdf',
        'jpg',
        'jpeg',
        'png',
    ];

    private const TRANSISI_DIIZINKAN = [
        self::STATUS_PENDING => [
            self::STATUS_PRO_BONO,
            self::STATUS_REGULER,
        ],
        self::STATUS_PRO_BONO => [
            self::STATUS_PENDING,
        ],
        self::STATUS_REGULER => [],
    ];

    private readonly DokumenEkonomiInspector $dokumenInspector;

    public function __construct(
        private readonly NotifikasiService $notifikasiService,
        ?DokumenEkonomiInspector $dokumenInspector = null
    ) {
        $this->dokumenInspector = $dokumenInspector ?? new DokumenEkonomiInspector();
    }

    /**
     * Menyetujui pengajuan verifikasi ekonomi menjadi Pro Bono (append-only).
     *
     * @throws DomainException
     */
    public function setujui(int $verifikasiId, User $admin, ?string $catatanAdmin = null): VerifikasiEkonomi
    {
        return $this->prosesTransisi([
            'verifikasi_id' => $verifikasiId,
            'admin' => $admin,
            'status_tujuan' => self::STATUS_PRO_BONO,
            'catatan_admin' => $catatanAdmin,
        ]);
    }

    /**
     * Menetapkan pengajuan verifikasi ekonomi menjadi Reguler dengan catatan wajib (append-only).
     *
     * @throws DomainException
     */
    public function tolak(int $verifikasiId, User $admin, string $catatanAdmin): VerifikasiEkonomi
    {
        return $this->prosesTransisi([
            'verifikasi_id' => $verifikasiId,
            'admin' => $admin,
            'status_tujuan' => self::STATUS_REGULER,
            'catatan_admin' => $catatanAdmin,
        ]);
    }

    /**
     * Mengembalikan status Pro Bono ke antrean Pending untuk peninjauan ulang dengan catatan wajib (append-only).
     *
     * @throws DomainException
     */
    public function kembalikanKePending(int $verifikasiId, User $admin, string $catatanAdmin): VerifikasiEkonomi
    {
        return $this->prosesTransisi([
            'verifikasi_id' => $verifikasiId,
            'admin' => $admin,
            'status_tujuan' => self::STATUS_PENDING,
            'catatan_admin' => $catatanAdmin,
        ]);
    }

    /**
     * Memeriksa apakah record merupakan pengajuan terbaru milik warga.
     */
    public function isRecordTerbaru(VerifikasiEkonomi $verifikasi): bool
    {
        $latestId = VerifikasiEkonomi::where('user_id', $verifikasi->user_id)->max('id');

        return $latestId !== null && (int) $latestId === (int) $verifikasi->id;
    }

    /**
     * Memeriksa apakah berkas dokumen tersedia dan tidak kosong (0 byte) di disk penyimpanan privat.
     */
    public function dokumenDapatDibuka(VerifikasiEkonomi $verifikasi): bool
    {
        return $this->deteksiTipeBerkas($verifikasi)['dapat_dibuka'];
    }

    /**
     * Menemukan disk tempat berkas dokumen disimpan (private, fallback local untuk unggahan LAW-10).
     */
    public function resolveDisk(VerifikasiEkonomi $verifikasi): ?Filesystem
    {
        return $this->dokumenInspector->resolveDisk($verifikasi);
    }

    /**
     * Mendeteksi metadata tampilan berkas untuk preview dokumen admin.
     *
     * @return array{dapat_dibuka: bool, format_didukung: bool, is_pdf: bool, is_image: bool, mime: string}
     */
    public function deteksiTipeBerkas(VerifikasiEkonomi $verifikasi): array
    {
        return $this->dokumenInspector->deteksiTipeBerkas($verifikasi);
    }

    /**
     * Menjalankan transisi status secara atomik dengan pola append-only dan penguncian baris user.
     *
     * @param array{verifikasi_id: int, admin: User, status_tujuan: string, catatan_admin: ?string} $konteks
     * @throws DomainException
     */
    private function prosesTransisi(array $konteks): VerifikasiEkonomi
    {
        $admin = $konteks['admin'];
        $statusTujuan = $konteks['status_tujuan'];
        $verifikasiId = $konteks['verifikasi_id'];

        if ($admin->role !== 'admin') {
            throw new DomainException('Hanya administrator yang dapat memproses verifikasi ekonomi.');
        }

        $catatan = $this->normalisasiCatatan($konteks['catatan_admin']);
        $this->validasiCatatan($statusTujuan, $catatan);

        return DB::transaction(function () use ($verifikasiId, $admin, $statusTujuan, $catatan): VerifikasiEkonomi {
            $target = VerifikasiEkonomi::findOrFail($verifikasiId);
            $warga = User::whereKey($target->user_id)->lockForUpdate()->firstOrFail();

            $terbaru = $this->ambilRecordTerbaruTerkunci($warga->id, $target->id);
            $this->validasiTransisi($terbaru, $statusTujuan);
            $this->pastikanBerkasValidJikaProBono($terbaru, $statusTujuan);

            $recordBaru = $this->buatRecordKeputusan($warga, $terbaru, [
                'admin_id' => $admin->id,
                'status' => $statusTujuan,
                'catatan' => $catatan,
            ]);

            $this->kirimNotifikasiPerubahanStatus($warga, $statusTujuan, $catatan);

            return $recordBaru->fresh(['user', 'pemeriksa']);
        });
    }

    private function normalisasiCatatan(?string $catatanAdmin): ?string
    {
        $catatan = $catatanAdmin !== null ? trim($catatanAdmin) : null;

        return $catatan === '' ? null : $catatan;
    }

    private function ambilRecordTerbaruTerkunci(int $wargaId, int $targetId): VerifikasiEkonomi
    {
        $query = VerifikasiEkonomi::where('user_id', $wargaId)->latest('id');
        $terbaru = $query->lockForUpdate()->firstOrFail();

        if ((int) $terbaru->id !== $targetId) {
            throw new DomainException('Pengajuan ini bukan record terbaru milik warga dan tidak dapat diproses.');
        }

        return $terbaru;
    }

    private function pastikanBerkasValidJikaProBono(VerifikasiEkonomi $terbaru, string $statusTujuan): void
    {
        if ($statusTujuan !== self::STATUS_PRO_BONO) {
            return;
        }

        $berkasMeta = $this->deteksiTipeBerkas($terbaru);
        if (! $berkasMeta['dapat_dibuka']) {
            throw new DomainException('Dokumen bukti ekonomi tidak ditemukan atau tidak dapat dibuka. Tidak dapat menetapkan status Pro Bono.');
        }
        if (! $berkasMeta['format_didukung']) {
            throw new DomainException('Format dokumen bukti ekonomi tidak didukung. Hanya PDF, JPG, JPEG, atau PNG yang diperbolehkan.');
        }
    }

    /**
     * @param array{admin_id: int, status: string, catatan: ?string} $keputusan
     */
    private function buatRecordKeputusan(User $warga, VerifikasiEkonomi $terbaru, array $keputusan): VerifikasiEkonomi
    {
        $recordBaru = VerifikasiEkonomi::create([
            'user_id' => $warga->id,
            'diperiksa_oleh' => $keputusan['admin_id'],
            'dokumen' => $terbaru->dokumen,
            'status' => $keputusan['status'],
            'catatan_admin' => $keputusan['catatan'],
        ]);

        $warga->update(['status_ekonomi' => $keputusan['status']]);

        return $recordBaru;
    }

    private function validasiCatatan(string $statusTujuan, ?string $catatan): void
    {
        if ($statusTujuan === self::STATUS_REGULER && $catatan === null) {
            throw new DomainException('Catatan alasan penolakan wajib diisi.');
        }

        if ($statusTujuan === self::STATUS_PENDING && $catatan === null) {
            throw new DomainException('Catatan alasan pengembalian ke pending wajib diisi.');
        }

        if ($catatan !== null && mb_strlen($catatan) > 500) {
            throw new DomainException('Catatan admin maksimal 500 karakter.');
        }
    }

    private function validasiTransisi(VerifikasiEkonomi $terbaru, string $statusTujuan): void
    {
        if (! in_array($statusTujuan, self::STATUSES, true)) {
            throw new DomainException('Status ekonomi tujuan tidak valid.');
        }

        if ($terbaru->status === $statusTujuan) {
            throw new DomainException($this->pesanNoOp($statusTujuan));
        }

        $diizinkan = self::TRANSISI_DIIZINKAN[$terbaru->status] ?? [];
        if (in_array($statusTujuan, $diizinkan, true)) {
            return;
        }

        throw new DomainException($this->pesanTransisiTerlarang($terbaru->status, $statusTujuan));
    }

    private function pesanNoOp(string $statusTujuan): string
    {
        return match ($statusTujuan) {
            self::STATUS_PENDING => 'Pengajuan ini sudah berstatus menunggu pemeriksaan.',
            self::STATUS_PRO_BONO => 'Pengajuan ini sudah berstatus Pro Bono.',
            self::STATUS_REGULER => 'Pengajuan ini sudah berstatus Reguler.',
            default => 'Status pengajuan tidak mengalami perubahan.',
        };
    }

    private function pesanTransisiTerlarang(string $statusAsal, string $statusTujuan): string
    {
        if ($statusAsal === self::STATUS_REGULER) {
            return 'Record Reguler bersifat baca-saja. Warga harus mengajukan ulang dengan dokumen baru.';
        }

        if ($statusAsal === self::STATUS_PRO_BONO && $statusTujuan === self::STATUS_REGULER) {
            return 'Status Pro Bono tidak dapat langsung diubah ke Reguler. Kembalikan ke Pending untuk peninjauan ulang.';
        }

        return 'Transisi status verifikasi ekonomi tidak diizinkan.';
    }

    private function kirimNotifikasiPerubahanStatus(User $warga, string $statusTujuan, ?string $catatan): void
    {
        $tautan = route('masyarakat.profil.edit', ['tab' => 'status-layanan']);
        $konfig = match ($statusTujuan) {
            self::STATUS_PRO_BONO => [
                'Status Pro Bono Disetujui',
                'Status ekonomi Anda ditetapkan Pro Bono. Anda kini dapat mengajukan layanan Pro Bono.',
            ],
            self::STATUS_REGULER => [
                'Status Pro Bono Belum Disetujui',
                'Pengajuan belum memenuhi persyaratan. Akun Anda tetap berstatus Reguler.',
            ],
            default => [
                'Status Pro Bono Menunggu',
                'Pemeriksaan status ekonomi Anda masih menunggu tindak lanjut.',
            ],
        };

        $isi = $konfig[1] . ($catatan !== null ? ' Catatan: ' . $catatan : '');

        $this->notifikasiService->kirim(
            $warga,
            self::TIPE_NOTIFIKASI_STATUS_EKONOMI,
            $konfig[0],
            $isi,
            $tautan
        );
    }
}
