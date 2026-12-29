<?php

namespace App\Support;

/**
 * Generator PDF 1.4 ringan tanpa dependensi eksternal untuk dokumen
 * ringkasan Peraturan Perundang-undangan Konsulaw (LAW-16 / FR-14).
 */
class RingkasanPeraturanPdf
{
    /**
     * Menghasilkan konten biner PDF 1.4 yang valid untuk satu objek peraturan.
     */
    public static function generate(object $peraturan, ?string $tanggalDiperbarui = null): string
    {
        $tanggal = $tanggalDiperbarui ?: now()->format('d/m/Y');
        $lines = self::bangunBarisDokumen($peraturan, $tanggal);
        $stream = self::renderStream($lines);

        return self::rakitPdf($stream);
    }

    /**
     * @return array<int, array{font: string, size: int|float, text: string}>
     */
    private static function bangunBarisDokumen(object $peraturan, string $tanggal): array
    {
        return array_merge(
            self::barisHeader($peraturan->nomor_tahun, $peraturan->judul),
            [
                self::baris('SPACE', 10),
                self::baris('F1', 10, 'Bidang Hukum     : ' . $peraturan->bidang_nama),
                self::baris('F1', 10, 'Tanggal Dokumen  : ' . $tanggal),
                self::baris('SPACE', 10),
                self::baris('RULE', 10),
                self::baris('SPACE', 8),
                self::baris('F2', 11, 'RINGKASAN BAHASA AWAM'),
                self::baris('SPACE', 6),
            ],
            self::barisRingkasan($peraturan->ringkasan_awam),
            self::barisDisclaimer()
        );
    }

    /**
     * @return array<int, array{font: string, size: int|float, text: string}>
     */
    private static function barisHeader(string $nomorTahun, string $judul): array
    {
        return array_merge(
            [
                self::baris('F2', 11, 'KONSULAW - PLATFORM BANTUAN HUKUM & LITERASI HUKUM'),
                self::baris('F1', 9, 'Direktori Peraturan Perundang-undangan (SDG 16.10 / FR-14)'),
                self::baris('RULE', 10),
                self::baris('SPACE', 8),
            ],
            self::barisTerbungkus($nomorTahun, 70, ['F2', 16]),
            [self::baris('SPACE', 4)],
            self::barisTerbungkus('Tentang: ' . $judul, 78, ['F2', 12])
        );
    }

    /**
     * @return array<int, array{font: string, size: int|float, text: string}>
     */
    private static function barisRingkasan(string $ringkasanAwam): array
    {
        $lines = [];
        $paragraphs = preg_split("/\r\n|\n|\r/", trim($ringkasanAwam)) ?: [$ringkasanAwam];

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                $lines[] = self::baris('SPACE', 6);
                continue;
            }
            $lines = array_merge($lines, self::barisTerbungkus($paragraph, 84, ['F1', 10.5]));
            $lines[] = self::baris('SPACE', 5);
        }

        return $lines;
    }

    /**
     * @return array<int, array{font: string, size: int|float, text: string}>
     */
    private static function barisDisclaimer(): array
    {
        $disclaimer = 'Dokumen ringkasan ini disusun untuk tujuan edukasi dan literasi hukum umum bagi masyarakat. Informasi di dalamnya bukan pengganti naskah resmi Lembaran Negara Republik Indonesia, tidak menggantikan konsultasi profesional dengan advokat terverifikasi, dan bukan merupakan penetapan keputusan hukum terhadap perkara individual.';

        return array_merge(
            [
                self::baris('SPACE', 12),
                self::baris('RULE', 10),
                self::baris('SPACE', 6),
                self::baris('F2', 9.5, 'CATATAN BATASAN LAYANAN & EDUKASI HUKUM (PBI-08)'),
            ],
            self::barisTerbungkus($disclaimer, 92, ['F1', 9])
        );
    }

    /**
     * @return array{font: string, size: int|float, text: string}
     */
    private static function baris(string $font, int|float $size, string $text = ''): array
    {
        return ['font' => $font, 'size' => $size, 'text' => $text];
    }

    /**
     * @param  array{0: string, 1: int|float}  $gaya
     * @return array<int, array{font: string, size: int|float, text: string}>
     */
    private static function barisTerbungkus(string $teks, int $lebar, array $gaya): array
    {
        [$font, $size] = $gaya;

        return array_map(
            static fn (string $wrapped): array => self::baris($font, $size, $wrapped),
            self::wrapText($teks, $lebar)
        );
    }

    /**
     * @param  array<int, array{font: string, size: int|float, text: string}>  $lines
     */
    private static function renderStream(array $lines): string
    {
        $stream = '';
        $y = 785.0;

        foreach ($lines as $line) {
            if ($y < 60) {
                break;
            }
            $font = $line['font'];
            $size = (float) $line['size'];

            if ($font === 'SPACE') {
                $y -= $size;
                continue;
            }
            if ($font === 'RULE') {
                $stream .= sprintf("0.82 0.78 0.74 RG 0.8 w 54 %.2f m 541 %.2f l S\n", $y, $y);
                $y -= 10;
                continue;
            }

            $stream .= self::renderBarisTeks($line, $y);
            $y -= ($size + 5.5);
        }

        $footerText = self::escapePdfString('Konsulaw - Platform Bantuan Hukum & Keterbukaan Layanan Publik Kota dan Desa');

        return $stream . sprintf("BT 0.42 0.37 0.34 rg /F1 8.5 Tf 54 36.00 Td (%s) Tj ET\n", $footerText);
    }

    /**
     * @param  array{font: string, size: int|float, text: string}  $line
     */
    private static function renderBarisTeks(array $line, float $y): string
    {
        $font = $line['font'];
        $size = (float) $line['size'];
        $escaped = self::escapePdfString(self::toAscii($line['text']));
        $color = ($font === 'F2' && $size === 11.0) ? '0.78 0.20 0.12 rg' : '0.10 0.08 0.07 rg';

        return sprintf("BT %s /%s %.1f Tf 54 %.2f Td (%s) Tj ET\n", $color, $font, $size, $y, $escaped);
    }

    private static function rakitPdf(string $stream): string
    {
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
            6 => "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        return $pdf . self::bangunXrefTrailer($offsets, count($objects) + 1, strlen($pdf));
    }

    /**
     * @param  array<int, int>  $offsets
     */
    private static function bangunXrefTrailer(array $offsets, int $count, int $xrefOffset): string
    {
        $xref = "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $xref .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        return $xref . "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";
    }

    /**
     * @return array<int, string>
     */
    private static function wrapText(string $text, int $width): array
    {
        $clean = trim(preg_replace('/\s+/', ' ', self::toAscii($text)) ?? '');
        if ($clean === '') {
            return [];
        }

        return explode("\n", wordwrap($clean, $width, "\n", true));
    }

    private static function toAscii(string $text): string
    {
        $replacements = [
            "\u{2013}" => '-',
            "\u{2014}" => '-',
            "\u{2018}" => "'",
            "\u{2019}" => "'",
            "\u{201C}" => '"',
            "\u{201D}" => '"',
            "\u{2022}" => '-',
            "\u{00A0}" => ' ',
        ];

        $text = strtr($text, $replacements);
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);

        return $converted !== false ? $converted : preg_replace('/[^\x20-\x7E]/', '', $text);
    }

    private static function escapePdfString(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}
