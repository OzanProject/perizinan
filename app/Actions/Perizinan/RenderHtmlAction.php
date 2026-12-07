<?php

namespace App\Actions\Perizinan;

use App\Models\CetakPreset;
use App\Models\Perizinan;
use Illuminate\Support\Facades\Storage;

class RenderHtmlAction
{
    /**
     * Ukuran kertas yang didukung (dalam milimeter).
     * Nilai ini SEKARANG benar-benar dipakai untuk menghitung tinggi konten
     * secara presisi (paperHeight - padding), bukan sekadar dokumentasi.
     */
    private const PAPER_SIZES = [
        'A4' => ['w_mm' => 210.0, 'h_mm' => 297.0],
        'F4' => ['w_mm' => 215.0, 'h_mm' => 330.0],
        'A3' => ['w_mm' => 297.0, 'h_mm' => 420.0],
        'LETTER' => ['w_mm' => 215.9, 'h_mm' => 279.4],
    ];

    /**
     * Buffer kecil (mm) untuk menghindari blank/overflow page ke-2 akibat
     * pembulatan sub-pixel. Nilainya BERBEDA antara DOMPDF dan browser
     * (Chrome) karena kedua engine merender font Times New Roman dengan
     * metric yang sedikit berbeda — buffer presisi untuk DOMPDF ternyata
     * terlalu kecil untuk Chrome, itulah sumber print-html "tidak rapi"
     * walau PDF sudah pas.
     */
    // 3mm buffer — lebih aman dari 0.4 tanpa terlalu agresif.
    // Lihat juga: .print-page sekarang overflow:visible & max-height:none
    // agar DOMPDF tidak paksa page-break di tengah signature block.
    private const SAFETY_BUFFER_MM_PDF  = 2.5;
    private const SAFETY_BUFFER_MM_HTML = 1.5;

    /**
     * Minimum inner safe-area margins (in cm) when decorative border (bingkai) is active,
     * ensuring kop surat, body text, signature, and QR never overlap the frame artwork.
     */
    private const BORDER_SAFE_MARGINS_CM = [
        'portrait'  => ['top' => 2.8, 'right' => 2.6, 'bottom' => 2.6, 'left' => 2.6],
        'landscape' => ['top' => 2.6, 'right' => 3.0, 'bottom' => 2.5, 'left' => 3.0],
    ];

    /**
     * Upper bound (in cm) when decorative border is active so oversized presets
     * (e.g. 4.0cm left) do not crush certificate content into a narrow strip.
     */
    private const BORDER_MAX_MARGINS_CM = [
        'portrait'  => ['top' => 3.0, 'right' => 2.8, 'bottom' => 2.8, 'left' => 2.8],
        'landscape' => ['top' => 2.8, 'right' => 3.2, 'bottom' => 2.8, 'left' => 3.2],
    ];

    /**
     * Dimensi kertas dalam points untuk DomPDF (1 mm = 2.834645 pt).
     */
    public static function getPaperDimensionsPt(string $paperSize): array
    {
        $key  = strtoupper($paperSize);
        $dims = self::PAPER_SIZES[$key] ?? self::PAPER_SIZES['F4'];

        $mmToPt = 2.834645;
        $w = $dims['w_mm'] * $mmToPt;
        $h = $dims['h_mm'] * $mmToPt;

        return [0, 0, min($w, $h), max($w, $h)];
    }

    /* =====================================================================
     |  ENTRY POINT
     |===================================================================== */

    public function handle(
        Perizinan $perizinan,
        ?string $paperSize = null,
        ?string $orientation = null,
        bool $forPdf = false
    ): string {
        ini_set('memory_limit', '512M');
        ini_set('max_execution_time', '120');

        $perizinan->loadMissing(['lembaga', 'jenisPerizinan', 'dinas']);

        $preset = CetakPreset::where('dinas_id', $perizinan->dinas_id)
            ->where('is_active', true)
            ->first();

        $paperSize = strtoupper($paperSize ?: ($perizinan->jenisPerizinan->paper_size ?: ($preset->paper_size ?? 'F4')));
        $orientation = strtolower($orientation ?: ($perizinan->jenisPerizinan->orientation ?: ($preset->orientation ?? 'portrait')));

        if (!isset(self::PAPER_SIZES[$paperSize])) {
            $paperSize = 'F4';
        }

        $snapshot = $perizinan->snapshot_html;

        // Kasus 1: snapshot sudah berupa HTML utuh (dari sistem lama) → patch ukurannya saja
        if (!empty($snapshot) && stripos($snapshot, '<html') !== false) {
            return $this->renderFromLegacySnapshot($perizinan, $snapshot, $paperSize, $orientation, $preset, $forPdf);
        }

        // Kasus 2: snapshot berupa raw body (sistem baru), atau belum ada snapshot sama sekali
        return $this->renderFromBody($perizinan, $snapshot, $paperSize, $orientation, $forPdf, $preset);
    }

