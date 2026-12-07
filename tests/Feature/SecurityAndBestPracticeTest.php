<?php

namespace Tests\Feature;

use App\Enums\PerizinanStatus;
use App\Models\Dinas;
use App\Models\JenisPerizinan;
use App\Models\Lembaga;
use App\Models\Perizinan;
use App\Models\User;
use App\Services\DocxTemplateService;
use App\Services\PerizinanWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SecurityAndBestPracticeTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinas;
    private Dinas $otherDinas;
    private Lembaga $lembagaPkbm;
    private Lembaga $lembagaOther;
    private JenisPerizinan $jenisPerizinan;
    private User $superAdmin;
    private User $bidangDikmas;
    private User $bidangPaud;
    private User $adminLembaga;
    private User $otherAdminLembaga;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super_admin', 'bidang_dikmas', 'bidang_paud', 'admin_lembaga'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->dinas = Dinas::create([
            'nama' => 'Dinas Pendidikan Garut',
            'kode_surat' => '421.9/DISDIK',
            'kabupaten' => 'Garut',
            'pimpinan_nama' => 'Dr. Pimpinan',
            'pimpinan_jabatan' => 'KEPALA DINAS',
            'pimpinan_nip' => '197001011990011001',
        ]);

        $this->otherDinas = Dinas::create([
            'nama' => 'Dinas Pendidikan Lain',
            'kode_surat' => '421.9/LAIN',
            'kabupaten' => 'Tasikmalaya',
        ]);

        $this->lembagaPkbm = Lembaga::create([
            'dinas_id' => $this->dinas->id,
            'nama_lembaga' => 'PKBM A',
            'npsn' => 'P1000001',
            'jenjang' => 'PKBM',
            'alamat' => 'Jl. A No. 1',
        ]);

        $this->lembagaOther = Lembaga::create([
            'dinas_id' => $this->dinas->id,
            'nama_lembaga' => 'PKBM B',
            'npsn' => 'P1000002',
            'jenjang' => 'PKBM',
            'alamat' => 'Jl. B No. 2',
        ]);

        $this->jenisPerizinan = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Izin Operasional PKBM',
            'kode' => 'PKBM',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'template_html' => '<p>[NOMOR_SURAT] [TANGGAL_TERBIT] [PIMPINAN_NAMA] [DATA:KETUA]</p>',
            'form_config' => [
                ['name' => 'ketua', 'label' => 'Nama Ketua', 'type' => 'text', 'required' => '1'],
            ],
            'is_active' => true,
        ]);

        $this->superAdmin = User::factory()->create(['dinas_id' => $this->dinas->id, 'is_active' => true]);
        $this->superAdmin->assignRole('super_admin');

        $this->bidangDikmas = User::factory()->create(['dinas_id' => $this->dinas->id, 'is_active' => true]);
        $this->bidangDikmas->assignRole('bidang_dikmas');

        $this->bidangPaud = User::factory()->create(['dinas_id' => $this->dinas->id, 'is_active' => true]);
        $this->bidangPaud->assignRole('bidang_paud');

        $this->adminLembaga = User::factory()->create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'is_active' => true,
        ]);
        $this->adminLembaga->assignRole('admin_lembaga');

        $this->otherAdminLembaga = User::factory()->create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaOther->id,
            'is_active' => true,
        ]);
        $this->otherAdminLembaga->assignRole('admin_lembaga');
    }

    public function test_discussion_store_enforces_perizinan_view_policy(): void
    {
        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPerizinan->id,
            'status' => PerizinanStatus::DIAJUKAN->value,
        ]);

        $this->actingAs($this->otherAdminLembaga)
            ->post(route('admin_lembaga.perizinan.discussion.store', $perizinan), [
                'message' => 'Unauthorized comment',
            ])
            ->assertForbidden();

        $this->actingAs($this->bidangPaud)
            ->post(route('super_admin.perizinan.discussion.store', $perizinan), [
                'message' => 'Wrong bidang comment',
            ])
            ->assertForbidden();

        $this->actingAs($this->adminLembaga)
            ->post(route('admin_lembaga.perizinan.discussion.store', $perizinan), [
                'message' => 'Authorized owner comment',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('perizinan_discussions', [
            'perizinan_id' => $perizinan->id,
            'user_id' => $this->adminLembaga->id,
            'message' => 'Authorized owner comment',
        ]);
    }

    public function test_bidang_role_cannot_access_super_admin_only_routes_or_escalate_privileges(): void
    {
        $this->actingAs($this->bidangDikmas)
            ->get(route('super_admin.settings.index'))
            ->assertForbidden();

        $this->actingAs($this->bidangDikmas)
            ->get(route('super_admin.lembaga.index'))
            ->assertForbidden();

        $this->actingAs($this->bidangDikmas)
            ->get(route('super_admin.jenis_perizinan.index'))
            ->assertForbidden();

        $this->actingAs($this->bidangDikmas)
            ->post(route('super_admin.users.store'), [
                'name' => 'Rogue Admin',
                'email' => 'rogue@example.com',
                'password' => 'password123',
                'role' => 'super_admin',
            ])
            ->assertForbidden();

        $this->actingAs($this->bidangDikmas)
            ->delete(route('super_admin.users.destroy', $this->superAdmin))
            ->assertForbidden();
    }

    public function test_cross_dinas_isolation_for_users_and_jenis_perizinan(): void
    {
        $otherUser = User::factory()->create(['dinas_id' => $this->otherDinas->id, 'is_active' => true]);
        $otherJp = JenisPerizinan::create([
            'dinas_id' => $this->otherDinas->id,
            'nama' => 'Izin Dinas Lain',
            'masa_berlaku_nilai' => 1,
            'masa_berlaku_unit' => 'Tahun',
        ]);

        $this->actingAs($this->superAdmin)
            ->delete(route('super_admin.users.destroy', $otherUser))
            ->assertForbidden();

        $this->actingAs($this->superAdmin)
            ->delete(route('super_admin.jenis_perizinan.destroy', $otherJp))
            ->assertForbidden();
    }

    public function test_verification_download_serves_permanent_pdf_from_local_disk_and_release_stays_immutable(): void
    {
        Storage::fake('local');

        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPerizinan->id,
            'status' => PerizinanStatus::DIAJUKAN->value,
            'perizinan_data' => ['ketua' => 'Budi Santoso'],
        ]);

        $this->actingAs($this->superAdmin);
        $workflow = app(PerizinanWorkflowService::class);
        $workflow->transitionTo($perizinan, PerizinanStatus::DISETUJUI, 'OK');

        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.perizinan.release', $perizinan), [
                'nomor_surat' => '001/421.9/DISDIK/2026',
                'tanggal_terbit' => '2026-12-01',
                'pimpinan_nama' => 'Dr. Pimpinan',
                'pimpinan_jabatan' => 'KEPALA DINAS',
            ])
            ->assertRedirect(route('super_admin.penerbitan.riwayat'));

        $perizinan->refresh();
        $this->assertEquals(PerizinanStatus::SIAP_DIAMBIL->value, $perizinan->status);
        Storage::disk('local')->assertExists($perizinan->pdf_path);

        // Verification download must succeed from local disk (storage/app/private)
        $this->get(route('perizinan.verify.download', $perizinan->document_hash))
            ->assertOk();

        // Attempting to re-release must be blocked and nomor_surat remains unchanged
        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.perizinan.release', $perizinan), [
                'nomor_surat' => '999/TAMPERED/2026',
                'tanggal_terbit' => '2026-12-02',
                'pimpinan_nama' => 'Penipu',
                'pimpinan_jabatan' => 'PALSU',
            ])
            ->assertSessionHas('warning');

        $perizinan->refresh();
        $this->assertEquals('001/421.9/DISDIK/2026', $perizinan->nomor_surat);

        // GET finalisasi tidak diperbolehkan (harus POST + CSRF)
        $this->actingAs($this->superAdmin)
            ->get(route('super_admin.penerbitan.finalisasi', $perizinan))
            ->assertStatus(405);

        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.penerbitan.finalisasi', $perizinan))
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_docx_template_upload_and_population_work_with_current_schema(): void
    {
        Storage::fake('public');

        $phpWord = new PhpWord();
        $section = $phpWord->addSection();
        $section->addText('Nomor: ${NOMOR_SURAT}');
        $section->addText('Ketua: ${DATA:KETUA}');
        $section->addText('Pimpinan: ${PIMPINAN_NAMA}');
        $section->addText('Masa: ${MASA_BERLAKU}');
        $section->addText('${QR_CODE}');

        $docxPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_template_' . uniqid() . '.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($docxPath);

        $uploadedDocx = new UploadedFile($docxPath, 'template.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);

        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.jenis_perizinan.template.update', $this->jenisPerizinan), [
                'template_html' => '<p>[NOMOR_SURAT] [TANGGAL_TERBIT] [PIMPINAN_NAMA]</p>',
                'template_word' => $uploadedDocx,
                'paper_size' => 'F4',
                'orientation' => 'portrait',
            ])
            ->assertRedirect(route('super_admin.jenis_perizinan.index'));

        @unlink($docxPath);

        $this->jenisPerizinan->refresh();
        $this->assertNotNull($this->jenisPerizinan->template_word_path);
        Storage::disk('public')->assertExists($this->jenisPerizinan->template_word_path);

        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPerizinan->id,
            'status' => PerizinanStatus::DISETUJUI->value,
            'nomor_surat' => '010/421.9/DISDIK/2026',
            'tanggal_terbit' => now(),
            'qr_token' => 'qr-test-token-docx-001',
            'perizinan_data' => ['ketua' => 'Siti Aminah'],
        ]);

        $service = app(DocxTemplateService::class);
        $fullPath = Storage::disk('public')->path($this->jenisPerizinan->template_word_path);
        $result = $service->populate($perizinan, $fullPath);
        $outPath = $service->makeTempFilePath('populated_', 'docx');
        $result['processor']->saveAs($outPath);

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($outPath) === true);
        $xml = $zip->getFromName('word/document.xml');
        $mediaPngBytes = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (is_string($name) && str_starts_with($name, 'word/media/') && str_ends_with($name, '.png')) {
                $mediaPngBytes = $zip->getFromIndex($i);
                break;
            }
        }
        $zip->close();
        @unlink($outPath);
        foreach ($result['tempFiles'] as $tf) {
            @unlink($tf);
        }

        $this->assertStringContainsString('010/421.9/DISDIK/2026', $xml);
        $this->assertStringContainsString('Siti Aminah', $xml);
        $this->assertStringContainsString('Dr. Pimpinan', $xml);
        $this->assertStringContainsString('2 Tahun', $xml);
        $this->assertStringNotContainsString('${QR_CODE}', $xml);
        $this->assertNotNull($mediaPngBytes, 'QR Code PNG should be embedded under word/media/ even without Imagick.');
        $this->assertStringStartsWith("\x89PNG", $mediaPngBytes);
    }

    public function test_restore_db_rejects_non_sql_files(): void
    {
        $fakePhp = UploadedFile::fake()->create('exploit.php', 10, 'application/x-php');

        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.settings.restore'), [
                'db_file' => $fakePhp,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_admin_lembaga_update_data_whitelists_form_config_keys(): void
    {
        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPerizinan->id,
            'status' => PerizinanStatus::DRAFT->value,
        ]);

        $this->actingAs($this->adminLembaga)
            ->post(route('admin_lembaga.perizinan.update_data', $perizinan), [
                'data' => [
                    'ketua' => 'Ahmad Fauzi',
                    'injected_key' => 'evil_value',
                ],
            ])
            ->assertRedirect();

        $perizinan->refresh();
        $this->assertEquals(['ketua' => 'Ahmad Fauzi'], $perizinan->perizinan_data);
    }

    public function test_get_logout_is_not_allowed(): void
    {
        $this->actingAs($this->superAdmin)
            ->get('/logout')
            ->assertStatus(405);
    }

    public function test_public_qr_verify_page_renders_dynamic_dinas_lembaga_and_integrity_states(): void
    {
        $this->dinas->update(['website' => 'disdik.garutkab.go.id']);

        // 1. Issued certificate with snapshot_html & matching SHA-256 hash
        $snapshot = '<p>Sertifikat Resmi</p>';
        $validPerizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPerizinan->id,
            'status' => PerizinanStatus::SELESAI->value,
            'nomor_surat' => '100/DISDIK/2026',
            'tanggal_terbit' => now(),
            'snapshot_html' => $snapshot,
            'document_hash' => hash('sha256', $snapshot),
        ]);

        $this->get(route('perizinan.verify', $validPerizinan->qr_token))
            ->assertOk()
            ->assertSee('DOKUMEN ASLI &amp; VALID', false)
            ->assertSee($this->lembagaPkbm->nama_lembaga)
            ->assertSee($this->dinas->nama)
            ->assertSee('https://disdik.garutkab.go.id');

        // 2. Approved (not yet issued) certificate with null tanggal_terbit renders pending without 500 error
        $pendingPerizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPerizinan->id,
            'status' => PerizinanStatus::DISETUJUI->value,
            'nomor_surat' => '101/DISDIK/2026',
            'tanggal_terbit' => null,
        ]);

        $this->get(route('perizinan.verify', $pendingPerizinan->qr_token))
            ->assertOk()
            ->assertSee('DOKUMEN DALAM PROSES')
            ->assertSee($this->lembagaPkbm->nama_lembaga);

        // 3. Tampered snapshot_html triggers integrity warning
        $tamperedPerizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPerizinan->id,
            'status' => PerizinanStatus::SELESAI->value,
            'nomor_surat' => '102/DISDIK/2026',
            'tanggal_terbit' => now(),
            'snapshot_html' => '<p>Diubah diam-diam</p>',
            'document_hash' => hash('sha256', '<p>Asli</p>'),
        ]);

        $this->get(route('perizinan.verify', $tamperedPerizinan->qr_token))
            ->assertOk()
            ->assertSee('TERINDIKASI MODIFIKASI');
    }
}
