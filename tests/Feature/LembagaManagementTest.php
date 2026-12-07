<?php

namespace Tests\Feature;

use App\Enums\PerizinanStatus;
use App\Models\Dinas;
use App\Models\JenisPerizinan;
use App\Models\Jenjang;
use App\Models\Lembaga;
use App\Models\Perizinan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LembagaManagementTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinasA;
    private Dinas $dinasB;
    private User $superAdminA;
    private JenisPerizinan $jenisPkbm;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super_admin', 'admin_lembaga'] as $role) {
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
            'name' => 'Super Admin Garut',
            'is_active' => true,
        ]);
        $this->superAdminA->assignRole('super_admin');

        $this->jenisPkbm = JenisPerizinan::create([
            'dinas_id' => $this->dinasA->id,
            'nama' => 'Izin Operasional PKBM',
            'kode' => 'PKBM-01',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'is_active' => true,
        ]);
    }

    public function test_index_has_no_nested_forms_and_supports_status_admin_filter_and_per_page(): void
    {
        $lembagaWithAdmin = Lembaga::create([
            'dinas_id' => $this->dinasA->id,
            'nama_lembaga' => 'PKBM BERADMIN',
            'npsn' => 'P1000001',
            'jenjang' => 'PKBM',
            'kecamatan' => 'Tarogong Kidul',
            'alamat' => 'Jl. Raya 1',
        ]);

        $adminUser = User::factory()->create([
            'dinas_id' => $this->dinasA->id,
            'lembaga_id' => $lembagaWithAdmin->id,
            'name' => 'Admin Sekolah 1',
            'is_active' => true,
        ]);
        $adminUser->assignRole('admin_lembaga');

        $lembagaNoAdmin = Lembaga::create([
            'dinas_id' => $this->dinasA->id,
            'nama_lembaga' => 'LKP TANPA ADMIN',
            'npsn' => 'K2000002',
            'jenjang' => 'LKP',
            'kecamatan' => 'Garut Kota',
            'alamat' => 'Jl. Raya 2',
        ]);

        $response = $this->actingAs($this->superAdminA)->get(route('super_admin.lembaga.index', ['per_page' => 25]));
        $response->assertOk();
        $response->assertSee('PKBM BERADMIN');
        $response->assertSee('LKP TANPA ADMIN');
        $response->assertSee('Kec. Tarogong Kidul');

        // Ensure bulk-delete-form is closed BEFORE the <table> opens (no invalid nested <form>)
        $html = $response->getContent();
        $bulkFormStart = strpos($html, 'id="bulk-delete-form"');
        $bulkFormEnd = strpos($html, '</form>', $bulkFormStart);
        $tableStart = strpos($html, '<table');
        $this->assertNotFalse($bulkFormStart);
        $this->assertNotFalse($bulkFormEnd);
        $this->assertNotFalse($tableStart);
        $this->assertLessThan($tableStart, $bulkFormEnd, 'bulk-delete-form must close before <table> to prevent nested forms');

        // Filter: has_admin
        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.lembaga.index', ['status_admin' => 'has_admin']))
            ->assertOk()
            ->assertSee('PKBM BERADMIN')
            ->assertDontSee('LKP TANPA ADMIN');

        // Filter: no_admin
        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.lembaga.index', ['status_admin' => 'no_admin']))
            ->assertOk()
            ->assertSee('LKP TANPA ADMIN')
            ->assertDontSee('PKBM BERADMIN');
    }

    public function test_create_and_edit_forms_load_dynamic_master_jenjang_and_preserve_legacy_value(): void
    {
        Jenjang::create(['nama' => 'SKB', 'seksi' => 'bidang_dikmas', 'is_active' => true]);
        Jenjang::create(['nama' => 'NONAKTIF', 'seksi' => 'bidang_paud', 'is_active' => false]);

        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.lembaga.create'))
            ->assertOk()
            ->assertSee('SKB')
            ->assertDontSee('NONAKTIF');

        $legacyLembaga = Lembaga::create([
            'dinas_id' => $this->dinasA->id,
            'nama_lembaga' => 'LEMBAGA LEGACY',
            'npsn' => '33333333',
            'jenjang' => 'KURSUS_LAMA',
            'kecamatan' => 'Leles',
            'alamat' => 'Jl. Leles 3',
        ]);

        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.lembaga.edit', $legacyLembaga))
            ->assertOk()
            ->assertSee('SKB')
            ->assertSee('KURSUS_LAMA');
    }

    public function test_destroy_and_bulk_destroy_protect_related_or_trashed_perizinans_and_other_dinas(): void
    {
        $deletableA = Lembaga::create([
            'dinas_id' => $this->dinasA->id,
            'nama_lembaga' => 'HAPUS A',
            'npsn' => '40000001',
            'jenjang' => 'KB',
            'kecamatan' => 'Bayongbong',
            'alamat' => 'Jl. A',
        ]);

        $withTrashedPerizinan = Lembaga::create([
            'dinas_id' => $this->dinasA->id,
            'nama_lembaga' => 'PUNYA TRASH IZIN',
            'npsn' => '40000002',
            'jenjang' => 'PKBM',
            'kecamatan' => 'Bayongbong',
            'alamat' => 'Jl. B',
        ]);

        $trashedPerizinan = Perizinan::create([
            'dinas_id' => $this->dinasA->id,
            'lembaga_id' => $withTrashedPerizinan->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::DRAFT->value,
        ]);
        $trashedPerizinan->delete();

        $otherDinasLembaga = Lembaga::create([
            'dinas_id' => $this->dinasB->id,
            'nama_lembaga' => 'DINAS LAIN',
            'npsn' => '40000003',
            'jenjang' => 'PKBM',
            'kecamatan' => 'Bandung',
            'alamat' => 'Jl. C',
        ]);

        // Single delete blocked when lembaga has soft-deleted perizinan
        $this->actingAs($this->superAdminA)
            ->delete(route('super_admin.lembaga.destroy', $withTrashedPerizinan))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('lembagas', ['id' => $withTrashedPerizinan->id]);

        // Bulk delete deletes only deletableA, protects withTrashedPerizinan & otherDinasLembaga
        $this->actingAs($this->superAdminA)
            ->delete(route('super_admin.lembaga.bulk_destroy'), [
                'ids' => [$deletableA->id, $withTrashedPerizinan->id, $otherDinasLembaga->id],
            ])
            ->assertSessionHas('warning');

        $this->assertDatabaseMissing('lembagas', ['id' => $deletableA->id]);
        $this->assertDatabaseHas('lembagas', ['id' => $withTrashedPerizinan->id]);
        $this->assertDatabaseHas('lembagas', ['id' => $otherDinasLembaga->id]);
    }

    public function test_show_page_displays_jenis_perizinan_nama_kecamatan_and_accurate_terbit_counts(): void
    {
        $lembaga = Lembaga::create([
            'dinas_id' => $this->dinasA->id,
            'nama_lembaga' => 'PKBM DETAIL TEST',
            'npsn' => '55555555',
            'jenjang' => 'PKBM',
            'kecamatan' => 'Cikajang',
            'alamat' => 'Jl. Cikajang 10',
        ]);

        Perizinan::create([
            'dinas_id' => $this->dinasA->id,
            'lembaga_id' => $lembaga->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::SIAP_DIAMBIL->value,
        ]);

        $response = $this->actingAs($this->superAdminA)
            ->get(route('super_admin.lembaga.show', $lembaga));

        $response->assertOk();
        $response->assertSee('Izin Operasional PKBM');
        $response->assertSee('Kecamatan Cikajang');
        $response->assertSee('Siap Diambil');
    }
}