    /* =====================================================================
     |  RENDER PATHS
     |===================================================================== */

    private function renderFromLegacySnapshot(
        Perizinan $perizinan,
        string $snapshot,
        string $paperSize,
        string $orientation,
        ?CetakPreset $preset,
        bool $forPdf
    ): string {
        $html = $this->patchSnapshotOrientation($snapshot, $paperSize, $orientation, $preset, $forPdf);

        $pimpinanNama = $perizinan->pimpinan_nama ?: ($perizinan->dinas->pimpinan_nama ?? '');
        $html = Perizinan::migrateFloatingQrToSignatureRow($html, $pimpinanNama);
        $html = $perizinan->refreshQrInRenderedHtml($html);

        $watermarkHtml = $this->buildWatermarkHtml($perizinan, $paperSize, $orientation === 'landscape', $forPdf ? 'fixed' : 'absolute');

        return preg_replace('/(<div class="print-content">)/i', $watermarkHtml . '$1', $html);
    }

    private function renderFromBody(
        Perizinan $perizinan,
        ?string $snapshot,
        string $paperSize,
        string $orientation,
        bool $forPdf,
        ?CetakPreset $preset
    ): string {
        $body = !empty($snapshot) ? $snapshot : $perizinan->replaceVariables(false);

        // Migrasi QR floating dari snapshot lama agar tetap sejajar lurus dengan TTD Kepala Dinas
        $pimpinanNama = $perizinan->pimpinan_nama ?: ($perizinan->dinas->pimpinan_nama ?? '');
        $body = Perizinan::migrateFloatingQrToSignatureRow($body, $pimpinanNama);
        if (!empty($snapshot)) {
            $body = $perizinan->refreshQrInRenderedHtml($body);
        }
        
        // Hapus paragraf kosong di awal/akhir agar tidak memicu halaman kosong,
        // lalu padatkan paragraf kosong di tengah menjadi satu spacer rapi
        // supaya spasi antar paragraf hasil ketikan Enter di editor tetap tampil presisi.
        $emptyParagraphPattern = '/<p(?:\s[^>]*)?>(?:&nbsp;|\xc2\xa0|\s|<br\s*\/?>)*<\/p>/i';
        $body = preg_replace('/^(?:' . substr($emptyParagraphPattern, 1, -2) . '\s*)+/i', '', $body);
        $body = preg_replace('/(?:' . substr($emptyParagraphPattern, 1, -2) . '\s*)+$/i', '', $body);
        $body = preg_replace('/(?:' . substr($emptyParagraphPattern, 1, -2) . '\s*)+/i', '<div class="print-spacer" style="height: 7px; line-height: 7px; font-size: 1px;">&nbsp;</div>', $body);
        $body = preg_replace('/(<br\s*\/?>|\s)+$/i', '', $body);

        $isLandscape = $orientation === 'landscape';
        $useBorder   = (bool) ($perizinan->jenisPerizinan->use_border ?? false);

        // Beri indentasi tab (margin-left: 40px) otomatis pada tabel data key-value (`:`) yang masih menempel ke kiri
        $body = $this->indentDataTables($body, $isLandscape);

        // Pada F4 Landscape, jaga tabel data berindentasi tetap proporsional di tengah-kiri seperti dokumen Word aslinya,
        // dengan kolom label seimbang (25%) dan lebar tabel 78%.
        if ($isLandscape) {
            $body = preg_replace('/\bwidth:\s*(?:30|32|33|35|38)%\s*;/i', 'width: 25%;', $body);
            $body = preg_replace('/\bwidth:\s*(?:56|62|65)%\s*;/i', 'width: 72%;', $body);
            $body = preg_replace('/\bmargin:\s*0\s+0\s+15px\s+60px\s*;/i', 'margin: 6px auto 10px auto;', $body);
            $body = preg_replace('/\bwidth:\s*85%\s*;/i', 'width: 78%;', $body);
        }

        // Padding: pakai preset jika ada; jika Bingkai aktif, pastikan masuk safe-area bingkai (min & max)
        $padding = $this->resolveContentPadding($preset, $orientation, $useBorder);

        // Karena .print-page menggunakan box-sizing: border-box, padding sudah termasuk
        // di dalam min-height. Untuk browser (!$forPdf), kunci lebar & tinggi fisik F4
        // agar preview/print identik; untuk DOMPDF ($forPdf), gunakan min-height: 0 dan
        // position: fixed pada QR/watermark agar tidak memicu halaman ke-2 kosong.
        $pageHeightCss = $forPdf ? 'min-height: 0;' : ('min-height: ' . $this->resolvePageHeight($paperSize, $isLandscape, false) . ';');
        $pageWidthCss  = $forPdf ? '' : ('width: ' . $this->resolvePageWidth($paperSize, $isLandscape) . ';');
        $bodyHeightCss = $forPdf ? '' : ' height: 100%;';
        $overlayPos    = $forPdf ? 'fixed' : 'absolute';

        $pageCss = $this->buildPageCss($paperSize, $orientation, $forPdf);

        // Tipografi F4/Folio yang nyaman dibaca dengan jarak baris seimbang
        if ($forPdf) {
            $fontSize   = $isLandscape ? '10.5pt' : '10.5pt';
            $lineHeight = $isLandscape ? '1.19' : '1.24';
        } else {
            $fontSize   = $isLandscape ? '10.8pt' : '10.8pt';
            $lineHeight = $isLandscape ? '1.21' : '1.26';
        }

        $watermarkHtml = $this->buildWatermarkHtml($perizinan, $paperSize, $isLandscape, $overlayPos);

        return $this->buildDocument($pageCss, $fontSize, $lineHeight, $pageHeightCss, $pageWidthCss, $bodyHeightCss, $overlayPos, $padding, $watermarkHtml, $body, $isLandscape, $useBorder);
    }

