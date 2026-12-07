<?php

namespace Tests\Feature;

use App\Enums\PerizinanStatus;
use App\Models\CetakPreset;
use App\Models\Dinas;
use App\Models\Dokumen;
use App\Models\JenisPerizinan;
use App\Models\Jenjang;
use App\Models\Lembaga;
use App\Models\Perizinan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SuperAdminMenuBestPracticeTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinasA;
    private Dinas $dinasB;
    private User $superAdminA;
    private Lembaga $lembagaAlpha;
    private Lembaga $lembagaBeta;
    private Lembaga $lembagaOtherDinas;
    private JenisPerizinan $jenisPkbm;
    private JenisPerizinan $jenisPaud;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super_admin', 'bidang_dikmas', 'bidang_paud', 'admin_lembaga'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->dinasA = Dinas::create([
            'nama' => 'Dinas Pendidikan Garut',
            'kode_surat' => '421.9/DISDIK',
            'kabupaten' => 'Garut',
            'pimpinan_nama' => 'Dr. Pimpinan A',
            'pimpinan_jabatan' => 'KEPALA DINAS',
        ]);

        $this->dinasB = Dinas::create([
            'nama' => 'Dinas Pendidikan Lain',
            'kode_surat' => '421.9/LAIN',
            'kabupaten' => 'Bandung',
            'pimpinan_nama' => 'Dr. Pimpinan B',
            'pimpinan_jabatan' => 'KEPALA DINAS',
        ]);

        $this->superAdminA = User::factory()->create([
            'dinas_id' => $this->dinasA->id,
            'name' => 'Admin Garut',
            'is_active' => true,
        ]);
        $this->superAdminA->assignRole('super_admin');

        $this->lembagaAlpha = Lembaga::create([
            'dinas_id' => $this->dinasA->id,
            'nama_lembaga' => 'ALPHA PKBM',
            'npsn' => 'P1111111',
            'jenjang' => 'PKBM',
            'kecamatan' => 'Tarogong Kidul',
            'alamat' => 'Jl. Raya Garut 1',
        ]);

        $this->lembagaBeta = Lembaga::create([
            'dinas_id' => $this->dinasA->id,
            'nama_lembaga' => 'BETA PAUD',
            'npsn' => '22222222',
            'jenjang' => 'KB',
            'kecamatan' => 'Bungbulang',
            'alamat' => 'Jl. Selatan 2',
        ]);

        $this->lembagaOtherDinas = Lembaga::create([
            'dinas_id' => $this->dinasB->id,
            'nama_lembaga' => 'OMEGA DINAS LAIN',
            'npsn' => '99999999',
            'jenjang' => 'PKBM',
            'kecamatan' => 'Bandung Kota',
            'alamat' => 'Jl. Bandung 9',
        ]);

        $this->jenisPkbm = JenisPerizinan::create([
            'dinas_id' => $this->dinasA->id,
            'nama' => 'Izin Operasional PKBM',
            'kode' => 'PKBM-01',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'is_active' => true,
        ]);

        $this->jenisPaud = JenisPerizinan::create([
            'dinas_id' => $this->dinasA->id,
            'nama' => 'Izin Operasional PAUD',
            'kode' => 'PAUD-01',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'is_active' => true,
        ]);
    }

    public function test_perizinan_index_supports_search_jenis_filter_sorting_and_confirm_approve(): void
    {
        $p1 = Perizinan::create([
            'dinas_id' => $this->dinasA->id,
            'lembaga_id' => $this->lembagaBeta->id,
            'jenis_perizinan_id' => $this->jenisPaud->id,
            'status' => PerizinanStatus::DIAJUKAN->value,
            'nomor_surat' => '002/PAUD/2026',
        ]);

        $p2 = Perizinan::create([
            'dinas_id' => $this->dinasA->id,
            'lembaga_id' => $this->lembagaAlpha->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::DISETUJUI->value,
            'nomor_surat' => '001/PKBM/2026',
            'approved_at' => now(),
        ]);

        Perizinan::create([
            'dinas_id' => $this->dinasB->id,
            'lembaga_id' => $this->lembagaOtherDinas->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::DIAJUKAN->value,
            'nomor_surat' => '999/LAIN/2026',
        ]);

        // Sorting A-Z places ALPHA PKBM before BETA PAUD & excludes other dinas
        $res = $this->actingAs($this->superAdminA)
            ->get(route('super_admin.perizinan.index', ['sort' => 'lembaga_asc']));

        $res->assertOk();
        $res->assertSeeInOrder(['ALPHA PKBM', 'BETA PAUD']);
        $res->assertDontSee('OMEGA DINAS LAIN');
        $res->assertSee('return confirm(', false);

        // Search by nomor_surat
        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.perizinan.index', ['search' => '002/PAUD']))
            ->assertOk()
            ->assertSee('BETA PAUD')
            ->assertDontSee('ALPHA PKBM');

        // Filter by jenis_perizinan_id
        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.perizinan.index', ['jenis_perizinan_id' => $this->jenisPkbm->id]))
            ->assertOk()
            ->assertSee('ALPHA PKBM')
            ->assertDontSee('BETA PAUD');

        // Finalisasi loads CetakPreset strictly for own dinas
        CetakPreset::create([
            'dinas_id' => $this->dinasB->id,
            'nama' => 'Preset Dinas B',
            'paper_size' => 'A4',
            'orientation' => 'portrait',
            'is_active' => true,
        ]);
        $presetA = CetakPreset::create([
            'dinas_id' => $this->dinasA->id,
            'nama' => 'Preset Dinas A',
            'paper_size' => 'F4',
            'orientation' => 'landscape',
            'is_active' => true,
        ]);

        $finalisasiRes = $this->actingAs($this->superAdminA)
            ->get(route('super_admin.perizinan.finalisasi', $p2));
        $finalisasiRes->assertOk();
        $this->assertEquals($presetA->id, $finalisasiRes->viewData('activePreset')?->id);
    }

    public function test_penerbitan_antrian_riwayat_and_pusat_cetak_isolate_dinas_data(): void
    {
        Perizinan::create([
            'dinas_id' => $this->dinasA->id,
            'lembaga_id' => $this->lembagaAlpha->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::DISETUJUI->value,
            'nomor_surat' => '010/ANTRI/2026',
            'approved_at' => now(),
        ]);

        Perizinan::create([
            'dinas_id' => $this->dinasA->id,
            'lembaga_id' => $this->lembagaBeta->id,
            'jenis_perizinan_id' => $this->jenisPaud->id,
            'status' => PerizinanStatus::SIAP_DIAMBIL->value,
            'nomor_surat' => '011/SIAP/2026',
            'approved_at' => now(),
        ]);

        Perizinan::create([
            'dinas_id' => $this->dinasB->id,
            'lembaga_id' => $this->lembagaOtherDinas->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::DISETUJUI->value,
            'nomor_surat' => '888/B-ANTRI/2026',
            'approved_at' => now(),
        ]);

        Perizinan::create([
            'dinas_id' => $this->dinasB->id,
            'lembaga_id' => $this->lembagaOtherDinas->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::SIAP_DIAMBIL->value,
            'nomor_surat' => '889/B-SIAP/2026',
            'approved_at' => now(),
        ]);

        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.penerbitan.antrian'))
            ->assertOk()
            ->assertSee('ALPHA PKBM')
            ->assertDontSee('OMEGA DINAS LAIN');

        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.penerbitan.riwayat'))
            ->assertOk()
            ->assertSee('BETA PAUD')
            ->assertDontSee('OMEGA DINAS LAIN');

        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.penerbitan.pusat_cetak', ['search' => '011/SIAP']))
            ->assertOk()
            ->assertSee('BETA PAUD')
            ->assertDontSee('ALPHA PKBM')
            ->assertDontSee('OMEGA DINAS LAIN');
    }

    public function test_lembaga_and_users_filtering_sorting_and_mass_assignment_protection(): void
    {
        // Lembaga A-Z, jenjang filter
        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.lembaga.index', ['sort' => 'az']))
            ->assertOk()
            ->assertSeeInOrder(['ALPHA PKBM', 'BETA PAUD']);

        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.lembaga.index', ['jenjang' => 'KB']))
            ->assertOk()
            ->assertSee('BETA PAUD')
            ->assertDontSee('ALPHA PKBM');

        // Store Lembaga ignores spoofed dinas_id
        $this->actingAs($this->superAdminA)
            ->post(route('super_admin.lembaga.store'), [
                'dinas_id' => $this->dinasB->id,
                'nama_lembaga' => 'GAMMA LKP',
                'jenjang' => 'LKP',
                'npsn' => '33333333',
                'kecamatan' => 'Garut Kota',
                'alamat' => 'Jl. Kota 3',
            ])
            ->assertRedirect(route('super_admin.lembaga.index'));

        $this->assertDatabaseHas('lembagas', [
            'npsn' => '33333333',
            'dinas_id' => $this->dinasA->id,
        ]);

        // Users index with A-Z sorting & multi-tenant check
        $userZ = User::factory()->create(['dinas_id' => $this->dinasA->id, 'name' => 'Zulfa Officer', 'is_active' => true]);
        $userZ->assignRole('bidang_dikmas');

        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.users.index', ['sort' => 'az']))
            ->assertOk()
            ->assertSeeInOrder(['Admin Garut', 'Zulfa Officer']);
    }

    public function test_all_super_admin_menu_pages_and_jenjang_delete_guard(): void
    {
        $jenjangUsed = Jenjang::create(['nama' => 'PKBM', 'seksi' => 'dikmas', 'is_active' => true]);
        $jenjangUnused = Jenjang::create(['nama' => 'TPA', 'seksi' => 'paud', 'is_active' => true]);

        foreach ([
            'super_admin.dashboard',
            'super_admin.perizinan.index',
            'super_admin.lembaga.index',
            'super_admin.jenis_perizinan.index',
            'super_admin.jenjang.index',
            'super_admin.penerbitan.antrian',
            'super_admin.penerbitan.pusat_cetak',
            'super_admin.penerbitan.riwayat',
            'super_admin.laporan.index',
            'super_admin.laporan.kecamatan',
            'super_admin.users.index',
            'super_admin.landing_page.index',
            'super_admin.downloads.index',
            'super_admin.settings.index',
        ] as $routeName) {
            $this->actingAs($this->superAdminA)
                ->get(route($routeName))
                ->assertOk();
        }

        // Cannot delete Jenjang still used by Lembaga
        $this->actingAs($this->superAdminA)
            ->delete(route('super_admin.jenjang.destroy', $jenjangUsed))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('jenjangs', ['id' => $jenjangUsed->id]);

        // Can delete unused Jenjang
        $this->actingAs($this->superAdminA)
            ->delete(route('super_admin.jenjang.destroy', $jenjangUnused))
            ->assertRedirect(route('super_admin.jenjang.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('jenjangs', ['id' => $jenjangUnused->id]);
    }

    public function test_perizinan_year_per_page_filters_and_safe_soft_delete_restore_force_delete(): void
    {
        Storage::fake('public');

        $draftOld = Perizinan::create([
            'dinas_id' => $this->dinasA->id,
            'lembaga_id' => $this->lembagaAlpha->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::DRAFT->value,
        ]);
        $draftOld->timestamps = false;
        $draftOld->created_at = now()->subYear();
        $draftOld->save();

        $ditolakNow = Perizinan::create([
            'dinas_id' => $this->dinasA->id,
            'lembaga_id' => $this->lembagaBeta->id,
            'jenis_perizinan_id' => $this->jenisPaud->id,
            'status' => PerizinanStatus::DITOLAK->value,
        ]);

        Storage::disk('public')->put('perizinan/' . $ditolakNow->id . '/lampiran.pdf', 'dummy-pdf');
        Dokumen::create([
            'perizinan_id' => $ditolakNow->id,
            'nama_file' => 'lampiran.pdf',
            'path' => 'perizinan/' . $ditolakNow->id . '/lampiran.pdf',
        ]);

        $selesaiLocked = Perizinan::create([
            'dinas_id' => $this->dinasA->id,
            'lembaga_id' => $this->lembagaAlpha->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::SELESAI->value,
            'nomor_surat' => '099/SK/2026',
        ]);

        // Year filter & per_page selector
        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.perizinan.index', ['year' => now()->subYear()->year, 'per_page' => 25]))
            ->assertOk()
            ->assertSee('ALPHA PKBM')
            ->assertDontSee('BETA PAUD');

        // Locked status (SELESAI) cannot be deleted
        $this->actingAs($this->superAdminA)
            ->delete(route('super_admin.perizinan.destroy', $selesaiLocked))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertNull($selesaiLocked->fresh()->deleted_at);

        // Bulk delete deletes non-issued items & skips locked SELESAI item
        $this->actingAs($this->superAdminA)
            ->delete(route('super_admin.perizinan.bulk_destroy'), [
                'ids' => [$draftOld->id, $ditolakNow->id, $selesaiLocked->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('warning');

        $this->assertSoftDeleted('perizinans', ['id' => $draftOld->id]);
        $this->assertSoftDeleted('perizinans', ['id' => $ditolakNow->id]);
        $this->assertNull($selesaiLocked->fresh()->deleted_at);

        // Trash view lists soft-deleted items; restore brings draftOld back
        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.perizinan.index', ['trash' => 1]))
            ->assertOk()
            ->assertSee('Sampah Pengajuan')
            ->assertSee('BETA PAUD');

        $this->actingAs($this->superAdminA)
            ->post(route('super_admin.perizinan.restore', $draftOld->id))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertNull($draftOld->fresh()->deleted_at);

        // Force delete removes record permanently and deletes stored dokumen file
        $this->actingAs($this->superAdminA)
            ->delete(route('super_admin.perizinan.force_delete', $ditolakNow->id))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('perizinans', ['id' => $ditolakNow->id]);
        Storage::disk('public')->assertMissing('perizinan/' . $ditolakNow->id . '/lampiran.pdf');

        // Bidang role cannot access delete routes (403)
        $bidang = User::factory()->create(['dinas_id' => $this->dinasA->id, 'is_active' => true]);
        $bidang->assignRole('bidang_dikmas');

        $this->actingAs($bidang)
            ->delete(route('super_admin.perizinan.destroy', $draftOld))
            ->assertForbidden();
    }
}
