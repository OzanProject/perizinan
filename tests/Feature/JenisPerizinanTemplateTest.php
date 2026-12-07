<?php

namespace Tests\Feature;

use App\Models\Dinas;
use App\Models\JenisPerizinan;
use App\Models\TemplatePreset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class JenisPerizinanTemplateTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinas;
    private Dinas $otherDinas;
    private User $superAdmin;
    private JenisPerizinan $jenisPerizinan;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

        $this->dinas = Dinas::create([
            'nama' => 'Dinas Pendidikan Garut',
            'kode_surat' => '421.9/DISDIK',
            'kabupaten' => 'Garut',
            'pimpinan_nama' => 'Dr. H. Pimpinan, M.Pd',
            'pimpinan_jabatan' => 'KEPALA DINAS',
            'pimpinan_nip' => '197001011990011001',
            'logo' => 'logos/dinas-logo.png',
        ]);

        $this->otherDinas = Dinas::create([
            'nama' => 'Dinas Lain',
            'kode_surat' => '421.9/LAIN',
            'kabupaten' => 'Bandung',
        ]);

        $this->superAdmin = User::factory()->create([
            'dinas_id' => $this->dinas->id,
            'is_active' => true,
        ]);
        $this->superAdmin->assignRole('super_admin');

        $this->jenisPerizinan = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Surat Keterangan Daftar Ulang PKBM',
            'kode' => 'PKBM-01',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'paper_size' => 'F4',
            'orientation' => 'landscape',
            'use_border' => true,
            'border_type' => 'default',
            'template_html' => view('backend.super_admin.jenis_perizinan.presets.heregistrasi_pkbm')->render(),
            'is_active' => true,
        ]);
    }

    public function test_template_editor_renders_with_live_preview_and_proper_z_index_layering(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('super_admin.jenis_perizinan.template', $this->jenisPerizinan));

        $response->assertOk();
        $response->assertSee('Preview Cetak');
        $response->assertSee('Kembali ke Daftar');
        $response->assertSee('Panduan Upload Template Word (.docx)');
        $response->assertSee('${QR_CODE}', false);
        $response->assertSee('paper-f4-landscape has-border', false);
        // Watermark sits behind editor text (z-index: 0)
        $response->assertSee('z-index: 0;', false);
        // Without TinyMCE Cloud API key, fall back to jsDelivr TinyMCE (no read-only domain lock)
        $response->assertSee('https://cdn.jsdelivr.net/npm/tinymce@6.8.3/tinymce.min.js', false);
        $response->assertDontSee('no-api-key/tinymce', false);
    }

    public function test_uses_tiny_cloud_script_when_dinas_has_valid_api_key(): void
    {
        $this->dinas->update(['tinymce_api_key' => 'custom-cloud-key-123']);

        $this->actingAs($this->superAdmin)
            ->get(route('super_admin.jenis_perizinan.template', $this->jenisPerizinan))
            ->assertOk()
            ->assertSee('https://cdn.tiny.cloud/1/custom-cloud-key-123/tinymce/7/tinymce.min.js', false);
    }

    public function test_update_sanitizes_xss_restores_logo_placeholder_and_removes_docx_when_requested(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('templates/word/old_doc.docx', 'dummy');
        $this->jenisPerizinan->update(['template_word_path' => 'templates/word/old_doc.docx']);

        $dirtyHtml = '<p>Nomor: [NOMOR_SURAT]</p>'
            . '<img src="http://perizinan.test/storage/logos/dinas-logo.png" data-logo="1">'
            . '<script>alert("xss")</script>'
            . '<p onclick="steal()">Tanggal: [TANGGAL_TERBIT] - [PIMPINAN_NAMA]</p>';

        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.jenis_perizinan.template.update', $this->jenisPerizinan), [
                'template_html' => $dirtyHtml,
                'paper_size' => 'F4',
                'orientation' => 'landscape',
                'use_border' => '1',
                'border_type' => 'paud',
                'use_watermark' => '1',
                'remove_template_word' => '1',
            ])
            ->assertRedirect(route('super_admin.jenis_perizinan.index'))
            ->assertSessionHas('success');

        $this->jenisPerizinan->refresh();
        $this->assertStringNotContainsString('<script>', $this->jenisPerizinan->template_html);
        $this->assertStringNotContainsString('onclick=', $this->jenisPerizinan->template_html);
        $this->assertStringContainsString('[LOGO_DINAS]', $this->jenisPerizinan->template_html);
        $this->assertNull($this->jenisPerizinan->template_word_path);
        Storage::disk('public')->assertMissing('templates/word/old_doc.docx');
    }

    public function test_failed_placeholder_validation_preserves_old_input_without_overwriting_db(): void
    {
        $originalHtml = $this->jenisPerizinan->template_html;
        $invalidEdit = '<p>Editan sementara tanpa placeholder wajib</p>';

        $this->actingAs($this->superAdmin)
            ->from(route('super_admin.jenis_perizinan.template', $this->jenisPerizinan))
            ->post(route('super_admin.jenis_perizinan.template.update', $this->jenisPerizinan), [
                'template_html' => $invalidEdit,
                'paper_size' => 'F4',
                'orientation' => 'portrait',
            ])
            ->assertRedirect(route('super_admin.jenis_perizinan.template', $this->jenisPerizinan))
            ->assertSessionHas('error');

        $this->jenisPerizinan->refresh();
        $this->assertEquals($originalHtml, $this->jenisPerizinan->template_html);
    }

    public function test_live_preview_renders_f4_print_output_without_mutating_database(): void
    {
        $originalHtml = $this->jenisPerizinan->template_html;
        $draftHtml = view('backend.super_admin.jenis_perizinan.presets.heregistrasi_paud')->render()
            . '<p>Tambahan Edit Live Preview</p>';

        $response = $this->actingAs($this->superAdmin)
            ->postJson(route('super_admin.jenis_perizinan.template.preview', $this->jenisPerizinan), [
                'template_html' => $draftHtml,
                'paper_size' => 'F4',
                'orientation' => 'landscape',
                'use_border' => '1',
                'border_type' => 'paud',
                'use_watermark' => '1',
            ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'paper_size' => 'F4',
                'orientation' => 'landscape',
            ]);

        $renderedHtml = $response->json('html');
        $this->assertStringContainsString('Tambahan Edit Live Preview', $renderedHtml);
        $this->assertStringContainsString('@page { size: 330mm 215mm; margin: 0; }', $renderedHtml);
        $this->assertStringContainsString('padding: 2.6cm 3cm 2.5cm 3cm;', $renderedHtml);
        $this->assertStringContainsString('class="print-qr-inline"', $renderedHtml);

        // Database must remain unchanged
        $this->jenisPerizinan->refresh();
        $this->assertEquals($originalHtml, $this->jenisPerizinan->template_html);
    }

    public function test_cross_dinas_template_access_is_forbidden(): void
    {
        $otherJp = JenisPerizinan::create([
            'dinas_id' => $this->otherDinas->id,
            'nama' => 'Izin Dinas Lain',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
        ]);

        $this->actingAs($this->superAdmin)
            ->get(route('super_admin.jenis_perizinan.template', $otherJp))
            ->assertForbidden();

        $this->actingAs($this->superAdmin)
            ->postJson(route('super_admin.jenis_perizinan.template.preview', $otherJp), [
                'template_html' => '<p>Test</p>',
            ])
            ->assertForbidden();

        $otherPreset = TemplatePreset::create([
            'dinas_id' => $this->otherDinas->id,
            'name' => 'Preset Dinas Lain',
            'paper_size' => 'F4',
            'orientation' => 'portrait',
            'template_html' => '<p>Other</p>',
        ]);

        $this->actingAs($this->superAdmin)
            ->delete(route('super_admin.jenis_perizinan.presets.destroy', [$this->jenisPerizinan, $otherPreset]))
            ->assertForbidden();
    }

    public function test_custom_dinas_docx_preset_upload_apply_and_delete_work_end_to_end(): void
    {
        Storage::fake('public');

        // Build a real .docx sample owned by Dinas
        $phpWord = new PhpWord();
        $section = $phpWord->addSection();
        $section->addText('PEMERINTAH KABUPATEN GARUT', ['bold' => true]);
        $section->addText('Nomor: ${NOMOR_SURAT}');
        $section->addText('Tanggal: ${TANGGAL_TERBIT}');
        $section->addText('Kepala: ${PIMPINAN_NAMA}');

        $tmpDocx = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'dinas_sample_' . uniqid() . '.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($tmpDocx);
        $uploadedDocx = new UploadedFile($tmpDocx, 'contoh_asli_disdik.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);

        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.jenis_perizinan.presets.store', $this->jenisPerizinan), [
                'source_type' => 'upload',
                'name' => 'Format Resmi Disdik Garut',
                'description' => 'Upload file asli kantor',
                'paper_size' => 'F4',
                'orientation' => 'landscape',
                'use_border' => '1',
                'border_type' => 'paud',
                'preset_file' => $uploadedDocx,
            ])
            ->assertRedirect(route('super_admin.jenis_perizinan.template', $this->jenisPerizinan))
            ->assertSessionHas('success');

        @unlink($tmpDocx);

        $preset = TemplatePreset::where('dinas_id', $this->dinas->id)->first();
        $this->assertNotNull($preset);
        $this->assertEquals('Format Resmi Disdik Garut', $preset->name);
        $this->assertTrue($preset->use_border);
        $this->assertEquals('paud', $preset->border_type);
        $this->assertNotNull($preset->template_word_path);
        Storage::disk('public')->assertExists($preset->template_word_path);

        // Word ${...} placeholders extracted into editable [VAR] tokens
        $this->assertStringContainsString('[NOMOR_SURAT]', $preset->template_html);
        $this->assertStringContainsString('[TANGGAL_TERBIT]', $preset->template_html);
        $this->assertStringContainsString('[PIMPINAN_NAMA]', $preset->template_html);

        // Template editor renders the custom Dinas preset section
        $this->actingAs($this->superAdmin)
            ->get(route('super_admin.jenis_perizinan.template', $this->jenisPerizinan))
            ->assertOk()
            ->assertSee('Preset Asli Milik Dinas')
            ->assertSee('Format Resmi Disdik Garut')
            ->assertSee('DOCX Asli');

        // Saving template with preset_word_id copies preset's .docx to JenisPerizinan
        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.jenis_perizinan.template.update', $this->jenisPerizinan), [
                'template_html' => $preset->template_html,
                'paper_size' => 'F4',
                'orientation' => 'landscape',
                'use_border' => '1',
                'border_type' => 'paud',
                'preset_word_id' => $preset->id,
            ])
            ->assertRedirect(route('super_admin.jenis_perizinan.index'));

        $this->jenisPerizinan->refresh();
        $this->assertNotNull($this->jenisPerizinan->template_word_path);
        Storage::disk('public')->assertExists($this->jenisPerizinan->template_word_path);

        // Save current canvas as another sanitized preset
        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.jenis_perizinan.presets.store', $this->jenisPerizinan), [
                'source_type' => 'canvas',
                'name' => 'Preset Dari Kanvas',
                'paper_size' => 'F4',
                'orientation' => 'portrait',
                'canvas_html' => '<p>[NOMOR_SURAT] [TANGGAL_TERBIT] [PIMPINAN_NAMA]</p><script>alert(1)</script>',
            ])
            ->assertRedirect(route('super_admin.jenis_perizinan.template', $this->jenisPerizinan))
            ->assertSessionHas('success');

        $canvasPreset = TemplatePreset::where('name', 'Preset Dari Kanvas')->first();
        $this->assertNotNull($canvasPreset);
        $this->assertStringNotContainsString('<script>', $canvasPreset->template_html);

        // Delete custom preset removes DB record & stored docx
        $oldPresetWordPath = $preset->template_word_path;
        $this->actingAs($this->superAdmin)
            ->delete(route('super_admin.jenis_perizinan.presets.destroy', [$this->jenisPerizinan, $preset]))
            ->assertRedirect(route('super_admin.jenis_perizinan.template', $this->jenisPerizinan));

        $this->assertDatabaseMissing('template_presets', ['id' => $preset->id]);
        Storage::disk('public')->assertMissing($oldPresetWordPath);
    }
}
