<?php

namespace App\Services;

use App\Models\Dinas;

class TemplateSanitizationService
{
    /**
     * Sanitize template HTML: strip dangerous scripts/event handlers and restore [LOGO_DINAS].
     */
    public function execute(string $html, ?Dinas $dinas): string
    {
        // 1. Bersihkan tag berbahaya (script, iframe, object, embed)
        $sanitizedHtml = preg_replace('/<(script|iframe|object|embed)\b[^>]*>.*?<\/\1>/is', '', $html);
        $sanitizedHtml = preg_replace('/<(script|iframe|object|embed)\b[^>]*\/?>/is', '', $sanitizedHtml);

        // 2. Bersihkan inline event handler (onclick, onerror, onload, dll.) dan URI javascript:
        $sanitizedHtml = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $sanitizedHtml);
        $sanitizedHtml = preg_replace('/(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2/i', '$1=$2#$2', $sanitizedHtml);

        // 3. Kembalikan marker data-logo menjadi placeholder [LOGO_DINAS]
        $sanitizedHtml = preg_replace('/<img[^>]*data-logo=["\']1["\'][^>]*\/?>/i', '[LOGO_DINAS]', $sanitizedHtml);

        // 4. Fallback: cari img yang src-nya mengarah ke /storage/ path logo dinas
        if ($dinas && $dinas->logo) {
            $logoFileName = basename($dinas->logo);
            $sanitizedHtml = preg_replace(
                '/<img[^>]*src=["\'][^"\']*' . preg_quote($logoFileName, '/') . '[^"\']*["\'][^>]*\/?>/i',
                '[LOGO_DINAS]',
                $sanitizedHtml
            );
        }

        return $sanitizedHtml;
    }
}
