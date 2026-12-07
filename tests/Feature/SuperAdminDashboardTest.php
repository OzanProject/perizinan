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

class SuperAdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinas;
    private User $superAdmin;
    private User $bidangDikmas;
    private Lembaga $lembagaPkbm;
    private Lembaga $lembagaPaud;
    private JenisPerizinan $jenisPkbm;
    private JenisPerizinan $jenisPaud;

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
            'pimpinan_nama' => 'Dr. Pimpinan',
            'pimpinan_jabatan' => 'KEPALA DINAS',
        ]);

        $this->superAdmin = User::factory()->create([
            'dinas_id' => $this->dinas->id,
            'name' => 'Super Admin',
            'is_active' => true,
        ]);
        $this->superAdmin->assignRole('super_admin');

        $this->bidangDikmas = User::factory()->create([
            'dinas_id' => $this->dinas->id,
            'name' => 'Staf Dikmas',
            'is_active' => true,
        ]);
        $this->bidangDikmas->assignRole('bidang_dikmas');

        $this->lembagaPkbm = Lembaga::create([
            'dinas_id' => $this->dinas->id,
            'nama_lembaga' => 'PKBM HARAPAN BANGSA',
            'npsn' => 'P1000001',
            'jenjang' => 'PKBM',
            'kecamatan' => 'Garut Kota',
            'alamat' => 'Jl. Raya 1',
        ]);

        $this->lembagaPaud = Lembaga::create([
            'dinas_id' => $this->dinas->id,
            'nama_lembaga' => 'PAUD CERIA',
            'npsn' => '20000002',
            'jenjang' => 'PAUD',
            'kecamatan' => 'Tarogong',
            'alamat' => 'Jl. Raya 2',
        ]);

        $this->jenisPkbm = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Her-Registrasi PKBM',
            'kode' => 'PKBM',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'is_active' => true,
        ]);

        $this->jenisPaud = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Izin Operasional PAUD',
            'kode' => 'PAUD',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'is_active' => true,
        ]);
    }

    public function test_super_admin_dashboard_renders_jenis_nama_lowercase_links_and_accurate_stats(): void
    {
        Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::DIAJUKAN->value,
        ]);

        Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPaud->id,
            'jenis_perizinan_id' => $this->jenisPaud->id,
            'status' => PerizinanStatus::DISETUJUI->value,
        ]);

        Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::PERBAIKAN->value,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('super_admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Dinas Pendidikan Kabupaten Garut');
        $response->assertSee('Her-Registrasi PKBM');
        $response->assertSee('Izin Operasional PAUD');
        $response->assertSee('status=diajukan');
        $response->assertSee('status=disetujui');
        $response->assertSee('status=perbaikan');
        $response->assertDontSee('status=DISETUJUI');
        $response->assertDontSee('status=PERBAIKAN');

        $response->assertViewHas('stats', function ($stats) {
            return $stats['total_lembaga'] === 2
                && $stats['lembaga_tanpa_admin'] === 2
                && $stats['pending'] === 1
                && $stats['antrian_cetak'] === 1
                && $stats['perbaikan'] === 1
                && $stats['disetujui'] === 1;
        });

        $response->assertViewHas('chartData', function ($chartData) {
            return count($chartData['labels']) === 6
                && count(array_unique($chartData['labels'])) === 6
                && array_sum($chartData['data']) === 3;
        });
    }

    public function test_bidang_dikmas_dashboard_scopes_data_and_hides_super_admin_only_lembaga_link(): void
    {
        Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::DIAJUKAN->value,
        ]);

        Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaPaud->id,
            'jenis_perizinan_id' => $this->jenisPaud->id,
            'status' => PerizinanStatus::DIAJUKAN->value,
        ]);

        $response = $this->actingAs($this->bidangDikmas)
            ->get(route('super_admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Seksi DIKMAS');
        $response->assertSee('PKBM HARAPAN BANGSA');
        $response->assertDontSee('PAUD CERIA');
        $response->assertDontSee('Kelola Lembaga');
        $response->assertViewHas('stats', function ($stats) {
            return $stats['total_lembaga'] === 1 && $stats['pending'] === 1;
        });
    }
}
