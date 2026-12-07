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

class AdminLembagaDashboardTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinas;
    private Lembaga $lembaga;
    private User $adminLembaga;
    private JenisPerizinan $jenisPkbm;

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
            'npsn' => 'P1234567',
            'jenjang' => 'PKBM',
            'kecamatan' => 'Garut Kota',
            'alamat' => 'Jl. Raya Garut 1',
        ]);

        $this->adminLembaga = User::factory()->create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'name' => 'Admin PKBM',
            'is_active' => true,
        ]);
        $this->adminLembaga->assignRole('admin_lembaga');

        $this->jenisPkbm = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Her-Registrasi PKBM',
            'kode' => 'PKBM',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'is_active' => true,
        ]);
    }

    public function test_dashboard_renders_empty_state_with_hero_and_profile_completeness(): void
    {
        $response = $this->actingAs($this->adminLembaga)
            ->get(route('admin_lembaga.dashboard'));

        $response->assertOk();
        $response->assertSee('PKBM HARAPAN BANGSA');
        $response->assertSee('P1234567');
        $response->assertSee('Belum Ada Pengajuan Perizinan');
        $response->assertSee('Buat Pengajuan Pertama');
        $response->assertViewHas('profileCompleteness', 40);
    }

    public function test_dashboard_renders_accurate_stats_action_alerts_nomor_surat_and_recent_table(): void
    {
        Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::PERBAIKAN->value,
            'catatan_verifikator' => 'Lengkapi akta notaris.',
        ]);

        $latest = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::SIAP_DIAMBIL->value,
            'nomor_surat' => '025/421.9/DISDIK/2026',
            'tanggal_terbit' => now(),
        ]);

        $response = $this->actingAs($this->adminLembaga)
            ->get(route('admin_lembaga.dashboard'));

        $response->assertOk();
        $response->assertViewHas('stats', function ($stats) {
            return $stats['total_pengajuan'] === 2
                && $stats['perbaikan'] === 1
                && $stats['siap_diambil'] === 1
                && $stats['active'] === 2
                && $stats['remaining_slots'] === 1;
        });

        $response->assertSee('Tindakan Diperlukan:');
        $response->assertSee('SK Siap Diambil!');
        $response->assertSee('025/421.9/DISDIK/2026');
        $response->assertSee(route('perizinan.verify', $latest->qr_token));
        $response->assertSee('Riwayat Pengajuan Terbaru');
    }
}
