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

class RevisiBerkasTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinas;
    private Dinas $otherDinas;
    private User $superAdmin;
    private User $bidangPaud;
    private User $adminLembaga;
    private Lembaga $lembagaPkbm;
    private JenisPerizinan $jenisPkbm;
    private SyaratPerizinan $syaratNib;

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
        ]);

        $this->otherDinas = Dinas::create([
            'nama' => 'Dinas Lain',
            'kode_surat' => '421.9/LAIN',
            'kabupaten' => 'Bandung',
        ]);

        $this->superAdmin = User::factory()->create(['dinas_id' => $this->dinas->id, 'is_active' => true]);
        $this->superAdmin->assignRole('super_admin');

        $this->bidangPaud = User::factory()->create(['dinas_id' => $this->dinas->id, 'is_active' => true]);
        $this->bidangPaud->assignRole('bidang_paud');

        $this->lembagaPkbm = Lembaga::create([
            'dinas_id' => $this->dinas->id,
            'nama_lembaga' => 'PKBM REVISI',
            'npsn' => 'P5555555',
            'jenjang' => 'PKBM',
            'alamat' => 'Jl. Revisi No. 1',
        ]);

        $this->adminLembaga = User::factory()->create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'is_active' => true,
        ]);
        $this->adminLembaga->assignRole('admin_lembaga');

        $this->jenisPkbm = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Daftar Ulang PKBM',
            'kode' => 'PKBM-REV',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'is_active' => true,
        ]);

        $this->syaratNib = SyaratPerizinan::create([
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'nama_dokumen' => 'NIB Lembaga',
            'is_required' => true,
        ]);
    }

    public function test_super_admin_can_flag_document_revision_and_transition_to_perbaikan(): void
    {
        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::DIAJUKAN->value,
        ]);

        $dokumen = Dokumen::create([
            'perizinan_id' => $perizinan->id,
            'syarat_perizinan_id' => $this->syaratNib->id,
            'nama_file' => 'nib_buram.pdf',
            'path' => 'perizinan/' . $perizinan->id . '/nib_buram.pdf',
        ]);

        // Show page renders Revisi Berkas UI controls
        $this->actingAs($this->superAdmin)
            ->get(route('super_admin.perizinan.show', $perizinan))
            ->assertOk()
            ->assertSee('Unggah / Revisi Berkas')
            ->assertSee('NIB Lembaga');

        // Flagging revision requires a note
        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.perizinan.dokumen.review', [$perizinan, $dokumen]), [
                'verification_status' => 'revision',
                'revision_note' => '',
            ])
            ->assertSessionHasErrors('revision_note');

        // Flag revision and automatically move status to perbaikan
        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.perizinan.dokumen.review', [$perizinan, $dokumen]), [
                'verification_status' => 'revision',
                'revision_note' => 'Scan NIB terpotong di bagian bawah.',
                'send_to_revision' => '1',
            ])
            ->assertRedirect();

        $dokumen->refresh();
        $perizinan->refresh();

        $this->assertEquals('revision', $dokumen->verification_status);
        $this->assertEquals('Scan NIB terpotong di bagian bawah.', $dokumen->revision_note);
        $this->assertEquals($this->superAdmin->id, $dokumen->reviewed_by);
        $this->assertEquals(PerizinanStatus::PERBAIKAN->value, $perizinan->status);

        // Admin Lembaga sees the specific document revision note on show & edit
        $this->actingAs($this->adminLembaga)
            ->get(route('admin_lembaga.perizinan.show', $perizinan))
            ->assertOk()
            ->assertSee('Perlu Revisi')
            ->assertSee('Scan NIB terpotong di bagian bawah.');

        // When Admin Lembaga uploads replacement file, revision status resets to pending
        Storage::fake('public');
        $newFile = UploadedFile::fake()->create('nib_jelas.pdf', 120, 'application/pdf');
        $this->actingAs($this->adminLembaga)
            ->postJson(route('admin_lembaga.perizinan.upload_dokumen', $perizinan), [
                'syarat_id' => $this->syaratNib->id,
                'file' => $newFile,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $latestDoc = $perizinan->dokumens()->where('syarat_perizinan_id', $this->syaratNib->id)->first();
        $this->assertNotNull($latestDoc);
        $this->assertEquals('pending', $latestDoc->verification_status);
        $this->assertNull($latestDoc->revision_note);
    }

    public function test_super_admin_can_replace_dokumen_directly_even_on_completed_perizinan(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('perizinan/99/old_nib.pdf', 'old');

        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::SELESAI->value,
            'nomor_surat' => '001/DISDIK/2026',
            'pdf_path' => 'issued_pdfs/2026/locked.pdf',
            'document_hash' => hash('sha256', 'immutable-release'),
        ]);

        $dokumen = Dokumen::create([
            'perizinan_id' => $perizinan->id,
            'syarat_perizinan_id' => $this->syaratNib->id,
            'nama_file' => 'old_nib.pdf',
            'path' => 'perizinan/99/old_nib.pdf',
        ]);

        $replacement = UploadedFile::fake()->create('nib_revisi_final.pdf', 200, 'application/pdf');

        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.perizinan.dokumen.upload', $perizinan), [
                'dokumen_id' => $dokumen->id,
                'file' => $replacement,
                'revision_note' => 'Diganti oleh verifikator sesuai arsip terbaru.',
            ])
            ->assertRedirect();

        $dokumen->refresh();
        $perizinan->refresh();

        Storage::disk('public')->assertMissing('perizinan/99/old_nib.pdf');
        Storage::disk('public')->assertExists($dokumen->path);
        $this->assertEquals('nib_revisi_final.pdf', $dokumen->nama_file);
        $this->assertEquals('approved', $dokumen->verification_status);
        $this->assertEquals('Diganti oleh verifikator sesuai arsip terbaru.', $dokumen->revision_note);

        // Certificate release snapshot & hash remain untouched
        $this->assertEquals('issued_pdfs/2026/locked.pdf', $perizinan->pdf_path);
        $this->assertEquals(hash('sha256', 'immutable-release'), $perizinan->document_hash);
    }

    public function test_unauthorized_bidang_cannot_review_or_replace_other_bidang_dokumen(): void
    {
        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::DIAJUKAN->value,
        ]);

        $dokumen = Dokumen::create([
            'perizinan_id' => $perizinan->id,
            'syarat_perizinan_id' => $this->syaratNib->id,
            'nama_file' => 'nib.pdf',
            'path' => 'perizinan/1/nib.pdf',
        ]);

        $this->actingAs($this->bidangPaud)
            ->post(route('super_admin.perizinan.dokumen.review', [$perizinan, $dokumen]), [
                'verification_status' => 'approved',
            ])
            ->assertForbidden();

        Storage::fake('public');
        $this->actingAs($this->bidangPaud)
            ->post(route('super_admin.perizinan.dokumen.upload', $perizinan), [
                'dokumen_id' => $dokumen->id,
                'file' => UploadedFile::fake()->create('hack.pdf', 10, 'application/pdf'),
            ])
            ->assertForbidden();
    }
}
