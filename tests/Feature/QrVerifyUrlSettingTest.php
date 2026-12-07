<?php

namespace Tests\Feature;

use App\Enums\PerizinanStatus;
use App\Models\Dinas;
use App\Models\JenisPerizinan;
use App\Models\Lembaga;
use App\Models\Perizinan;
use App\Models\User;
use App\Services\DocxTemplateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class QrVerifyUrlSettingTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinas;
    private User $superAdmin;
    private Lembaga $lembaga;
    private JenisPerizinan $jenis;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

        $this->dinas = Dinas::create([
            'nama' => 'Dinas Pendidikan Garut',
            'app_name' => 'SIP Pendidikan',
            'kode_surat' => '421.9/DISDIK',
            'kabupaten' => 'Garut',
            'pimpinan_nama' => 'Dr. Pimpinan',
            'pimpinan_jabatan' => 'KEPALA DINAS',
            'watermark_enabled' => true,
            'watermark_opacity' => 0.05,
            'watermark_border_opacity' => 0.2,
            'watermark_size' => 400,
        ]);

        $this->superAdmin = User::factory()->create([
            'dinas_id' => $this->dinas->id,
            'name' => 'Super Admin',
            'is_active' => true,
        ]);
        $this->superAdmin->assignRole('super_admin');

        $this->lembaga = Lembaga::create([
            'dinas_id' => $this->dinas->id,
            'nama_lembaga' => 'PKBM TEST QR',
            'npsn' => 'P8888888',
            'jenjang' => 'PKBM',
            'kecamatan' => 'Garut Kota',
            'alamat' => 'Jl. Merdeka 1',
        ]);

        $this->jenis = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Izin Operasional PKBM',
            'kode' => 'PKBM-QR',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'template_html' => '<p>Nomor: [NOMOR_SURAT]</p><p>[QR_CODE]</p>',
            'is_active' => true,
        ]);
    }

    public function test_dinas_normalizes_and_validates_qr_verify_base_url(): void
    {
        $this->assertSame(
            'https://perizinan.disdik.garutkab.go.id',
            Dinas::normalizeQrVerifyBaseUrl('  https://PERIZINAN.disdik.garutkab.go.id/  ')
        );

        // Strips accidentally pasted /verify/{token}
        $this->assertSame(
            'https://perizinan.disdik.garutkab.go.id',
            Dinas::normalizeQrVerifyBaseUrl('https://perizinan.disdik.garutkab.go.id/verify/abc-123')
        );

        // Keeps subfolder prefix while stripping /verify
        $this->assertSame(
            'https://disdik.garutkab.go.id/perizinan',
            Dinas::normalizeQrVerifyBaseUrl('https://disdik.garutkab.go.id/perizinan/verify/')
        );

        // Rejects invalid schemes & malformed hosts
        $this->assertNull(Dinas::normalizeQrVerifyBaseUrl('perizinan.disdik.garutkab.go.id'));
        $this->assertNull(Dinas::normalizeQrVerifyBaseUrl('javascript:alert(1)'));
        $this->assertNull(Dinas::normalizeQrVerifyBaseUrl('ftp://perizinan.go.id'));
        $this->assertNull(Dinas::normalizeQrVerifyBaseUrl('   '));

        // Local host detection
        $this->assertTrue($this->dinas->isQrBaseUrlLocal('http://localhost'));
        $this->assertTrue($this->dinas->isQrBaseUrlLocal('http://perizinan.test'));
        $this->assertTrue($this->dinas->isQrBaseUrlLocal('http://192.168.1.10:8000'));
        $this->assertFalse($this->dinas->isQrBaseUrlLocal('https://perizinan.disdik.garutkab.go.id'));
    }

    public function test_perizinan_uses_custom_qr_verify_base_url_or_falls_back_to_app_route(): void
    {
        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'jenis_perizinan_id' => $this->jenis->id,
            'status' => PerizinanStatus::DIAJUKAN->value,
        ]);

        // Fallback when qr_verify_base_url is empty
        $this->assertSame(
            route('perizinan.verify', $perizinan->qr_token),
            $perizinan->getVerificationUrl()
        );

        // Custom domain configured on Dinas
        $this->dinas->update(['qr_verify_base_url' => 'https://perizinan.disdik.garutkab.go.id']);
        $perizinan->refresh()->load('dinas');

        $expectedUrl = 'https://perizinan.disdik.garutkab.go.id/verify/' . $perizinan->qr_token;
        $this->assertSame($expectedUrl, $perizinan->getVerificationUrl());

        // HTML template & DocxTemplateService both render valid QR images
        $renderedHtml = $perizinan->replaceVariables(false);
        $this->assertStringContainsString('alt="QR Code"', $renderedHtml);

        $docxQrUri = app(DocxTemplateService::class)->getQrDataUri($perizinan);
        $this->assertNotNull($docxQrUri);
        $this->assertStringStartsWith('data:image/', $docxQrUri);
    }

    public function test_settings_controller_validates_normalizes_and_renders_qr_url_setting(): void
    {
        // Reject invalid URL
        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.settings.app.update'), [
                'app_name' => 'SIP Pendidikan',
                'kode_surat' => '421.9/DISDIK',
                'pimpinan_nama' => 'Dr. Pimpinan',
                'pimpinan_jabatan' => 'KEPALA DINAS',
                'watermark_opacity' => 0.05,
                'watermark_border_opacity' => 0.2,
                'watermark_size' => 400,
                'qr_verify_base_url' => 'domain-tanpa-http.go.id',
            ])
            ->assertSessionHasErrors('qr_verify_base_url');

        // Save valid URL with accidental /verify/ suffix -> stored normalized
        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.settings.app.update'), [
                'app_name' => 'SIP Pendidikan',
                'kode_surat' => '421.9/DISDIK',
                'pimpinan_nama' => 'Dr. Pimpinan',
                'pimpinan_jabatan' => 'KEPALA DINAS',
                'kabupaten' => 'Garut',
                'watermark_opacity' => 0.05,
                'watermark_border_opacity' => 0.2,
                'watermark_size' => 400,
                'qr_verify_base_url' => 'https://perizinan.disdik.garutkab.go.id/verify/contoh/',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->dinas->refresh();
        $this->assertSame('https://perizinan.disdik.garutkab.go.id', $this->dinas->qr_verify_base_url);

        // Settings page renders preview with saved custom domain
        $this->actingAs($this->superAdmin)
            ->get(route('super_admin.settings.index'))
            ->assertOk()
            ->assertSee('URL Verifikasi Barcode / QR Code')
            ->assertSee('https://perizinan.disdik.garutkab.go.id/verify/');
    }

    public function test_reprinting_old_snapshot_refreshes_qr_to_new_domain_without_breaking_document_hash(): void
    {
        $oldSnapshot = '<p>Nomor: 001/DISDIK/2026</p><div class="print-qr-inline"><img src="data:image/png;base64,OLD_DOMAIN_QR_PAYLOAD" style="width:58px;height:58px;" alt="QR Code"></div>';
        $originalHash = hash('sha256', $oldSnapshot);

        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'jenis_perizinan_id' => $this->jenis->id,
            'status' => PerizinanStatus::SELESAI->value,
            'nomor_surat' => '001/DISDIK/2026',
            'snapshot_html' => $oldSnapshot,
            'document_hash' => $originalHash,
        ]);

        // Dinas migrates to new production domain
        $this->dinas->update(['qr_verify_base_url' => 'https://perizinan.pauddikmasdisdikgarut.my.id']);
        $perizinan->refresh()->load('dinas');

        $expectedFreshDataUri = $perizinan->generateQrDataUri(82);
        $this->assertNotNull($expectedFreshDataUri);

        $rendered = app(\App\Actions\Perizinan\RenderHtmlAction::class)->handle($perizinan, 'F4', 'portrait', false);

        // Fresh QR from new domain is injected into printed output
        $this->assertStringNotContainsString('OLD_DOMAIN_QR_PAYLOAD', $rendered);
        $this->assertStringContainsString($expectedFreshDataUri, $rendered);

        // Database snapshot & document_hash remain untouched and verification stays valid
        $perizinan->refresh();
        $this->assertSame($oldSnapshot, $perizinan->snapshot_html);
        $this->assertSame($originalHash, $perizinan->document_hash);

        $this->get(route('perizinan.verify', $perizinan->qr_token))
            ->assertOk()
            ->assertViewHas('verificationState', 'valid');
    }
}
