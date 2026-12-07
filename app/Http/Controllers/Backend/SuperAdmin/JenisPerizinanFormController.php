<?php

namespace App\Http\Controllers\Backend\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\JenisPerizinan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class JenisPerizinanFormController extends Controller
{
    private const RESERVED_KEYS = [
        'nomor_surat',
        'tanggal_terbit',
        'jenis_izin',
        'nama_lembaga',
        'npsn',
        'alamat_lembaga',
        'kota_dinas',
        'provinsi_dinas',
        'alamat_dinas',
        'masa_berlaku',
        'pimpinan_nama',
        'pimpinan_jabatan',
        'pimpinan_pangkat',
        'pimpinan_nip',
        'logo_dinas',
        'watermark_logo',
        'stempel_dinas',
        'qr_code',
    ];

    public function edit(JenisPerizinan $jenisPerizinan)
    {
        abort_if($jenisPerizinan->dinas_id !== Auth::user()->dinas_id, 403);

        $templateKeys = $this->extractTemplateDataKeys($jenisPerizinan);

        $currentConfig = is_array($jenisPerizinan->form_config) ? $jenisPerizinan->form_config : [];
        $currentKeys = array_map(
            static fn ($k) => strtolower((string) $k),
            array_column($currentConfig, 'name')
        );

        $missingKeys = array_values(array_diff($templateKeys, $currentKeys));

        $suggestedFields = [];
        foreach ($missingKeys as $key) {
            if (in_array($key, self::RESERVED_KEYS, true)) {
                continue;
            }
            $suggestedFields[] = [
                'name' => $key,
                'label' => ucwords(str_replace('_', ' ', $key)),
                'type' => 'text',
                'required' => '1',
                'help_text' => '',
            ];
        }

        $existingSubmissionsCount = $jenisPerizinan->perizinans()->count();

        return view('backend.super_admin.jenis_perizinan.form', compact(
            'jenisPerizinan',
            'suggestedFields',
            'templateKeys',
            'existingSubmissionsCount'
        ));
    }

    public function update(Request $request, JenisPerizinan $jenisPerizinan)
    {
        abort_if($jenisPerizinan->dinas_id !== Auth::user()->dinas_id, 403);

        $rawFields = $request->input('fields', []);
        if (!is_array($rawFields)) {
            $rawFields = [];
        }

        // Normalisasi key ke lowercase terlebih dahulu agar pengecekan distinct & regex akurat
        $normalizedInput = array_values(array_map(function ($field) {
            if (!is_array($field)) {
                return [];
            }

            return [
                'name' => strtolower(trim((string) ($field['name'] ?? ''))),
                'label' => trim((string) ($field['label'] ?? '')),
                'type' => (string) ($field['type'] ?? 'text'),
                'required' => !empty($field['required']) && $field['required'] !== '0' ? '1' : '0',
                'help_text' => trim((string) ($field['help_text'] ?? '')),
            ];
        }, $rawFields));

        $request->merge(['fields' => $normalizedInput]);

        $fields = [];
        if (!empty($normalizedInput)) {
            $validated = $request->validate([
                'fields' => 'required|array',
                'fields.*.name' => [
                    'required',
                    'string',
                    'max:64',
                    'regex:/^[a-z][a-z0-9_]*$/',
                    'distinct',
                    function (string $attribute, mixed $value, \Closure $fail) {
                        if (in_array((string) $value, self::RESERVED_KEYS, true)) {
                            $fail("Key '{$value}' sudah digunakan oleh variabel global sistem. Gunakan nama key lain.");
                        }
                    },
                ],
                'fields.*.label' => 'required|string|max:255',
                'fields.*.type' => 'required|in:text,number,date,textarea',
                'fields.*.help_text' => 'nullable|string|max:500',
                'fields.*.required' => 'nullable',
            ], [
                'fields.*.name.regex' => 'Key harus diawali huruf kecil dan hanya boleh berisi huruf kecil, angka, serta garis bawah (_) tanpa tanda hubung (-) atau spasi.',
                'fields.*.name.distinct' => 'Terdapat Key yang duplikat. Setiap field harus memiliki Key yang unik.',
                'fields.*.label.required' => 'Label field wajib diisi.',
                'fields.*.name.required' => 'Key field wajib diisi.',
            ]);

            $fields = array_values(array_map(static fn ($f) => [
                'name' => $f['name'],
                'label' => $f['label'],
                'type' => $f['type'],
                'required' => !empty($f['required']) && $f['required'] !== '0' ? '1' : '0',
                'help_text' => trim((string) ($f['help_text'] ?? '')),
            ], $validated['fields']));
        }

        $jenisPerizinan->update([
            'form_config' => $fields,
        ]);

        return redirect()->route('super_admin.jenis_perizinan.form', $jenisPerizinan)
            ->with('success', 'Konfigurasi formulir berhasil diperbarui (' . count($fields) . ' field tersimpan).');
    }

