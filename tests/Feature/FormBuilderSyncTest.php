<?php

namespace Tests\Feature;

use App\Enums\PerizinanStatus;
use App\Models\Dinas;
use App\Models\JenisPerizinan;
use App\Models\Lembaga;
use App\Models\Perizinan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FormBuilderSyncTest extends TestCase
{
    use RefreshDatabase;

    private Dinas $dinas;
    private User $superAdmin;
    private User $adminLembaga;
    private Lembaga $lembaga;
    private JenisPerizinan $jenis;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super_admin', 'admin_lembaga'] as $role) {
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

        $this->lembaga = Lembaga::create([
            'dinas_id' => $this->dinas->id,
            'nama_lembaga' => 'PKBM HARAPAN BANGSA',
            'npsn' => 'P1234567',
            'jenjang' => 'PKBM',
            'kecamatan' => 'Garut Kota',
            'alamat' => 'Jl. Raya 1',
        ]);

        $this->adminLembaga = User::factory()->create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'name' => 'Admin PKBM',
            'is_active' => true,
        ]);
        $this->adminLembaga->assignRole('admin_lembaga');

        $this->jenis = JenisPerizinan::create([
            'dinas_id' => $this->dinas->id,
            'nama' => 'Izin Operasional PKBM',
            'kode' => 'PKBM-FB',
            'masa_berlaku_nilai' => 2,
            'masa_berlaku_unit' => 'Tahun',
            'template_html' => '<p>[NOMOR_SURAT] [TANGGAL_TERBIT] [PIMPINAN_NAMA] [DATA:NAMA_YAYASAN] [DATA:JUMLAH_ROMBEL]</p>',
            'is_active' => true,
        ]);
    }

    public function test_form_builder_validates_keys_and_persists_help_text_and_syncs_html_and_docx_placeholders(): void
    {
        // Create a real DOCX template containing ${DATA:NOMOR_AKTA}
        $phpWord = new PhpWord();
        $section = $phpWord->addSection();
        $section->addText('Akta Notaris: ${DATA:NOMOR_AKTA}');
        $relDocxPath = 'templates/test_sync_' . uniqid() . '.docx';
        $absDocxPath = storage_path('app/public/' . $relDocxPath);
        @mkdir(dirname($absDocxPath), 0775, true);
        IOFactory::createWriter($phpWord, 'Word2007')->save($absDocxPath);

        try {
            $this->jenis->update(['template_word_path' => $relDocxPath]);

            // Opening Form Builder detects placeholders from BOTH template_html and DOCX
            $this->actingAs($this->superAdmin)
                ->get(route('super_admin.jenis_perizinan.form', $this->jenis))
                ->assertOk()
                ->assertSee('nama_yayasan')
                ->assertSee('jumlah_rombel')
                ->assertSee('nomor_akta');

            // Reject hyphenated key
            $this->actingAs($this->superAdmin)
                ->post(route('super_admin.jenis_perizinan.form.update', $this->jenis), [
                    'fields' => [
                        ['label' => 'Nama Ketua', 'name' => 'nama-ketua', 'type' => 'text', 'required' => '1'],
                    ],
                ])
                ->assertSessionHasErrors('fields.0.name');

            // Reject duplicate keys (case-insensitive)
            $this->actingAs($this->superAdmin)
                ->post(route('super_admin.jenis_perizinan.form.update', $this->jenis), [
                    'fields' => [
                        ['label' => 'A', 'name' => 'ketua', 'type' => 'text', 'required' => '1'],
                        ['label' => 'B', 'name' => 'KETUA', 'type' => 'text', 'required' => '1'],
                    ],
                ])
                ->assertSessionHasErrors('fields.0.name');

            // Reject reserved global key
            $this->actingAs($this->superAdmin)
                ->post(route('super_admin.jenis_perizinan.form.update', $this->jenis), [
                    'fields' => [
                        ['label' => 'NPSN', 'name' => 'npsn', 'type' => 'text', 'required' => '1'],
                    ],
                ])
                ->assertSessionHasErrors('fields.0.name');

            // Save valid fields with dynamic help_text and mixed required/optional
            $this->actingAs($this->superAdmin)
                ->post(route('super_admin.jenis_perizinan.form.update', $this->jenis), [
                    'fields' => [
                        [
                            'label' => 'Nama Yayasan',
                            'name' => 'NAMA_YAYASAN',
                            'type' => 'text',
                            'required' => '1',
                            'help_text' => 'Silahkan isi dengan huruf kapital, mis. YAYASAN HARAPAN',
                        ],
                        [
                            'label' => 'Jumlah Rombel',
                            'name' => 'jumlah_rombel',
                            'type' => 'number',
                            'required' => '1',
                            'help_text' => 'Isi angka 0 jika belum memiliki rombel aktif',
                        ],
                        [
                            'label' => 'Tanggal Akta',
                            'name' => 'tanggal_akta',
                            'type' => 'date',
                            'required' => '0',
                            'help_text' => 'Opsional jika belum ada perubahan akta',
                        ],
                    ],
                ])
                ->assertSessionHasNoErrors()
                ->assertSessionHas('success');

            $this->jenis->refresh();
            $this->assertCount(3, $this->jenis->form_config);
            $this->assertSame('nama_yayasan', $this->jenis->form_config[0]['name']);
            $this->assertSame('Silahkan isi dengan huruf kapital, mis. YAYASAN HARAPAN', $this->jenis->form_config[0]['help_text']);
            $this->assertSame('0', $this->jenis->form_config[2]['required']);
        } finally {
            @unlink($absDocxPath);
        }
    }

    public function test_four_way_flow_from_form_builder_to_admin_lembaga_detail_and_finalisasi(): void
    {
        $this->jenis->update([
            'form_config' => [
                [
                    'name' => 'nama_yayasan',
                    'label' => 'Nama Yayasan Resmi',
                    'type' => 'text',
                    'required' => '1',
                    'help_text' => 'Silahkan isi dengan huruf kapital',
                ],
                [
                    'name' => 'jumlah_rombel',
                    'label' => 'Jumlah Rombel',
                    'type' => 'number',
                    'required' => '1',
                    'help_text' => 'Boleh diisi 0 jika baru berdiri',
                ],
                [
                    'name' => 'tanggal_akta',
                    'label' => 'Tanggal Akta',
                    'type' => 'date',
                    'required' => '0',
                    'help_text' => 'Opsional',
                ],
            ],
        ]);

        $perizinan = Perizinan::create([
            'dinas_id' => $this->dinas->id,
            'lembaga_id' => $this->lembaga->id,
            'jenis_perizinan_id' => $this->jenis->id,
            'status' => PerizinanStatus::DRAFT->value,
        ]);

        // Direction 2: Admin Lembaga sees dynamic help_text and optional field without hardcoded required
        $editResponse = $this->actingAs($this->adminLembaga)
            ->get(route('admin_lembaga.perizinan.edit', $perizinan));
        $editResponse->assertOk();
        $editResponse->assertSee('Silahkan isi dengan huruf kapital');
        $editResponse->assertSee('Boleh diisi 0 jika baru berdiri');
        $editResponse->assertSee('(opsional)');

        // Server rejects invalid number on type=number
        $this->actingAs($this->adminLembaga)
            ->postJson(route('admin_lembaga.perizinan.update_data', $perizinan), [
                'data' => [
                    'nama_yayasan' => 'YAYASAN GARUT',
                    'jumlah_rombel' => 'bukan-angka',
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('data.jumlah_rombel');

        // Server accepts numeric '0' and empty optional field
        $this->actingAs($this->adminLembaga)
            ->postJson(route('admin_lembaga.perizinan.update_data', $perizinan), [
                'data' => [
                    'nama_yayasan' => 'YAYASAN GARUT',
                    'jumlah_rombel' => '0',
                    'tanggal_akta' => '',
                ],
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        // Step 2 guard must allow passing when required number is '0' and optional field is empty
        $this->actingAs($this->adminLembaga)
            ->get(route('admin_lembaga.perizinan.edit', ['perizinan' => $perizinan->id, 'step' => 2]))
            ->assertOk();

        // Submit must succeed with '0' and empty optional field
        $this->actingAs($this->adminLembaga)
            ->post(route('admin_lembaga.perizinan.submit', $perizinan))
            ->assertRedirect(route('admin_lembaga.perizinan.index'))
            ->assertSessionHas('success');

        // Direction 3: Super Admin show uses official label from form_config and renders '0'
        $this->actingAs($this->superAdmin)
            ->get(route('super_admin.perizinan.show', $perizinan))
            ->assertOk()
            ->assertSee('Nama Yayasan Resmi')
            ->assertSee('YAYASAN GARUT');

        // Direction 3b: Finalisasi renders date/number input types + dynamic help_text
        $perizinan->update(['status' => PerizinanStatus::DISETUJUI->value]);
        $finalisasiResponse = $this->actingAs($this->superAdmin)
            ->get(route('super_admin.perizinan.finalisasi', $perizinan));
        $finalisasiResponse->assertOk();
        $finalisasiResponse->assertSee('Silahkan isi dengan huruf kapital');
        $finalisasiResponse->assertSee('type="date"', false);
        $finalisasiResponse->assertSee('type="number"', false);

        // Direction 4: Rendered certificate replaces [DATA:*] cleanly including '0'
        $rendered = $perizinan->fresh()->replaceVariables(false);
        $this->assertStringContainsString('YAYASAN GARUT', $rendered);
        $this->assertStringContainsString('0', $rendered);
    }

    public function test_excel_template_export_and_import_merge_replace_and_row_validation(): void
    {
        $this->jenis->update([
            'form_config' => [
                [
                    'name' => 'existing_only',
                    'label' => 'Field Lama',
                    'type' => 'text',
                    'required' => '1',
                    'help_text' => 'Tetap aman saat merge',
                ],
                [
                    'name' => 'nama_yayasan',
                    'label' => 'Yayasan Lama',
                    'type' => 'text',
                    'required' => '1',
                    'help_text' => '',
                ],
            ],
        ]);

        // 1. Template & Export endpoints return valid XLSX response
        $this->actingAs($this->superAdmin)
            ->get(route('super_admin.jenis_perizinan.form.template_excel', $this->jenis))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($this->superAdmin)
            ->get(route('super_admin.jenis_perizinan.form.export_excel', $this->jenis))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // Helper to build a real temporary XLSX file
        $makeXlsxUpload = function (array $rows): UploadedFile {
            $spreadsheet = new Spreadsheet();
            $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');
            $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'form_import_' . uniqid() . '.xlsx';
            (new Xlsx($spreadsheet))->save($tmpPath);
            return new UploadedFile(
                $tmpPath,
                'fields.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );
        };

        // 2. Invalid Excel (reserved key + invalid type) fails atomically without altering DB
        $invalidUpload = $makeXlsxUpload([
            ['label', 'key', 'type', 'required', 'help_text'],
            ['NPSN', 'npsn', 'text', 'Ya', 'Bentrok global'],
            ['Salah Tipe', 'salah_tipe', 'dropdown_aneh', 'Tidak', ''],
        ]);

        try {
            $this->actingAs($this->superAdmin)
                ->post(route('super_admin.jenis_perizinan.form.import_excel', $this->jenis), [
                    'excel_file' => $invalidUpload,
                    'import_mode' => 'merge',
                ])
                ->assertRedirect(route('super_admin.jenis_perizinan.form', $this->jenis))
                ->assertSessionHas('import_errors');

            $this->jenis->refresh();
            $this->assertCount(2, $this->jenis->form_config);
            $this->assertSame('Yayasan Lama', $this->jenis->form_config[1]['label']);
        } finally {
            @unlink($invalidUpload->getPathname());
        }

        // 3. Valid Merge import: updates nama_yayasan, keeps existing_only, auto-generates key when blank
        $mergeUpload = $makeXlsxUpload([
            ['label', 'key', 'type', 'required', 'help_text'],
            ['Nama Yayasan Baru', 'nama_yayasan', 'text', 'Ya', 'Silahkan isi dengan huruf kapital'],
            ['Tanggal Akta Notaris', '', 'Tanggal', 'Tidak', 'Opsional jika belum ada'],
        ]);

        try {
            $this->actingAs($this->superAdmin)
                ->post(route('super_admin.jenis_perizinan.form.import_excel', $this->jenis), [
                    'excel_file' => $mergeUpload,
                    'import_mode' => 'merge',
                ])
                ->assertRedirect(route('super_admin.jenis_perizinan.form', $this->jenis))
                ->assertSessionHas('success');

            $this->jenis->refresh();
            $this->assertCount(3, $this->jenis->form_config);
            $this->assertSame('existing_only', $this->jenis->form_config[0]['name']);
            $this->assertSame('Nama Yayasan Baru', $this->jenis->form_config[1]['label']);
            $this->assertSame('Silahkan isi dengan huruf kapital', $this->jenis->form_config[1]['help_text']);
            $this->assertSame('tanggal_akta_notaris', $this->jenis->form_config[2]['name']);
            $this->assertSame('date', $this->jenis->form_config[2]['type']);
            $this->assertSame('0', $this->jenis->form_config[2]['required']);
        } finally {
            @unlink($mergeUpload->getPathname());
        }

        // 4. Valid Replace import replaces all existing fields
        $replaceUpload = $makeXlsxUpload([
            ['label', 'key', 'type', 'required', 'help_text'],
            ['Jumlah Tutor', 'jumlah_tutor', 'Angka', 'Ya', 'Masukkan angka'],
        ]);

        try {
            $this->actingAs($this->superAdmin)
                ->post(route('super_admin.jenis_perizinan.form.import_excel', $this->jenis), [
                    'excel_file' => $replaceUpload,
                    'import_mode' => 'replace',
                ])
                ->assertRedirect(route('super_admin.jenis_perizinan.form', $this->jenis))
                ->assertSessionHas('success');

            $this->jenis->refresh();
            $this->assertCount(1, $this->jenis->form_config);
            $this->assertSame('jumlah_tutor', $this->jenis->form_config[0]['name']);
            $this->assertSame('number', $this->jenis->form_config[0]['type']);
        } finally {
            @unlink($replaceUpload->getPathname());
        }
    }
}
