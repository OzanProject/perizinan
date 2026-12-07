<?php

namespace Tests\Feature;

use App\Enums\PerizinanStatus;
use App\Models\Dinas;
use App\Models\Dokumen;
use App\Models\JenisPerizinan;
use App\Models\Lembaga;
use App\Models\Perizinan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CancelApprovalTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinas;
    private Lembaga $lembagaPkbm;
    private Lembaga $lembagaPaud;
    private JenisPerizinan $jenisPerizinan;
    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super_admin', 'bidang_dikmas', 'bidang_paud', 'admin_lembaga'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->dinas = Dinas::create([
            'nama' => 'Dinas Pendidikan Kabupaten Garut',
            'kode_surat' => '421.9/DISDIK',
            'kabupaten' => 'Garut',
        ]);

        $this->lembagaPkbm = Lembaga::create([
            'dinas_id' => $this->dinas->id,
            'nama_lembaga' => 'PKBM Harapan Bangsa',
            'npsn' => 'P2960001',
            'jenjang' => 'PKBM',
            'alamat' => 'Jl. Merdeka No. 1',
        ]);

        $this->lembagaPaud = Lembaga::create([
            'dinas_id' => $this->dinas->id,
            'nama_lembaga' => 'PAUD Tunas Harapan',
            'npsn' => '69900001',
            'jenjang' => 'PAUD',
            'alamat' => 'Jl. Melati No. 2',
        ]);

        $this->jenisPerizinan = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Izin Operasional PKBM',
            'kode' => 'PKBM',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'is_active' => true,
        ]);

        $this->superAdmin = User::factory()->create([
            'dinas_id' => $this->dinas->id,
            'is_active' => true,
        ]);
        $this->superAdmin->assignRole('super_admin');
    }

    public function test_super_admin_can_cancel_approved_perizinan_back_to_diajukan(): void
    {
        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPerizinan->id,
            'status' => PerizinanStatus::DIAJUKAN->value,
        ]);

        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.perizinan.approve', $perizinan))
            ->assertRedirect();

        $perizinan->refresh();
        $oldNomor = $perizinan->nomor_surat;
        $this->assertEquals(PerizinanStatus::DISETUJUI->value, $perizinan->status);
        $this->assertNotNull($oldNomor);
        $this->assertNotNull($perizinan->approved_at);

        $response = $this->actingAs($this->superAdmin)
            ->post(route('super_admin.perizinan.cancel_approval', $perizinan), [
                'target_status' => 'diajukan',
                'catatan' => 'Kekeliruan klik setujui oleh verifikator',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $perizinan->refresh();
        $this->assertEquals(PerizinanStatus::DIAJUKAN->value, $perizinan->status);
        $this->assertNull($perizinan->nomor_surat);
        $this->assertNull($perizinan->approved_at);
        $this->assertEquals('Kekeliruan klik setujui oleh verifikator', $perizinan->catatan_verifikator);

        $this->assertDatabaseHas('status_logs', [
            'perizinan_id' => $perizinan->id,
            'from_status' => PerizinanStatus::DISETUJUI->value,
            'to_status' => PerizinanStatus::DIAJUKAN->value,
            'changed_by' => $this->superAdmin->id,
        ]);

        $cancelLog = $perizinan->statusLogs()->latest('id')->first();
        $this->assertStringContainsString($oldNomor, $cancelLog->catatan);
    }

    public function test_super_admin_can_cancel_approved_perizinan_directly_to_perbaikan(): void
    {
        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPerizinan->id,
            'status' => PerizinanStatus::DIAJUKAN->value,
        ]);

        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.perizinan.approve', $perizinan));

        $response = $this->actingAs($this->superAdmin)
            ->post(route('super_admin.perizinan.cancel_approval', $perizinan), [
                'target_status' => 'perbaikan',
                'catatan' => 'Scan SK yayasan kurang jelas, mohon unggah ulang',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $perizinan->refresh();
        $this->assertEquals(PerizinanStatus::PERBAIKAN->value, $perizinan->status);
        $this->assertNull($perizinan->nomor_surat);
        $this->assertNull($perizinan->approved_at);

        $adminLembaga = User::factory()->create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'is_active' => true,
        ]);
        $adminLembaga->assignRole('admin_lembaga');

        $this->assertTrue($adminLembaga->can('update', $perizinan));
    }

    public function test_nomor_surat_does_not_collide_after_approval_cancellation(): void
    {
        $p1 = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPerizinan->id,
            'status' => PerizinanStatus::DIAJUKAN->value,
        ]);

        $p2 = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPerizinan->id,
            'status' => PerizinanStatus::DIAJUKAN->value,
        ]);

        $this->actingAs($this->superAdmin)->post(route('super_admin.perizinan.approve', $p1));
        $this->actingAs($this->superAdmin)->post(route('super_admin.perizinan.approve', $p2));

        $p1->refresh();
        $p2->refresh();

        $year = now()->year;
        $this->assertEquals("001/421.9/DISDIK/{$year}", $p1->nomor_surat);
        $this->assertEquals("002/421.9/DISDIK/{$year}", $p2->nomor_surat);

        // Cancel p1, then re-approve p1 — should get 003, not duplicate 002
        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.perizinan.cancel_approval', $p1), [
                'target_status' => 'diajukan',
                'catatan' => 'Salah klik setujui',
            ]);

        $this->actingAs($this->superAdmin)->post(route('super_admin.perizinan.approve', $p1));
        $p1->refresh();

        $this->assertEquals("003/421.9/DISDIK/{$year}", $p1->nomor_surat);
    }

    public function test_cannot_cancel_approval_when_status_is_not_disetujui(): void
    {
        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPerizinan->id,
            'status' => PerizinanStatus::SIAP_DIAMBIL->value,
            'nomor_surat' => '001/421.9/DISDIK/2026',
            'snapshot_html' => '<p>Locked</p>',
            'document_hash' => hash('sha256', '<p>Locked</p>'),
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->post(route('super_admin.perizinan.cancel_approval', $perizinan), [
                'target_status' => 'diajukan',
                'catatan' => 'Mencoba batalkan yang sudah siap diambil',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('warning');

        $perizinan->refresh();
        $this->assertEquals(PerizinanStatus::SIAP_DIAMBIL->value, $perizinan->status);
        $this->assertEquals('001/421.9/DISDIK/2026', $perizinan->nomor_surat);
    }

    public function test_bidang_role_cannot_cancel_approval_of_other_bidang(): void
    {
        $bidangPaud = User::factory()->create([
            'dinas_id' => $this->dinas->id,
            'is_active' => true,
        ]);
        $bidangPaud->assignRole('bidang_paud');

        $perizinanPkbm = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPerizinan->id,
            'status' => PerizinanStatus::DISETUJUI->value,
            'nomor_surat' => '001/421.9/DISDIK/2026',
            'approved_at' => now(),
        ]);

        $this->actingAs($bidangPaud)
            ->post(route('super_admin.perizinan.cancel_approval', $perizinanPkbm), [
                'target_status' => 'diajukan',
                'catatan' => 'Tidak berhak',
            ])
            ->assertForbidden();

        $perizinanPaud = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPaud->id,
            'jenis_perizinan_id' => $this->jenisPerizinan->id,
            'status' => PerizinanStatus::DISETUJUI->value,
            'nomor_surat' => '002/421.9/DISDIK/2026',
            'approved_at' => now(),
        ]);

        $this->actingAs($bidangPaud)
            ->post(route('super_admin.perizinan.cancel_approval', $perizinanPaud), [
                'target_status' => 'diajukan',
                'catatan' => 'Salah verifikasi oleh seksi PAUD',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_cancel_approval_requires_catatan_and_valid_target_status(): void
    {
        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPerizinan->id,
            'status' => PerizinanStatus::DISETUJUI->value,
            'approved_at' => now(),
        ]);

        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.perizinan.cancel_approval', $perizinan), [
                'target_status' => 'draft',
                'catatan' => '',
            ])
            ->assertSessionHasErrors(['target_status', 'catatan']);
    }

    public function test_finalisasi_supports_cancel_approval_immutable_lock_and_whitelisted_perizinan_data_save(): void
    {
        Storage::fake('local');

        $this->jenisPerizinan->update([
            'form_config' => [
                ['name' => 'nama_pimpinan', 'label' => 'Nama Pimpinan', 'type' => 'text', 'required' => true],
            ],
            'template_html' => '<p>Nomor: [NOMOR_SURAT] | Pimpinan Lembaga: [DATA:NAMA_PIMPINAN] | Tgl: [TANGGAL_TERBIT] | Kadis: [PIMPINAN_NAMA]</p>',
        ]);

        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPerizinan->id,
            'status' => PerizinanStatus::DISETUJUI->value,
            'nomor_surat' => '050/421.9/DISDIK/2026',
            'approved_at' => now(),
            'perizinan_data' => ['nama_pimpinan' => 'Typo Lama'],
        ]);

        // 1. On DISETUJUI, finalisasi shows both Konfirmasi & Terbitkan AND Batalkan Persetujuan / Minta Perbaikan
        $this->actingAs($this->superAdmin)
            ->get(route('super_admin.perizinan.finalisasi', $perizinan))
            ->assertOk()
            ->assertSee('Konfirmasi &amp; Terbitkan', false)
            ->assertSee('Batalkan Persetujuan / Minta Perbaikan');

        // 2. Release saves whitelisted perizinan_data edits into DB & frozen snapshot_html (ignoring unwhitelisted keys)
        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.perizinan.release', $perizinan), [
                'nomor_surat' => '050/421.9/DISDIK/2026',
                'tanggal_terbit' => now()->format('Y-m-d'),
                'pimpinan_nama' => 'Dr. Kadis Garut',
                'pimpinan_jabatan' => 'Kepala Dinas',
                'perizinan_data' => [
                    'nama_pimpinan' => 'Nama Benar',
                    'injected_key' => 'evil',
                ],
            ])
            ->assertRedirect(route('super_admin.penerbitan.riwayat'))
            ->assertSessionHas('success');

        $perizinan->refresh();
        $this->assertEquals(PerizinanStatus::SIAP_DIAMBIL->value, $perizinan->status);
        $this->assertEquals('Nama Benar', $perizinan->perizinan_data['nama_pimpinan'] ?? null);
        $this->assertArrayNotHasKey('injected_key', $perizinan->perizinan_data ?? []);
        $this->assertStringContainsString('Nama Benar', $perizinan->snapshot_html);

        // 3. Once SIAP_DIAMBIL / SELESAI, finalisasi renders locked immutable view without Konfirmasi & Terbitkan
        $this->actingAs($this->superAdmin)
            ->get(route('super_admin.perizinan.finalisasi', $perizinan))
            ->assertOk()
            ->assertSee('Sertifikat Sudah Diterbitkan (Terkunci / Immutable)')
            ->assertDontSee('Konfirmasi &amp; Terbitkan', false);
    }

    public function test_verifier_sees_revision_warning_before_approve_and_can_update_perbaikan_note(): void
    {
        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPerizinan->id,
            'status' => PerizinanStatus::DIAJUKAN->value,
        ]);

        Dokumen::create([
            'perizinan_id' => $perizinan->id,
            'nama_file' => 'akta_buram.pdf',
            'path' => 'perizinan/1/akta_buram.pdf',
            'verification_status' => 'revision',
            'revision_note' => 'Halaman tanda tangan terpotong',
        ]);

        // Show page renders warning checkbox inside approval modal
        $this->actingAs($this->superAdmin)
            ->get(route('super_admin.perizinan.show', $perizinan))
            ->assertOk()
            ->assertSee('confirmApproveWithRevision')
            ->assertSee('Halaman tanda tangan terpotong');

        // Move to PERBAIKAN, then verify policy permits updating catatan perbaikan again
        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.perizinan.revision', $perizinan), [
                'catatan' => 'Catatan awal perbaikan',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.perizinan.revision', $perizinan), [
                'catatan' => 'Catatan perbaikan diperbarui',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $perizinan->refresh();
        $this->assertEquals('Catatan perbaikan diperbarui', $perizinan->catatan_verifikator);
    }
}
