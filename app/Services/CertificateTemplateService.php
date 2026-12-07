<?php

namespace App\Services;

use App\Models\TemplatePreset;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Writer\HTML as PhpWordHtmlWriter;

class CertificateTemplateService
{
    /**
     * Gabungkan preset custom asli milik Dinas (di urutan atas) dengan preset bawaan sistem.
     */
    public static function getPresetsForDinas(?int $dinasId): array
    {
        $custom = [];

        if ($dinasId) {
            $records = TemplatePreset::where('dinas_id', $dinasId)
                ->latest()
                ->get();

            foreach ($records as $record) {
                $custom['custom_' . $record->id] = [
                    'id' => $record->id,
                    'is_custom' => true,
                    'name' => $record->name,
                    'description' => $record->description ?: ('Preset asli Dinas (' . ($record->original_filename ?: 'Custom') . ')'),
                    'paper_size' => strtoupper($record->paper_size ?: 'F4'),
                    'orientation' => strtolower($record->orientation ?: 'portrait'),
                    'use_border' => (bool) $record->use_border,
                    'border_type' => $record->border_type ?: 'default',
                    'has_docx' => !empty($record->template_word_path),
                    'original_filename' => $record->original_filename,
                    'html' => $record->template_html,
                ];
            }
        }

        return array_merge($custom, self::getPresets());
    }

    /**
     * Ekstrak konten HTML bersih dari file contoh .docx milik Dinas.
     * Memverifikasi struktur arsip Word, mencoba PhpWord HTML Writer terlebih dahulu,
     * dan otomatis fallback ke pembacaan XML word/document.xml untuk dokumen Word kompleks
     * (mis. yang berisi TextBox, bingkai VML, atau skema Office 365).
     */
    public static function extractHtmlFromDocx(string $docxPath): string
    {
        $zip = new \ZipArchive();
        if ($zip->open($docxPath) !== true) {
            throw new \RuntimeException('File .docx tidak dapat dibuka atau rusak.');
        }

        $hasDocumentXml = $zip->locateName('word/document.xml') !== false;
        $documentXml = $hasDocumentXml ? $zip->getFromName('word/document.xml') : false;
        $zip->close();

        if (!$hasDocumentXml || !is_string($documentXml) || trim($documentXml) === '') {
            throw new \RuntimeException('File bukan dokumen Word (.docx) yang valid (word/document.xml tidak ditemukan).');
        }

        $body = '';

        try {
            $phpWord = IOFactory::load($docxPath);
            $writer = new PhpWordHtmlWriter($phpWord);
            $rawHtml = $writer->getContent();
            $body = self::extractBodyHtml($rawHtml);
            $body = preg_replace('/<!--.*?-->/s', '', $body) ?? $body;
        } catch (\Throwable) {
            $body = '';
        }

        // Fallback ke parser XML langsung bila PhpWord gagal atau menghasilkan teks kosong
        // (sering terjadi pada dokumen MS Word asli yang memakai TextBox / VML / shape).
        if (trim(strip_tags($body)) === '') {
            $body = self::extractHtmlFromWordXml($documentXml);
        }

        // Konversi sintaks Word ${VAR} / ${DATA:KEY} menjadi placeholder editor web [VAR] / [DATA:KEY]
        $body = preg_replace('/\$\{([A-Z0-9_:]+)\}/', '[$1]', $body) ?? $body;

        return trim($body);
    }

    /**
     * Fallback parser ringan langsung dari word/document.xml (termasuk tabel & TextBox).
     */
    private static function extractHtmlFromWordXml(string $xmlString): string
    {
        $dom = new \DOMDocument();
        $prevUseErrors = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xmlString);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        if (!$loaded) {
            return '';
        }

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $bodyNode = $xpath->query('/w:document/w:body')->item(0);
        if (!$bodyNode instanceof \DOMElement) {
            return '';
        }

        $htmlParts = [];
        foreach ($bodyNode->childNodes as $child) {
            if (!$child instanceof \DOMElement) {
                continue;
            }
            if ($child->localName === 'tbl') {
                $htmlParts[] = self::renderWordTableNode($xpath, $child);
            } elseif ($child->localName === 'p') {
                $rendered = self::renderWordParagraphNode($xpath, $child, true);
                if ($rendered !== '') {
                    $htmlParts[] = $rendered;
                }
            }
        }

