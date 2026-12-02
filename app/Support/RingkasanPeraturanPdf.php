<?php

namespace App\Support;

/**
 * Generator PDF 1.4 ringan tanpa dependensi eksternal untuk dokumen
 * ringkasan Peraturan Perundang-undangan Konsulaw (LAW-16 / FR-14).
 */
class RingkasanPeraturanPdf
{
    /**
     * Menghasilkan konten biner PDF 1.4 yang valid untuk satu peraturan.
     */
    public static function generate(
        string $nomorTahun,
        string $judul,
        string $bidangHukum,
        string $ringkasanAwam,
        ?string $tanggalDiperbarui = null
    ): string {
        $tanggal = $tanggalDiperbarui ?: now()->format('d/m/Y');

        $lines = [];
        $lines[] = ['font' => 'F2', 'size' => 11, 'text' => 'KONSULAW - PLATFORM BANTUAN HUKUM & LITERASI HUKUM'];
        $lines[] = ['font' => 'F1', 'size' => 9, 'text' => 'Direktori Peraturan Perundang-undangan (SDG 16.10 / FR-14)'];
        $lines[] = ['font' => 'RULE', 'size' => 10, 'text' => ''];
        $lines[] = ['font' => 'SPACE', 'size' => 8, 'text' => ''];

        foreach (self::wrapText($nomorTahun, 70) as $wrapped) {
            $lines[] = ['font' => 'F2', 'size' => 16, 'text' => $wrapped];
        }

        $lines[] = ['font' => 'SPACE', 'size' => 4, 'text' => ''];

        foreach (self::wrapText('Tentang: ' . $judul, 78) as $wrapped) {
            $lines[] = ['font' => 'F2', 'size' => 12, 'text' => $wrapped];
        }

        $lines[] = ['font' => 'SPACE', 'size' => 10, 'text' => ''];
        $lines[] = ['font' => 'F1', 'size' => 10, 'text' => 'Bidang Hukum     : ' . $bidangHukum];
        $lines[] = ['font' => 'F1', 'size' => 10, 'text' => 'Tanggal Dokumen  : ' . $tanggal];
        $lines[] = ['font' => 'SPACE', 'size' => 10, 'text' => ''];
        $lines[] = ['font' => 'RULE', 'size' => 10, 'text' => ''];
        $lines[] = ['font' => 'SPACE', 'size' => 8, 'text' => ''];

        $lines[] = ['font' => 'F2', 'size' => 11, 'text' => 'RINGKASAN BAHASA AWAM'];
        $lines[] = ['font' => 'SPACE', 'size' => 6, 'text' => ''];

        $paragraphs = preg_split("/\r\n|\n|\r/", trim($ringkasanAwam)) ?: [$ringkasanAwam];
        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                $lines[] = ['font' => 'SPACE', 'size' => 6, 'text' => ''];
                continue;
            }
            foreach (self::wrapText($paragraph, 84) as $wrapped) {
                $lines[] = ['font' => 'F1', 'size' => 10.5, 'text' => $wrapped];
            }
            $lines[] = ['font' => 'SPACE', 'size' => 5, 'text' => ''];
        }

        $lines[] = ['font' => 'SPACE', 'size' => 12, 'text' => ''];
        $lines[] = ['font' => 'RULE', 'size' => 10, 'text' => ''];
        $lines[] = ['font' => 'SPACE', 'size' => 6, 'text' => ''];
        $lines[] = ['font' => 'F2', 'size' => 9.5, 'text' => 'CATATAN BATASAN LAYANAN & EDUKASI HUKUM (PBI-08)'];
        $disclaimer = 'Dokumen ringkasan ini disusun untuk tujuan edukasi dan literasi hukum umum bagi masyarakat. Informasi di dalamnya bukan pengganti naskah resmi Lembaran Negara Republik Indonesia, tidak menggantikan konsultasi profesional dengan advokat terverifikasi, dan bukan merupakan penetapan keputusan hukum terhadap perkara individual.';
        foreach (self::wrapText($disclaimer, 92) as $wrapped) {
            $lines[] = ['font' => 'F1', 'size' => 9, 'text' => $wrapped];
        }

        $stream = '';
        $y = 785.0;
        $marginX = 54;

        foreach ($lines as $line) {
            if ($y < 60) {
                break;
            }

            if ($line['font'] === 'SPACE') {
                $y -= (float) $line['size'];
                continue;
            }

            if ($line['font'] === 'RULE') {
                $stream .= sprintf("0.82 0.78 0.74 RG 0.8 w %d %.2f m %d %.2f l S\n", $marginX, $y, 541, $y);
                $y -= 10;
                continue;
            }

            $font = $line['font'];
            $size = (float) $line['size'];
            $escaped = self::escapePdfString(self::toAscii($line['text']));

            $color = ($font === 'F2' && $size === 11.0) ? '0.78 0.20 0.12 rg' : '0.10 0.08 0.07 rg';
            $stream .= sprintf("BT %s /%s %.1f Tf %d %.2f Td (%s) Tj ET\n", $color, $font, $size, $marginX, $y, $escaped);
            $y -= ($size + 5.5);
        }

        // Footer halaman
        $footerText = self::escapePdfString('Konsulaw - Platform Bantuan Hukum & Keterbukaan Layanan Publik Kota dan Desa');
        $stream .= sprintf("BT 0.42 0.37 0.34 rg /F1 8.5 Tf %d 36.00 Td (%s) Tj ET\n", $marginX, $footerText);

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

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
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
