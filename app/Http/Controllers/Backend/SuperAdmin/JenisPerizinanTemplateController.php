<?php

namespace App\Http\Controllers\Backend\SuperAdmin;

use App\Actions\Perizinan\RenderHtmlAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateJenisPerizinanTemplateRequest;
use App\Models\CetakPreset;
use App\Models\Dinas;
use App\Models\JenisPerizinan;
use App\Models\Lembaga;
use App\Models\Perizinan;
use App\Services\CertificateTemplateService;
use App\Services\TemplateSanitizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class JenisPerizinanTemplateController extends Controller
{
    public function edit(JenisPerizinan $jenisPerizinan)
    {
        abort_if($jenisPerizinan->dinas_id !== Auth::user()->dinas_id, 403);

        $dinas = Auth::user()->dinas;
        abort_if(!$dinas, 403, 'Data Dinas tidak ditemukan.');

        $presets = CertificateTemplateService::getPresets();
        $logoUrl = $dinas->logo ? asset('storage/' . $dinas->logo) : null;
        $watermarkUrl = $dinas->watermark_img ? asset('storage/' . $dinas->watermark_img) : $logoUrl;
        $frameUrl = $dinas->watermark_border_img ? asset('storage/' . $dinas->watermark_border_img) : null;
        $watermarkEnabled = (bool) ($dinas->watermark_enabled ?? true);
        $watermarkOpacity = $dinas->watermark_opacity ?? 0.1;

        $activePreset = CetakPreset::where('dinas_id', $dinas->id)
            ->where('is_active', true)
            ->first();

        $framePaths = $this->resolveFramePaths($dinas, $frameUrl);

        return view('backend.super_admin.jenis_perizinan.template', compact(
            'jenisPerizinan',
            'presets',
            'logoUrl',
            'watermarkUrl',
            'frameUrl',
            'framePaths',
            'watermarkEnabled',
            'watermarkOpacity',
            'activePreset',
            'dinas'
        ));
    }

    public function update(
        UpdateJenisPerizinanTemplateRequest $request,
        JenisPerizinan $jenisPerizinan,
        TemplateSanitizationService $sanitizationService
    ) {
        abort_if($jenisPerizinan->dinas_id !== Auth::user()->dinas_id, 403);

        try {
            $dinas = Auth::user()->dinas;
            $html = $sanitizationService->execute($request->input('template_html'), $dinas);
            $jenisPerizinan->validateTemplate($html);

            $dataToUpdate = [
                'template_html' => $html,
                'use_border' => $request->input('use_border') == '1',
                'border_type' => $request->input('border_type'),
                'paper_size' => $request->filled('paper_size')
                    ? strtoupper($request->input('paper_size'))
                    : ($jenisPerizinan->paper_size ?: 'F4'),
                'orientation' => $request->filled('orientation')
                    ? strtolower($request->input('orientation'))
                    : ($jenisPerizinan->orientation ?: 'portrait'),
                'use_watermark' => $request->input('use_watermark') == '1',
            ];

            if ($request->boolean('remove_template_word') && $jenisPerizinan->template_word_path) {
                Storage::disk('public')->delete($jenisPerizinan->template_word_path);
                $dataToUpdate['template_word_path'] = null;
            }

            if ($request->hasFile('template_word')) {
                if ($jenisPerizinan->template_word_path) {
                    Storage::disk('public')->delete($jenisPerizinan->template_word_path);
                }

                $file = $request->file('template_word');
                $filename = 'word_template_' . $jenisPerizinan->id . '_' . time() . '.' . $file->getClientOriginalExtension();
                $dataToUpdate['template_word_path'] = $file->storeAs('templates/word', $filename, 'public');
            }

            $jenisPerizinan->update($dataToUpdate);

            return redirect()->route('super_admin.jenis_perizinan.index')
                ->with('success', 'Template sertifikat berhasil diperbarui.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Render live 1:1 print preview using RenderHtmlAction without persisting changes.
     */
    public function preview(
        Request $request,
        JenisPerizinan $jenisPerizinan,
        TemplateSanitizationService $sanitizationService,
        RenderHtmlAction $renderHtmlAction
    ): JsonResponse {
        abort_if($jenisPerizinan->dinas_id !== Auth::user()->dinas_id, 403);

        $request->validate([
            'template_html' => ['required', 'string'],
            'paper_size' => ['nullable', 'in:A4,F4,A3,LETTER,a4,f4,a3,letter'],
            'orientation' => ['nullable', 'in:portrait,landscape'],
            'border_type' => ['nullable', 'in:default,paud,lkp,pkbm'],
            'use_border' => ['nullable'],
            'use_watermark' => ['nullable'],
        ]);

        $dinas = Auth::user()->dinas;
        abort_if(!$dinas, 403, 'Data Dinas tidak ditemukan.');

        $sanitizedHtml = $sanitizationService->execute($request->input('template_html'), $dinas);
        $paperSize = strtoupper($request->input('paper_size') ?: ($jenisPerizinan->paper_size ?: 'F4'));
        $orientation = strtolower($request->input('orientation') ?: ($jenisPerizinan->orientation ?: 'portrait'));

        $virtualJenis = $jenisPerizinan->replicate();
        $virtualJenis->template_html = $sanitizedHtml;
        $virtualJenis->paper_size = $paperSize;
        $virtualJenis->orientation = $orientation;
        $virtualJenis->use_border = $request->input('use_border') == '1';
        $virtualJenis->border_type = $request->input('border_type');
        $virtualJenis->use_watermark = $request->input('use_watermark') == '1';

        $sampleLembaga = Lembaga::where('dinas_id', $dinas->id)->first() ?? new Lembaga([
            'nama_lembaga' => 'PKBM HARAPAN BANGSA',
            'npsn' => 'P2960001',
            'alamat' => 'Jl. Pembangunan No. 10, ' . ($dinas->kabupaten ?? 'Garut'),
            'jenjang' => 'PKBM',
        ]);

        $sampleData = [];
        if (is_array($jenisPerizinan->form_config)) {
            foreach ($jenisPerizinan->form_config as $field) {
                $name = $field['name'] ?? '';
                if ($name !== '') {
                    $sampleData[$name] = $field['label'] ?? ucwords(str_replace('_', ' ', $name));
                }
            }
        }

        $virtualPerizinan = new Perizinan([
            'dinas_id' => $dinas->id,
            'nomor_surat' => '001/' . ($dinas->kode_surat ?? 'DISDIK') . '/' . date('Y'),
            'tanggal_terbit' => now(),
            'pimpinan_nama' => $dinas->pimpinan_nama,
            'pimpinan_jabatan' => $dinas->pimpinan_jabatan,
            'pimpinan_pangkat' => $dinas->pimpinan_pangkat,
            'pimpinan_nip' => $dinas->pimpinan_nip,
            'perizinan_data' => $sampleData,
        ]);
        $virtualPerizinan->qr_token = Str::uuid()->toString();
        $virtualPerizinan->setRelation('dinas', $dinas);
        $virtualPerizinan->setRelation('jenisPerizinan', $virtualJenis);
        $virtualPerizinan->setRelation('lembaga', $sampleLembaga);

        $html = $renderHtmlAction->handle($virtualPerizinan, $paperSize, $orientation, false);

        return response()->json([
            'success' => true,
            'html' => $html,
            'paper_size' => $paperSize,
            'orientation' => $orientation,
        ]);
    }

    private function resolveFramePaths(Dinas $dinas, ?string $frameUrl): array
    {
        $defaultFallback = file_exists(public_path('images/default-border.png'))
            ? asset('images/default-border.png')
            : '';
        $paudFallback = file_exists(public_path('images/bingkai-paud.jpg'))
            ? asset('images/bingkai-paud.jpg')
            : $defaultFallback;
        $pkbmFallback = file_exists(public_path('images/bingkai-pkbm.jpg'))
            ? asset('images/bingkai-pkbm.jpg')
            : ($frameUrl ?: $defaultFallback);

        return [
            'default' => $frameUrl ?: $defaultFallback,
            'paud' => $dinas->watermark_border_paud_img ? asset('storage/' . $dinas->watermark_border_paud_img) : $paudFallback,
            'lkp' => $pkbmFallback,
            'pkbm' => $pkbmFallback,
        ];
    }
}
