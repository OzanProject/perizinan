<?php

namespace Tests\Feature;

use App\Models\Dinas;
use App\Models\Download;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DownloadManagementTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinasA;
    private Dinas $dinasB;
    private User $superAdminA;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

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
    }

    public function test_index_supports_search_status_sort_per_page_and_dinas_isolation(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        Storage::disk('public')->put('downloads/alpha.pdf', 'alpha-content');
        Storage::disk('public')->put('downloads/zebra.pdf', 'zebra-content');

        Download::create([
            'dinas_id' => $this->dinasA->id,
            'judul' => 'Alpha Panduan PAUD',
            'file_path' => 'downloads/alpha.pdf',
            'keterangan' => 'Panduan resmi PAUD',
            'is_active' => true,
        ]);

        Download::create([
            'dinas_id' => $this->dinasA->id,
            'judul' => 'Zebra Formulir Draft',
            'file_path' => 'downloads/zebra.pdf',
            'keterangan' => 'Draft belum dipublikasikan',
            'is_active' => false,
        ]);

        Download::create([
            'dinas_id' => $this->dinasB->id,
            'judul' => 'File Dinas Lain',
            'file_path' => 'downloads/lain.pdf',
            'keterangan' => 'Tidak boleh muncul',
            'is_active' => true,
        ]);

        // Default index hanya menampilkan dinas A
        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.downloads.index'))
            ->assertOk()
            ->assertSee('Alpha Panduan PAUD')
            ->assertSee('Zebra Formulir Draft')
            ->assertDontSee('File Dinas Lain');

        // Filter status=aktif
        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.downloads.index', ['status' => 'aktif']))
            ->assertOk()
            ->assertSee('Alpha Panduan PAUD')
            ->assertDontSee('Zebra Formulir Draft');

        // Filter status=nonaktif
        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.downloads.index', ['status' => 'nonaktif']))
            ->assertOk()
            ->assertSee('Zebra Formulir Draft')
            ->assertDontSee('Alpha Panduan PAUD');

        // Search + sort + per_page
        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.downloads.index', [
                'search' => 'PAUD',
                'sort' => 'az',
                'per_page' => 25,
            ]))
            ->assertOk()
            ->assertSee('Alpha Panduan PAUD')
            ->assertDontSee('Zebra Formulir Draft');
    }

    public function test_store_saves_to_public_disk_and_serves_download_on_admin_and_public_routes(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $file = UploadedFile::fake()->create('formulir-izin.pdf', 120, 'application/pdf');

        $response = $this->actingAs($this->superAdminA)
            ->post(route('super_admin.downloads.store'), [
                'judul' => 'Formulir Izin Operasional',
                'file' => $file,
                'keterangan' => 'Unduh dan lengkapi formulir ini.',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('super_admin.downloads.index'));
        $response->assertSessionHas('success');

        $download = Download::where('judul', 'Formulir Izin Operasional')->firstOrFail();
        $this->assertTrue($download->is_active);
        $this->assertStringStartsWith('downloads/', $download->file_path);
        Storage::disk('public')->assertExists($download->file_path);

        // Unduh melalui route admin
        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.downloads.download', $download))
            ->assertOk()
            ->assertDownload('formulir-izin-operasional.pdf');

        // Unduh melalui route publik
        $this->get(route('landing.unduhan.file', $download->id))
            ->assertOk()
            ->assertDownload('formulir-izin-operasional.pdf');
    }

    public function test_store_respects_unchecked_is_active_false_and_blocks_public_download(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $file = UploadedFile::fake()->create('draft.pdf', 50, 'application/pdf');

        $this->actingAs($this->superAdminA)
            ->post(route('super_admin.downloads.store'), [
                'judul' => 'Dokumen Nonaktif',
                'file' => $file,
                'is_active' => '0',
            ])
            ->assertRedirect(route('super_admin.downloads.index'));

        $download = Download::where('judul', 'Dokumen Nonaktif')->firstOrFail();
        $this->assertFalse($download->is_active);

        // Admin tetap bisa mengunduh file nonaktif untuk pratinjau
        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.downloads.download', $download))
            ->assertOk();

        // Publik mendapat 404 untuk file nonaktif
        $this->get(route('landing.unduhan.file', $download->id))
            ->assertNotFound();
    }

    public function test_legacy_file_on_local_disk_can_be_downloaded_replaced_and_deleted(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        // Simulasikan file lama hasil bug Laravel 12 storeAs('public/downloads', ...)
        $legacyPath = 'public/downloads/cek-legacy.docx';
        Storage::disk('local')->put($legacyPath, 'legacy-docx-binary-content');

        $download = Download::create([
            'dinas_id' => $this->dinasA->id,
            'judul' => 'Cek Legacy',
            'file_path' => $legacyPath,
            'keterangan' => 'File lama dari disk local',
            'is_active' => true,
        ]);

        // Resolusi lokasi file lama harus mendeteksi disk local
        $location = $download->resolveStorageLocation();
        $this->assertSame(['disk' => 'local', 'path' => $legacyPath], $location);

        // Admin & publik sama-sama bisa mengunduh file lama tanpa 404
        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.downloads.download', $download))
            ->assertOk()
            ->assertDownload('cek-legacy.docx');

        $this->get(route('landing.unduhan.file', $download->id))
            ->assertOk()
            ->assertDownload('cek-legacy.docx');

        // Replace file lewat update -> file baru di disk public, file lama di disk local terhapus
        $replacement = UploadedFile::fake()->create('baru.pdf', 80, 'application/pdf');
        $this->actingAs($this->superAdminA)
            ->put(route('super_admin.downloads.update', $download), [
                'judul' => 'Cek Baru',
                'file' => $replacement,
                'keterangan' => 'Sudah diperbarui',
                'is_active' => '1',
            ])
            ->assertRedirect(route('super_admin.downloads.index'));

        $download->refresh();
        Storage::disk('local')->assertMissing($legacyPath);
        Storage::disk('public')->assertExists($download->file_path);

        // Hapus record -> file di disk public ikut terhapus
        $newPath = $download->file_path;
        $this->actingAs($this->superAdminA)
            ->delete(route('super_admin.downloads.destroy', $download))
            ->assertRedirect(route('super_admin.downloads.index'));

        Storage::disk('public')->assertMissing($newPath);
        $this->assertDatabaseMissing('downloads', ['id' => $download->id]);
    }

    public function test_missing_physical_file_redirects_gracefully_for_admin_and_404_for_public(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $download = Download::create([
            'dinas_id' => $this->dinasA->id,
            'judul' => 'File Hilang',
            'file_path' => 'downloads/tidak-ada.pdf',
            'is_active' => true,
        ]);

        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.downloads.download', $download))
            ->assertRedirect(route('super_admin.downloads.index'))
            ->assertSessionHas('error');

        $this->get(route('landing.unduhan.file', $download->id))
            ->assertNotFound();
    }

    public function test_cross_dinas_access_is_forbidden(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('downloads/rahasia.pdf', 'secret');

        $otherDownload = Download::create([
            'dinas_id' => $this->dinasB->id,
            'judul' => 'File Dinas B',
            'file_path' => 'downloads/rahasia.pdf',
            'is_active' => true,
        ]);

        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.downloads.download', $otherDownload))
            ->assertForbidden();

        $this->actingAs($this->superAdminA)
            ->get(route('super_admin.downloads.edit', $otherDownload))
            ->assertForbidden();

        $this->actingAs($this->superAdminA)
            ->put(route('super_admin.downloads.update', $otherDownload), [
                'judul' => 'Ubah Paksa',
                'is_active' => '1',
            ])
            ->assertForbidden();

        $this->actingAs($this->superAdminA)
            ->delete(route('super_admin.downloads.destroy', $otherDownload))
            ->assertForbidden();
    }
}
