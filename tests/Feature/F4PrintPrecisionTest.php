<?php

namespace Tests\Feature;

use App\Actions\Perizinan\GeneratePdfAction;
use App\Actions\Perizinan\RenderHtmlAction;
use App\Actions\Perizinan\StorePermanentPdfAction;
use App\Enums\PerizinanStatus;
use App\Models\Dinas;
use App\Models\JenisPerizinan;
use App\Models\Lembaga;
use App\Models\Perizinan;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class F4PrintPrecisionTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinas;
    private Lembaga $lembaga;
    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

        $this->dinas = Dinas::create([
            'nama' => 'Dinas Pendidikan Kabupaten Garut',
            'kode_surat' => '421.9/DISDIK',
            'kabupaten' => 'Garut',
            'pimpinan_nama' => 'Dr. H. Pimpinan, M.Pd',
            'pimpinan_jabatan' => 'KEPALA DINAS PENDIDIKAN',
            'pimpinan_pangkat' => 'Pembina Utama Muda',
            'pimpinan_nip' => '197001011995031001',
        ]);

        $this->lembaga = Lembaga::create([
            'dinas_id' => $this->dinas->id,
            'nama_lembaga' => 'PKBM HARAPAN BANGSA',
            'npsn' => 'P2960001',
            'jenjang' => 'PKBM',
            'alamat' => 'Jl. Pembangunan No. 10, Garut',
        ]);

        $this->superAdmin = User::factory()->create([
            'dinas_id' => $this->dinas->id,
            'is_active' => true,
        ]);
        $this->superAdmin->assignRole('super_admin');
    }

    public function test_render_html_defaults_to_f4_with_full_border_box_height(): void
    {
        $jp = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Izin Operasional PKBM',
            'kode' => 'PKBM',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'template_html' => view('backend.super_admin.jenis_perizinan.presets.heregistrasi_pkbm')->render(),
            'is_active' => true,
        ]);

        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'jenis_perizinan_id' => $jp->id,
            'status' => PerizinanStatus::DISETUJUI->value,
            'nomor_surat' => '001/421.9/DISDIK/2026',
            'tanggal_terbit' => now(),
            'approved_at' => now(),
        ]);

        $htmlBrowser = app(RenderHtmlAction::class)->handle($perizinan, null, null, false);

        $this->assertStringContainsString('@page { size: 215mm 330mm; margin: 0; }', $htmlBrowser);
        $this->assertStringContainsString('width: 215.00mm;', $htmlBrowser);
        $this->assertStringContainsString('min-height: 328.50mm;', $htmlBrowser);
        $this->assertStringContainsString('border-collapse: collapse; width: 100%; max-width: 100% !important;', $htmlBrowser);

        $htmlPdf = app(RenderHtmlAction::class)->handle($perizinan, null, null, true);
        $this->assertStringContainsString('min-height: 0;', $htmlPdf);
        $this->assertStringContainsString('position: fixed;', $htmlPdf);
    }

    public function test_print_html_endpoint_uses_f4_page_size_and_guidance(): void
    {
        $jp = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Her-Registrasi PAUD',
            'kode' => 'PAUD',
            'paper_size' => 'F4',
            'orientation' => 'portrait',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'template_html' => view('backend.super_admin.jenis_perizinan.presets.heregistrasi_paud')->render(),
            'is_active' => true,
        ]);

        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'jenis_perizinan_id' => $jp->id,
            'status' => PerizinanStatus::DISETUJUI->value,
            'nomor_surat' => '002/421.9/DISDIK/2026',
            'tanggal_terbit' => now(),
            'approved_at' => now(),
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('super_admin.penerbitan.print_html', $perizinan));

        $response->assertOk();
        $response->assertSee('@page { size: 215mm 330mm; margin: 0; }', false);
        $response->assertSee('width: 215mm !important;', false);
        $response->assertSee('F4 / Folio (215 × 330 mm)', false);

        // Check landscape parameter too
        $landscape = $this->actingAs($this->superAdmin)
            ->get(route('super_admin.penerbitan.print_html', ['perizinan' => $perizinan->id, 'orientation' => 'landscape']));

        $landscape->assertOk();
        $landscape->assertSee('@page { size: 330mm 215mm; margin: 0; }', false);
        $landscape->assertSee('width: 330mm !important;', false);
        $landscape->assertSee('height: 215mm !important;', false);
        $landscape->assertSee('F4 / Folio (330 × 215 mm)', false);
    }

    public function test_border_safe_area_prevents_overlap_on_f4_landscape_and_portrait(): void
    {
        \App\Models\CetakPreset::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Preset Ketat',
            'paper_size' => 'F4',
            'orientation' => 'landscape',
            'margin_top' => 1.0,
            'margin_bottom' => 1.0,
            'margin_left' => 4.0,
            'margin_right' => 3.5,
            'is_active' => true,
        ]);

        $jp = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Her-Registrasi PKBM Berbingkai',
            'kode' => 'PKBM',
            'paper_size' => 'F4',
            'orientation' => 'landscape',
            'use_border' => true,
            'border_type' => 'default',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'template_html' => view('backend.super_admin.jenis_perizinan.presets.heregistrasi_pkbm')->render(),
            'is_active' => true,
        ]);

        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'jenis_perizinan_id' => $jp->id,
            'status' => PerizinanStatus::DISETUJUI->value,
            'nomor_surat' => '004/421.9/DISDIK/2026',
            'tanggal_terbit' => now(),
            'approved_at' => now(),
        ]);

        $landscapeHtml = app(RenderHtmlAction::class)->handle($perizinan, 'F4', 'landscape', false);
        // Top/bottom clamped up from 1.0cm to 2.6cm/2.5cm; left/right clamped down from 4.0cm/3.5cm to 3.2cm
        $this->assertStringContainsString('padding: 2.6cm 3.2cm 2.5cm 3.2cm;', $landscapeHtml);
        $this->assertStringContainsString('margin-bottom: 0 !important;', $landscapeHtml);
        $this->assertStringContainsString('width: 25%;', $landscapeHtml);
        $this->assertStringContainsString('class="print-qr-inline"', $landscapeHtml);
        $this->assertStringNotContainsString('<div class="print-qr-floating">', $landscapeHtml);

        // Verify QR is inside the same <tr> as Kepala Dinas (lurus sejajar TTD)
        $this->assertMatchesRegularExpression('/<tr\b[^>]*>.*?print-qr-inline.*?Dr\. H\. Pimpinan, M\.Pd.*?<\/tr>/is', $landscapeHtml);

        $portraitHtml = app(RenderHtmlAction::class)->handle($perizinan, 'F4', 'portrait', false);
        $this->assertStringContainsString('padding: 2.8cm 2.8cm 2.6cm 2.8cm;', $portraitHtml);
        $this->assertMatchesRegularExpression('/<tr\b[^>]*>.*?print-qr-inline.*?Dr\. H\. Pimpinan, M\.Pd.*?<\/tr>/is', $portraitHtml);

        // Fallback floating QR (template without signature row) still stays inside border safe-area
        $jpNoSig = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Tanpa Tabel TTD',
            'kode' => 'TEST',
            'paper_size' => 'F4',
            'orientation' => 'landscape',
            'use_border' => true,
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'template_html' => '<p>Paragraf satu</p><p>&nbsp;</p><p>Paragraf dua</p>',
            'is_active' => true,
        ]);
        $pNoSig = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'jenis_perizinan_id' => $jpNoSig->id,
            'status' => PerizinanStatus::DISETUJUI->value,
            'nomor_surat' => '005/421.9/DISDIK/2026',
            'tanggal_terbit' => now(),
            'approved_at' => now(),
        ]);
        $fallbackHtml = app(RenderHtmlAction::class)->handle($pNoSig, 'F4', 'landscape', false);
        $this->assertStringContainsString('left: 31mm;', $fallbackHtml);
        $this->assertStringContainsString('bottom: 26mm;', $fallbackHtml);
        $this->assertStringNotContainsString('<p>&nbsp;</p>', $fallbackHtml);
        $this->assertStringContainsString('class="print-spacer"', $fallbackHtml);
        $this->assertStringContainsString('margin-bottom: 8px;', $fallbackHtml);

        // Verify F4 Landscape PDF with border fits cleanly on 1 single page for PKBM & PAUD
        foreach ([
            'backend.super_admin.jenis_perizinan.presets.heregistrasi_pkbm',
            'backend.super_admin.jenis_perizinan.presets.heregistrasi_paud',
        ] as $landscapePreset) {
            $jp->update(['template_html' => view($landscapePreset)->render()]);
            $perizinan->refresh();
            $pdfHtml = app(RenderHtmlAction::class)->handle($perizinan, 'F4', 'landscape', true);
            $dompdfWrapper = Pdf::loadHTML($pdfHtml)
                ->setPaper(RenderHtmlAction::getPaperDimensionsPt('F4'), 'landscape')
                ->setOptions([
                    'isRemoteEnabled' => true,
                    'isHtml5ParserEnabled' => true,
                    'defaultFont' => 'Times-Roman',
                    'dpi' => 96,
                    'fontHeightRatio' => 0.85,
                ]);

            $dompdfWrapper->render();
            $canvas = $dompdfWrapper->getDomPDF()->getCanvas();
            $this->assertEquals(1, $canvas->get_page_count(), "F4 Landscape with border ({$landscapePreset}) spilled beyond 1 page.");
        }
    }

    public function test_existing_snapshot_html_with_floating_qr_migrates_inline_with_signature(): void
    {
        $jp = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Her-Registrasi PAUD Snapshot',
            'kode' => 'PAUD',
            'paper_size' => 'F4',
            'orientation' => 'landscape',
            'use_border' => true,
            'border_type' => 'paud',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'template_html' => view('backend.super_admin.jenis_perizinan.presets.heregistrasi_paud')->render(),
            'is_active' => true,
        ]);

        $oldSnapshotBody = str_replace(
            ['[PIMPINAN_NAMA]', '[KOTA_DINAS]', '[TANGGAL_TERBIT]'],
            ['H. ASEP WAWAN BUDIMAN, S.Pd., M.Si', 'Garut', '06 November 2026'],
            view('backend.super_admin.jenis_perizinan.presets.heregistrasi_paud')->render()
        ) . '<div class="print-qr-floating"><img src="data:image/png;base64,AAA" alt="QR Code"><span>Scan untuk<br>Verifikasi Asli</span></div>';

        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'jenis_perizinan_id' => $jp->id,
            'status' => PerizinanStatus::SIAP_DIAMBIL->value,
            'nomor_surat' => '800.1.11.1/4564-Disdik',
            'snapshot_html' => $oldSnapshotBody,
            'document_hash' => hash('sha256', $oldSnapshotBody),
            'tanggal_terbit' => now(),
            'approved_at' => now(),
        ]);

        $rendered = app(RenderHtmlAction::class)->handle($perizinan, 'F4', 'landscape', true);
        $this->assertStringNotContainsString('<div class="print-qr-floating">', $rendered);
        $this->assertMatchesRegularExpression('/<tr\b[^>]*>.*?print-qr-inline.*?H\. ASEP WAWAN BUDIMAN.*?<\/tr>/is', $rendered);
    }

    public function test_three_column_signature_places_qr_inline_between_photo_and_kepala_dinas(): void
    {
        $jp = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Izin Memimpin PAUD',
            'kode' => 'PAUD',
            'paper_size' => 'F4',
            'orientation' => 'portrait',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'template_html' => view('backend.super_admin.jenis_perizinan.presets.izin_memimpin_paud')->render(),
            'is_active' => true,
        ]);

        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'jenis_perizinan_id' => $jp->id,
            'status' => PerizinanStatus::DISETUJUI->value,
            'nomor_surat' => '006/421.9/DISDIK/2026',
            'tanggal_terbit' => now(),
            'approved_at' => now(),
        ]);

        $html = app(RenderHtmlAction::class)->handle($perizinan, 'F4', 'portrait', false);
        $this->assertMatchesRegularExpression('/<tr\b[^>]*>.*?Foto 4x6.*?print-qr-inline.*?Dr\. H\. Pimpinan, M\.Pd.*?<\/tr>/is', $html);
    }

    public function test_qr_signature_injection_succeeds_even_with_large_base64_kop_logo(): void
    {
        $hugeImg = '<img src="data:image/png;base64,' . str_repeat('A', 600000) . '" style="width:70px;height:70px;">';
        $templateWithHugeKop = '<table><tr><td>' . $hugeImg . '</td><td>DINAS PENDIDIKAN</td></tr></table>'
            . view('backend.super_admin.jenis_perizinan.presets.daftar_ulang_lkp')->render();

        $jp = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Daftar Ulang LKP Huge Logo',
            'kode' => 'LKP',
            'paper_size' => 'F4',
            'orientation' => 'landscape',
            'use_border' => true,
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'template_html' => $templateWithHugeKop,
            'is_active' => true,
        ]);

        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'jenis_perizinan_id' => $jp->id,
            'status' => PerizinanStatus::DISETUJUI->value,
            'nomor_surat' => '007/421.9/DISDIK/2026',
            'tanggal_terbit' => now(),
            'approved_at' => now(),
        ]);

        $html = app(RenderHtmlAction::class)->handle($perizinan, 'F4', 'landscape', true);
        $this->assertStringContainsString('class="print-qr-inline"', $html);
        $this->assertStringNotContainsString('<div class="print-qr-floating">', $html);
    }

    public function test_f4_pdf_generation_fits_on_single_f4_page(): void
    {
        Storage::fake('local');

        $presetViews = [
            'backend.super_admin.jenis_perizinan.presets.heregistrasi_paud',
            'backend.super_admin.jenis_perizinan.presets.heregistrasi_pkbm',
            'backend.super_admin.jenis_perizinan.presets.daftar_ulang_lkp',
            'backend.super_admin.jenis_perizinan.presets.pergantian_ketua_pkbm',
            'backend.super_admin.jenis_perizinan.presets.perubahan_layanan_paud',
        ];

        foreach ($presetViews as $viewName) {
            $jp = JenisPerizinan::create([
                'dinas_id' => $this->dinas->id,
                'nama' => 'Test ' . basename($viewName),
                'kode' => 'PAUD',
                'paper_size' => 'F4',
                'orientation' => 'portrait',
                'masa_berlaku_nilai' => 2,
                'masa_berlaku_unit' => 'Tahun',
                'template_html' => view($viewName)->render(),
                'is_active' => true,
            ]);

            $perizinan = Perizinan::create([
                'dinas_id' => $this->dinas->id,
                'lembaga_id' => $this->lembaga->id,
                'jenis_perizinan_id' => $jp->id,
                'status' => PerizinanStatus::DISETUJUI->value,
                'nomor_surat' => '003/421.9/DISDIK/2026',
                'tanggal_terbit' => now(),
                'approved_at' => now(),
            ]);

            $html = app(RenderHtmlAction::class)->handle($perizinan, 'F4', 'portrait', true);
            $dompdfWrapper = Pdf::loadHTML($html)
                ->setPaper(RenderHtmlAction::getPaperDimensionsPt('F4'), 'portrait')
                ->setOptions([
                    'isRemoteEnabled' => true,
                    'isHtml5ParserEnabled' => true,
                    'defaultFont' => 'Times-Roman',
                    'dpi' => 96,
                    'fontHeightRatio' => 0.85,
                ]);

            $dompdfWrapper->render();
            $canvas = $dompdfWrapper->getDomPDF()->getCanvas();
            $this->assertEquals(1, $canvas->get_page_count(), "Template {$viewName} spilled beyond 1 F4 page.");

            // Also verify StorePermanentPdfAction stores a valid PDF
            $storedPath = app(StorePermanentPdfAction::class)->handle($perizinan);
            Storage::disk('local')->assertExists($storedPath);
        }

        // Verify GeneratePdfAction streams a PDF response cleanly
        $response = app(GeneratePdfAction::class)->handle($perizinan);
        $this->assertEquals(200, $response->getStatusCode());
    }

    public function test_key_value_data_table_receives_tab_indent_automatically(): void
    {
        $legacyTemplate = <<<'HTML'
<table style="width: 100%; border-collapse: collapse; margin-bottom: 2px;"><tbody><tr><td style="width:15%;">[LOGO_DINAS]</td><td style="width:85%;">KOP DINAS</td></tr></tbody></table>
<p style="text-indent: 40px;">Paragraf pembuka dengan tab:</p>
<table style="width: 100%; border-collapse: collapse; margin-bottom: 15px; font-size: 11pt;">
    <tbody>
        <tr><td style="width: 35%;">Nama Lembaga</td><td style="width: 3%;">:</td><td>[NAMA_LEMBAGA]</td></tr>
        <tr><td>NPSN</td><td>:</td><td>[NPSN]</td></tr>
    </tbody>
</table>
<table style="width: 100%; border-collapse: collapse; border: 1px solid black;"><tbody><tr><td>Kotak</td><td>:</td><td>Tetap penuh</td></tr></tbody></table>
HTML;

        $jp = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Legacy Flush Table',
            'kode' => 'LEGACY',
            'paper_size' => 'F4',
            'orientation' => 'portrait',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'template_html' => $legacyTemplate,
            'is_active' => true,
        ]);

        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'jenis_perizinan_id' => $jp->id,
            'status' => PerizinanStatus::DISETUJUI->value,
            'nomor_surat' => '009/421.9/DISDIK/2026',
            'tanggal_terbit' => now(),
            'approved_at' => now(),
        ]);

        $html = app(RenderHtmlAction::class)->handle($perizinan, 'F4', 'portrait', false);
        $this->assertStringContainsString('width: 91%; border-collapse: collapse; margin-bottom: 15px; font-size: 11pt; margin-left: 40px;', $html);
        $this->assertStringContainsString('line-height: 1.26;', $html);
        // Kop surat & bordered box stay untouched at width: 100%
        $this->assertStringContainsString('width: 100%; border-collapse: collapse; border: 1px solid black;', $html);
    }
}
