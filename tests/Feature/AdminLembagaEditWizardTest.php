<?php

namespace Tests\Feature;

use App\Enums\PerizinanStatus;
use App\Models\Dinas;
use App\Models\Dokumen;
use App\Models\JenisPerizinan;
use App\Models\Lembaga;
use App\Models\Perizinan;
use App\Models\SyaratPerizinan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminLembagaEditWizardTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinas;
    private Lembaga $lembaga;
    private User $adminLembaga;
    private JenisPerizinan $jenisA;
    private JenisPerizinan $jenisB;
    private SyaratPerizinan $syaratWajibA;
    private SyaratPerizinan $syaratOpsionalA;
    private SyaratPerizinan $syaratLainB;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin_lembaga', 'guard_name' => 'web']);

        $this->dinas = Dinas::create([
            'nama' => 'Dinas Pendidikan Garut',
            'kode_surat' => '421.9/DISDIK',
            'kabupaten' => 'Garut',
            'pimpinan_nama' => 'Dr. Pimpinan',
            'pimpinan_jabatan' => 'KEPALA DINAS',
        ]);

        $this->lembaga = Lembaga::create([
            'dinas_id' => $this->dinas->id,
            'nama_lembaga' => 'PKBM HARAPAN BANGSA',
            'npsn' => 'P2222222',
            'jenjang' => 'PKBM',
            'kecamatan' => 'Garut Kota',
            'alamat' => 'Jl. Raya 2',
        ]);

        $this->adminLembaga = User::factory()->create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'name' => 'Admin PKBM',
            'is_active' => true,
        ]);
        $this->adminLembaga->assignRole('admin_lembaga');

        $this->jenisA = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Izin Operasional PKBM',
            'kode' => 'PKBM',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'form_config' => [
                ['name' => 'nama_ketua', 'label' => 'Nama Ketua', 'type' => 'text', 'required' => '1', 'help_text' => 'Isi huruf kapital'],
            ],
            'is_active' => true,
        ]);

        $this->jenisB = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Izin Operasional LKP',
            'kode' => 'LKP',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'is_active' => true,
        ]);

        $this->syaratWajibA = SyaratPerizinan::create([
            'jenis_perizinan_id' => $this->jenisA->id,
            'nama_dokumen' => 'SK Pendirian Wajib',
            'is_required' => true,
        ]);

        $this->syaratOpsionalA = SyaratPerizinan::create([
            'jenis_perizinan_id' => $this->jenisA->id,
            'nama_dokumen' => 'Dokumen Pendukung Opsional',
            'is_required' => false,
        ]);

        $this->syaratLainB = SyaratPerizinan::create([
            'jenis_perizinan_id' => $this->jenisB->id,
            'nama_dokumen' => 'Syarat Milik Jenis Lain',
            'is_required' => true,
        ]);
    }

    public function test_edit_page_has_single_wizard_function_no_broken_alpine_class_and_shows_revision_banner(): void
    {
        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'jenis_perizinan_id' => $this->jenisA->id,
            'status' => PerizinanStatus::PERBAIKAN->value,
            'catatan_verifikator' => 'Mohon perbaiki scan SK Pendirian agar tidak buram.',
            'perizinan_data' => ['nama_ketua' => 'BUDI SANTOSO'],
        ]);

        Dokumen::create([
            'perizinan_id' => $perizinan->id,
            'syarat_perizinan_id' => $this->syaratWajibA->id,
            'nama_file' => 'sk_lama.pdf',
            'path' => 'perizinan/1/sk_lama.pdf',
            'verification_status' => 'revision',
            'revision_note' => 'Halaman 2 terpotong',
        ]);

        $response = $this->actingAs($this->adminLembaga)
            ->get(route('admin_lembaga.perizinan.edit', ['perizinan' => $perizinan->id, 'step' => 2]));

        $response->assertOk();
        $html = $response->getContent();

        $this->assertSame(1, substr_count($html, 'function wizard(initialStep)'), 'wizard() must be defined exactly once');
        $this->assertStringNotContainsString(':class="btn-', $html, 'Broken Alpine :class expression must not exist');
        $response->assertSee('Mohon perbaiki scan SK Pendirian agar tidak buram.');
        $response->assertSee('Halaman 2 terpotong');
        $response->assertSee('Unggah Revisi');

        // Step 3 blocked while revision doc exists
        $this->actingAs($this->adminLembaga)
            ->get(route('admin_lembaga.perizinan.edit', ['perizinan' => $perizinan->id, 'step' => 3]))
            ->assertRedirect(route('admin_lembaga.perizinan.edit', ['perizinan' => $perizinan->id, 'step' => 2]))
            ->assertSessionHas('error');
    }

    public function test_upload_enforces_syarat_ownership_and_submit_blocks_missing_or_unrevised_docs(): void
    {
        Storage::fake('public');

        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'jenis_perizinan_id' => $this->jenisA->id,
            'status' => PerizinanStatus::DRAFT->value,
            'perizinan_data' => ['nama_ketua' => 'BUDI SANTOSO'],
        ]);

        // Submit blocked when required document is missing
        $this->actingAs($this->adminLembaga)
            ->post(route('admin_lembaga.perizinan.submit', $perizinan))
            ->assertRedirect(route('admin_lembaga.perizinan.edit', ['perizinan' => $perizinan->id, 'step' => 2]))
            ->assertSessionHas('error');

        // Upload rejects syarat_id from a different JenisPerizinan
        $pdfFile = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
        $this->actingAs($this->adminLembaga)
            ->postJson(route('admin_lembaga.perizinan.upload_dokumen', $perizinan), [
                'syarat_id' => $this->syaratLainB->id,
                'file' => $pdfFile,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('syarat_id');

        // Upload valid required document succeeds
        $validPdf = UploadedFile::fake()->create('sk_pendirian.pdf', 120, 'application/pdf');
        $this->actingAs($this->adminLembaga)
            ->postJson(route('admin_lembaga.perizinan.upload_dokumen', $perizinan), [
                'syarat_id' => $this->syaratWajibA->id,
                'file' => $validPdf,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        // If verifier flagged this doc for revision, submit must be blocked
        $doc = $perizinan->dokumens()->first();
        $doc->update(['verification_status' => 'revision', 'revision_note' => 'Buram']);

        $this->actingAs($this->adminLembaga)
            ->post(route('admin_lembaga.perizinan.submit', $perizinan))
            ->assertRedirect(route('admin_lembaga.perizinan.edit', ['perizinan' => $perizinan->id, 'step' => 2]))
            ->assertSessionHas('error');

        // Replacing the flagged document resets status to pending -> submit now succeeds (even without optional doc)
        $replacementPdf = UploadedFile::fake()->create('sk_pendirian_revisi.pdf', 150, 'application/pdf');
        $this->actingAs($this->adminLembaga)
            ->postJson(route('admin_lembaga.perizinan.upload_dokumen', $perizinan), [
                'syarat_id' => $this->syaratWajibA->id,
                'file' => $replacementPdf,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame('pending', $doc->fresh()->verification_status);

        $this->actingAs($this->adminLembaga)
            ->post(route('admin_lembaga.perizinan.submit', $perizinan))
            ->assertRedirect(route('admin_lembaga.perizinan.index'))
            ->assertSessionHas('success');

        $this->assertSame(PerizinanStatus::DIAJUKAN->value, $perizinan->fresh()->status);
    }
}