    /* =====================================================================
     |  HTML BUILDERS
     |===================================================================== */

    private function buildDocument(
        string $pageCss,
        string $fontSize,
        string $lineHeight,
        string $pageHeightCss,
        string $pageWidthCss,
        string $bodyHeightCss,
        string $overlayPos,
        string $padding,
        string $watermarkHtml,
        string $body,
        bool $isLandscape = false,
        bool $useBorder = false
    ): string {
        $pMarginBottom = $isLandscape ? '8px' : '10px';
        $tableMarginBottom = $isLandscape ? '8px' : '10px';
        $tdPadding = $isLandscape ? '2.5px 3px' : '3px 3px';
        $hrMargin = $isLandscape ? '4px 0 12px 0' : '4px 0 12px 0';

        // Posisikan QR di dalam area aman bingkai jika bingkai aktif (fallback ketika tidak ada kolom kosong di baris TTD)
        $qrLeft = $useBorder ? ($isLandscape ? '31mm' : '27mm') : '14mm';
        $qrBottom = $useBorder ? ($isLandscape ? '26mm' : '27mm') : '10mm';

        // Pada F4 Landscape (lebar 330mm, tinggi area isi ~171mm saat pakai bingkai), jaga proporsi
        // kop surat, judul, tabel data, spasi paragraf, dan tanda tangan agar seimbang & mengisi bidang F4 dengan rapi.
        $landscapeNormalizationCss = $isLandscape ? '
        .print-content hr {
            margin: ' . $hrMargin . ' !important;
            border: none !important;
            border-top: 3px solid #000 !important;
            border-bottom: 1px solid #000 !important;
            height: 2px !important;
            background: transparent !important;
        }
        .print-content p {
            margin-top: 0;
            margin-bottom: ' . $pMarginBottom . ';
        }
        .print-content img {
            max-height: 60px;
            width: auto;
        }
        .print-content .print-qr-inline img {
            width: 19mm !important;
            height: 19mm !important;
            max-height: none !important;
        }
        .print-content [style*="font-size: 17pt"],
        .print-content [style*="font-size:17pt"],
        .print-content [style*="font-size: 16pt"],
        .print-content [style*="font-size:16pt"] {
            font-size: 16pt !important;
        }
        .print-content [style*="font-size: 15pt"],
        .print-content [style*="font-size:15pt"],
        .print-content [style*="font-size: 14pt"],
        .print-content [style*="font-size:14pt"] {
            font-size: 13pt !important;
        }
        .print-content [style*="font-size: 13pt"],
        .print-content [style*="font-size:13pt"] {
            font-size: 12pt !important;
        }
        .print-content [style*="font-size: 11.5pt"],
        .print-content [style*="font-size:11.5pt"],
        .print-content [style*="font-size: 11pt"],
        .print-content [style*="font-size:11pt"] {
            font-size: ' . $fontSize . ' !important;
        }
        .print-content [style*="margin-bottom: 20px"],
        .print-content [style*="margin-bottom:20px"] {
            margin-bottom: 10px !important;
        }
        .print-content [style*="margin-bottom: 15px"],
        .print-content [style*="margin-bottom:15px"] {
            margin-bottom: 9px !important;
        }
        .print-content [style*="margin-bottom: 10px"],
        .print-content [style*="margin-bottom:10px"] {
            margin-bottom: 7px !important;
        }
        .print-content table:last-of-type {
            margin-top: 8px !important;
        }
        .print-content [style*="height: 70px"],
        .print-content [style*="height:70px"] {
            height: 64px !important;
        }
        .print-content [style*="height: 68px"],
        .print-content [style*="height:68px"],
        .print-content [style*="height: 55px"],
        .print-content [style*="height:55px"] {
            height: 64px !important;
        }' : '';

        return '<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        ' . $pageCss . '
        * { box-sizing: border-box; }
        html, body {
            margin: 0; padding: 0; width: 100%;' . $bodyHeightCss . '
            font-family: "Times New Roman", Times, serif;
            font-size: ' . $fontSize . ' !important;
            line-height: ' . $lineHeight . '; color: #000; background: #fff;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* PENTING — jangan ubah pola ini:
           Jangan gunakan width eksplisit pada .print-page di mode DOMPDF bersamaan
           dengan padding. Untuk browser (!$forPdf), $pageWidthCss mengunci lebar
           fisik kertas (mis. 215mm untuk F4) agar preview & print identik. */
        .print-page {
            position: relative;
            ' . $pageWidthCss . '
            ' . $pageHeightCss . '
            max-height: none;
            padding: ' . $padding . ';
            overflow: visible;
            margin: 0 auto;
            background: #fff;
            page-break-after: avoid;
            page-break-inside: avoid;
        }
        .print-content {
            position: relative; z-index: 2;
        }

        /* Tipografi & spacing dirapikan supaya konsisten di semua template */
        figure { margin: 0; padding: 0; }
        figure.image {
            display: block !important; width: 100% !important;
            text-align: center !important; margin-bottom: 4px !important; clear: both !important;
        }
        figure.image img { display: inline-block !important; margin: 0 auto !important; max-width: 100%; height: auto; }

        p {
            clear: both; margin-top: 0; margin-bottom: ' . $pMarginBottom . ';
            padding: 0;
            text-align: justify; line-height: ' . $lineHeight . ' !important;
            orphans: 3; widows: 3;
        }
        p:last-child { margin-bottom: 0 !important; }

        ol, ul {
            margin: 2px 0 !important;
            padding-left: 18px;
        }
        li {
            margin: 0 !important;
            line-height: ' . $lineHeight . ' !important;
        }

        h1, h2, h3, h4 {
            margin-top: 0 !important; margin-bottom: 2px !important;
            line-height: 1.12 !important;
            letter-spacing: 0.2px;
        }

        hr {
            margin: ' . $hrMargin . ' !important;
        }

        table {
            border-collapse: collapse; width: 100%; max-width: 100% !important;
            margin-top: 4px; margin-bottom: ' . $tableMarginBottom . '; page-break-inside: avoid;
        }
        tr { page-break-inside: avoid !important; page-break-after: auto; }
        td, th { vertical-align: top; padding: ' . $tdPadding . '; border: none; word-wrap: break-word; line-height: ' . $lineHeight . '; }

        .print-qr-inline {
            display: inline-block;
            text-align: center;
            vertical-align: middle;
            font-family: Arial, sans-serif;
            font-size: 6.5pt;
            line-height: 1.05;
            color: #333;
        }
        .print-qr-inline img {
            width: 17mm !important;
            height: 17mm !important;
            max-height: none !important;
            display: block;
            margin: 0 auto 1mm auto;
        }
        .print-qr-inline span { display: block; margin-top: 0.5mm; }

        .signature-block {
            margin-top: 5px;
            /* Pastikan seluruh blok tanda tangan (nama, jabatan, NIP, dst)
               TIDAK pernah terpotong ke halaman berikutnya. */
            page-break-inside: avoid !important;
            break-inside:      avoid !important;
            page-break-before: avoid !important;
            break-before:      avoid !important;
        }
        .signature-block * {
            page-break-inside: avoid !important;
            break-inside:      avoid !important;
        }
        .print-content [style*="height: 55px"],
        .print-content [style*="height:55px"] {
            height: 68px !important;
        }

        .print-qr-floating {
            position: ' . $overlayPos . ';
            left: ' . $qrLeft . ';
            bottom: ' . $qrBottom . ';
            z-index: 30;
            width: 22mm;
            text-align: center;
            font-family: Arial, sans-serif;
            font-size: 6pt;
            line-height: 1.05;
            color: #333;
        }
        .print-qr-floating img {
            width: 14mm !important;
            height: 14mm !important;
            display: block;
            margin: 0 auto 1mm auto;
        }
        .print-qr-floating span { display: block; margin-top: 0.5mm; }
        ' . $landscapeNormalizationCss . '
    </style>
</head>
<body>
    <div class="print-page">
        ' . $watermarkHtml . '
        <div class="print-content">
            ' . $body . '
        </div>
    </div>
</body>
</html>';
    }

    private function patchSnapshotOrientation(string $html, string $paperSize, string $orientation, ?CetakPreset $preset, bool $forPdf): string
    {
        if ($paperSize === 'F4') {
            $newSize = $orientation === 'landscape' ? '330mm 215mm' : '215mm 330mm';
        } else {
            $newSize = strtolower($paperSize) . ' ' . $orientation;
        }

        $isLandscape = $orientation === 'landscape';
        $useBorder = (bool) ($perizinan->jenisPerizinan->use_border ?? false);
        $padding = $this->resolveContentPadding($preset, $orientation, $useBorder);

        $patched = preg_replace_callback('/@page\s*[^{]*\{([^}]*)\}/i', function ($m) use ($newSize) {
            $inner = preg_replace('/size\s*:[^;]+;?/i', '', $m[1]);
            return '@page { size: ' . $newSize . '; ' . trim($inner) . ' }';
        }, $html);

        $pageHeight = $this->resolvePageHeight($paperSize, $isLandscape, $forPdf);

        $patched = preg_replace(
            '/\.print-page\s*\{[^}]*\}/i',
            '.print-page { position: relative; min-height: ' . $pageHeight . '; padding: ' . $padding . '; overflow: visible; margin: 0 auto; page-break-after: avoid; page-break-inside: avoid; }',
            $patched
        );

        return $patched ?? $html;
    }

    /* =====================================================================
     |  CSS / LAYOUT HELPERS
     |===================================================================== */

    private function buildPageCss(string $paperSize, string $orientation, bool $forPdf): string
    {
        if ($forPdf) {
            return '@page { margin: 0; }';
        }

        $size = $paperSize === 'F4'
            ? ($orientation === 'landscape' ? '330mm 215mm' : '215mm 330mm')
            : (strtolower($paperSize) . ' ' . $orientation);

        return "@page { size: {$size}; margin: 0; }";
    }

    /**
     * Tinggi halaman fisik kertas dikurangi safety buffer kecil.
     * Karena .print-page memakai box-sizing: border-box, padding sudah termasuk
     * di dalam min-height sehingga tidak perlu dikurangi lagi.
     */
    private function resolvePageHeight(string $paperSize, bool $isLandscape, bool $forPdf = true): string
    {
        $size = self::PAPER_SIZES[$paperSize] ?? self::PAPER_SIZES['F4'];
        $paperHeightMm = $isLandscape ? $size['w_mm'] : $size['h_mm'];

        $buffer = $forPdf ? self::SAFETY_BUFFER_MM_PDF : self::SAFETY_BUFFER_MM_HTML;
        $height = max($paperHeightMm - $buffer, 20.0);

        return number_format($height, 2, '.', '') . 'mm';
    }

    private function resolvePageWidth(string $paperSize, bool $isLandscape): string
    {
        $size = self::PAPER_SIZES[$paperSize] ?? self::PAPER_SIZES['F4'];
        $paperWidthMm = $isLandscape ? $size['h_mm'] : $size['w_mm'];

        return number_format($paperWidthMm, 2, '.', '') . 'mm';
    }

    /**
     * Parser shorthand CSS padding ("2.5cm 3cm 1.5cm 3cm", "1cm 2cm", dst)
     * menjadi array [top, right, bottom, left] dalam milimeter.
     */
    private function parsePaddingToMm(string $padding): array
    {
        $parts = preg_split('/\s+/', trim($padding));
        $parts = array_filter($parts, fn($p) => $p !== '');
        $parts = array_values($parts);

        switch (count($parts)) {
            case 1:
                $parts = array_fill(0, 4, $parts[0]);
                break;
            case 2:
                $parts = [$parts[0], $parts[1], $parts[0], $parts[1]];
                break;
            case 3:
                $parts = [$parts[0], $parts[1], $parts[2], $parts[1]];
                break;
            case 4:
                break;
            default:
                $parts = ['15mm', '15mm', '15mm', '15mm'];
        }

        return array_map(fn($v) => $this->cssLengthToMm($v), $parts);
    }

    private function cssLengthToMm(string $value): float
    {
        if (preg_match('/^([\d.]+)\s*(mm|cm|in|px)?$/i', trim($value), $m)) {
            $num = (float) $m[1];
            $unit = strtolower($m[2] ?? 'mm');

            return match ($unit) {
                'cm' => $num * 10,
                'in' => $num * 25.4,
                'px' => $num * 25.4 / 96,
                default => $num, // mm
            };
        }

        return 15.0; // fallback aman
    }

    private function resolveContentPadding(?CetakPreset $preset, string $orientation, bool $useBorder): string
    {
        $orientKey = $orientation === 'landscape' ? 'landscape' : 'portrait';
        $hasPreset = $preset && ($preset->margin_top || $preset->margin_bottom || $preset->margin_left || $preset->margin_right);

        if ($hasPreset) {
            $mt = (float) ($preset->margin_top ?? ($orientKey === 'landscape' ? 1.5 : 1.8));
            $mr = (float) ($preset->margin_right ?? ($orientKey === 'landscape' ? 2.2 : 2.0));
            $mb = (float) ($preset->margin_bottom ?? ($orientKey === 'landscape' ? 1.5 : 1.8));
            $ml = (float) ($preset->margin_left ?? ($orientKey === 'landscape' ? 2.2 : 2.0));
        } elseif ($useBorder) {
            $safe = self::BORDER_SAFE_MARGINS_CM[$orientKey];
            return "{$safe['top']}cm {$safe['right']}cm {$safe['bottom']}cm {$safe['left']}cm";
        } else {
            return $orientKey === 'landscape' ? '1.5cm 2.2cm 1.5cm 2.2cm' : '1.6cm 2.0cm 1.6cm 2.0cm';
        }

        if ($useBorder) {
            $safe = self::BORDER_SAFE_MARGINS_CM[$orientKey];
            $maxSafe = self::BORDER_MAX_MARGINS_CM[$orientKey];
            $mt = min(max($mt, $safe['top']), $maxSafe['top']);
            $mr = min(max($mr, $safe['right']), $maxSafe['right']);
            $mb = min(max($mb, $safe['bottom']), $maxSafe['bottom']);
            $ml = min(max($ml, $safe['left']), $maxSafe['left']);
        }

        return "{$mt}cm {$mr}cm {$mb}cm {$ml}cm";
    }

    private function getContentPadding($preset, string $orientation): string
    {
        return $this->resolveContentPadding($preset, $orientation, false);
    }

    /* =====================================================================
     |  WATERMARK
     |===================================================================== */

    private function buildWatermarkHtml(Perizinan $p, string $paperSize = 'F4', bool $isLandscape = false, string $overlayPos = 'absolute'): string
    {
        $dinas = $p->dinas;

        if (!$dinas) {
            return '';
        }

        $html = '';
        $html .= $this->buildBorderWatermark($dinas, $p->jenisPerizinan, $overlayPos);
        $html .= $this->buildCenterWatermark($dinas, $p->jenisPerizinan, $paperSize, $isLandscape, $overlayPos);

        return $html;
    }

    private function buildBorderWatermark($dinas, $jenisPerizinan, string $overlayPos = 'absolute'): string
    {
        if (!(($dinas->watermark_enabled ?? true) && ($jenisPerizinan->use_border ?? false))) {
            return '';
        }

        $borderType = $jenisPerizinan->border_type ?? null;
        $namaIzin   = strtolower($jenisPerizinan->nama ?? '');

        $pkbmAsset = file_exists(public_path('images/bingkai-pkbm.jpg'))
            ? 'images/bingkai-pkbm.jpg'
            : ($dinas->watermark_border_img ?: null);
        $paudAsset = $dinas->watermark_border_paud_img
            ?: (file_exists(public_path('images/bingkai-paud.jpg')) ? 'images/bingkai-paud.jpg' : ($dinas->watermark_border_img ?: null));
        $defaultAsset = $dinas->watermark_border_img
            ?: (file_exists(public_path('images/default-border.png')) ? 'images/default-border.png' : null);

        $borderPath = match (true) {
            $borderType === 'paud' => $paudAsset,
            in_array($borderType, ['lkp', 'pkbm']) => $pkbmAsset,
            $borderType === 'default' => $defaultAsset,
            str_contains($namaIzin, 'paud') || str_contains($namaIzin, 'tk') => $paudAsset,
            str_contains($namaIzin, 'pkbm') || str_contains($namaIzin, 'lkp') => $pkbmAsset,
            default => $defaultAsset,
        };

        $borderSrc = $this->imageToBase64($borderPath);

        if (!$borderSrc) {
            return '';
        }

        $opacity = number_format(max(0, min(1, $dinas->watermark_border_opacity ?? 0.9)), 2);

        return '
                <div style="position:' . $overlayPos . ';top:0;left:0;right:0;bottom:0;opacity:' . $opacity . ';z-index:0;pointer-events:none;-webkit-print-color-adjust:exact;print-color-adjust:exact;">
                    <img src="' . $borderSrc . '" style="width:100%;height:100%;" alt="">
                </div>';
    }

    private function buildCenterWatermark($dinas, $jenisPerizinan, string $paperSize = 'F4', bool $isLandscape = false, string $overlayPos = 'absolute'): string
    {
        $useWatermark = $jenisPerizinan->use_watermark ?? true;
        if (!($dinas->watermark_enabled ?? true) || !$useWatermark) {
            return '';
        }

        $wmSrc = $this->imageToBase64($dinas->watermark_img ?: $dinas->logo);

        if (!$wmSrc) {
            return '';
        }

        $opacity = number_format(max(0, min(1, $dinas->watermark_opacity ?? 0.07)), 2);
        $size = self::PAPER_SIZES[$paperSize] ?? self::PAPER_SIZES['F4'];
        $paperHeightMm = $isLandscape ? $size['w_mm'] : $size['h_mm'];
        $wmBoxMm = $isLandscape ? 115.0 : 140.0;
        $topMm = number_format(max(($paperHeightMm - $wmBoxMm) / 2, 10.0), 1, '.', '');

        return '
                <div style="position:' . $overlayPos . ';top:' . $topMm . 'mm;left:0;right:0;text-align:center;opacity:' . $opacity . ';z-index:1;pointer-events:none;-webkit-print-color-adjust:exact;print-color-adjust:exact;">
                    <img src="' . $wmSrc . '" style="width:' . $wmBoxMm . 'mm;height:' . $wmBoxMm . 'mm;object-fit:contain;" alt="">
                </div>';
    }

    private function imageToBase64(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        if (Storage::disk('public')->exists($path)) {
            $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'png';
            $data = Storage::disk('public')->get($path);
            return 'data:image/' . $ext . ';base64,' . base64_encode($data);
        }

        $publicFile = public_path($path);
        if (file_exists($publicFile) && !is_dir($publicFile)) {
            $ext = pathinfo($publicFile, PATHINFO_EXTENSION) ?: 'png';
            $mime = in_array(strtolower($ext), ['jpg', 'jpeg']) ? 'jpeg' : $ext;
            return 'data:image/' . $mime . ';base64,' . base64_encode(file_get_contents($publicFile));
        }

        return null;
    }

    /**
     * Indent top-level key-value (`:`) tables by a clean tab (40px) when flush left.
     */
    private function indentDataTables(string $html, bool $isLandscape): string
    {
        if (!preg_match_all('/<\/?table\b[^>]*>/i', $html, $matches, PREG_OFFSET_CAPTURE)) {
            return $html;
        }

        $depth = 0;
        $openPos = null;
        $openLen = 0;
        $openTag = '';
        $ranges = [];

        foreach ($matches[0] as [$tagText, $offset]) {
            if (stripos($tagText, '</table') === 0) {
                if ($depth === 1 && $openPos !== null) {
                    $ranges[] = [
                        'openPos' => $openPos,
                        'openLen' => $openLen,
                        'openTag' => $openTag,
                        'innerStart' => $openPos + $openLen,
                        'innerEnd' => $offset,
                    ];
                }
                $depth = max(0, $depth - 1);
                if ($depth === 0) {
                    $openPos = null;
                }
                continue;
            }

            if ($depth === 0) {
                $openPos = $offset;
                $openLen = strlen($tagText);
                $openTag = $tagText;
            }
            $depth++;
        }

        if ($ranges === []) {
            return $html;
        }

        $targetWidth = $isLandscape ? '88%' : '91%';
        $result = $html;

        for ($i = count($ranges) - 1; $i >= 0; $i--) {
            $range = $ranges[$i];
            $inner = substr($html, $range['innerStart'], $range['innerEnd'] - $range['innerStart']);

            if (preg_match('/<table\b/i', $inner)) {
                continue;
            }
            if (!preg_match('/<td\b[^>]*>\s*:\s*<\/td>/i', $inner)) {
                continue;
            }

            $newOpenTag = $this->applyDataTableIndentStyle($range['openTag'], $targetWidth);
            if ($newOpenTag !== $range['openTag']) {
                $result = substr_replace($result, $newOpenTag, $range['openPos'], $range['openLen']);
            }
        }

        return $result;
    }

    private function applyDataTableIndentStyle(string $openTag, string $targetWidth): string
    {
        if (preg_match('/\bborder\s*:\s*[1-9]/i', $openTag)) {
            return $openTag;
        }

        if (preg_match('/style\s*=\s*(["\'])(.*?)\1/is', $openTag, $styleMatch)) {
            $style = $styleMatch[2];
            if (preg_match('/\bmargin-left\s*:/i', $style)
                || preg_match('/\bmargin\s*:[^;]*\bauto\b/i', $style)
                || preg_match('/\bmargin\s*:\s*\S+\s+\S+\s+\S+\s+[1-9]\d*(?:px|cm|mm|em|%)/i', $style)
            ) {
                return $openTag;
            }

            $updatedStyle = preg_replace('/\bwidth\s*:\s*100%\s*;?/i', 'width: ' . $targetWidth . ';', $style);
            if ($updatedStyle === $style && !preg_match('/\bwidth\s*:/i', $style)) {
                $updatedStyle = 'width: ' . $targetWidth . '; ' . $updatedStyle;
            }
            $updatedStyle = rtrim(trim($updatedStyle), ';') . '; margin-left: 40px;';

            return str_replace($styleMatch[0], 'style=' . $styleMatch[1] . $updatedStyle . $styleMatch[1], $openTag);
        }

        return preg_replace('/^<table\b/i', '<table style="width: ' . $targetWidth . '; border-collapse: collapse; margin: 6px 0 10px 40px;"', $openTag);
    }
}