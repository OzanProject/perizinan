<?php

namespace Tests\Feature;

use App\Models\Dinas;
use App\Models\Download;
use App\Models\JenisPerizinan;
use App\Models\Lembaga;
use App\Models\SyaratPerizinan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PublicJenisPerizinanTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinas;
    private JenisPerizinan $jenisPkbm;
    private JenisPerizinan $jenisLkp;
    private JenisPerizinan $jenisNonAktif;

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
            'pimpinan_nama' => 'Dr. Pimpinan',
            'pimpinan_jabatan' => 'KEPALA DINAS',
        ]);

        // Jenis PKBM: 0 syarat berkas, punya form_config
        $this->jenisPkbm = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Daftar Ulang PKBM',
            'kode' => 'PKBM',
            'masa_berlaku_nilai' => 5,
            'masa_berlaku_unit' => 'Tahun',
            'deskripsi' => 'Layanan her-registrasi lembaga PKBM.',
            'form_config' => [
                ['name' => 'nama_ketua', 'label' => 'Nama Ketua PKBM', 'type' => 'text', 'required' => true],
                ['name' => 'jumlah_wb', 'label' => 'Jumlah Warga Belajar', 'type' => 'number', 'required' => true],
            ],
            'is_active' => true,
        ]);

        // Jenis LKP: 6 syarat berkas (uji preview limit & expand toggle)
        $this->jenisLkp = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Izin Operasional LKP',
            'kode' => 'LKP',
            'masa_berlaku_nilai' => 3,
            'masa_berlaku_unit' => 'Tahun',
            'deskripsi' => 'Layanan izin operasional lembaga kursus.',
            'is_active' => true,
        ]);

        for ($i = 1; $i <= 6; $i++) {
            SyaratPerizinan::create([
                'jenis_perizinan_id' => $this->jenisLkp->id,
                'nama_dokumen' => 'Dokumen Syarat ' . $i,
                'deskripsi' => 'Keterangan syarat ' . $i,
                'tipe_file' => 'pdf',
                'is_required' => $i <= 4,
            ]);
        }

        // Jenis non-aktif tidak boleh tampil di publik
        $this->jenisNonAktif = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Layanan Arsip Nonaktif',
            'kode' => 'ARSIP',
            'masa_berlaku_nilai' => 1,
            'masa_berlaku_unit' => 'Tahun',
            'is_active' => false,
        ]);

        Download::create([
            'dinas_id' => $this->dinas->id,
            'judul' => 'Template Surat Permohonan',
            'file_path' => 'downloads/template.pdf',
            'is_active' => true,
        ]);
    }

    public function test_public_jenis_perizinan_renders_active_services_summary_and_filters(): void
    {
        // Halaman default menampilkan layanan aktif saja + ringkasan form_config + tombol expand syarat + unduhan
        $this->get(route('perizinan.jenis'))
            ->assertOk()
            ->assertSee('Daftar Ulang PKBM')
            ->assertSee('Izin Operasional LKP')
            ->assertDontSee('Layanan Arsip Nonaktif')
            ->assertSee('Masa Berlaku: 5 Tahun')
            ->assertSee('Nama Ketua PKBM')
            ->assertSee('Lihat 2 syarat lainnya')
            ->assertSee('Pusat Unduhan Template (1)')
            ->assertSee('Masuk &amp; Ajukan Izin', false);

        // Filter kategori LKP
        $this->get(route('perizinan.jenis', ['kategori' => 'LKP']))
            ->assertOk()
            ->assertSee('Izin Operasional LKP')
            ->assertDontSee('Daftar Ulang PKBM');

        // Pencarian nama syarat dokumen
        $this->get(route('perizinan.jenis', ['q' => 'Dokumen Syarat 5']))
            ->assertOk()
            ->assertSee('Izin Operasional LKP')
            ->assertDontSee('Daftar Ulang PKBM');

        // Pencarian tidak cocok menampilkan empty state
        $this->get(route('perizinan.jenis', ['q' => 'tidak-akan-cocok-xyz']))
            ->assertOk()
            ->assertSee('Layanan Tidak Ditemukan');
    }

    public function test_contextual_cta_for_admin_lembaga_preselects_jenis_on_create_page(): void
    {
        $lembaga = Lembaga::create([
            'dinas_id' => $this->dinas->id,
            'nama_lembaga' => 'PKBM Harapan Bangsa',
            'npsn' => 'P1234567',
            'jenjang' => 'PKBM',
            'kecamatan' => 'Garut Kota',
            'alamat' => 'Jl. Merdeka 1',
        ]);

        $adminLembaga = User::factory()->create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $lembaga->id,
            'is_active' => true,
        ]);
        $adminLembaga->assignRole('admin_lembaga');

        $expectedUrl = route('admin_lembaga.perizinan.create', ['jenis_perizinan_id' => $this->jenisPkbm->id]);

        $this->actingAs($adminLembaga)
            ->get(route('perizinan.jenis'))
            ->assertOk()
            ->assertSee('Ajukan Layanan Ini')
            ->assertSee($expectedUrl, false);

        // Membuka URL create dengan ?jenis_perizinan_id otomatis mencentang jenis tersebut
        $response = $this->actingAs($adminLembaga)
            ->get($expectedUrl)
            ->assertOk();

        $this->assertMatchesRegularExpression(
            '/id="jp_' . $this->jenisPkbm->id . '"[^>]*checked/s',
            $response->getContent()
        );
    }

    public function test_contextual_cta_for_super_admin_links_to_management_page(): void
    {
        $superAdmin = User::factory()->create([
            'dinas_id' => $this->dinas->id,
            'is_active' => true,
        ]);
        $superAdmin->assignRole('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('perizinan.jenis'))
            ->assertOk()
            ->assertSee('Kelola Jenis Perizinan')
            ->assertSee(route('super_admin.jenis_perizinan.index'), false);
    }
}