    public function downloadTemplateExcel(JenisPerizinan $jenisPerizinan): StreamedResponse
    {
        abort_if($jenisPerizinan->dinas_id !== Auth::user()->dinas_id, 403);

        $sampleRows = [
            [
                'label' => 'Nama Yayasan',
                'name' => 'nama_yayasan',
                'type' => 'text',
                'required' => '1',
                'help_text' => 'Silahkan isi dengan huruf kapital, mis. YAYASAN HARAPAN BANGSA',
            ],
            [
                'label' => 'Jumlah Rombongan Belajar',
                'name' => 'jumlah_rombel',
                'type' => 'number',
                'required' => '1',
                'help_text' => 'Isi angka 0 jika belum memiliki rombongan belajar aktif',
            ],
            [
                'label' => 'Tanggal Akta Pendirian',
                'name' => 'tanggal_akta',
                'type' => 'date',
                'required' => '0',
                'help_text' => 'Opsional jika belum ada perubahan akta notaris',
            ],
        ];

        return $this->streamFormConfigXlsx($sampleRows, 'template_form_' . Str::slug($jenisPerizinan->nama) . '.xlsx', true);
    }

    public function exportExcel(JenisPerizinan $jenisPerizinan): StreamedResponse
    {
        abort_if($jenisPerizinan->dinas_id !== Auth::user()->dinas_id, 403);

        $rows = is_array($jenisPerizinan->form_config) ? $jenisPerizinan->form_config : [];
        $filename = 'form_config_' . Str::slug($jenisPerizinan->nama) . '_' . date('Ymd') . '.xlsx';

        return $this->streamFormConfigXlsx($rows, $filename, false);
    }

