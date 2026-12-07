<?php

namespace Tests\Feature;

use App\Enums\PerizinanStatus;
use App\Models\Dinas;
use App\Models\JenisPerizinan;
use App\Models\Jenjang;
use App\Models\Lembaga;
use App\Models\Perizinan;
use App\Models\SyaratPerizinan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminLembagaCreatePerizinanTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinasA;
    private Dinas $dinasB;
    private Lembaga $lembagaPkbm;
    private User $adminLembaga;
    private JenisPerizinan $jenisPkbmA;
    private JenisPerizinan $jenisLkpA;
    private JenisPerizinan $jenisPaudA;
    private JenisPerizinan $jenisInactiveA;
    private JenisPerizinan $jenisOtherDinas;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin_lembaga', 'guard_name' => 'web']);

        Jenjang::create(['nama' => 'PKBM', 'seksi' => 'dikmas', 'is_active' => true]);
        Jenjang::create(['nama' => 'LKP', 'seksi' => 'dikmas', 'is_active' => true]);
        Jenjang::create(['nama' => 'PAUD', 'seksi' => 'paud', 'is_active' => true]);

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

        $this->lembagaPkbm = Lembaga::create([
            'dinas_id' => $this->dinasA->id,
            'nama_lembaga' => 'PKBM HARAPAN BANGSA',
            'npsn' => 'P1111111',
            'jenjang' => 'PKBM',
            'kecamatan' => 'Garut Kota',
            'alamat' => 'Jl. Raya 1',
        ]);

        $this->adminLembaga = User::factory()->create([
            'dinas_id' => $this->dinasA->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'name' => 'Admin PKBM',
            'is_active' => true,
        ]);
        $this->adminLembaga->assignRole('admin_lembaga');

        $this->jenisPkbmA = JenisPerizinan::create([
            'dinas_id' => $this->dinasA->id,
            'nama' => 'Her-Registrasi PKBM',
            'kode' => 'PKBM',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'form_config' => [
                ['name' => 'nama_ketua', 'label' => 'Nama Ketua', 'type' => 'text', 'required' => '1'],
            ],
            'is_active' => true,
        ]);

        SyaratPerizinan::create([
            'jenis_perizinan_id' => $this->jenisPkbmA->id,
            'nama_dokumen' => 'SK Pendirian Lembaga',
            'is_required' => true,
        ]);

        $this->jenisLkpA = JenisPerizinan::create([
            'dinas_id' => $this->dinasA->id,
            'nama' => 'Izin Operasional LKP',
            'kode' => 'LKP',
            'masa_berlaku_nilai' => 3,
            'masa_berlaku_unit' => 'Tahun',
            'form_config' => [
                ['name' => 'program_kursus', 'label' => 'Program Kursus', 'type' => 'text', 'required' => '1'],
            ],
            'is_active' => true,
        ]);

        $this->jenisPaudA = JenisPerizinan::create([
            'dinas_id' => $this->dinasA->id,
            'nama' => 'Izin Operasional PAUD',
            'kode' => 'PAUD',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'is_active' => true,
        ]);

        $this->jenisInactiveA = JenisPerizinan::create([
            'dinas_id' => $this->dinasA->id,
            'nama' => 'Layanan Nonaktif',
            'kode' => 'PKBM',
            'masa_berlaku_nilai' => 1,
            'masa_berlaku_unit' => 'Tahun',
            'is_active' => false,
        ]);

        $this->jenisOtherDinas = JenisPerizinan::create([
            'dinas_id' => $this->dinasB->id,
            'nama' => 'Layanan Dinas Lain',
            'kode' => 'PKBM',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'is_active' => true,
        ]);
    }

    public function test_create_isolates_dinas_recommends_seksi_and_shows_quota_and_active_badge(): void
    {
        Perizinan::create([
            'dinas_id' => $this->dinasA->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPkbmA->id,
            'status' => PerizinanStatus::DIAJUKAN->value,
        ]);

        $response = $this->actingAs($this->adminLembaga)
            ->get(route('admin_lembaga.perizinan.create'));

        $response->assertOk();
        $response->assertViewHas('recommendedSeksi', 'dikmas');
        $response->assertViewHas('activeCount', 1);
        $response->assertViewHas('remainingSlots', 2);

        $response->assertSee('Her-Registrasi PKBM');
        $response->assertSee('Izin Operasional LKP');
        $response->assertSee('Sedang Diproses');
        $response->assertSee('SK Pendirian Lembaga');
        $response->assertDontSee('Layanan Dinas Lain');
        $response->assertDontSee('Layanan Nonaktif');
    }

    public function test_store_single_redirects_to_edit_with_whitelisted_prefill_and_enforces_quota(): void
    {
        // Completed past submission with extra unrelated key
        Perizinan::create([
            'dinas_id' => $this->dinasA->id,
            'lembaga_id' => $this->lembagaPkbm->id,
            'jenis_perizinan_id' => $this->jenisPkbmA->id,
            'status' => PerizinanStatus::SELESAI->value,
            'perizinan_data' => [
                'nama_ketua' => 'H. Ahmad',
                'unrelated_old_key' => 'should_not_copy',
            ],
        ]);

        // Single selection redirects directly to edit page & copies only whitelisted keys
        $response = $this->actingAs($this->adminLembaga)
            ->post(route('admin_lembaga.perizinan.store'), [
                'jenis_perizinan_ids' => [$this->jenisPkbmA->id],
            ]);

        $created = Perizinan::where('status', PerizinanStatus::DRAFT->value)->latest('id')->first();
        $this->assertNotNull($created);
        $response->assertRedirect(route('admin_lembaga.perizinan.edit', $created));
        $this->assertSame(['nama_ketua' => 'H. Ahmad'], $created->perizinan_data);

        // Multi-selection (2 more -> total 3 active) redirects to index
        $this->actingAs($this->adminLembaga)
            ->post(route('admin_lembaga.perizinan.store'), [
                'jenis_perizinan_ids' => [$this->jenisLkpA->id, $this->jenisPaudA->id],
            ])
            ->assertRedirect(route('admin_lembaga.perizinan.index'))
            ->assertSessionHas('success');

        // 4th active submission must be blocked by quota guard
        $this->actingAs($this->adminLembaga)
            ->post(route('admin_lembaga.perizinan.store'), [
                'jenis_perizinan_ids' => [$this->jenisPkbmA->id],
            ])
            ->assertSessionHas('error');

        // Cross-dinas jenis_perizinan_id must fail validation
        $this->actingAs($this->adminLembaga)
            ->post(route('admin_lembaga.perizinan.store'), [
                'jenis_perizinan_ids' => [$this->jenisOtherDinas->id],
            ])
            ->assertSessionHasErrors('jenis_perizinan_ids.0');
    }
}