        return implode("\n", array_filter($htmlParts));
    }

    private static function renderWordTableNode(\DOMXPath $xpath, \DOMElement $tbl): string
    {
        $rowsHtml = [];
        foreach ($xpath->query('./w:tr', $tbl) as $tr) {
            if (!$tr instanceof \DOMElement) {
                continue;
            }
            $cellsHtml = [];
            foreach ($xpath->query('./w:tc', $tr) as $tc) {
                if (!$tc instanceof \DOMElement) {
                    continue;
                }
                $cellParts = [];
                foreach ($xpath->query('./w:p', $tc) as $p) {
                    if ($p instanceof \DOMElement) {
                        $text = self::renderWordRuns($xpath, $p);
                        if ($text !== '') {
                            $cellParts[] = $text;
                        }
                    }
                }
                $cellsHtml[] = '<td style="vertical-align: top; padding: 3px;">' . implode('<br>', $cellParts) . '</td>';
            }
            if ($cellsHtml !== []) {
                $rowsHtml[] = '<tr>' . implode('', $cellsHtml) . '</tr>';
            }
        }

        if ($rowsHtml === []) {
            return '';
        }

        return '<table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;"><tbody>'
            . implode('', $rowsHtml)
            . '</tbody></table>';
    }

    private static function renderWordParagraphNode(\DOMXPath $xpath, \DOMElement $p, bool $includeTextBoxes = false): string
    {
        $parts = [];

        $directText = self::renderWordRuns($xpath, $p);
        if ($directText !== '') {
            $jcNode = $xpath->query('./w:pPr/w:jc', $p)->item(0);
            $align = '';
            if ($jcNode instanceof \DOMElement) {
                $val = strtolower((string) $jcNode->getAttributeNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'val'));
                $alignMap = ['center' => 'center', 'right' => 'right', 'both' => 'justify', 'left' => 'left'];
                if (isset($alignMap[$val])) {
                    $align = ' style="text-align: ' . $alignMap[$val] . ';"';
                }
            }
            $parts[] = '<p' . $align . '>' . $directText . '</p>';
        }

        // Ekstrak isi di dalam TextBox (w:txbxContent) jika ada di dalam paragraf ini
        if ($includeTextBoxes) {
            foreach ($xpath->query('.//w:txbxContent', $p) as $txbx) {
                if (!$txbx instanceof \DOMElement) {
                    continue;
                }
                foreach ($txbx->childNodes as $sub) {
                    if (!$sub instanceof \DOMElement) {
                        continue;
                    }
                    if ($sub->localName === 'tbl') {
                        $tblHtml = self::renderWordTableNode($xpath, $sub);
                        if ($tblHtml !== '') {
                            $parts[] = $tblHtml;
                        }
                    } elseif ($sub->localName === 'p') {
                        $subP = self::renderWordParagraphNode($xpath, $sub, false);
                        if ($subP !== '') {
                            $parts[] = $subP;
                        }
                    }
                }
            }
        }

        return implode("\n", $parts);
    }

    private static function renderWordRuns(\DOMXPath $xpath, \DOMElement $p): string
    {
        $out = '';
        foreach ($xpath->query('./w:r | ./w:hyperlink/w:r', $p) as $run) {
            if (!$run instanceof \DOMElement) {
                continue;
            }
            $runText = '';
            foreach ($run->childNodes as $node) {
                if (!$node instanceof \DOMElement) {
                    continue;
                }
                if ($node->localName === 't') {
                    $runText .= htmlspecialchars($node->textContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                } elseif ($node->localName === 'br') {
                    $runText .= '<br>';
                } elseif ($node->localName === 'tab') {
                    $runText .= '&nbsp;&nbsp;&nbsp;&nbsp;';
                }
            }
            if ($runText === '') {
                continue;
            }

            $rPr = $xpath->query('./w:rPr', $run)->item(0);
            if ($rPr instanceof \DOMElement) {
                if ($xpath->query('./w:b[not(@w:val="0") and not(@w:val="false")]', $rPr)->length > 0) {
                    $runText = '<strong>' . $runText . '</strong>';
                }
                if ($xpath->query('./w:i[not(@w:val="0") and not(@w:val="false")]', $rPr)->length > 0) {
                    $runText = '<em>' . $runText . '</em>';
                }
                if ($xpath->query('./w:u[not(@w:val="none")]', $rPr)->length > 0) {
                    $runText = '<u>' . $runText . '</u>';
                }
            }
            $out .= $runText;
        }

        return trim($out);
    }

    /**
     * Ambil bagian dalam <body> bila file merupakan dokumen HTML penuh.
     */
    public static function extractBodyHtml(string $rawHtml): string
    {
        if (preg_match('/<body\b[^>]*>(.*?)<\/body>/is', $rawHtml, $matches)) {
            return trim($matches[1]);
        }

        return trim($rawHtml);
    }

    public static function getPresets()
    {
        return [
            'pkbm_heregister' => [
                'name' => '1. Surat Keterangan Daftar Ulang (PKBM)',
                'description' => 'Sertifikat Daftar Ulang PKBM (Her-Registrasi). F4 Portrait.',
                'paper_size' => 'F4',
                'orientation' => 'portrait',
                'use_border' => false,
                'html' => view('backend.super_admin.jenis_perizinan.presets.heregistrasi_pkbm')->render()
            ],
            'pkbm_izin_memimpin' => [
                'name' => '2. Surat Keterangan Izin Memimpin (PKBM)',
                'description' => 'Surat Keterangan Izin Memimpin PKBM. F4 Portrait.',
                'paper_size' => 'F4',
                'orientation' => 'portrait',
                'use_border' => false,
                'html' => view('backend.super_admin.jenis_perizinan.presets.izin_memimpin_pkbm')->render()
            ],
            'pkbm_perpindahan_alamat' => [
                'name' => '3. Surat Keterangan Perpindahan Alamat (PKBM)',
                'description' => 'Surat Keterangan Perpindahan Alamat PKBM. F4 Portrait.',
                'paper_size' => 'F4',
                'orientation' => 'portrait',
                'use_border' => false,
                'html' => view('backend.super_admin.jenis_perizinan.presets.perpindahan_alamat_pkbm')->render()
            ],
            'pkbm_pergantian_ketua' => [
                'name' => '4. Surat Keterangan Pergantian Ketua (PKBM)',
                'description' => 'Surat Keterangan Pergantian Ketua PKBM. F4 Portrait.',
                'paper_size' => 'F4',
                'orientation' => 'portrait',
                'use_border' => false,
                'html' => view('backend.super_admin.jenis_perizinan.presets.pergantian_ketua_pkbm')->render()
            ],
            'pkbm_pergantian_yayasan' => [
                'name' => '5. Surat Keterangan Pergantian Yayasan (PKBM)',
                'description' => 'Surat Keterangan Pergantian Yayasan PKBM. F4 Portrait.',
                'paper_size' => 'F4',
                'orientation' => 'portrait',
                'use_border' => false,
                'html' => view('backend.super_admin.jenis_perizinan.presets.pergantian_yayasan_pkbm')->render()
            ],
            'lkp_daftar_ulang' => [
                'name' => '6. Surat Keterangan Daftar Ulang (LKP)',
                'description' => 'Surat Keterangan Daftar Ulang LKP. F4 Portrait.',
                'paper_size' => 'F4',
                'orientation' => 'portrait',
                'use_border' => false,
                'html' => view('backend.super_admin.jenis_perizinan.presets.daftar_ulang_lkp')->render()
            ],
            'paud_heregister' => [
                'name' => '7. Surat Keterangan Izin Operasional PAUD (Her-Registrasi)',
                'description' => 'Surat Keterangan Her-Registrasi PAUD. F4 Portrait.',
                'paper_size' => 'F4',
                'orientation' => 'portrait',
                'use_border' => false,
                'html' => view('backend.super_admin.jenis_perizinan.presets.heregistrasi_paud')->render()
            ],
            'paud_pergantian_ketua' => [
                'name' => '8. Surat Keterangan Pergantian Ketua Lembaga (PKBM/PAUD)',
                'description' => 'Surat Keterangan Pergantian Ketua Lembaga untuk PAUD dan PKBM. F4 Portrait.',
                'paper_size' => 'F4',
                'orientation' => 'portrait',
                'use_border' => false,
                'html' => view('backend.super_admin.jenis_perizinan.presets.pergantian_ketua_paud')->render()
            ],
            'paud_pergantian_penyelenggara' => [
                'name' => '9. Surat Keterangan Pergantian Nama Penyelenggara PAUD',
                'description' => 'Surat Keterangan Pergantian Nama Penyelenggara untuk PAUD. F4 Portrait.',
                'paper_size' => 'F4',
                'orientation' => 'portrait',
                'use_border' => false,
                'html' => view('backend.super_admin.jenis_perizinan.presets.pergantian_penyelenggara_paud')->render()
            ],
            'paud_pergantian_alamat' => [
                'name' => '10. Surat Keterangan Pergantian Alamat Lembaga PAUD',
                'description' => 'Surat Keterangan Pergantian Alamat Lembaga untuk PAUD. F4 Portrait.',
                'paper_size' => 'F4',
                'orientation' => 'portrait',
                'use_border' => false,
                'html' => view('backend.super_admin.jenis_perizinan.presets.pergantian_alamat_paud')->render()
            ],
            'paud_izin_memimpin' => [
                'name' => '11. Surat Keterangan Izin Memimpin (PAUD)',
                'description' => 'Surat Keterangan Izin Memimpin PAUD. F4 Portrait.',
                'paper_size' => 'F4',
                'orientation' => 'portrait',
                'use_border' => false,
                'html' => view('backend.super_admin.jenis_perizinan.presets.izin_memimpin_paud')->render()
            ],
            'paud_pencabutan_izin' => [
                'name' => '12. Keputusan Pencabutan Izin Pendirian (PAUD)',
                'description' => 'Keputusan Pencabutan Izin Pendirian Satuan Pendidikan PAUD. F4 Portrait.',
                'paper_size' => 'F4',
                'orientation' => 'portrait',
                'use_border' => false,
                'html' => view('backend.super_admin.jenis_perizinan.presets.pencabutan_izin_paud')->render()
            ],
            'paud_perubahan_layanan' => [
                'name' => '13. Keputusan Perubahan Jenis Layanan (PAUD)',
                'description' => 'Keputusan Perubahan Jenis Layanan Satuan Pendidikan PAUD. F4 Portrait.',
                'paper_size' => 'F4',
                'orientation' => 'portrait',
                'use_border' => false,
                'html' => view('backend.super_admin.jenis_perizinan.presets.perubahan_layanan_paud')->render()
            ],
        ];
    }

    // =========================================================================
    // KOP SURAT STANDAR (BISA DIPAKAI PKBM & PAUD)
    // =========================================================================
    private static function kopSurat(): string
    {
        return '
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 5px;">
            <tbody>
                <tr>
                    <td style="width: 15%; vertical-align: middle; text-align: center;">[LOGO_DINAS]</td>
                    <td style="width: 85%; text-align: center; vertical-align: middle;">
                        <span style="font-size: 14pt; font-weight: bold; text-transform: uppercase;">PEMERINTAH KABUPATEN [KOTA_DINAS]</span><br>
                        <span style="font-size: 18pt; font-weight: bold; text-transform: uppercase;">DINAS PENDIDIKAN</span><br>
                        <span style="font-size: 10pt;">[ALAMAT_DINAS]</span>
                    </td>
                </tr>
            </tbody>
        </table>
        <hr style="border: none; border-top: 3px solid black; border-bottom: 1px solid black; height: 4px; background: transparent; margin: 0 0 10px 0;">
        ';
    }

    private static function kopSuratLandscape(): string
    {
        return '
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 2px;">
            <tbody>
                <tr>
                    <td style="width: 15%; vertical-align: middle; text-align: center;">[LOGO_DINAS]</td>
                    <td style="width: 85%; text-align: center; vertical-align: middle; padding-right: 15%;">
                        <span style="font-size: 15pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">PEMERINTAH KABUPATEN [KOTA_DINAS]</span><br>
                        <span style="font-size: 18pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">DINAS PENDIDIKAN</span><br>
                        <span style="font-size: 10pt;">[ALAMAT_DINAS]</span>
                    </td>
                </tr>
            </tbody>
        </table>
        <hr style="border: none; border-top: 3px solid black; border-bottom: 1px solid black; height: 4px; background: transparent; margin: 0 0 10px 0;">
        ';
    }

    // =========================================================================
    // KOP SURAT PKBM - Logo di tengah atas (sesuai format gambar referensi)
    // =========================================================================
    private static function kopSuratPkbm(): string
    {
        return '
        <div style="text-align: center; margin-bottom: 5px;">
            [LOGO_DINAS]<br>
            <span style="font-size: 13pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">PEMERINTAH KABUPATEN [KOTA_DINAS]</span><br>
            <span style="font-size: 18pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">DINAS PENDIDIKAN</span><br>
            <span style="font-size: 10pt;">[ALAMAT_DINAS]</span>
        </div>
        <hr style="border: none; border-top: 3px solid black; border-bottom: 1px solid black; height: 4px; background: transparent; margin: 0 0 10px 0;">
        ';
    }

    /*
    |--------------------------------------------------------------------------
    | BAGIAN 1: TEMPLATE PKBM (BARU)
    |--------------------------------------------------------------------------
    */
    private static function getPkbmIzinMemimpin(): string
    {
        return self::kopSuratPkbm() . '
        <p style="text-align: center; margin: 0 0 15px 0;">
            <span style="font-size: 12pt; font-weight: bold; text-decoration: underline; text-transform: uppercase;">SURAT KETERANGAN IZIN MEMIMPIN</span><br>
            <span style="font-size: 11pt;">Nomor: [NOMOR_SURAT]</span>
        </p>
        <p style="margin: 0 0 5px 0;">Dasar:</p>
        <ol style="padding-left: 20px; text-align: justify; margin: 0 0 10px 0;">
            <li>Surat Permohonan dari Yayasan/ Lembaga PKBM nomor [DATA:NOMOR_SURAT_YAYASAN] tanggal: [DATA:TGL_SURAT_YAYASAN], Perihal: Permohonan Izin Memimpin PKBM.</li>
            <li>Keputusan Kepala Dinas Pendidikan Kabupaten [KOTA_DINAS] Nomor: [DATA:NOMOR_SK_PENDIRIAN], Tanggal [DATA:TGL_SK_PENDIRIAN], tentang Izin Pendirian PKBM.</li>
            <li>Surat Keputusan Ketua Yayasan [DATA:NAMA_YAYASAN], Nomor: [DATA:NOMOR_SK_KETUA], tanggal: [DATA:TGL_SK_KETUA], Perihal: Pengangkatan Ketua Penyelenggara.</li>
        </ol>
        <p style="text-align: justify; margin: 0 0 10px 0;">Berdasarkan hal tersebut diatas, maka dengan ini Kepala Dinas Pendidikan Kabupaten [KOTA_DINAS] menerangkan bahwa :</p>
        <table style="width: 100%; border-collapse: collapse; margin-left: 20px; margin-bottom: 10px;">
            <tbody>
                <tr><td style="width: 30%; padding: 2px 0;">Nama</td><td style="width: 2%; padding: 2px 0;">:</td><td style="width: 68%; padding: 2px 0;"><strong>[DATA:NAMA_PIMPINAN]</strong></td></tr>
                <tr><td style="padding: 2px 0;">Tempat, Tanggal Lahir</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:TTL]</td></tr>
                <tr><td style="padding: 2px 0;">Pendidikan Terakhir</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:PENDIDIKAN]</td></tr>
                <tr><td style="padding: 2px 0;">Jabatan</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:JABATAN]</td></tr>
                <tr><td style="padding: 2px 0;">Unit Kerja</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[NAMA_LEMBAGA]</td></tr>
                <tr><td style="padding: 2px 0;">NPSN</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[NPSN]</td></tr>
                <tr><td style="vertical-align: top; padding: 2px 0;">Alamat</td><td style="vertical-align: top; padding: 2px 0;">:</td><td style="padding: 2px 0;">[ALAMAT_LEMBAGA]</td></tr>
            </tbody>
        </table>
        <p style="text-align: justify; margin: 0 0 10px 0;">Adalah benar sebagai Ketua Penyelenggara di [NAMA_LEMBAGA] Kecamatan [DATA:KECAMATAN] yang diangkat oleh Yayasan [DATA:NAMA_YAYASAN].</p>
        <p style="text-align: justify; margin: 0 0 10px 0;">Keterangan ini berlaku selama <strong>[MASA_BERLAKU]</strong> dengan ketentuan tidak ada perubahan terhadap penugasan Ketua Penyelenggara yang ditunjuk oleh yayasan.</p>
        <p style="text-align: justify; margin: 0 0 15px 0;">Demikian surat keterangan memimpin ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
        <table style="width: 100%; border-collapse: collapse; page-break-inside: avoid;">
            <tbody>
                <tr>
                    <td style="width: 55%;"></td>
                    <td style="width: 45%; text-align: left;">
                        Dikeluarkan di : [KOTA_DINAS]<br>
                        Pada Tanggal : [TANGGAL_TERBIT]<br><br>
                        <strong style="text-transform: uppercase;">[PIMPINAN_JABATAN]</strong><br><br><br>
                        <strong><u>[PIMPINAN_NAMA]</u></strong><br>
                        [PIMPINAN_PANGKAT]<br>
                        NIP. [PIMPINAN_NIP]
                    </td>
                </tr>
            </tbody>
        </table>
        ';
    }

    private static function getPkbmPerubahanKetua(): string
    {
        return self::kopSuratPkbm() . '
        <p style="text-align: center; margin: 0 0 15px 0;">
            <span style="font-size: 12pt; font-weight: bold; text-decoration: underline; text-transform: uppercase;">SURAT KETERANGAN PERUBAHAN KETUA</span><br>
            <span style="font-size: 11pt;">Nomor: [NOMOR_SURAT]</span>
        </p>
        <p style="margin: 0 0 5px 0;">Dasar:</p>
        <ol style="padding-left: 20px; text-align: justify; margin: 0 0 10px 0;">
            <li>Berdasarkan Permohonan dari Yayasan Nomor: [DATA:NOMOR_PERMOHONAN], Tanggal: [DATA:TANGGAL_PERMOHONAN].</li>
            <li>Berdasarkan Berita Acara Perubahan Ketua, Nomor: [DATA:NOMOR_BA], Tanggal: [DATA:TANGGAL_BA].</li>
            <li>Berdasarkan SK Pengangkatan Ketua dari Yayasan Nomor: [DATA:NOMOR_SK_YAYASAN].</li>
            <li>Berdasarkan Izin Operasional dari Dinas Pendidikan Kabupaten [KOTA_DINAS] Nomor: [DATA:NOMOR_IZIN_OP].</li>
        </ol>
        <p style="margin: 0 0 10px 0;">Kepala Dinas Pendidikan Kabupaten [KOTA_DINAS] Menerangkan :</p>
        <table style="width: 100%; border-collapse: collapse; margin-left: 20px; margin-bottom: 10px;">
            <tbody>
                <tr><td style="width: 30%; padding: 2px 0;">Nama Lembaga</td><td style="width: 2%; padding: 2px 0;">:</td><td style="width: 68%; padding: 2px 0;"><strong>[NAMA_LEMBAGA]</strong></td></tr>
                <tr><td style="padding: 2px 0;">NPSN</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[NPSN]</td></tr>
                <tr><td style="padding: 2px 0;">Nama Penyelenggara</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:NAMA_PENYELENGGARA]</td></tr>
                <tr><td style="vertical-align: top; padding: 2px 0;">Alamat Lembaga</td><td style="vertical-align: top; padding: 2px 0;">:</td><td style="padding: 2px 0;">[ALAMAT_LEMBAGA]</td></tr>
            </tbody>
        </table>
        <p style="margin: 0 0 5px 0;">Bahwa Lembaga tersebut diatas mengalami Pergantian Ketua :</p>
        <div style="margin-left: 20px;">
            <strong>1. Ketua Lama</strong>
            <table style="width: 100%; border-collapse: collapse; margin-left: 15px; margin-bottom: 5px;">
                <tbody>
                    <tr><td style="width: 25%; padding: 1px 0;">a. Nama Ketua</td><td style="width: 2%; padding: 1px 0;">:</td><td style="width: 73%; padding: 1px 0;">[DATA:KETUA_LAMA_NAMA]</td></tr>
                    <tr><td style="padding: 1px 0;">b. TTL</td><td style="padding: 1px 0;">:</td><td style="padding: 1px 0;">[DATA:KETUA_LAMA_TTL]</td></tr>
                </tbody>
            </table>
            <strong>2. Ketua Baru</strong>
            <table style="width: 100%; border-collapse: collapse; margin-left: 15px; margin-bottom: 10px;">
                <tbody>
                    <tr><td style="width: 25%; padding: 1px 0;">a. Nama Ketua</td><td style="width: 2%; padding: 1px 0;">:</td><td style="width: 73%; padding: 1px 0;">[DATA:NAMA_PIMPINAN]</td></tr>
                    <tr><td style="padding: 1px 0;">b. TTL</td><td style="padding: 1px 0;">:</td><td style="padding: 1px 0;">[DATA:TTL]</td></tr>
                </tbody>
            </table>
        </div>
        <p style="text-align: justify; margin: 0 0 15px 0;">Demikian Surat Keterangan ini kami buat agar yang berkepentingan menjadi maklum.</p>
        <table style="width: 100%; border-collapse: collapse; page-break-inside: avoid;">
            <tbody>
                <tr>
                    <td style="width: 55%;"></td>
                    <td style="width: 45%; text-align: left;">
                        Dikeluarkan di : [KOTA_DINAS]<br>
                        Pada Tanggal : [TANGGAL_TERBIT]<br><br>
                        <strong style="text-transform: uppercase;">[PIMPINAN_JABATAN]</strong><br><br><br>
                        <strong><u>[PIMPINAN_NAMA]</u></strong><br>
                        [PIMPINAN_PANGKAT]<br>
                        NIP. [PIMPINAN_NIP]
                    </td>
                </tr>
            </tbody>
        </table>
        ';
    }

    private static function getPkbmPerubahanAlamat(): string
    {
        return self::kopSuratPkbm() . '
        <p style="text-align: center; margin: 0 0 15px 0;">
            <span style="font-size: 12pt; font-weight: bold; text-decoration: underline; text-transform: uppercase;">SURAT KETERANGAN PERUBAHAN ALAMAT</span><br>
            <span style="font-size: 11pt;">Nomor: [NOMOR_SURAT]</span>
        </p>
        <p style="margin: 0 0 5px 0;">Dasar:</p>
        <ol style="padding-left: 20px; text-align: justify; margin: 0 0 10px 0;">
            <li>Berdasarkan Permohonan dari Yayasan Nomor: [DATA:NOMOR_PERMOHONAN], Tanggal: [DATA:TANGGAL_PERMOHONAN].</li>
            <li>Surat Keterangan Domisili dari Desa: [DATA:NOMOR_DOMISILI].</li>
            <li>Berdasarkan Izin Operasional dari Dinas Pendidikan Kabupaten [KOTA_DINAS] Nomor: [DATA:NOMOR_IZIN_OP].</li>
        </ol>
        <p style="margin: 0 0 10px 0;">Kepala Dinas Pendidikan Kabupaten [KOTA_DINAS] Menerangkan :</p>
        <table style="width: 100%; border-collapse: collapse; margin-left: 20px; margin-bottom: 10px;">
            <tbody>
                <tr><td style="width: 30%; padding: 2px 0;">Nama Lembaga</td><td style="width: 2%; padding: 2px 0;">:</td><td style="width: 68%; padding: 2px 0;"><strong>[NAMA_LEMBAGA]</strong></td></tr>
                <tr><td style="padding: 2px 0;">Nama Ketua</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:NAMA_PIMPINAN]</td></tr>
                <tr><td style="padding: 2px 0;">NPSN</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[NPSN]</td></tr>
                <tr><td style="padding: 2px 0;">Nama Penyelenggara</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:NAMA_PENYELENGGARA]</td></tr>
            </tbody>
        </table>
        <p style="margin: 0 0 5px 0;">Bahwa Lembaga tersebut diatas mengalami Perpindahan Alamat :</p>
        <div style="margin-left: 20px;">
            <strong>1. Alamat Lama</strong>
            <table style="width: 100%; border-collapse: collapse; margin-left: 15px; margin-bottom: 5px;">
                <tbody><tr><td style="width: 5%; padding: 1px 0;">a.</td><td style="width: 15%; padding: 1px 0;">Alamat</td><td style="width: 2%; padding: 1px 0;">:</td><td style="width: 78%; padding: 1px 0;">[DATA:ALAMAT_LAMA]</td></tr></tbody>
            </table>
            <strong>2. Alamat Baru</strong>
            <table style="width: 100%; border-collapse: collapse; margin-left: 15px; margin-bottom: 10px;">
                <tbody><tr><td style="width: 5%; padding: 1px 0;">a.</td><td style="width: 15%; padding: 1px 0;">Alamat</td><td style="width: 2%; padding: 1px 0;">:</td><td style="width: 78%; padding: 1px 0;">[ALAMAT_LEMBAGA]</td></tr></tbody>
            </table>
        </div>
        <p style="text-align: justify; margin: 0 0 15px 0;">Demikian Surat Keterangan ini kami buat agar yang berkepentingan menjadi maklum.</p>
        <table style="width: 100%; border-collapse: collapse; page-break-inside: avoid;">
            <tbody>
                <tr>
                    <td style="width: 55%;"></td>
                    <td style="width: 45%; text-align: left;">
                        Dikeluarkan di : [KOTA_DINAS]<br>
                        Pada Tanggal : [TANGGAL_TERBIT]<br><br>
                        <strong style="text-transform: uppercase;">[PIMPINAN_JABATAN]</strong><br><br><br>
                        <strong><u>[PIMPINAN_NAMA]</u></strong><br>
                        [PIMPINAN_PANGKAT]<br>
                        NIP. [PIMPINAN_NIP]
                    </td>
                </tr>
            </tbody>
        </table>
        ';
    }

    private static function getPkbmHerregistrasiPortrait(): string
    {
        return self::kopSuratPkbm() . '
        <p style="text-align: center; margin: 4px 0 4px 0;">
            <span style="font-size: 11pt; font-weight: bold; text-decoration: underline; text-transform: uppercase;">SURAT KETERANGAN DAFTAR ULANG ( HER-REGISTRASI )</span>
        </p>
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 3px;">
            <tbody>
                <tr>
                    <td style="width: 45%; padding: 1px 0; font-size: 10pt;">Nomor : [NOMOR_SURAT]</td>
                    <td style="width: 55%; padding: 1px 0; font-size: 10pt;">- Didik</td>
                </tr>
            </tbody>
        </table>
        <p style="margin: 2px 0 4px 0; font-size: 10pt;">Kepala Dinas Pendidikan Kabupaten [KOTA_DINAS], dengan ini menerangkan :</p>

        <table style="width: 95%; border-collapse: collapse; margin-left: 20px; margin-bottom: 4px; font-size: 10pt;">
            <tbody>
                <tr>
                    <td style="width: 30%; padding: 1px 0; vertical-align: top;">Nama Lembaga</td>
                    <td style="width: 3%;  padding: 1px 0; vertical-align: top;">:</td>
                    <td style="width: 67%; padding: 1px 0; font-weight: bold;">[NAMA_LEMBAGA]</td>
                </tr>
                <tr>
                    <td style="padding: 1px 0; vertical-align: top;">Alamat Lembaga</td>
                    <td style="padding: 1px 0; vertical-align: top;">:</td>
                    <td style="padding: 1px 0;">[ALAMAT_LEMBAGA]</td>
                </tr>
                <tr>
                    <td style="padding: 1px 0;">Kecamatan</td>
                    <td style="padding: 1px 0;">:</td>
                    <td style="padding: 1px 0;">[DATA:KECAMATAN]</td>
                </tr>
                <tr>
                    <td style="padding: 1px 0;">Kabupaten</td>
                    <td style="padding: 1px 0;">:</td>
                    <td style="padding: 1px 0;">[KOTA_DINAS]</td>
                </tr>
            </tbody>
        </table>

        <p style="margin: 2px 0 3px 0; font-size: 10pt;">Telah mempunyai Izin Pendirian Kepala Dinas Pendidikan kabupaten [KOTA_DINAS] :</p>

        <table style="width: 95%; border-collapse: collapse; margin-left: 20px; margin-bottom: 8px; font-size: 10pt;">
            <tbody>
                <tr>
                    <td style="width: 30%; padding: 1px 0;">Nomor Izin</td>
                    <td style="width: 3%;  padding: 1px 0;">:</td>
                    <td style="width: 67%; padding: 1px 0;">[DATA:NOMOR_IZIN_PENDIRIAN]</td>
                </tr>
                <tr>
                    <td style="padding: 1px 0;">Tanggal</td>
                    <td style="padding: 1px 0;">:</td>
                    <td style="padding: 1px 0;">[DATA:TANGGAL_IZIN_PENDIRIAN]</td>
                </tr>
                <tr>
                    <td style="padding: 1px 0;">NPSN</td>
                    <td style="padding: 1px 0;">:</td>
                    <td style="padding: 1px 0;">[NPSN]</td>
                </tr>
                <tr>
                    <td style="padding: 1px 0;">Nama Pimpinan</td>
                    <td style="padding: 1px 0;">:</td>
                    <td style="padding: 1px 0;">[DATA:NAMA_PIMPINAN]</td>
                </tr>
                <tr>
                    <td style="padding: 1px 0;">Pemilik/ Penyelenggara</td>
                    <td style="padding: 1px 0;">:</td>
                    <td style="padding: 1px 0;">[DATA:NAMA_PENYELENGGARA]</td>
                </tr>
                <tr>
                    <td style="padding: 1px 0;">Akreditasi</td>
                    <td style="padding: 1px 0;">:</td>
                    <td style="padding: 1px 0;">[DATA:AKREDITASI]</td>
                </tr>
                <tr>
                    <td style="padding: 1px 0;">TMT</td>
                    <td style="padding: 1px 0;">:</td>
                    <td style="padding: 1px 0;">[DATA:TMT]</td>
                </tr>
            </tbody>
        </table>

        <p style="text-align: justify; margin: 0 0 6px 0; font-size: 10pt; line-height: 1.4;">
            PKBM tersebut telah melakukan daftar ulang (her-registrasi) pada Bidang PAUD dan Dikmas Dinas Pendidikan Kabupaten [KOTA_DINAS].
            Surat Keterangan ini berlaku selama <strong>[MASA_BERLAKU]</strong> terhitung tanggal &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; [TANGGAL_TERBIT] sampai dengan &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
        </p>

        <table style="width: 100%; border-collapse: collapse; page-break-inside: avoid; margin-top: 5px;">
            <tbody>
                <tr>
                    <td style="width: 55%;"></td>
                    <td style="width: 45%; text-align: center; font-size: 10pt;">
                        [KOTA_DINAS], &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; [TANGGAL_TERBIT]<br>
                        <strong>KEPALA</strong><br><br><br><br>
                        <strong><u>[PIMPINAN_NAMA]</u></strong><br>
                        [PIMPINAN_PANGKAT]<br>
                        NIP. [PIMPINAN_NIP]
                    </td>
                </tr>
            </tbody>
        </table>
        ';
    }

    /*
    |--------------------------------------------------------------------------
    | BAGIAN 2: TEMPLATE LKP (sebelumnya PKBM)
    |--------------------------------------------------------------------------
    */
    private static function getIzinMemimpinPKBM(): string
    {
        return self::kopSurat() . '
        <p style="text-align: center; margin: 0 0 15px 0;">
            <span style="font-size: 12pt; font-weight: bold; text-decoration: underline; text-transform: uppercase;">SURAT KETERANGAN IZIN MEMIMPIN</span><br>
            <span style="font-size: 11pt;">Nomor: [NOMOR_SURAT]</span>
        </p>
        <p style="margin: 0 0 5px 0;">Dasar:</p>
        <ol style="padding-left: 20px; text-align: justify; margin: 0 0 10px 0;">
            <li>Surat Permohonan dari Yayasan/ Lembaga PKBM nomor [DATA:NOMOR_SURAT_YAYASAN] tanggal: [DATA:TGL_SURAT_YAYASAN], Perihal: Permohonan Izin Memimpin PKBM.</li>
            <li>Keputusan Kepala Dinas Pendidikan Kabupaten [KOTA_DINAS] Nomor: [DATA:NOMOR_SK_PENDIRIAN], Tanggal [DATA:TGL_SK_PENDIRIAN], tentang Izin Pendirian PKBM.</li>
            <li>Surat Keputusan Ketua Yayasan [DATA:NAMA_YAYASAN], Nomor: [DATA:NOMOR_SK_KETUA], tanggal: [DATA:TGL_SK_KETUA], Perihal: Pengangkatan Ketua Penyelenggara.</li>
        </ol>
        <p style="text-align: justify; margin: 0 0 10px 0;">Berdasarkan hal tersebut diatas, maka dengan ini Kepala Dinas Pendidikan Kabupaten [KOTA_DINAS] menerangkan bahwa :</p>
        
        <table style="width: 100%; border-collapse: collapse; margin-left: 20px; margin-bottom: 10px;">
            <tbody>
                <tr><td style="width: 30%; padding: 2px 0;">Nama</td><td style="width: 2%; padding: 2px 0;">:</td><td style="width: 68%; padding: 2px 0;"><strong>[DATA:NAMA_PIMPINAN]</strong></td></tr>
                <tr><td style="padding: 2px 0;">Tempat, Tanggal Lahir</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:TTL]</td></tr>
                <tr><td style="padding: 2px 0;">Pendidikan Terakhir</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:PENDIDIKAN]</td></tr>
                <tr><td style="padding: 2px 0;">Jabatan</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:JABATAN]</td></tr>
                <tr><td style="padding: 2px 0;">Unit Kerja</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[NAMA_LEMBAGA]</td></tr>
                <tr><td style="padding: 2px 0;">NPSN</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[NPSN]</td></tr>
                <tr><td style="vertical-align: top; padding: 2px 0;">Alamat</td><td style="vertical-align: top; padding: 2px 0;">:</td><td style="padding: 2px 0;">[ALAMAT_LEMBAGA]</td></tr>
            </tbody>
        </table>
        
        <p style="text-align: justify; margin: 0 0 10px 0;">Adalah benar sebagai Ketua Penyelenggara di [NAMA_LEMBAGA] Kecamatan [DATA:KECAMATAN] yang diangkat oleh Yayasan [DATA:NAMA_YAYASAN].</p>
        <p style="text-align: justify; margin: 0 0 10px 0;">Keterangan ini berlaku selama <strong>[MASA_BERLAKU]</strong> dengan ketentuan tidak ada perubahan terhadap penugasan Ketua Penyelenggara yang ditunjuk oleh yayasan.</p>
        <p style="text-align: justify; margin: 0 0 15px 0;">Demikian surat keterangan memimpin ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
        
        <table style="width: 100%; border-collapse: collapse; page-break-inside: avoid;">
            <tbody>
                <tr>
                    <td style="width: 55%;"></td>
                    <td style="width: 45%; text-align: left;">
                        Dikeluarkan di : [KOTA_DINAS]<br>
                        Pada Tanggal : [TANGGAL_TERBIT]<br><br>
                        <strong style="text-transform: uppercase;">[PIMPINAN_JABATAN]</strong><br><br><br>
                        <strong><u>[PIMPINAN_NAMA]</u></strong><br>
                        [PIMPINAN_PANGKAT]<br>
                        NIP. [PIMPINAN_NIP]
                    </td>
                </tr>
            </tbody>
        </table>
        ';
    }

    private static function getPerubahanKetuaPKBM(): string
    {
        return self::kopSurat() . '
        <p style="text-align: center; margin: 0 0 15px 0;">
            <span style="font-size: 12pt; font-weight: bold; text-decoration: underline; text-transform: uppercase;">SURAT KETERANGAN</span><br>
            <span style="font-size: 11pt;">Nomor: [NOMOR_SURAT]</span>
        </p>
        <p style="margin: 0 0 5px 0;">Dasar:</p>
        <ol style="padding-left: 20px; text-align: justify; margin: 0 0 10px 0;">
            <li>Berdasarkan Permohonan dari Yayasan Nomor: [DATA:NOMOR_PERMOHONAN], Tanggal: [DATA:TANGGAL_PERMOHONAN].</li>
            <li>Berdasarkan Berita Acara Perubahan Ketua, Nomor: [DATA:NOMOR_BA], Tanggal: [DATA:TANGGAL_BA].</li>
            <li>Berdasarkan SK Pengangkatan Ketua dari Yayasan Nomor: [DATA:NOMOR_SK_YAYASAN].</li>
            <li>Berdasarkan Izin Operasional dari Dinas Pendidikan Kabupaten [KOTA_DINAS] Nomor: [DATA:NOMOR_IZIN_OP].</li>
        </ol>
        <p style="margin: 0 0 10px 0;">Kepala Dinas Pendidikan Kabupaten [KOTA_DINAS] Menerangkan :</p>
        
        <table style="width: 100%; border-collapse: collapse; margin-left: 20px; margin-bottom: 10px;">
            <tbody>
                <tr><td style="width: 30%; padding: 2px 0;">Nama Lembaga</td><td style="width: 2%; padding: 2px 0;">:</td><td style="width: 68%; padding: 2px 0;"><strong>[NAMA_LEMBAGA]</strong></td></tr>
                <tr><td style="padding: 2px 0;">Nama Ketua</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:NAMA_PIMPINAN]</td></tr>
                <tr><td style="padding: 2px 0;">NPSN</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[NPSN]</td></tr>
                <tr><td style="padding: 2px 0;">Nama Penyelenggara</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:NAMA_PENYELENGGARA]</td></tr>
                <tr><td style="vertical-align: top; padding: 2px 0;">Alamat Lembaga</td><td style="vertical-align: top; padding: 2px 0;">:</td><td style="padding: 2px 0;">[ALAMAT_LEMBAGA]</td></tr>
            </tbody>
        </table>
        
        <p style="margin: 0 0 5px 0;">Bahwa Lembaga tersebut diatas mengalami Pergantian Ketua :</p>
        <div style="margin-left: 20px;">
            <strong>1. Ketua Lama</strong>
            <table style="width: 100%; border-collapse: collapse; margin-left: 15px; margin-bottom: 5px;">
                <tbody>
                    <tr><td style="width: 25%; padding: 1px 0;">a. Nama Ketua</td><td style="width: 2%; padding: 1px 0;">:</td><td style="width: 73%; padding: 1px 0;">[DATA:KETUA_LAMA_NAMA]</td></tr>
                    <tr><td style="padding: 1px 0;">b. TTL</td><td style="padding: 1px 0;">:</td><td style="padding: 1px 0;">[DATA:KETUA_LAMA_TTL]</td></tr>
                </tbody>
            </table>
            <strong>2. Ketua Baru</strong>
            <table style="width: 100%; border-collapse: collapse; margin-left: 15px; margin-bottom: 10px;">
                <tbody>
                    <tr><td style="width: 25%; padding: 1px 0;">a. Nama Ketua</td><td style="width: 2%; padding: 1px 0;">:</td><td style="width: 73%; padding: 1px 0;">[DATA:NAMA_PIMPINAN]</td></tr>
                    <tr><td style="padding: 1px 0;">b. TTL</td><td style="padding: 1px 0;">:</td><td style="padding: 1px 0;">[DATA:TTL]</td></tr>
                </tbody>
            </table>
        </div>
        
        <p style="text-align: justify; margin: 0 0 15px 0;">Demikian Surat Keterangan ini kami buat agar yang berkepentingan menjadi maklum.</p>
        
        <table style="width: 100%; border-collapse: collapse; page-break-inside: avoid;">
            <tbody>
                <tr>
                    <td style="width: 55%;"></td>
                    <td style="width: 45%; text-align: left;">
                        Dikeluarkan di : [KOTA_DINAS]<br>
                        Pada Tanggal : [TANGGAL_TERBIT]<br><br>
                        <strong style="text-transform: uppercase;">[PIMPINAN_JABATAN]</strong><br><br><br>
                        <strong><u>[PIMPINAN_NAMA]</u></strong><br>
                        [PIMPINAN_PANGKAT]<br>
                        NIP. [PIMPINAN_NIP]
                    </td>
                </tr>
            </tbody>
        </table>
        ';
    }

    private static function getPerubahanAlamatPKBM(): string
    {
        return self::kopSurat() . '
        <p style="text-align: center; margin: 0 0 15px 0;">
            <span style="font-size: 12pt; font-weight: bold; text-decoration: underline; text-transform: uppercase;">SURAT KETERANGAN</span><br>
            <span style="font-size: 11pt;">Nomor: [NOMOR_SURAT]</span>
        </p>
        <p style="margin: 0 0 5px 0;">Dasar:</p>
        <ol style="padding-left: 20px; text-align: justify; margin: 0 0 10px 0;">
            <li>Berdasarkan Permohonan dari Yayasan Nomor: [DATA:NOMOR_PERMOHONAN], Tanggal: [DATA:TANGGAL_PERMOHONAN].</li>
            <li>Surat Keterangan Domisili dari Desa: [DATA:NOMOR_DOMISILI].</li>
            <li>Berdasarkan Izin Operasional dari Dinas Pendidikan Kabupaten [KOTA_DINAS] Nomor: [DATA:NOMOR_IZIN_OP].</li>
        </ol>
        <p style="margin: 0 0 10px 0;">Kepala Dinas Pendidikan Kabupaten [KOTA_DINAS] Menerangkan :</p>
        
        <table style="width: 100%; border-collapse: collapse; margin-left: 20px; margin-bottom: 10px;">
            <tbody>
                <tr><td style="width: 30%; padding: 2px 0;">Nama Lembaga</td><td style="width: 2%; padding: 2px 0;">:</td><td style="width: 68%; padding: 2px 0;"><strong>[NAMA_LEMBAGA]</strong></td></tr>
                <tr><td style="padding: 2px 0;">Nama Ketua</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:NAMA_PIMPINAN]</td></tr>
                <tr><td style="padding: 2px 0;">NPSN</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[NPSN]</td></tr>
                <tr><td style="padding: 2px 0;">Nama Penyelenggara</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:NAMA_PENYELENGGARA]</td></tr>
                <tr><td style="vertical-align: top; padding: 2px 0;">Alamat Lembaga</td><td style="vertical-align: top; padding: 2px 0;">:</td><td style="padding: 2px 0;">[ALAMAT_LEMBAGA]</td></tr>
            </tbody>
        </table>
        
        <p style="margin: 0 0 5px 0;">Bahwa Lembaga tersebut diatas mengalami Perpindahan Alamat :</p>
        <div style="margin-left: 20px;">
            <strong>1. Alamat Lama</strong>
            <table style="width: 100%; border-collapse: collapse; margin-left: 15px; margin-bottom: 5px;">
                <tbody><tr><td style="width: 5%; padding: 1px 0;">a.</td><td style="width: 15%; padding: 1px 0;">Alamat</td><td style="width: 2%; padding: 1px 0;">:</td><td style="width: 78%; padding: 1px 0;">[DATA:ALAMAT_LAMA]</td></tr></tbody>
            </table>
            <strong>2. Alamat Baru</strong>
            <table style="width: 100%; border-collapse: collapse; margin-left: 15px; margin-bottom: 10px;">
                <tbody><tr><td style="width: 5%; padding: 1px 0;">a.</td><td style="width: 15%; padding: 1px 0;">Alamat</td><td style="width: 2%; padding: 1px 0;">:</td><td style="width: 78%; padding: 1px 0;">[ALAMAT_LEMBAGA]</td></tr></tbody>
            </table>
        </div>
        
        <p style="text-align: justify; margin: 0 0 15px 0;">Demikian Surat Keterangan ini kami buat agar yang berkepentingan menjadi maklum.</p>
        
        <table style="width: 100%; border-collapse: collapse; page-break-inside: avoid;">
            <tbody>
                <tr>
                    <td style="width: 55%;"></td>
                    <td style="width: 45%; text-align: left;">
                        Dikeluarkan di : [KOTA_DINAS]<br>
                        Pada Tanggal : [TANGGAL_TERBIT]<br><br>
                        <strong style="text-transform: uppercase;">[PIMPINAN_JABATAN]</strong><br><br><br>
                        <strong><u>[PIMPINAN_NAMA]</u></strong><br>
                        [PIMPINAN_PANGKAT]<br>
                        NIP. [PIMPINAN_NIP]
                    </td>
                </tr>
            </tbody>
        </table>
        ';
    }

    private static function getHerregistrasiPKBM(): string
    {
        return self::kopSuratLandscape() . '
        <p style="text-align: center; margin: 0 0 15px 0;">
            <span style="font-size: 13pt; font-weight: bold; text-decoration: underline; text-transform: uppercase;">SURAT KETERANGAN DAFTAR ULANG (HER-REGISTRASI)</span><br>
            <span style="font-size: 11pt; font-weight: bold;">Nomor: [NOMOR_SURAT]</span>
        </p>
        
        <p style="margin: 0 0 8px 0;">Kepala Dinas Pendidikan Kabupaten [KOTA_DINAS], dengan ini menerangkan :</p>
        
        <table style="width: 95%; border-collapse: collapse; margin-left: 20px; margin-bottom: 10px;">
            <tbody>
                <tr><td style="width: 28%; font-weight: bold; padding: 2px 0;">Nama Lembaga</td><td style="width: 2%; padding: 2px 0;">:</td><td style="width: 70%; font-weight: bold; padding: 2px 0;">[NAMA_LEMBAGA]</td></tr>
                <tr><td style="font-weight: bold; padding: 2px 0;">Nama Pimpinan</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:NAMA_PIMPINAN]</td></tr>
                <tr><td style="font-weight: bold; padding: 2px 0;">Nama Penyelenggara</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:NAMA_PENYELENGGARA]</td></tr>
                <tr><td style="font-weight: bold; padding: 2px 0;">NPSN</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[NPSN]</td></tr>
                <tr><td style="font-weight: bold; vertical-align: top; padding: 2px 0;">Alamat Lembaga</td><td style="vertical-align: top; padding: 2px 0;">:</td><td style="padding: 2px 0;">[ALAMAT_LEMBAGA]</td></tr>
            </tbody>
        </table>
        
        <p style="margin: 0 0 8px 0;">Telah memiliki Izin Pendirian Kepala Dinas Kabupaten [KOTA_DINAS]:</p>
        
        <table style="width: 95%; border-collapse: collapse; margin-left: 20px; margin-bottom: 10px;">
            <tbody>
                <tr><td style="width: 28%; font-weight: bold; padding: 2px 0;">Nomor</td><td style="width: 2%; padding: 2px 0;">:</td><td style="width: 70%; padding: 2px 0;">[DATA:NOMOR_IZIN_PENDIRIAN]</td></tr>
                <tr><td style="font-weight: bold; padding: 2px 0;">Tanggal</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:TANGGAL_IZIN_PENDIRIAN]</td></tr>
            </tbody>
        </table>
        
        <p style="text-align: justify; margin: 0 0 15px 0; line-height: 1.15;">
            Berdasarkan kelengkapan proposal permohonan izin operasional PKBM, Lembaga tersebut telah melakukan daftar ulang (her-registrasi) pada Dinas Pendidikan Kabupaten [KOTA_DINAS]. Surat keterangan ini berlaku selama <strong>[MASA_BERLAKU]</strong>.
        </p>
        
        <table style="width: 100%; border-collapse: collapse; page-break-inside: avoid;">
            <tbody>
                <tr>
                    <td style="width: 60%;"></td>
                    <td style="width: 40%; text-align: left;">
                        [KOTA_DINAS], [TANGGAL_TERBIT]<br>
                        <strong style="text-transform: uppercase;">[PIMPINAN_JABATAN]</strong>
                        <div style="height: 55px;"></div>
                        <strong><u>[PIMPINAN_NAMA]</u></strong><br>
                        [PIMPINAN_PANGKAT]<br>
                        NIP. [PIMPINAN_NIP]
                    </td>
                </tr>
            </tbody>
        </table>
        ';
    }

    /*
    |--------------------------------------------------------------------------
    | BAGIAN 2: TEMPLATE PAUD (BARU)
    |--------------------------------------------------------------------------
    */
    private static function getIzinMemimpinPAUD(): string
    {
        return self::kopSurat() . '
        <p style="text-align: center; margin: 0 0 10px 0;">
            <span style="font-size: 12pt; font-weight: bold; text-decoration: underline; text-transform: uppercase;">SURAT KETERANGAN IZIN MEMIMPIN</span><br>
            <span style="font-size: 11pt;">Nomor: [NOMOR_SURAT]</span>
        </p>
        <p style="margin: 0 0 2px 0;">Dasar:</p>
        <ol style="padding-left: 20px; text-align: justify; margin: 0 0 10px 0;">
            <li>Surat Permohonan dari [NAMA_LEMBAGA], perihal Permohonan Izin Memimpin, nomor: [DATA:NOMOR_SURAT_LEMBAGA], tanggal [DATA:TGL_SURAT_LEMBAGA].</li>
            <li>Surat Keputusan Kepala Dinas Pendidikan Kabupaten [KOTA_DINAS] tentang Pemberian Ijin Operasional nomor: [DATA:NOMOR_SK_OPRASIONAL], tanggal [DATA:TGL_SK_OPRASIONAL].</li>
            <li>Surat Keputusan Pengangkatan Kepala Sekolah dari Ketua Yayasan [DATA:NAMA_YAYASAN], nomor: [DATA:NOMOR_SK_YAYASAN], tanggal [DATA:TGL_SK_YAYASAN].</li>
        </ol>
        <p style="text-align: justify; margin: 0 0 5px 0;">Berdasarkan hal tersebut di atas maka dengan ini Kepala Dinas Pendidikan Kabupaten [KOTA_DINAS] menerangkan bahwa:</p>
        
        <table style="width: 100%; border-collapse: collapse; margin-left: 20px; margin-bottom: 10px;">
            <tbody>
                <tr><td style="width: 30%; padding: 2px 0;">Nama</td><td style="width: 2%; padding: 2px 0;">:</td><td style="width: 68%; padding: 2px 0;"><strong>[DATA:NAMA_PIMPINAN]</strong></td></tr>
                <tr><td style="padding: 2px 0;">Tempat, tanggal lahir</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:TTL]</td></tr>
                <tr><td style="padding: 2px 0;">Jabatan</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">Kepala Sekolah / Pimpinan</td></tr>
                <tr><td style="padding: 2px 0;">Pendidikan Terakhir</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:PENDIDIKAN]</td></tr>
                <tr><td style="padding: 2px 0;">NUPTK</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:NUPTK]</td></tr>
                <tr><td style="padding: 2px 0;">Unit Kerja</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[NAMA_LEMBAGA]</td></tr>
                <tr><td style="vertical-align: top; padding: 2px 0;">Alamat</td><td style="vertical-align: top; padding: 2px 0;">:</td><td style="padding: 2px 0;">[ALAMAT_LEMBAGA]</td></tr>
            </tbody>
        </table>
        
        <p style="text-align: justify; margin: 0 0 5px 0;">adalah benar sebagai Kepala Sekolah yang diangkat oleh [DATA:NAMA_YAYASAN] ditempatkan di lembaga [NAMA_LEMBAGA].</p>
        <p style="text-align: justify; margin: 0 0 5px 0;">Keterangan ini berlaku selama <strong>[MASA_BERLAKU]</strong> dengan ketentuan tidak ada perubahan terhadap penugasan Kepala Satuan Pendidikan yang ditunjuk oleh yayasan.</p>
        <p style="text-align: justify; margin: 0 0 15px 0;">Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
        
        <table style="width: 100%; border-collapse: collapse; page-break-inside: avoid;">
            <tbody>
                <tr>
                    <td style="width: 30%; text-align: center; vertical-align: bottom;">
                        <div style="width: 3cm; height: 4cm; border: 1px solid #000; margin: 0 auto; display: table;">
                            <span style="display: table-cell; vertical-align: middle; font-size: 10pt; color: #555;">FOTO<br>4x6</span>
                        </div>
                    </td>
                    <td style="width: 20%;"></td>
                    <td style="width: 50%; text-align: left; vertical-align: bottom;">
                        [KOTA_DINAS], [TANGGAL_TERBIT]<br>
                        <strong style="text-transform: uppercase;">[PIMPINAN_JABATAN]</strong><br><br><br><br>
                        <strong><u>[PIMPINAN_NAMA]</u></strong><br>
                        [PIMPINAN_PANGKAT]<br>
                        NIP. [PIMPINAN_NIP]
                    </td>
                </tr>
            </tbody>
        </table>
        ';
    }

    private static function getPerubahanPimpinanYayasanPAUD(): string
    {
        return self::kopSurat() . '
        <p style="text-align: center; margin: 0 0 15px 0;">
            <span style="font-size: 12pt; font-weight: bold; text-decoration: underline; text-transform: uppercase;">SURAT KETERANGAN</span><br>
            <span style="font-size: 11pt;">Nomor: [NOMOR_SURAT]</span>
        </p>
        <p style="margin: 0 0 2px 0;">Dasar:</p>
        <ol style="padding-left: 20px; text-align: justify; margin: 0 0 10px 0;">
            <li>Surat Permohonan dari Ketua Penyelenggara Satuan Pendidikan Nomor: [DATA:NOMOR_SURAT_PERMOHONAN], tanggal [DATA:TGL_SURAT_PERMOHONAN]. Perihal Penggantian Nama Penyelenggara Baru Satuan Pendidikan.</li>
            <li>Berita Acara Pergantian Nama Penyelenggara Nomor: [DATA:NOMOR_BA], tanggal [DATA:TGL_BA].</li>
        </ol>
        <p style="margin: 0 0 10px 0;">Kepala Dinas Pendidikan Kabupaten [KOTA_DINAS] Menerangkan :</p>
        
        <table style="width: 100%; border-collapse: collapse; margin-left: 20px; margin-bottom: 10px;">
            <tbody>
                <tr><td style="width: 35%; padding: 2px 0;">Nama Lembaga</td><td style="width: 2%; padding: 2px 0;">:</td><td style="width: 63%; padding: 2px 0;"><strong>[NAMA_LEMBAGA]</strong></td></tr>
                <tr><td style="padding: 2px 0;">Nama Penyelenggara Baru</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:YAYASAN_BARU]</td></tr>
                <tr><td style="padding: 2px 0;">Ketua Penyelenggara</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:NAMA_PIMPINAN]</td></tr>
                <tr><td style="padding: 2px 0;">Jenis Layanan Pendidikan</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:JENIS_PENDIDIKAN]</td></tr>
                <tr><td style="vertical-align: top; padding: 2px 0;">Alamat Lembaga</td><td style="vertical-align: top; padding: 2px 0;">:</td><td style="padding: 2px 0;">[ALAMAT_LEMBAGA]</td></tr>
                <tr><td style="padding: 2px 0;">NPSN</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[NPSN]</td></tr>
            </tbody>
        </table>
        
        <p style="margin: 0 0 5px 0;">Bahwa Lembaga tersebut terdapat Pergantian Nama Penyelenggara Satuan Pendidikan :</p>
        <div style="margin-left: 20px;">
            <strong>1. Nama Penyelenggara Lama</strong>
            <table style="width: 100%; border-collapse: collapse; margin-left: 15px; margin-bottom: 5px;">
                <tbody>
                    <tr><td style="width: 30%; padding: 1px 0;">Nama Penyelenggara</td><td style="width: 2%; padding: 1px 0;">:</td><td style="width: 68%; padding: 1px 0;">[DATA:YAYASAN_LAMA]</td></tr>
                    <tr><td style="padding: 1px 0;">Nama Ketua Penyelenggara</td><td style="padding: 1px 0;">:</td><td style="padding: 1px 0;">[DATA:KETUA_LAMA]</td></tr>
                    <tr><td style="padding: 1px 0;">No. SK Kemenkumham</td><td style="padding: 1px 0;">:</td><td style="padding: 1px 0;">[DATA:SK_KEMENKUMHAM_LAMA]</td></tr>
                </tbody>
            </table>
            <strong>2. Nama Penyelenggara Baru</strong>
            <table style="width: 100%; border-collapse: collapse; margin-left: 15px; margin-bottom: 10px;">
                <tbody>
                    <tr><td style="width: 30%; padding: 1px 0;">Nama Penyelenggara</td><td style="width: 2%; padding: 1px 0;">:</td><td style="width: 68%; padding: 1px 0;">[DATA:YAYASAN_BARU]</td></tr>
                    <tr><td style="padding: 1px 0;">Nama Ketua Penyelenggara</td><td style="padding: 1px 0;">:</td><td style="padding: 1px 0;">[DATA:NAMA_PIMPINAN]</td></tr>
                    <tr><td style="padding: 1px 0;">No. SK Kemenkumham</td><td style="padding: 1px 0;">:</td><td style="padding: 1px 0;">[DATA:SK_KEMENKUMHAM_BARU]</td></tr>
                </tbody>
            </table>
        </div>
        
        <p style="text-align: justify; margin: 0 0 15px 0;">Demikian Surat Keterangan ini kami buat agar yang berkepentingan menjadi maklum.</p>
        
        <table style="width: 100%; border-collapse: collapse; page-break-inside: avoid;">
            <tbody>
                <tr>
                    <td style="width: 55%;"></td>
                    <td style="width: 45%; text-align: left;">
                        Ditetapkan di : [KOTA_DINAS]<br>
                        Pada tanggal : [TANGGAL_TERBIT]<br><br>
                        <strong style="text-transform: uppercase;">[PIMPINAN_JABATAN]</strong><br><br><br><br>
                        <strong><u>[PIMPINAN_NAMA]</u></strong><br>
                        [PIMPINAN_PANGKAT]<br>
                        NIP. [PIMPINAN_NIP]
                    </td>
                </tr>
            </tbody>
        </table>
        ';
    }

    private static function getPerubahanAlamatPAUD(): string
    {
        return self::kopSurat() . '
        <p style="text-align: center; margin: 0 0 15px 0;">
            <span style="font-size: 12pt; font-weight: bold; text-decoration: underline; text-transform: uppercase;">SURAT KETERANGAN</span><br>
            <span style="font-size: 11pt;">Nomor: [NOMOR_SURAT]</span>
        </p>
        <p style="margin: 0 0 10px 0;">Kepala Dinas Pendidikan Kabupaten [KOTA_DINAS] Menerangkan :</p>
        
        <table style="width: 100%; border-collapse: collapse; margin-left: 20px; margin-bottom: 10px;">
            <tbody>
                <tr><td style="width: 30%; padding: 2px 0;">Nama Lembaga</td><td style="width: 2%; padding: 2px 0;">:</td><td style="width: 68%; padding: 2px 0;"><strong>[NAMA_LEMBAGA]</strong></td></tr>
                <tr><td style="padding: 2px 0;">Nama Pimpinan</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:NAMA_PIMPINAN]</td></tr>
                <tr><td style="padding: 2px 0;">Nama Penyelenggara</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:NAMA_PENYELENGGARA]</td></tr>
                <tr><td style="padding: 2px 0;">Jenis Layanan</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[DATA:JENIS_PENDIDIKAN]</td></tr>
                <tr><td style="padding: 2px 0;">NPSN</td><td style="padding: 2px 0;">:</td><td style="padding: 2px 0;">[NPSN]</td></tr>
            </tbody>
        </table>
        
        <p style="margin: 0 0 5px 0;">Bahwa Lembaga tersebut ada perubahan Berdasarkan :</p>
        <ol style="padding-left: 20px; text-align: justify; margin: 0 0 10px 0;">
            <li>Surat Permohonan dari Pimpinan Yayasan / Pimpinan Lembaga Nomor: [DATA:NOMOR_SURAT_PERMOHONAN], tanggal [DATA:TGL_SURAT_PERMOHONAN]. Perihal Perubahan Alamat.</li>
            <li>Berita Acara Perubahan Alamat Nomor: [DATA:NOMOR_BA_ALAMAT], tanggal [DATA:TGL_BA_ALAMAT].</li>
        </ol>

        <p style="margin: 0 0 5px 0;">Mengalami Perubahan Alamat Lembaga Satuan Pendidikan :</p>
        <div style="margin-left: 20px;">
            <table style="width: 100%; border-collapse: collapse; margin-left: 5px; margin-bottom: 15px;">
                <tbody>
                    <tr>
                        <td style="width: 30%; font-weight: bold; padding: 2px 0;">Alamat Satuan Pendidikan Lama</td>
                        <td style="width: 2%; padding: 2px 0;">:</td>
                        <td style="width: 68%; padding: 2px 0;">[DATA:ALAMAT_LAMA]</td>
                    </tr>
                    <tr>
                        <td style="width: 30%; font-weight: bold; padding: 2px 0;">Alamat Satuan Pendidikan Baru</td>
                        <td style="width: 2%; padding: 2px 0;">:</td>
                        <td style="width: 68%; font-weight: bold; padding: 2px 0;">[ALAMAT_LEMBAGA]</td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <p style="text-align: justify; margin: 0 0 20px 0;">Demikian Surat Keterangan ini kami buat agar yang berkepentingan menjadi maklum.</p>
        
        <table style="width: 100%; border-collapse: collapse; page-break-inside: avoid;">
            <tbody>
                <tr>
                    <td style="width: 55%;"></td>
                    <td style="width: 45%; text-align: left;">
                        Ditetapkan di : [KOTA_DINAS]<br>
                        Pada tanggal : [TANGGAL_TERBIT]<br><br>
                        <strong style="text-transform: uppercase;">[PIMPINAN_JABATAN]</strong><br><br><br><br>
                        <strong><u>[PIMPINAN_NAMA]</u></strong><br>
                        [PIMPINAN_PANGKAT]<br>
                        NIP. [PIMPINAN_NIP]
                    </td>
                </tr>
            </tbody>
        </table>
        ';
    }

    private static function getHerregistrasiPAUD(): string
    {
        return self::kopSuratLandscape() . '
        <p style="text-align: center; margin: 0 0 10px 0;">
            <span style="font-size: 13pt; font-weight: bold; text-decoration: underline; text-transform: uppercase;">SURAT KETERANGAN IZIN OPERASIONAL (HER-REGISTRASI)</span><br>
            <span style="font-size: 11pt; font-weight: bold;">Nomor: [NOMOR_SURAT]</span>
        </p>
        
        <p style="margin: 0 0 5px 0;">Kepala Dinas Pendidikan Kabupaten [KOTA_DINAS], dengan ini menerangkan :</p>
        
        <table style="width: 95%; border-collapse: collapse; margin-left: 20px; margin-bottom: 5px;">
            <tbody>
                <tr><td style="width: 28%; font-weight: bold; padding: 1px 0;">Nama Lembaga</td><td style="width: 2%; padding: 1px 0;">:</td><td style="width: 70%; font-weight: bold; padding: 1px 0;">[NAMA_LEMBAGA]</td></tr>
                <tr><td style="font-weight: bold; padding: 1px 0;">Kepala Satuan Pendidikan</td><td style="padding: 1px 0;">:</td><td style="padding: 1px 0;">[DATA:NAMA_PIMPINAN]</td></tr>
                <tr><td style="font-weight: bold; padding: 1px 0;">Nama Penyelenggara</td><td style="padding: 1px 0;">:</td><td style="padding: 1px 0;">[DATA:NAMA_PENYELENGGARA]</td></tr>
                <tr><td style="font-weight: bold; padding: 1px 0;">Jenis Layanan PAUD/DIKMAS</td><td style="padding: 1px 0;">:</td><td style="padding: 1px 0;">[DATA:JENIS_PENDIDIKAN]</td></tr>
                <tr><td style="font-weight: bold; vertical-align: top; padding: 1px 0;">Alamat Lembaga</td><td style="vertical-align: top; padding: 1px 0;">:</td><td style="padding: 1px 0;">[ALAMAT_LEMBAGA]</td></tr>
                <tr><td style="font-weight: bold; padding: 1px 0;">Kecamatan</td><td style="padding: 1px 0;">:</td><td style="padding: 1px 0;">[DATA:KECAMATAN]</td></tr>
                <tr><td style="font-weight: bold; padding: 1px 0;">Kabupaten</td><td style="padding: 1px 0;">:</td><td style="padding: 1px 0;">[KOTA_DINAS]</td></tr>
            </tbody>
        </table>
        
        <p style="margin: 0 0 5px 0;">Telah memiliki Izin Pendirian Lembaga dari Dinas Pendidikan Kabupaten [KOTA_DINAS]:</p>
        
        <table style="width: 95%; border-collapse: collapse; margin-left: 20px; margin-bottom: 5px;">
            <tbody>
                <tr><td style="width: 28%; font-weight: bold; padding: 1px 0;">Nomor</td><td style="width: 2%; padding: 1px 0;">:</td><td style="width: 70%; padding: 1px 0;">[DATA:NOMOR_IZIN_PENDIRIAN]</td></tr>
                <tr><td style="font-weight: bold; padding: 1px 0;">Tanggal</td><td style="padding: 1px 0;">:</td><td style="padding: 1px 0;">[DATA:TANGGAL_IZIN_PENDIRIAN]</td></tr>
                <tr><td style="font-weight: bold; padding: 1px 0;">NPSN</td><td style="padding: 1px 0;">:</td><td style="padding: 1px 0;">[NPSN]</td></tr>
            </tbody>
        </table>
        
        <p style="text-align: justify; margin: 0 0 10px 0; line-height: 1.1;">
            Lembaga tersebut telah melakukan daftar ulang (her-registrasi) Pada Bidang PAUD dan Dikmas Dinas Pendidikan Kabupaten [KOTA_DINAS]. Surat Keterangan ini berlaku selama <strong>[MASA_BERLAKU]</strong> sejak diterbitkan.
        </p>
        
        <table style="width: 100%; border-collapse: collapse; page-break-inside: avoid;">
            <tbody>
                <tr>
                    <td style="width: 60%;"></td>
                    <td style="width: 40%; text-align: left;">
                        [KOTA_DINAS], [TANGGAL_TERBIT]<br>
                        <strong style="text-transform: uppercase;">[PIMPINAN_JABATAN]</strong>
                        <div style="height: 55px;"></div>
                        <strong><u>[PIMPINAN_NAMA]</u></strong><br>
                        [PIMPINAN_PANGKAT]<br>
                        NIP. [PIMPINAN_NIP]
                    </td>
                </tr>
            </tbody>
        </table>
        ';
    }

    private static function getSkPerubahanJenjangPAUD(): string
    {
        return self::kopSurat() . '
        <p style="text-align: center; margin: 0 0 15px 0;">
            <span style="font-size: 12pt; font-weight: bold; text-transform: uppercase;">
                KEPUTUSAN KEPALA DINAS PENDIDIKAN KABUPATEN [KOTA_DINAS]<br>
                NOMOR : [NOMOR_SURAT]
            </span><br><br>
            <span style="font-size: 11pt; text-transform: uppercase; font-weight: bold;">
                TENTANG PERUBAHAN JENIS LAYANAN PAUD<br>
                DARI [DATA:JENJANG_LAMA] MENJADI [DATA:JENJANG_BARU]<br>
                KABUPATEN [KOTA_DINAS]
            </span>
        </p>

        <p style="text-align: center; font-weight: bold; margin: 0 0 10px 0;">KEPALA DINAS PENDIDIKAN KABUPATEN [KOTA_DINAS]</p>

        <table style="width: 100%; border-collapse: collapse; margin-bottom: 5px;">
            <tbody>
                <tr>
                    <td style="width: 18%; vertical-align: top;">Menimbang</td>
                    <td style="width: 2%; vertical-align: top;">:</td>
                    <td style="width: 4%; vertical-align: top;">a.</td>
                    <td style="width: 76%; text-align: justify; vertical-align: top; padding-bottom: 5px;">bahwa untuk legalitas atau pengakuan dan persetujuan resmi atas status pendidikan anak usia dini dalam melaksanakan programnya perlu izin perubahan jenjang yang ditetapkan dengan keputusan Kepala Dinas Pendidikan;</td>
                </tr>
                <tr>
                    <td colspan="2"></td>
                    <td style="vertical-align: top;">b.</td>
                    <td style="text-align: justify; vertical-align: top; padding-bottom: 5px;">bahwa untuk maksud butir a di atas, maka perlu ditetapkan dengan Keputusan Kepala Dinas Pendidikan Kabupaten [KOTA_DINAS].</td>
                </tr>
            </tbody>
        </table>

        <table style="width: 100%; border-collapse: collapse; margin-bottom: 5px;">
            <tbody>
                <tr>
                    <td style="width: 18%; vertical-align: top;">Mengingat</td>
                    <td style="width: 2%; vertical-align: top;">:</td>
                    <td style="width: 4%; vertical-align: top;">1.</td>
                    <td style="width: 76%; text-align: justify; vertical-align: top; padding-bottom: 3px;">Undang-Undang Republik Indonesia Nomor 20 tahun 2003 tentang Sistem Pendidikan Nasional;</td>
                </tr>
                <tr>
                    <td colspan="2"></td><td style="vertical-align: top;">2.</td>
                    <td style="text-align: justify; vertical-align: top; padding-bottom: 3px;">Peraturan Pemerintah Nomor 17 Tahun 2010 tentang Pengelolaan dan Penyelenggaraan Pendidikan;</td>
                </tr>
                <tr>
                    <td colspan="2"></td><td style="vertical-align: top;">3.</td>
                    <td style="text-align: justify; vertical-align: top; padding-bottom: 3px;">Peraturan Menteri Pendidikan dan Kebudayaan Nomor 84 Tahun 2014 Tentang Pendirian Satuan Pendidikan Anak Usia Dini;</td>
                </tr>
            </tbody>
        </table>

        <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;">
            <tbody>
                <tr>
                    <td style="width: 18%; vertical-align: top;">Memperhatikan</td>
                    <td style="width: 2%; vertical-align: top;">:</td>
                    <td style="width: 4%; vertical-align: top;">1.</td>
                    <td style="width: 76%; text-align: justify; vertical-align: top; padding-bottom: 3px;">Surat Permohonan dari Pimpinan Yayasan Nomor : [DATA:NOMOR_SURAT_YAYASAN], tanggal [DATA:TGL_SURAT_YAYASAN] Perihal Perubahan Jenis Layanan Izin Oprasional;</td>
                </tr>
            </tbody>
        </table>

        <p style="text-align: center; font-weight: bold; margin: 15px 0; letter-spacing: 2px;">MEMUTUSKAN</p>

        <table style="width: 100%; border-collapse: collapse; margin-bottom: 5px;">
            <tbody>
                <tr>
                    <td style="width: 18%; vertical-align: top;">Menetapkan</td>
                    <td style="width: 2%; vertical-align: top;">:</td>
                    <td style="width: 80%; text-align: justify; vertical-align: top; font-weight: bold; padding-bottom: 5px;">KEPUTUSAN KEPALA DINAS PENDIDIKAN KABUPATEN [KOTA_DINAS] TENTANG PERUBAHAN JENIS LAYANAN PAUD DARI [DATA:JENJANG_LAMA] MENJADI [DATA:JENJANG_BARU]</td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Pertama</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="text-align: justify; vertical-align: top; padding-bottom: 5px;">Memberikan Izin Perubahan Jenis Layanan Pendidikan Anak Usia Dini (PAUD), Kepada :</td>
                </tr>
            </tbody>
        </table>

        <table style="width: 100%; border-collapse: collapse; margin-left: 20%; width: 80%; margin-bottom: 10px;">
            <tbody>
                <tr><td style="width: 40%; padding: 1px 0;">Nama Lembaga Baru</td><td style="width: 2%; padding: 1px 0;">:</td><td style="width: 58%; padding: 1px 0; font-weight: bold;">[NAMA_LEMBAGA]</td></tr>
                <tr><td style="padding: 1px 0;">Nama Kepala Sekolah</td><td style="padding: 1px 0;">:</td><td style="padding: 1px 0;">[DATA:NAMA_PIMPINAN]</td></tr>
                <tr><td style="padding: 1px 0;">Nama Penyelenggara</td><td style="padding: 1px 0;">:</td><td style="padding: 1px 0;">[DATA:NAMA_PENYELENGGARA]</td></tr>
                <tr><td style="padding: 1px 0;">Jenis PAUD</td><td style="padding: 1px 0;">:</td><td style="padding: 1px 0;">[DATA:JENJANG_BARU]</td></tr>
                <tr><td style="vertical-align: top; padding: 1px 0;">Alamat Lembaga</td><td style="vertical-align: top; padding: 1px 0;">:</td><td style="padding: 1px 0;">[ALAMAT_LEMBAGA]</td></tr>
                <tr><td style="padding: 1px 0;">NPSN</td><td style="padding: 1px 0;">:</td><td style="padding: 1px 0;">[NPSN]</td></tr>
            </tbody>
        </table>

        <table style="width: 100%; border-collapse: collapse; margin-bottom: 5px;">
            <tbody>
                <tr>
                    <td style="width: 18%; vertical-align: top;">Kedua</td>
                    <td style="width: 2%; vertical-align: top;">:</td>
                    <td style="width: 80%; text-align: justify; vertical-align: top; padding-bottom: 5px;">Pemberian izin ini dimaksudkan agar lembaga [NAMA_LEMBAGA] dapat melaksanakan kegiatannya secara maksimal dengan baik dan terencana.</td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Ketiga</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="text-align: justify; vertical-align: top; padding-bottom: 5px;">Izin pada diktum pertama berlaku sepanjang memenuhi ketentuan dan apabila terjadi pelanggaran, maka izin ini akan dicabut kembali.</td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Keempat</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="text-align: justify; vertical-align: top; padding-bottom: 5px;">Keputusan ini mulai berlaku sejak tanggal ditetapkan dengan ketentuan akan diubah dan diperbaiki apabila dipandang perlu.</td>
                </tr>
            </tbody>
        </table>

        <table style="width: 100%; border-collapse: collapse; page-break-inside: avoid; margin-top: 10px;">
            <tbody>
                <tr>
                    <td style="width: 50%; vertical-align: top;">
                        <p style="margin:0; font-size: 9pt; text-decoration: underline;">Tembusan :</p>
                        <ol style="margin: 0; padding-left: 15px; font-size: 9pt;">
                            <li>Yth. PJ Bupati Kab. [KOTA_DINAS]</li>
                            <li>Yth. Sekretaris Daerah Kab. [KOTA_DINAS]</li>
                            <li>Yth. Camat [DATA:KECAMATAN]</li>
                        </ol>
                    </td>
                    <td style="width: 50%; text-align: left; vertical-align: top;">
                        Ditetapkan di : [KOTA_DINAS]<br>
                        Pada tanggal : [TANGGAL_TERBIT]<br><br>
                        <strong style="text-transform: uppercase;">[PIMPINAN_JABATAN]</strong>
                        <div style="height: 50px;"></div>
                        <strong><u>[PIMPINAN_NAMA]</u></strong><br>
                        [PIMPINAN_PANGKAT]<br>
                        NIP. [PIMPINAN_NIP]
                    </td>
                </tr>
            </tbody>
        </table>
        ';
    }
}