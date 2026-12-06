<?php

namespace Tests\Feature;

use App\Enums\PerizinanStatus;
use App\Models\Dinas;
use App\Models\JenisPerizinan;
use App\Models\Lembaga;
use App\Models\Perizinan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class JenisPerizinanManagementTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinas;
    private Dinas $otherDinas;
    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

        $this->dinas = Dinas::create([
            'nama' => 'Dinas Pendidikan Garut',
            'kode_surat' => '421.9/DISDIK',
            'kabupaten' => 'Garut',
        ]);

        $this->otherDinas = Dinas::create([
            'nama' => 'Dinas Pendidikan Lain',
            'kode_surat' => '421.9/LAIN',
            'kabupaten' => 'Bandung',
        ]);

        $this->superAdmin = User::factory()->create([
            'dinas_id' => $this->dinas->id,
            'is_active' => true,
        ]);
        $this->superAdmin->assignRole('super_admin');
    }

    public function test_index_supports_search_status_orientation_and_az_za_sorting(): void
    {
        JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Zebra Izin',
            'kode' => 'ZBR-01',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'orientation' => 'landscape',
            'is_active' => true,
        ]);

        JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Alpha Izin',
            'kode' => 'ALP-01',
            'masa_berlaku_nilai' => 1,
            'masa_berlaku_unit' => 'Tahun',
            'orientation' => 'portrait',
            'is_active' => false,
        ]);

        JenisPerizinan::create([
            'dinas_id' => $this->otherDinas->id,
            'nama' => 'Dinas Lain Izin',
            'kode' => 'OTH-01',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'is_active' => true,
        ]);

        // Default A-Z sort shows Alpha before Zebra, excludes other dinas
        $resAz = $this->actingAs($this->superAdmin)
            ->get(route('super_admin.jenis_perizinan.index', ['sort' => 'az']));
        $resAz->assertOk();
        $resAz->assertSeeInOrder(['Alpha Izin', 'Zebra Izin']);
        $resAz->assertDontSee('Dinas Lain Izin');

        // Z-A sort shows Zebra before Alpha
        $resZa = $this->actingAs($this->superAdmin)
            ->get(route('super_admin.jenis_perizinan.index', ['sort' => 'za']));
        $resZa->assertOk();
        $resZa->assertSeeInOrder(['Zebra Izin', 'Alpha Izin']);

        // Search by kode
        $resSearch = $this->actingAs($this->superAdmin)
            ->get(route('super_admin.jenis_perizinan.index', ['search' => 'ZBR-01']));
        $resSearch->assertOk();
        $resSearch->assertSee('Zebra Izin');
        $resSearch->assertDontSee('Alpha Izin');

        // Filter by status & orientation
        $resFilter = $this->actingAs($this->superAdmin)
            ->get(route('super_admin.jenis_perizinan.index', ['status' => 'nonaktif', 'orientation' => 'portrait']));
        $resFilter->assertOk();
        $resFilter->assertSee('Alpha Izin');
        $resFilter->assertDontSee('Zebra Izin');
    }

    public function test_store_defaults_to_f4_and_enforces_unique_kode_per_dinas(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.jenis_perizinan.store'), [
                'nama' => 'Izin Operasional PAUD',
                'kode' => 'PAUD-01',
                'masa_berlaku_nilai' => 2,
                'masa_berlaku_unit' => 'Tahun',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('jenis_perizinans', [
            'dinas_id' => $this->dinas->id,
            'nama' => 'Izin Operasional PAUD',
            'kode' => 'PAUD-01',
            'paper_size' => 'F4',
            'orientation' => 'portrait',
            'is_active' => true,
        ]);

        // Duplicate kode within same dinas is rejected
        $this->actingAs($this->superAdmin)
            ->post(route('super_admin.jenis_perizinan.store'), [
                'nama' => 'Izin Duplikat',
                'kode' => 'PAUD-01',
                'masa_berlaku_nilai' => 2,
                'masa_berlaku_unit' => 'Tahun',
            ])
            ->assertSessionHasErrors('kode');
    }

    public function test_destroy_and_bulk_destroy_prevent_cascade_deletion_when_perizinans_exist(): void
    {
        $lembaga = Lembaga::create([
            'dinas_id' => $this->dinas->id,
            'nama_lembaga' => 'PKBM Maju',
            'npsn' => 'P1234567',
            'jenjang' => 'PKBM',
            'alamat' => 'Jl. Maju',
        ]);

        $usedJp = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Terpakai',
            'kode' => 'USED-01',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
        ]);

        $unusedJp = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Belum Terpakai',
            'kode' => 'FREE-01',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
        ]);

        Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $lembaga->id,
            'jenis_perizinan_id' => $usedJp->id,
            'status' => PerizinanStatus::DIAJUKAN->value,
        ]);

        // Single delete blocked
        $this->actingAs($this->superAdmin)
            ->delete(route('super_admin.jenis_perizinan.destroy', $usedJp))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('jenis_perizinans', ['id' => $usedJp->id]);

        // Bulk delete skips usedJp and deletes unusedJp
        $this->actingAs($this->superAdmin)
            ->delete(route('super_admin.jenis_perizinan.bulk_destroy'), [
                'ids' => [$usedJp->id, $unusedJp->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('jenis_perizinans', ['id' => $usedJp->id]);
        $this->assertDatabaseMissing('jenis_perizinans', ['id' => $unusedJp->id]);
    }
}
