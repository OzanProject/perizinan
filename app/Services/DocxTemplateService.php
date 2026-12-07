<?php

namespace App\Services;

use App\Models\Perizinan;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\TemplateProcessor;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class DocxTemplateService
{
    /**
     * Populate a DOCX TemplateProcessor with global, dinas, dynamic form, and QR values.
     *
     * @return array{processor: TemplateProcessor, tempFiles: array<int, string>}
     */
    public function populate(Perizinan $perizinan, string $templatePath): array
    {
        $perizinan->loadMissing(['lembaga', 'jenisPerizinan', 'dinas']);

        $template = new TemplateProcessor($templatePath);
        $tempFiles = [];

        $dinas = $perizinan->dinas;
        $lembaga = $perizinan->lembaga;
        $jenis = $perizinan->jenisPerizinan;

        $masaBerlaku = $jenis && $jenis->masa_berlaku_nilai
            ? trim($jenis->masa_berlaku_nilai . ' ' . ($jenis->masa_berlaku_unit ?? ''))
            : '-';

        $template->setValue('NOMOR_SURAT', $perizinan->nomor_surat ?? '-');
        $template->setValue('JENIS_IZIN', $jenis->nama ?? '-');
        $template->setValue('NAMA_LEMBAGA', $lembaga->nama_lembaga ?? '-');
        $template->setValue('NPSN', $lembaga->npsn ?? '-');
        $template->setValue('ALAMAT_LEMBAGA', $lembaga->alamat ?? '-');
        $template->setValue('TANGGAL_TERBIT', $perizinan->tanggal_terbit
            ? $perizinan->tanggal_terbit->translatedFormat('d F Y')
            : '-');
        $template->setValue('MASA_BERLAKU', $masaBerlaku);

        $template->setValue('KOTA_DINAS', $dinas?->kabupaten ?? $dinas?->kota ?? '');
        $template->setValue('PROVINSI_DINAS', $dinas?->provinsi ?? '');
        $template->setValue('ALAMAT_DINAS', $dinas?->alamat ?? '');
        $template->setValue('PIMPINAN_NAMA', $perizinan->pimpinan_nama ?: ($dinas?->pimpinan_nama ?? ''));
        $template->setValue('PIMPINAN_NIP', $perizinan->pimpinan_nip ?: ($dinas?->pimpinan_nip ?? ''));
        $template->setValue('PIMPINAN_JABATAN', $perizinan->pimpinan_jabatan ?: ($dinas?->pimpinan_jabatan ?? ''));
        $template->setValue('PIMPINAN_PANGKAT', $perizinan->pimpinan_pangkat ?: ($dinas?->pimpinan_pangkat ?? ''));

        if (is_array($perizinan->perizinan_data)) {
            foreach ($perizinan->perizinan_data as $key => $value) {
                $valStr = is_string($value)
                    ? $value
                    : (is_array($value) ? implode(', ', $value) : json_encode($value));
                $template->setValue('DATA:' . strtoupper((string) $key), $valStr);
            }
        }

        if ($perizinan->qr_token) {
            $qrTempPath = $this->createQrTempPng($perizinan);
            if ($qrTempPath) {
                $tempFiles[] = $qrTempPath;
                try {
                    $template->setImageValue('QR_CODE', [
                        'path' => $qrTempPath,
                        'width' => 80,
                        'height' => 80,
                        'ratio' => false,
                    ]);
                } catch (\Throwable) {
                    // Placeholder QR_CODE may not exist in the uploaded DOCX template.
                }
            }
        }

        return [
            'processor' => $template,
            'tempFiles' => $tempFiles,
        ];
    }

    /**
     * Build a base64-encoded QR code image HTML block (PNG with SVG fallback) for a Perizinan.
     */
    public function getQrDataUri(Perizinan $perizinan, int $size = 82): ?string
    {
        $qrUrl = $perizinan->getVerificationUrl();
        if (!$qrUrl) {
            return null;
        }

        try {
            $png = QrCode::format('png')->size($size)->margin(0)->generate($qrUrl);
            return 'data:image/png;base64,' . base64_encode($png);
        } catch (\Throwable) {
            $svg = QrCode::format('svg')->size($size)->margin(0)->generate($qrUrl);
            if (!str_contains($svg, '<?xml')) {
                $svg = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $svg;
            }
            return 'data:image/svg+xml;base64,' . base64_encode($svg);
        }
    }

    /**
     * Create a unique temporary path with the given file extension without leaving an orphan base file.
     */
    public function makeTempFilePath(string $prefix, string $extension): string
    {
        $base = tempnam(sys_get_temp_dir(), $prefix);
        if ($base !== false && file_exists($base)) {
            @unlink($base);
        }

        return ($base ?: (sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid($prefix, true))) . '.' . ltrim($extension, '.');
    }

    private function createQrTempPng(Perizinan $perizinan): ?string
    {
        $qrUrl = $perizinan->getVerificationUrl();
        if (!$qrUrl) {
            return null;
        }
        $png = null;

        try {
            $png = QrCode::format('png')->size(160)->margin(1)->generate($qrUrl);
        } catch (\Throwable) {
            $png = $this->renderQrPngWithGd($qrUrl);
        }

        if (!is_string($png) || $png === '') {
            return null;
        }

        $path = $this->makeTempFilePath('qr_', 'png');
        file_put_contents($path, $png);

        return $path;
    }

    /**
     * Render a monochrome QR PNG using ext-gd when Imagick is unavailable.
     */
    private function renderQrPngWithGd(string $content, int $targetSize = 160, int $marginModules = 1): ?string
    {
        if (!function_exists('imagecreatetruecolor') || !function_exists('imagepng')) {
            return null;
        }

        try {
            $matrix = Encoder::encode($content, ErrorCorrectionLevel::M(), 'UTF-8')->getMatrix();
            $width = $matrix->getWidth();
            $height = $matrix->getHeight();
            $totalModules = max($width, $height) + ($marginModules * 2);
            $scale = max(3, (int) floor($targetSize / max(1, $totalModules)));

            $imgWidth = ($width + ($marginModules * 2)) * $scale;
            $imgHeight = ($height + ($marginModules * 2)) * $scale;

            $image = imagecreatetruecolor($imgWidth, $imgHeight);
            if ($image === false) {
                return null;
            }

            $white = imagecolorallocate($image, 255, 255, 255);
            $black = imagecolorallocate($image, 0, 0, 0);
            imagefilledrectangle($image, 0, 0, $imgWidth - 1, $imgHeight - 1, $white);

            for ($y = 0; $y < $height; $y++) {
                for ($x = 0; $x < $width; $x++) {
                    if ($matrix->get($x, $y) === 1) {
                        $px = ($x + $marginModules) * $scale;
                        $py = ($y + $marginModules) * $scale;
                        imagefilledrectangle($image, $px, $py, $px + $scale - 1, $py + $scale - 1, $black);
                    }
                }
            }

            ob_start();
            imagepng($image);
            $binary = ob_get_clean();
            imagedestroy($image);

            return is_string($binary) && $binary !== '' ? $binary : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