    public function importExcel(Request $request, JenisPerizinan $jenisPerizinan)
    {
        abort_if($jenisPerizinan->dinas_id !== Auth::user()->dinas_id, 403);

        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv|max:2048',
            'import_mode' => 'required|in:merge,replace',
        ], [
            'excel_file.required' => 'Silakan pilih file Excel (.xlsx, .xls, atau .csv) terlebih dahulu.',
            'excel_file.mimes' => 'Format file harus .xlsx, .xls, atau .csv.',
            'excel_file.max' => 'Ukuran file maksimal 2MB.',
        ]);

        try {
            $spreadsheet = IOFactory::load($request->file('excel_file')->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $rawRows = $sheet->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            return redirect()
                ->route('super_admin.jenis_perizinan.form', $jenisPerizinan)
                ->with('error', 'File Excel tidak dapat dibaca. Pastikan file tidak rusak dan berformat .xlsx/.xls/.csv.');
        }

        if (count($rawRows) < 2) {
            return redirect()
                ->route('super_admin.jenis_perizinan.form', $jenisPerizinan)
                ->with('error', 'File Excel kosong atau tidak memiliki baris data di bawah header.');
        }

        // Petakan header kolom secara fleksibel (case-insensitive)
        $headerRow = array_map(
            static fn ($cell) => strtolower(trim((string) preg_replace('/[^a-z0-9_]+/i', '_', (string) $cell), '_')),
            $rawRows[0] ?? []
        );

        $colMap = [
            'label' => $this->findColumnIndex($headerRow, ['label', 'label_field', 'nama_field', 'nama_isian']),
            'name' => $this->findColumnIndex($headerRow, ['key', 'name', 'kode', 'key_id', 'unique_id']),
            'type' => $this->findColumnIndex($headerRow, ['type', 'tipe', 'tipe_input']),
            'required' => $this->findColumnIndex($headerRow, ['required', 'wajib', 'wajib_diisi']),
            'help_text' => $this->findColumnIndex($headerRow, ['help_text', 'keterangan', 'keterangan_pengisian', 'petunjuk', 'petunjuk_pengisian', 'deskripsi']),
        ];

        if ($colMap['label'] === null) {
            return redirect()
                ->route('super_admin.jenis_perizinan.form', $jenisPerizinan)
                ->with('error', 'Header kolom "label" tidak ditemukan pada baris pertama. Gunakan Template Excel yang disediakan.');
        }

        $importedFields = [];
        $seenKeys = [];
        $rowErrors = [];

        foreach (array_slice($rawRows, 1) as $offset => $row) {
            $excelRowNumber = $offset + 2;

            // Lewati baris yang seluruh selnya kosong
            $nonEmptyCells = array_filter($row, static fn ($v) => trim((string) $v) !== '');
            if (empty($nonEmptyCells)) {
                continue;
            }

            $label = trim((string) ($row[$colMap['label']] ?? ''));
            $rawKey = $colMap['name'] !== null ? trim((string) ($row[$colMap['name']] ?? '')) : '';
            $rawType = $colMap['type'] !== null ? trim((string) ($row[$colMap['type']] ?? '')) : 'text';
            $rawRequired = $colMap['required'] !== null ? trim((string) ($row[$colMap['required']] ?? '')) : '1';
            $helpText = $colMap['help_text'] !== null ? trim((string) ($row[$colMap['help_text']] ?? '')) : '';

            if ($label === '') {
                $rowErrors[] = "Baris {$excelRowNumber}: Kolom Label wajib diisi.";
                continue;
            }
            if (mb_strlen($label) > 255) {
                $rowErrors[] = "Baris {$excelRowNumber}: Label maksimal 255 karakter.";
                continue;
            }

            // Auto-generate key snake_case dari label bila kolom key dikosongkan
            if ($rawKey === '') {
                $key = strtolower((string) preg_replace('/[^a-z0-9]+/i', '_', $label));
                $key = trim((string) preg_replace('/_+/', '_', $key), '_');
                $key = preg_replace('/^[^a-z]+/', '', $key) ?? '';
            } else {
                $key = strtolower($rawKey);
            }

            if ($key === '' || mb_strlen($key) > 64 || !preg_match('/^[a-z][a-z0-9_]*$/', $key)) {
                $rowErrors[] = "Baris {$excelRowNumber}: Key '{$rawKey}' tidak valid (harus diawali huruf kecil dan hanya huruf/angka/underscore tanpa spasi atau tanda hubung).";
                continue;
            }

            if (in_array($key, self::RESERVED_KEYS, true)) {
                $rowErrors[] = "Baris {$excelRowNumber}: Key '{$key}' bentrok dengan variabel global sistem.";
                continue;
            }

            if (isset($seenKeys[$key])) {
                $rowErrors[] = "Baris {$excelRowNumber}: Key '{$key}' duplikat dengan baris {$seenKeys[$key]}.";
                continue;
            }

            $normalizedType = $this->normalizeFieldType($rawType);
            if ($normalizedType === null) {
                $rowErrors[] = "Baris {$excelRowNumber}: Tipe '{$rawType}' tidak dikenali (gunakan: text, number, date, atau textarea).";
                continue;
            }

            if (mb_strlen($helpText) > 500) {
                $rowErrors[] = "Baris {$excelRowNumber}: Keterangan pengisian maksimal 500 karakter.";
                continue;
            }

            $required = $this->normalizeRequiredFlag($rawRequired);

            $seenKeys[$key] = $excelRowNumber;
            $importedFields[] = [
                'name' => $key,
                'label' => $label,
                'type' => $normalizedType,
                'required' => $required,
                'help_text' => $helpText,
            ];
        }

        if (!empty($rowErrors)) {
            return redirect()
                ->route('super_admin.jenis_perizinan.form', $jenisPerizinan)
                ->with('error', 'Import Excel dibatalkan karena terdapat kesalahan pada beberapa baris. Data lama tidak diubah.')
                ->with('import_errors', $rowErrors);
        }

        if (empty($importedFields)) {
            return redirect()
                ->route('super_admin.jenis_perizinan.form', $jenisPerizinan)
                ->with('error', 'Tidak ada baris field valid yang ditemukan di dalam file Excel.');
        }

        $mode = $request->input('import_mode', 'merge');

        if ($mode === 'replace') {
            $finalFields = $importedFields;
            $message = 'Import berhasil (Ganti Semua): ' . count($finalFields) . ' field diterapkan ke formulir.';
        } else {
            $existingFields = is_array($jenisPerizinan->form_config) ? array_values($jenisPerizinan->form_config) : [];
            $existingIndexByKey = [];
            foreach ($existingFields as $i => $ef) {
                $k = strtolower((string) ($ef['name'] ?? ''));
                if ($k !== '') {
                    $existingIndexByKey[$k] = $i;
                }
            }

            $added = 0;
            $updated = 0;
            foreach ($importedFields as $imp) {
                $k = $imp['name'];
                if (isset($existingIndexByKey[$k])) {
                    $existingFields[$existingIndexByKey[$k]] = $imp;
                    $updated++;
                } else {
                    $existingFields[] = $imp;
                    $existingIndexByKey[$k] = count($existingFields) - 1;
                    $added++;
                }
            }

            $finalFields = array_values($existingFields);
            $message = "Import berhasil (Gabung): {$added} field baru ditambahkan, {$updated} field diperbarui.";
        }

        $jenisPerizinan->update([
            'form_config' => $finalFields,
        ]);

        return redirect()
            ->route('super_admin.jenis_perizinan.form', $jenisPerizinan)
            ->with('success', $message);
    }

    /**
     * Bangun & stream file XLSX untuk Template / Export Form Config.
     *
     * @param array<int, array<string, mixed>> $rows
     */
    private function streamFormConfigXlsx(array $rows, string $filename, bool $includeGuideSheet): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Form Fields');

        $headers = ['label', 'key', 'type', 'required', 'help_text'];
        $sheet->fromArray($headers, null, 'A1');

        $sheet->getStyle('A1:E1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1D4ED8'],
            ],
        ]);

        $rowNum = 2;
        foreach ($rows as $field) {
            $isReq = !empty($field['required']) && $field['required'] !== '0';
            $sheet->fromArray([
                (string) ($field['label'] ?? ''),
                strtolower((string) ($field['name'] ?? '')),
                (string) ($field['type'] ?? 'text'),
                $isReq ? 'Ya' : 'Tidak',
                (string) ($field['help_text'] ?? ''),
            ], null, 'A' . $rowNum);
            $rowNum++;
        }

        $sheet->getColumnDimension('A')->setWidth(30);
        $sheet->getColumnDimension('B')->setWidth(24);
        $sheet->getColumnDimension('C')->setWidth(14);
        $sheet->getColumnDimension('D')->setWidth(14);
        $sheet->getColumnDimension('E')->setWidth(52);

        if ($includeGuideSheet) {
            $guide = $spreadsheet->createSheet();
            $guide->setTitle('Panduan Pengisian');
            $guide->fromArray([
                ['Kolom', 'Keterangan', 'Nilai yang Didukung'],
                ['label', 'Nama label yang tampil di form lembaga (WAJIB)', 'Teks bebas maks 255 karakter'],
                ['key', 'Kode unik variabel [DATA:KEY] (opsional, otomatis dari label jika kosong)', 'Huruf kecil, angka, underscore (_) tanpa spasi/tanda hubung'],
                ['type', 'Jenis input formulir', 'text, number, date, textarea'],
                ['required', 'Apakah wajib diisi oleh lembaga', 'Ya / Tidak (atau 1 / 0)'],
                ['help_text', 'Keterangan/petunjuk pengisian di bawah kolom input (opsional)', 'Mis. Silahkan isi dengan huruf kapital'],
            ], null, 'A1');
            $guide->getStyle('A1:C1')->getFont()->setBold(true);
            $guide->getColumnDimension('A')->setWidth(16);
            $guide->getColumnDimension('B')->setWidth(48);
            $guide->getColumnDimension('C')->setWidth(52);
            $spreadsheet->setActiveSheetIndex(0);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function findColumnIndex(array $headers, array $candidates): ?int
    {
        foreach ($candidates as $candidate) {
            $idx = array_search($candidate, $headers, true);
            if ($idx !== false) {
                return (int) $idx;
            }
        }
        return null;
    }

    private function normalizeFieldType(string $raw): ?string
    {
        $val = strtolower(trim($raw));
        if ($val === '' || in_array($val, ['text', 'teks', 'teks biasa', 'string'], true)) {
            return 'text';
        }
        if (in_array($val, ['number', 'angka', 'numeric', 'integer'], true)) {
            return 'number';
        }
        if (in_array($val, ['date', 'tanggal'], true)) {
            return 'date';
        }
        if (in_array($val, ['textarea', 'paragraf', 'paragraph', 'longtext'], true)) {
            return 'textarea';
        }
        return null;
    }

    private function normalizeRequiredFlag(string $raw): string
    {
        $val = strtolower(trim($raw));
        if (in_array($val, ['0', 'tidak', 'no', 'false', 'opsional', 'optional', 'n'], true)) {
            return '0';
        }
        return '1';
    }

    /**
     * Ekstrak semua [DATA:KEY] dari template HTML maupun ${DATA:KEY} dari template DOCX.
     *
     * @return array<int, string>
     */
    private function extractTemplateDataKeys(JenisPerizinan $jenisPerizinan): array
    {
        $extracted = [];

        if (!empty($jenisPerizinan->template_html)) {
            if (preg_match_all('/\[DATA:([A-Za-z0-9_]+)\]/i', $jenisPerizinan->template_html, $matches) && !empty($matches[1])) {
                foreach ($matches[1] as $m) {
                    $extracted[] = strtolower($m);
                }
            }
        }

        if (!empty($jenisPerizinan->template_word_path)) {
            $docxPath = storage_path('app/public/' . $jenisPerizinan->template_word_path);
            if (is_file($docxPath) && class_exists(ZipArchive::class)) {
                $zip = new ZipArchive();
                if ($zip->open($docxPath) === true) {
                    $xmlParts = ['word/document.xml', 'word/header1.xml', 'word/footer1.xml'];
                    foreach ($xmlParts as $part) {
                        $xml = $zip->getFromName($part);
                        if (!is_string($xml) || $xml === '') {
                            continue;
                        }
                        $plain = strip_tags($xml);
                        if (preg_match_all('/(?:\$\{DATA:|\[DATA:)([A-Za-z0-9_]+)(?:\}|\])/i', $plain, $docxMatches) && !empty($docxMatches[1])) {
                            foreach ($docxMatches[1] as $m) {
                                $extracted[] = strtolower($m);
                            }
                        }
                    }
                    $zip->close();
                }
            }
        }

        return array_values(array_unique($extracted));
    }
}
