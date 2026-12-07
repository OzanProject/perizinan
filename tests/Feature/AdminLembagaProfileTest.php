<?php

namespace Tests\Feature;

use App\Models\Dinas;
use App\Models\Lembaga;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminLembagaProfileTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinasA;
    private Dinas $dinasB;
    private Lembaga $lembaga;
    private User $adminLembaga;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin_lembaga', 'guard_name' => 'web']);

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

        $this->lembaga = Lembaga::create([
            'dinas_id' => $this->dinasA->id,
            'nama_lembaga' => 'PKBM HARAPAN BANGSA',
            'npsn' => 'P1234567',
            'jenjang' => 'PKBM',
            'kecamatan' => 'Garut Kota',
            'alamat' => 'Jl. Raya Garut 1',
        ]);

        $this->adminLembaga = User::factory()->create([
            'dinas_id' => $this->dinasA->id,
            'lembaga_id' => $this->lembaga->id,
            'name' => 'Admin PKBM',
            'is_active' => true,
        ]);
        $this->adminLembaga->assignRole('admin_lembaga');
    }

    public function test_profile_page_renders_completeness_and_blocks_dinas_and_jenjang_spoofing(): void
    {
        $this->actingAs($this->adminLembaga)
            ->get(route('admin_lembaga.profile.index'))
            ->assertOk()
            ->assertSee('Kelengkapan Profil Lembaga')
            ->assertSee('Jenjang: PKBM')
            ->assertSee('Dinas Pendidikan Garut');

        // Attempt to spoof dinas_id & jenjang while updating legitimate fields
        $this->actingAs($this->adminLembaga)
            ->post(route('admin_lembaga.profile.update'), [
                'dinas_id' => $this->dinasB->id,
                'jenjang' => 'TK',
                'nama_lembaga' => 'PKBM HARAPAN BANGSA BARU',
                'npsn' => 'P1234567',
                'kecamatan' => 'Tarogong Kidul',
                'alamat' => 'Jl. Pembangunan 10',
                'status_kepemilikan' => 'Yayasan',
                'akreditasi' => 'A',
                'website' => 'https://pkbmharapan.sch.id',
                'visi' => 'Mewujudkan pendidikan masyarakat unggul.',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->lembaga->refresh();
        $this->assertSame($this->dinasA->id, $this->lembaga->dinas_id);
        $this->assertSame('PKBM', $this->lembaga->jenjang);
        $this->assertSame('PKBM HARAPAN BANGSA BARU', $this->lembaga->nama_lembaga);
        $this->assertSame('A', $this->lembaga->akreditasi);
        $this->assertSame('Yayasan', $this->lembaga->status_kepemilikan);
    }

    public function test_profile_validates_strict_enums_urls_and_handles_logo_upload_and_removal(): void
    {
        Storage::fake('public');

        // Reject invalid akreditasi, status_kepemilikan, and javascript: website
        $this->actingAs($this->adminLembaga)
            ->post(route('admin_lembaga.profile.update'), [
                'nama_lembaga' => 'PKBM HARAPAN BANGSA',
                'npsn' => 'P1234567',
                'kecamatan' => 'Garut Kota',
                'alamat' => 'Jl. Raya 1',
                'akreditasi' => 'Z',
                'status_kepemilikan' => 'Ilegal',
                'website' => 'javascript:alert(1)',
            ])
            ->assertSessionHasErrors(['akreditasi', 'status_kepemilikan', 'website']);

        // Upload logo & sampul cleanly
        $logo = UploadedFile::fake()->image('logo.png', 200, 200);
        $sampul = UploadedFile::fake()->image('sampul.jpg', 1200, 400);

        $this->actingAs($this->adminLembaga)
            ->post(route('admin_lembaga.profile.update'), [
                'nama_lembaga' => 'PKBM HARAPAN BANGSA',
                'npsn' => 'P1234567',
                'kecamatan' => 'Garut Kota',
                'alamat' => 'Jl. Raya 1',
                'logo' => $logo,
                'sampul' => $sampul,
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->lembaga->refresh();
        $oldLogoPath = $this->lembaga->logo;
        $oldSampulPath = $this->lembaga->sampul;
        $this->assertNotNull($oldLogoPath);
        $this->assertNotNull($oldSampulPath);
        Storage::disk('public')->assertExists($oldLogoPath);
        Storage::disk('public')->assertExists($oldSampulPath);

        // Remove logo & sampul cleanly
        $this->actingAs($this->adminLembaga)
            ->post(route('admin_lembaga.profile.update'), [
                'nama_lembaga' => 'PKBM HARAPAN BANGSA',
                'npsn' => 'P1234567',
                'kecamatan' => 'Garut Kota',
                'alamat' => 'Jl. Raya 1',
                'remove_logo' => '1',
                'remove_sampul' => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->lembaga->refresh();
        $this->assertNull($this->lembaga->logo);
        $this->assertNull($this->lembaga->sampul);
        Storage::disk('public')->assertMissing($oldLogoPath);
        Storage::disk('public')->assertMissing($oldSampulPath);
    }
}
