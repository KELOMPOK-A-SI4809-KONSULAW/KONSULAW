<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Membuat berkas gambar uji (JPG/JPEG/PNG) yang valid meski ekstensi PHP GD tidak aktif.
     */
    protected function buatGambarUji(string $namaBerkas): UploadedFile
    {
        if (function_exists('imagecreatetruecolor')) {
            return UploadedFile::fake()->image($namaBerkas);
        }

        $ext = strtolower(pathinfo($namaBerkas, PATHINFO_EXTENSION));

        $konten = match ($ext) {
            'jpg', 'jpeg' => base64_decode(
                '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA='
            ),
            'png' => base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
            ),
            default => throw new InvalidArgumentException("Ekstensi gambar uji tidak didukung: {$ext}"),
        };

        return UploadedFile::fake()->createWithContent($namaBerkas, $konten);
    }
}
