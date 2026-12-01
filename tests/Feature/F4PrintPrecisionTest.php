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
        $response->assertSee('F4 / Folio (215 x 330 mm)', false);

        // Check landscape parameter too
        $landscape = $this->actingAs($this->superAdmin)
            ->get(route('super_admin.penerbitan.print_html', ['perizinan' => $perizinan->id, 'orientation' => 'landscape']));

        $landscape->assertOk();
        $landscape->assertSee('@page { size: 330mm 215mm; margin: 0; }', false);
        $landscape->assertSee('width: 330mm !important;', false);
    }

    public function test_f4_pdf_generation_fits_on_single_f4_page(): void
    {
        Storage::fake('local');

        $presetViews = [
            'backend.super_admin.jenis_perizinan.presets.heregistrasi_paud',
            'backend.super_admin.jenis_perizinan.presets.heregistrasi_pkbm',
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
}
