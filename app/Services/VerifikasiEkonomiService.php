<?php

namespace App\Services;

use App\Models\User;
use App\Models\VerifikasiEkonomi;
use DomainException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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

    public function __construct(
        private readonly NotifikasiService $notifikasiService
    ) {}

    /**
     * Menyetujui pengajuan verifikasi ekonomi menjadi Pro Bono (append-only).
     *
     * @throws DomainException
     */
    public function setujui(int $verifikasiId, User $admin, ?string $catatanAdmin = null): VerifikasiEkonomi
    {
        return $this->prosesTransisi($verifikasiId, $admin, self::STATUS_PRO_BONO, $catatanAdmin);
    }

    /**
     * Menetapkan pengajuan verifikasi ekonomi menjadi Reguler dengan catatan wajib (append-only).
     *
     * @throws DomainException
     */
    public function tolak(int $verifikasiId, User $admin, string $catatanAdmin): VerifikasiEkonomi
    {
        return $this->prosesTransisi($verifikasiId, $admin, self::STATUS_REGULER, $catatanAdmin);
    }

    /**
     * Mengembalikan status Pro Bono ke antrean Pending untuk peninjauan ulang dengan catatan wajib (append-only).
     *
     * @throws DomainException
     */
    public function kembalikanKePending(int $verifikasiId, User $admin, string $catatanAdmin): VerifikasiEkonomi
    {
        return $this->prosesTransisi($verifikasiId, $admin, self::STATUS_PENDING, $catatanAdmin);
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
     * Memeriksa apakah berkas dokumen tersedia dan tidak kosong (0 byte) di disk privat.
     */
    public function dokumenDapatDibuka(VerifikasiEkonomi $verifikasi): bool
    {
        return $this->deteksiTipeBerkas($verifikasi)['dapat_dibuka'];
    }

    /**
     * Memvalidasi berkas unggahan warga (tidak kosong 0 byte dan cocok signature PDF/JPG/PNG).
     */
    public static function dokumenUnggahanValid(UploadedFile $file): bool
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath) || ! is_readable($realPath)) {
            return false;
        }

        $size = @filesize($realPath);
        if (! is_int($size) || $size <= 0) {
            return false;
        }

        $handle = @fopen($realPath, 'rb');
        if ($handle === false) {
            return false;
        }

        $header = (string) fread($handle, 32);
        fclose($handle);

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) ($finfo->file($realPath) ?: '');
        $ext = $file->getClientOriginalExtension() ?: ($file->guessExtension() ?? '');

        return self::klasifikasiKontenBerkas($header, $detectedMime, $ext, $size) !== null;
    }

    /**
     * Memastikan signature magic bytes, MIME aktual, ukuran > 0, dan ekstensi selaras.
     */
    public static function klasifikasiKontenBerkas(string $header, string $mime, string $ext, int $size): ?string
    {
        if ($size <= 0 || $header === '') {
            return null;
        }

        $normalizedMime = strtolower(trim($mime));
        $normalizedExt  = strtolower(trim($ext));

        $trimmedPdfHeader = ltrim($header, "\xEF\xBB\xBF \t\r\n");
        if ($normalizedExt === 'pdf' && $normalizedMime === 'application/pdf' && str_starts_with($trimmedPdfHeader, '%PDF-')) {
            return 'application/pdf';
        }

        if (in_array($normalizedExt, ['jpg', 'jpeg'], true) && $normalizedMime === 'image/jpeg' && str_starts_with($header, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }

        if ($normalizedExt === 'png' && $normalizedMime === 'image/png' && str_starts_with($header, "\x89PNG\r\n\x1A\n")) {
            return 'image/png';
        }

        return null;
    }

    /**
     * Menemukan disk tempat berkas dokumen disimpan (private, fallback local untuk unggahan LAW-10).
     */
    public function resolveDisk(VerifikasiEkonomi $verifikasi): ?Filesystem
    {
        if (empty($verifikasi->dokumen)) {
            return null;
        }

        if (Storage::disk('private')->exists($verifikasi->dokumen)) {
            return Storage::disk('private');
        }

        if (Storage::disk('local')->exists($verifikasi->dokumen)) {
            return Storage::disk('local');
        }

        return null;
    }

    /**
     * Mendeteksi metadata tampilan berkas untuk preview dokumen admin.
     *
     * @return array{dapat_dibuka: bool, format_didukung: bool, is_pdf: bool, is_image: bool, mime: string}
     */
    public function deteksiTipeBerkas(VerifikasiEkonomi $verifikasi): array
    {
        $disk = $this->resolveDisk($verifikasi);
        if ($disk === null) {
            return [
                'dapat_dibuka'    => false,
                'format_didukung' => false,
                'is_pdf'          => false,
                'is_image'        => false,
                'mime'            => '',
            ];
        }

        $size = 0;
        $rawMime = '';
        $header = '';

        try {
            $size = (int) $disk->size($verifikasi->dokumen);
            if ($size > 0) {
                $rawMime = strtolower((string) ($disk->mimeType($verifikasi->dokumen) ?: ''));
                $stream = $disk->readStream($verifikasi->dokumen);
                if (is_resource($stream)) {
                    $header = (string) fread($stream, 32);
                    fclose($stream);
                }
            }
        } catch (\Throwable) {
            $size = 0;
        }

        if ($size <= 0) {
            return [
                'dapat_dibuka'    => false,
                'format_didukung' => false,
                'is_pdf'          => false,
                'is_image'        => false,
                'mime'            => '',
            ];
        }

        $ext = strtolower(pathinfo((string) $verifikasi->dokumen, PATHINFO_EXTENSION));
        $verifiedMime = self::klasifikasiKontenBerkas($header, $rawMime, $ext, $size);

        $isPdf = $verifiedMime === 'application/pdf';
        $isImage = in_array($verifiedMime, ['image/jpeg', 'image/png'], true);

        return [
            'dapat_dibuka'    => true,
            'format_didukung' => $isPdf || $isImage,
            'is_pdf'          => $isPdf,
            'is_image'        => $isImage,
            'mime'            => $verifiedMime ?? $rawMime,
        ];
    }

    /**
     * Menjalankan transisi status secara atomik dengan pola append-only dan penguncian baris user.
     *
     * @throws DomainException
     */
    private function prosesTransisi(
        int $verifikasiId,
        User $admin,
        string $statusTujuan,
        ?string $catatanAdmin
    ): VerifikasiEkonomi {
        if ($admin->role !== 'admin') {
            throw new DomainException('Hanya administrator yang dapat memproses verifikasi ekonomi.');
        }

        $catatan = $catatanAdmin !== null ? trim($catatanAdmin) : null;
        if ($catatan === '') {
            $catatan = null;
        }

        $this->validasiCatatan($statusTujuan, $catatan);

        return DB::transaction(function () use ($verifikasiId, $admin, $statusTujuan, $catatan): VerifikasiEkonomi {
            $target = VerifikasiEkonomi::findOrFail($verifikasiId);

            // Kunci baris user terlebih dahulu agar seluruh transisi atas warga bersangkutan ter-serialisasi.
            $warga = User::whereKey($target->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $terbaru = VerifikasiEkonomi::where('user_id', $warga->id)
                ->latest('id')
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $terbaru->id !== (int) $target->id) {
                throw new DomainException('Pengajuan ini bukan record terbaru milik warga dan tidak dapat diproses.');
            }

            $this->validasiTransisi($terbaru, $statusTujuan);

            if ($statusTujuan === self::STATUS_PRO_BONO) {
                $berkasMeta = $this->deteksiTipeBerkas($terbaru);
                if (! $berkasMeta['dapat_dibuka']) {
                    throw new DomainException('Dokumen bukti ekonomi tidak ditemukan atau tidak dapat dibuka. Tidak dapat menetapkan status Pro Bono.');
                }
                if (! $berkasMeta['format_didukung']) {
                    throw new DomainException('Format dokumen bukti ekonomi tidak didukung. Hanya PDF, JPG, JPEG, atau PNG yang diperbolehkan.');
                }
            }

            // Append-only: buat baris keputusan baru tanpa menimpa record sebelumnya.
            $recordBaru = VerifikasiEkonomi::create([
                'user_id'        => $warga->id,
                'diperiksa_oleh' => $admin->id,
                'dokumen'        => $terbaru->dokumen,
                'status'         => $statusTujuan,
                'catatan_admin'  => $catatan,
            ]);

            $warga->update([
                'status_ekonomi' => $statusTujuan,
            ]);

            $this->kirimNotifikasiPerubahanStatus($warga, $statusTujuan, $catatan);

            return $recordBaru->fresh(['user', 'pemeriksa']);
        });
    }

    /**
     * Memvalidasi aturan wajib dan panjang maksimum catatan admin sesuai status tujuan.
     *
     * @throws DomainException
     */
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

    /**
     * Memvalidasi kelayakan transisi status serta menolak aksi no-op atau jalur terlarang.
     *
     * @throws DomainException
     */
    private function validasiTransisi(VerifikasiEkonomi $terbaru, string $statusTujuan): void
    {
        if (! in_array($statusTujuan, self::STATUSES, true)) {
            throw new DomainException('Status ekonomi tujuan tidak valid.');
        }

        if ($terbaru->status === $statusTujuan) {
            $pesanNoOp = match ($statusTujuan) {
                self::STATUS_PENDING  => 'Pengajuan ini sudah berstatus menunggu pemeriksaan.',
                self::STATUS_PRO_BONO => 'Pengajuan ini sudah berstatus Pro Bono.',
                self::STATUS_REGULER  => 'Pengajuan ini sudah berstatus Reguler.',
                default               => 'Status pengajuan tidak mengalami perubahan.',
            };

            throw new DomainException($pesanNoOp);
        }

        $diizinkan = self::TRANSISI_DIIZINKAN[$terbaru->status] ?? [];
        if (in_array($statusTujuan, $diizinkan, true)) {
            return;
        }

        if ($terbaru->status === self::STATUS_REGULER) {
            throw new DomainException('Record Reguler bersifat baca-saja. Warga harus mengajukan ulang dengan dokumen baru.');
        }

        if ($terbaru->status === self::STATUS_PRO_BONO && $statusTujuan === self::STATUS_REGULER) {
            throw new DomainException('Status Pro Bono tidak dapat langsung diubah ke Reguler. Kembalikan ke Pending untuk peninjauan ulang.');
        }

        throw new DomainException('Transisi status verifikasi ekonomi tidak diizinkan.');
    }

    /**
     * Mengirim notifikasi generik sekali saat transisi status benar-benar terjadi.
     */
    private function kirimNotifikasiPerubahanStatus(User $warga, string $statusTujuan, ?string $catatan): void
    {
        $tautan = route('masyarakat.profil.edit', ['tab' => 'status-layanan']);

        if ($statusTujuan === self::STATUS_PRO_BONO) {
            $isi = 'Status ekonomi Anda ditetapkan Pro Bono. Anda kini dapat mengajukan layanan Pro Bono.';
            if ($catatan !== null) {
                $isi .= ' Catatan: ' . $catatan;
            }

            $this->notifikasiService->kirim(
                $warga,
                self::TIPE_NOTIFIKASI_STATUS_EKONOMI,
                'Status Pro Bono Disetujui',
                $isi,
                $tautan
            );

            return;
        }

        if ($statusTujuan === self::STATUS_REGULER) {
            $this->notifikasiService->kirim(
                $warga,
                self::TIPE_NOTIFIKASI_STATUS_EKONOMI,
                'Status Pro Bono Belum Disetujui',
                'Pengajuan belum memenuhi persyaratan. Akun Anda tetap berstatus Reguler. Catatan: ' . $catatan,
                $tautan
            );

            return;
        }

        $isi = 'Pemeriksaan status ekonomi Anda masih menunggu tindak lanjut.';
        if ($catatan !== null) {
            $isi .= ' Catatan: ' . $catatan;
        }

        $this->notifikasiService->kirim(
            $warga,
            self::TIPE_NOTIFIKASI_STATUS_EKONOMI,
            'Status Pro Bono Menunggu',
            $isi,
            $tautan
        );
    }
}
