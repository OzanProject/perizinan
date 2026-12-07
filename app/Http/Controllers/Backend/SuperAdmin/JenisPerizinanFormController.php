<?php

namespace App\Http\Controllers\Backend\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\JenisPerizinan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
