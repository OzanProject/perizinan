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
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminLembagaPerizinanIndexTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinas;
    private Lembaga $lembagaA;
    private Lembaga $lembagaB;
    private User $adminA;
    private JenisPerizinan $jenisPkbm;
    private JenisPerizinan $jenisLkp;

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

        $this->lembagaA = Lembaga::create([
            'dinas_id' => $this->dinas->id,
            'nama_lembaga' => 'PKBM HARAPAN A',
            'npsn' => 'P1000001',
            'jenjang' => 'PKBM',
            'kecamatan' => 'Garut Kota',
            'alamat' => 'Jl. A 1',
        ]);

        $this->lembagaB = Lembaga::create([
            'dinas_id' => $this->dinas->id,
            'nama_lembaga' => 'PKBM LAIN B',
            'npsn' => 'P2000002',
            'jenjang' => 'PKBM',
            'kecamatan' => 'Tarogong',
            'alamat' => 'Jl. B 2',
        ]);

        $this->adminA = User::factory()->create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaA->id,
            'name' => 'Admin A',
            'is_active' => true,
        ]);
        $this->adminA->assignRole('admin_lembaga');

        $this->jenisPkbm = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Her-Registrasi PKBM',
            'kode' => 'PKBM',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'is_active' => true,
        ]);

        $this->jenisLkp = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Izin Operasional LKP',
            'kode' => 'LKP',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'is_active' => true,
        ]);
    }

    public function test_index_isolates_lembaga_computes_accurate_stats_and_supports_all_filters(): void
    {
        $draft = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaA->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::DRAFT->value,
        ]);

        $perbaikan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaA->id,
            'jenis_perizinan_id' => $this->jenisLkp->id,
            'status' => PerizinanStatus::PERBAIKAN->value,
            'catatan_verifikator' => 'Scan SK kurang jelas.',
        ]);

        $syarat = SyaratPerizinan::create([
            'jenis_perizinan_id' => $this->jenisLkp->id,
            'nama_dokumen' => 'SK Pendirian',
            'is_required' => true,
        ]);

        Dokumen::create([
            'perizinan_id' => $perbaikan->id,
            'syarat_perizinan_id' => $syarat->id,
            'nama_file' => 'sk.pdf',
            'path' => 'perizinan/2/sk.pdf',
            'verification_status' => 'revision',
            'revision_note' => 'Buram',
        ]);

        $siapDiambil = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaA->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::SIAP_DIAMBIL->value,
            'nomor_surat' => '009/421.9/DISDIK/2026',
        ]);

        // Other lembaga submission must never appear
        Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaB->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::DIAJUKAN->value,
            'nomor_surat' => '999/OTHER/2026',
        ]);

        $response = $this->actingAs($this->adminA)
            ->get(route('admin_lembaga.perizinan.index'));

        $response->assertOk();
        $response->assertViewHas('stats', function ($stats) {
            return $stats['total'] === 3
                && $stats['perbaikan'] === 1
                && $stats['siap_diambil'] === 1
                && $stats['active'] === 3
                && $stats['remaining_slots'] === 0;
        });

        $response->assertSee('Kuota Aktif: 3/3');
        $response->assertSee('1 Berkas Perlu Direvisi');
        $response->assertSee('Scan SK kurang jelas.');
        $response->assertSee('009/421.9/DISDIK/2026');
        $response->assertDontSee('PKBM LAIN B');
        $response->assertDontSee('999/OTHER/2026');

        // Filter by draft status works
        $this->actingAs($this->adminA)
            ->get(route('admin_lembaga.perizinan.index', ['status' => 'draft']))
            ->assertOk()
            ->assertSee('#' . str_pad((string) $draft->id, 5, '0', STR_PAD_LEFT))
            ->assertDontSee('009/421.9/DISDIK/2026');

        // Search by padded ID (#0000X) & nomor surat works
        $this->actingAs($this->adminA)
            ->get(route('admin_lembaga.perizinan.index', ['search' => '009/421.9']))
            ->assertOk()
            ->assertSee('009/421.9/DISDIK/2026')
            ->assertDontSee('Scan SK kurang jelas.');
    }

    public function test_show_page_renders_form_data_syarat_labels_sk_info_and_ditolak_state(): void
    {
        $this->jenisPkbm->update([
            'form_config' => [
                ['name' => 'nama_ketua', 'label' => 'Nama Ketua Lembaga', 'type' => 'text', 'required' => '1'],
            ],
        ]);

        $syarat = SyaratPerizinan::create([
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'nama_dokumen' => 'SK Pendirian Resmi',
            'is_required' => true,
        ]);

        $issued = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaA->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::SELESAI->value,
            'nomor_surat' => '012/421.9/DISDIK/2026',
            'tanggal_terbit' => now(),
            'pimpinan_nama' => 'Dr. Pimpinan',
            'perizinan_data' => ['nama_ketua' => 'H. AHMAD'],
        ]);

        Dokumen::create([
            'perizinan_id' => $issued->id,
            'syarat_perizinan_id' => $syarat->id,
            'nama_file' => 'sk_pendirian.pdf',
            'path' => 'perizinan/1/sk_pendirian.pdf',
            'verification_status' => 'approved',
        ]);

        $issued->statusLogs()->create([
            'from_status' => PerizinanStatus::SIAP_DIAMBIL->value,
            'to_status' => PerizinanStatus::SELESAI->value,
            'catatan' => 'SK fisik telah diambil oleh lembaga',
            'changed_by' => $this->adminA->id,
        ]);

        $response = $this->actingAs($this->adminA)
            ->get(route('admin_lembaga.perizinan.show', $issued));

        $response->assertOk();
        $response->assertSee('Nama Ketua Lembaga');
        $response->assertSee('H. AHMAD');
        $response->assertSee('SK Pendirian Resmi');
        $response->assertSee('012/421.9/DISDIK/2026');
        $response->assertSee('SK fisik telah diambil oleh lembaga');
        $response->assertSee(route('perizinan.verify', $issued->qr_token));
        $response->assertSee('0 Pesan');

        // Ditolak renders explicit rejection banner (never "sedang diproses")
        $rejected = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaA->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::DITOLAK->value,
            'catatan_verifikator' => 'Dokumen akta tidak valid.',
        ]);

        $this->actingAs($this->adminA)
            ->get(route('admin_lembaga.perizinan.show', $rejected))
            ->assertOk()
            ->assertSee('Pengajuan Ditolak oleh Dinas')
            ->assertSee('Dokumen akta tidak valid.');

        // Cross-lembaga show must be forbidden
        $otherLembagaPerizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembagaB->id,
            'jenis_perizinan_id' => $this->jenisPkbm->id,
            'status' => PerizinanStatus::DIAJUKAN->value,
        ]);

        $this->actingAs($this->adminA)
            ->get(route('admin_lembaga.perizinan.show', $otherLembagaPerizinan))
            ->assertForbidden();
    }
}
