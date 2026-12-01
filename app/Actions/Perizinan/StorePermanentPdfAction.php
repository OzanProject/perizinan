<?php

namespace App\Actions\Perizinan;

use App\Models\Perizinan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class StorePermanentPdfAction
{
    public function __construct(protected RenderHtmlAction $renderHtmlAction) {}

    public function handle(Perizinan $perizinan): string
    {
        $preset = \App\Models\CetakPreset::where('dinas_id', $perizinan->dinas_id)
            ->where('is_active', true)->first();

        $paperSize   = strtoupper($perizinan->jenisPerizinan->paper_size ?: ($preset->paper_size ?? 'F4'));
        $orientation = strtolower($perizinan->jenisPerizinan->orientation ?: ($preset->orientation ?? 'portrait'));

        $html = $this->renderHtmlAction->handle($perizinan, $paperSize, $orientation, true);

        $pdf = Pdf::loadHTML($html)
            ->setPaper(RenderHtmlAction::getPaperDimensionsPt($paperSize), $orientation)
            ->setOptions([
                'isRemoteEnabled'      => true,
                'isHtml5ParserEnabled' => true,
                'defaultFont'          => 'Times New Roman',
                'dpi'                  => 96,
                'fontHeightRatio'      => 0.85,
            ]);

        $folder = 'issued_pdfs/' . date('Y/m');
        if (!Storage::disk('local')->exists($folder)) {
            Storage::disk('local')->makeDirectory($folder);
        }

        $filename = "{$perizinan->id}_" . time() . ".pdf";
        $path     = "{$folder}/{$filename}";
        Storage::disk('local')->put($path, $pdf->output());

        return $path;
    }
}
