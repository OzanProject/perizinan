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

    $isIssued = in_array($perizinan->status, [
      \App\Enums\PerizinanStatus::SIAP_DIAMBIL->value,
      \App\Enums\PerizinanStatus::SELESAI->value,
    ], true);

    $verificationState = 'pending'; // pending | valid | tampered
    $currentHash = null;

    if (!empty($perizinan->snapshot_html) && !empty($perizinan->document_hash)) {
      $currentHash = hash('sha256', $perizinan->snapshot_html);
      $verificationState = hash_equals($perizinan->document_hash, $currentHash) ? 'valid' : 'tampered';
    } elseif ($isIssued && !empty($perizinan->document_hash)) {
      // Dokumen terbit versi lama (sebelum snapshot_html disimpan) tetap valid selama PDF/hash tercatat
      $currentHash = $perizinan->document_hash;
      $verificationState = 'valid';
    } elseif ($isIssued) {
      $verificationState = 'valid';
    }

    $isValid = ($verificationState === 'valid');

    // Load relations for display
    $perizinan->load(['lembaga', 'jenisPerizinan', 'dinas']);

    return view('public.verify', [
      'success' => true,
      'isValid' => $isValid,
      'verificationState' => $verificationState,
      'perizinan' => $perizinan,
      'currentHash' => $currentHash,
      'storedHash' => $perizinan->document_hash,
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

