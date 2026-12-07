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

class PenerbitanAntrianTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinas;
    private User $superAdmin;
    private Lembaga $lembagaA;
    private Lembaga $lembagaB;
    private JenisPerizinan $jenisPkbm;
    private JenisPerizinan $jenisPaud;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super_admin', 'bidang_dikmas', 'bidang_paud'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->dinas = Dinas::create([
            'nama' => 'Dinas Pendidikan Garut',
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

        $this->lembagaA = Lembaga::create([
            'dinas_id' => $this->dinas->id,
            'nama_lembaga' => 'PKBM ANTRIAN PERTAMA',
            'npsn' => 'P1010101',
            'jenjang' => 'PKBM',
            'kecamatan' => 'Garut Kota',
            'alamat' => 'Jl. Pertama 1',
        ]);

        $this->lembagaB = Lembaga::create([
            'dinas_id' => $this->dinas->id,
            'nama_lembaga' => 'PAUD ANTRIAN KEDUA',
            'npsn' => '20202020',
            'jenjang' => 'KB',
            'kecamatan' => 'Tarogong',
            'alamat' => 'Jl. Kedua 2',
        ]);

        $this->jenisPkbm = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Izin Operasional PKBM',
            'kode' => 'PKBM-01',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'template_html' => '<p>[NOMOR_SURAT] [TANGGAL_TERBIT] [PIMPINAN_NAMA]</p>',
            'is_active' => true,
        ]);

        $this->jenisPaud = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Izin Operasional PAUD',
            'kode' => 'PAUD-01',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'template_html' => '<p>[NOMOR_SURAT] [TANGGAL_TERBIT] [PIMPINAN_NAMA]</p>',
            'is_active' => true,
        ]);
    }

    public function test_antrian_supports_search_jenis_filter_fifo_sort_and_accurate_stats(): void
    {
        $olderApproved = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaA->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::DISETUJUI->value,
            'nomor_surat' => '001/421.9/DISDIK/2026',
            'approved_at' => now()->subDays(2),
        ]);

        $newerApproved = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaB->id,
            'jenis_perizinan_id' => $this->jenisPaud->id,
            'status' => PerizinanStatus::DISETUJUI->value,
            'nomor_surat' => null,
            'approved_at' => now()->subHour(),
        ]);

        // Issued today -> counted in diterbitkanHariIni
        Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaA->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::SIAP_DIAMBIL->value,
            'nomor_surat' => '000/421.9/DISDIK/2026',
            'ready_at' => now(),
        ]);

        // Default FIFO ordering (olderApproved first) + accurate view stats
        $response = $this->actingAs($this->superAdmin)->get(route('super_admin.penerbitan.antrian'));
        $response->assertOk();
        $response->assertViewHas('totalCount', 2);
        $response->assertViewHas('siapRilisCount', 1);
        $response->assertViewHas('diterbitkanHariIni', 1);
        $response->assertSeeInOrder(['PKBM ANTRIAN PERTAMA', 'PAUD ANTRIAN KEDUA']);
        $response->assertSee('001/421.9/DISDIK/2026');
        $response->assertSee(route('super_admin.perizinan.finalisasi', $olderApproved));

        // Sort terbaru puts newerApproved first
        $this->actingAs($this->superAdmin)
            ->get(route('super_admin.penerbitan.antrian', ['sort' => 'terbaru']))
            ->assertOk()
            ->assertSeeInOrder(['PAUD ANTRIAN KEDUA', 'PKBM ANTRIAN PERTAMA']);

        // Search by #REQ-ID
        $this->actingAs($this->superAdmin)
            ->get(route('super_admin.penerbitan.antrian', ['search' => '#REQ-' . $newerApproved->id]))
            ->assertOk()
            ->assertSee('PAUD ANTRIAN KEDUA')
            ->assertDontSee('PKBM ANTRIAN PERTAMA');

        // Filter by jenis_perizinan_id
        $this->actingAs($this->superAdmin)
            ->get(route('super_admin.penerbitan.antrian', ['jenis_perizinan_id' => $this->jenisPkbm->id]))
            ->assertOk()
            ->assertSee('PKBM ANTRIAN PERTAMA')
            ->assertDontSee('PAUD ANTRIAN KEDUA');
    }

    public function test_finalisasi_endpoint_requires_post_and_disetujui_status(): void
    {
        $draft = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaA->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::DIAJUKAN->value,
        ]);

        $approved = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaA->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::DISETUJUI->value,
            'nomor_surat' => '002/421.9/DISDIK/2026',
            'approved_at' => now(),
        ]);

        // GET is rejected (405 Method Not Allowed)
        $this->actingAs($this->superAdmin)
            ->get(route('super_admin.penerbitan.finalisasi', $approved))
            ->assertStatus(405);

        // Non-DISETUJUI status is rejected (422)
        $this->actingAs($this->superAdmin)
            ->postJson(route('super_admin.penerbitan.finalisasi', $draft))
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Valid POST transitions DISETUJUI -> SIAP_DIAMBIL
        $this->actingAs($this->superAdmin)
            ->postJson(route('super_admin.penerbitan.finalisasi', $approved))
            ->assertOk()
            ->assertJson(['success' => true]);

        $approved->refresh();
        $this->assertSame(PerizinanStatus::SIAP_DIAMBIL->value, $approved->status);
    }
}
