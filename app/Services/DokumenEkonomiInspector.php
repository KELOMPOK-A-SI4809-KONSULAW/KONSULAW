<?php

namespace App\Services;

use App\Models\VerifikasiEkonomi;
use finfo;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

class DokumenEkonomiInspector
{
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
     * Memvalidasi berkas unggahan warga (tidak 0-byte, MIME finfo, magic bytes, dan ekstensi cocok).
     */
    public function dokumenUnggahanValid(UploadedFile $file): bool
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

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) ($finfo->file($realPath) ?: '');
        $ext = $file->getClientOriginalExtension() ?: ($file->guessExtension() ?? '');

        return $this->klasifikasiKontenBerkas($header, $detectedMime, $ext, $size) !== null;
    }

    /**
     * Memastikan signature magic bytes, MIME aktual, ukuran > 0, dan ekstensi berkas selaras.
     */
    public function klasifikasiKontenBerkas(string $header, string $mime, string $ext, int $size): ?string
    {
        if ($size <= 0 || $header === '') {
            return null;
        }

        $normalizedMime = strtolower(trim($mime));
        $normalizedExt = strtolower(trim($ext));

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
     * @return array{dapat_dibuka: bool, format_didukung: bool, is_pdf: bool, is_image: bool, mime: string}
     */
    public function deteksiTipeBerkas(VerifikasiEkonomi $verifikasi): array
    {
        $disk = $this->resolveDisk($verifikasi);
        if ($disk === null) {
            return $this->hasilKosong();
        }

        [$size, $rawMime, $header] = $this->bacaMetadataBerkas($disk, (string) $verifikasi->dokumen);
        if ($size <= 0) {
            return $this->hasilKosong();
        }

        $ext = strtolower(pathinfo((string) $verifikasi->dokumen, PATHINFO_EXTENSION));
        $verifiedMime = $this->klasifikasiKontenBerkas($header, $rawMime, $ext, $size);

        $isPdf = $verifiedMime === 'application/pdf';
        $isImage = in_array($verifiedMime, ['image/jpeg', 'image/png'], true);

        return [
            'dapat_dibuka' => true,
            'format_didukung' => $isPdf || $isImage,
            'is_pdf' => $isPdf,
            'is_image' => $isImage,
            'mime' => $verifiedMime ?? $rawMime,
        ];
    }

    /**
     * @return array{dapat_dibuka: bool, format_didukung: bool, is_pdf: bool, is_image: bool, mime: string}
     */
    private function hasilKosong(): array
    {
        return [
            'dapat_dibuka' => false,
            'format_didukung' => false,
            'is_pdf' => false,
            'is_image' => false,
            'mime' => '',
        ];
    }

    /**
     * @return array{0: int, 1: string, 2: string}
     */
    private function bacaMetadataBerkas(Filesystem $disk, string $path): array
    {
        try {
            $size = (int) $disk->size($path);
            if ($size <= 0) {
                return [0, '', ''];
            }

            $rawMime = strtolower((string) ($disk->mimeType($path) ?: ''));
            $header = '';
            $stream = $disk->readStream($path);
            if (is_resource($stream)) {
                $header = (string) fread($stream, 32);
                fclose($stream);
            }

            return [$size, $rawMime, $header];
        } catch (Throwable) {
            return [0, '', ''];
        }
    }
}
