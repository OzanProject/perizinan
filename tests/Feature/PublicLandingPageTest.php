<?php

namespace Tests\Feature;

use App\Models\Dinas;
use App\Models\Download;
use App\Models\JenisPerizinan;
use App\Models\LandingPageSetting;
use App\Models\Lembaga;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PublicLandingPageTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinas;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super_admin', 'admin_lembaga'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->dinas = Dinas::create([
            'nama' => 'Dinas Pendidikan Garut',
            'app_name' => 'SiIzin PAUD Dikmas',
            'kode_surat' => '421.9/DISDIK',
            'kabupaten' => 'Garut',
            'pimpinan_nama' => 'Dr. Pimpinan',
            'pimpinan_jabatan' => 'KEPALA DINAS',
        ]);

        LandingPageSetting::create([
            'dinas_id' => $this->dinas->id,
            'hero_title' => 'Layanan <span class="text-primary">Perizinan</span> Resmi',
            'hero_subtitle' => 'Portal pengajuan izin operasional PAUD, PKBM, dan LKP secara daring.',
            'meta_description' => 'Portal resmi layanan perizinan PAUD dan Dikmas Kabupaten Garut.',
            'meta_keywords' => 'perizinan garut, izin paud, izin pkbm',
            'stats_izin_aktif' => 450,
            'stats_proses_bulan_ini' => 38,
            'stats_rata_hari' => 7,
            'show_login_button' => true,
            'contact_email' => 'perizinan@garut.go.id',
            'contact_address' => 'Jl. Pembangunan No. 179 Garut',
            'faq' => [
                ['question' => 'Bagaimana cara mengajukan izin?', 'answer' => 'Masuk menggunakan akun lembaga lalu lengkapi formulir.'],
                ['question' => '', 'answer' => 'Entry kosong harus diabaikan'],
            ],
        ]);

        JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Izin Operasional PKBM',
            'kode' => 'PKBM',
            'masa_berlaku_nilai' => 5,
            'masa_berlaku_unit' => 'Tahun',
            'deskripsi' => 'Penerbitan izin operasional untuk lembaga PKBM.',
            'is_active' => true,
        ]);

        JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Izin Nonaktif Arsip',
            'kode' => 'ARSIP',
            'masa_berlaku_nilai' => 1,
            'masa_berlaku_unit' => 'Tahun',
            'is_active' => false,
        ]);

        Download::create([
            'dinas_id' => $this->dinas->id,
            'judul' => 'Panduan Pengajuan',
            'file_path' => 'downloads/panduan.pdf',
            'is_active' => true,
        ]);
    }

    public function test_homepage_renders_seo_metadata_structured_data_stats_and_live_services(): void
    {
        $response = $this->get(route('landing'))
            ->assertOk();

        // SEO tags & Indonesian locale
        $response->assertSee('<html lang="id">', false)
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('<meta name="robots" content="index, follow">', false)
            ->assertSee('<meta property="og:locale" content="id_ID">', false)
            ->assertSee('<meta name="twitter:card"', false)
            ->assertSee('Portal resmi layanan perizinan PAUD dan Dikmas Kabupaten Garut.');

        // JSON-LD Structured Data (@graph: GovernmentOrganization, WebSite + SearchAction, FAQPage)
        $response->assertSee('"@type":"GovernmentOrganization"', false)
            ->assertSee('"@type":"WebSite"', false)
            ->assertSee('"@type":"SearchAction"', false)
            ->assertSee('"@type":"FAQPage"', false);

        // Live DB services, stats, quick track form, accessible FAQ
        $response->assertSee('Izin Operasional PKBM')
            ->assertDontSee('Izin Nonaktif Arsip')
            ->assertSee('450+')
            ->assertSee('38')
            ->assertSee('action="' . route('landing.track') . '"', false)
            ->assertSee('Bagaimana cara mengajukan izin?')
            ->assertDontSee('Entry kosong harus diabaikan')
            ->assertSee('aria-controls="home-faq-1-panel"', false);
    }

    public function test_homepage_adapts_cta_and_header_for_authenticated_admin_lembaga(): void
    {
        $lembaga = Lembaga::create([
            'dinas_id' => $this->dinas->id,
            'nama_lembaga' => 'PKBM Cendekia',
            'npsn' => 'P5555555',
            'jenjang' => 'PKBM',
            'kecamatan' => 'Garut Kota',
            'alamat' => 'Jl. Cimanuk 10',
        ]);

        $user = User::factory()->create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $lembaga->id,
            'is_active' => true,
        ]);
        $user->assignRole('admin_lembaga');

        $this->actingAs($user)
            ->get(route('landing'))
            ->assertOk()
            ->assertSee('Buat Pengajuan Izin')
            ->assertSee(route('admin_lembaga.perizinan.create'), false)
            ->assertSee('Dashboard');
    }
}
