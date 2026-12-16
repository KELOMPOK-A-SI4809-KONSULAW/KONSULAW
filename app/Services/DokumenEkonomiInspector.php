<?php

namespace App\Services;

use App\Models\VerifikasiEkonomi;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Throwable;

class DokumenEkonomiInspector
{
    private const GENERIC_EMPTY_MIMES = [
        '',
        'application/octet-stream',
        'inode/x-empty',
        'application/x-empty',
    ];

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
     * @return array{dapat_dibuka: bool, format_didukung: bool, is_pdf: bool, is_image: bool, mime: string}
     */
    public function deteksiTipeBerkas(VerifikasiEkonomi $verifikasi): array
    {
        $disk = $this->resolveDisk($verifikasi);
        $dapatDibuka = $disk !== null;
        $rawMime = $dapatDibuka ? $this->bacaMimeType($disk, (string) $verifikasi->dokumen) : '';
        $ext = strtolower(pathinfo((string) $verifikasi->dokumen, PATHINFO_EXTENSION));
        $isGenericEmpty = in_array($rawMime, self::GENERIC_EMPTY_MIMES, true);

        $isPdf = $dapatDibuka && $this->apakahPdf($rawMime, $ext, $isGenericEmpty);
        $isImage = $dapatDibuka && $this->apakahGambar($rawMime, $ext, $isGenericEmpty);
        $resolvedMime = $this->tentukanMimeTeratasi($isPdf, $isImage, $rawMime . '|' . $ext . '|' . ($isGenericEmpty ? '1' : '0'));

        return [
            'dapat_dibuka' => $dapatDibuka,
            'format_didukung' => $dapatDibuka && ($isPdf || $isImage),
            'is_pdf' => $isPdf,
            'is_image' => $isImage,
            'mime' => $resolvedMime,
        ];
    }

    private function bacaMimeType(Filesystem $disk, string $path): string
    {
        try {
            return strtolower((string) ($disk->mimeType($path) ?: ''));
        } catch (Throwable) {
            return '';
        }
    }

    private function apakahPdf(string $rawMime, string $ext, bool $isGenericEmpty): bool
    {
        return $rawMime === 'application/pdf' || ($ext === 'pdf' && $isGenericEmpty);
    }

    private function apakahGambar(string $rawMime, string $ext, bool $isGenericEmpty): bool
    {
        return in_array($rawMime, ['image/jpeg', 'image/png'], true)
            || (in_array($ext, ['jpg', 'jpeg', 'png'], true) && $isGenericEmpty);
    }

    private function tentukanMimeTeratasi(bool $isPdf, bool $isImage, string $meta): string
    {
        if ($isPdf) {
            return 'application/pdf';
        }

        [$rawMime, $ext, $emptyFlag] = explode('|', $meta);
        if ($isImage && ($rawMime === 'image/png' || ($emptyFlag === '1' && $ext === 'png'))) {
            return 'image/png';
        }

        return $isImage ? 'image/jpeg' : $rawMime;
    }
}
