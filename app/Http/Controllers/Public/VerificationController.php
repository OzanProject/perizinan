<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Perizinan;
use App\Actions\Perizinan\GeneratePdfAction;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
  protected $generatePdfAction;

  public function __construct(GeneratePdfAction $generatePdfAction)
  {
    $this->generatePdfAction = $generatePdfAction;
  }

  /**
   * Public Verification Page
   */
  public function verify($hash)
  {
    // Try to find by hash (Phase 5 requirement) or qr_token (Barcode)
    $perizinan = Perizinan::where('document_hash', $hash)->orWhere('qr_token', $hash)->first();

    if (!$perizinan) {
      return view('public.verify', [
        'success' => false,
        'message' => 'Dokumen tidak ditemukan atau Hash tidak valid.',
      ]);
    }

    // Recalculate hash on-the-fly to check for database tampering
    $currentHash = hash('sha256', $perizinan->snapshot_html ?? '');
    $isValid = ($currentHash === $perizinan->document_hash);

    // Load relations for display
    $perizinan->load(['lembaga', 'jenisPerizinan', 'dinas']);

    return view('public.verify', [
      'success' => true,
      'isValid' => $isValid,
      'perizinan' => $perizinan,
      'currentHash' => $currentHash,
      'storedHash' => $perizinan->document_hash
    ]);
  }

  public function download($hash)
  {
    $perizinan = Perizinan::where('document_hash', $hash)->orWhere('qr_token', $hash)->first();

    if (!$perizinan) {
      abort(404, 'Dokumen tidak ditemukan.');
    }

    if ($perizinan->pdf_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($perizinan->pdf_path)) {
      return \Illuminate\Support\Facades\Storage::disk('local')->download(
        $perizinan->pdf_path,
        basename($perizinan->pdf_path)
      );
    }

    // Jika belum ada file fisik, generate on the fly
    return $this->generatePdfAction->handle($perizinan);
  }
}

