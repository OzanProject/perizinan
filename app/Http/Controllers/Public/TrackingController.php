<?php

namespace App\Http\Controllers\Public;

use App\Enums\PerizinanStatus;
use App\Http\Controllers\Controller;
use App\Models\Dinas;
use App\Models\Perizinan;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
  public function index()
  {
    return redirect()->route('landing.track');
  }

  public function track(Request $request)
  {
    // Mendukung parameter 'id' (lama) maupun 'q' (standar pencarian)
    $rawSearch = trim((string) ($request->query('id') ?? $request->query('q') ?? ''));

    if ($rawSearch === '') {
      return response()->json([
        'success' => false,
        'data' => [],
        'message' => 'Silakan masukkan NPSN, Nama Lembaga, Nomor Pengajuan (#ID), atau Nomor Surat.',
      ], 422);
    }

    // Deteksi format Nomor Pengajuan (#12, #00012, REQ-12)
    $isExplicitRequestId = (bool) preg_match('/^(?:#|REQ-#?)0*([1-9][0-9]*)$/i', $rawSearch, $idMatch);
    $parsedId = $isExplicitRequestId ? (int) $idMatch[1] : null;

    // Cegah enumerasi massal memakai 1-2 karakter acak (kecuali #ID eksplisit)
    if (!$isExplicitRequestId && mb_strlen($rawSearch) < 3) {
      return response()->json([
        'success' => false,
        'data' => [],
        'message' => 'Masukkan minimal 3 karakter (NPSN, Nama Lembaga, atau Nomor Surat), atau gunakan format #ID pengajuan.',
      ], 422);
    }

    if (mb_strlen($rawSearch) > 100) {
      return response()->json([
        'success' => false,
        'data' => [],
        'message' => 'Kata kunci pencarian terlalu panjang (maksimal 100 karakter).',
      ], 422);
    }

    $escapedSearch = addcslashes($rawSearch, '%_\\');
    $dinas = Dinas::first();

    $query = Perizinan::query()
      ->with([
        'jenisPerizinan:id,nama,kode',
        'lembaga:id,nama_lembaga,npsn,kecamatan',
      ])
      // Jangan pernah mengekspos draf yang belum diajukan oleh lembaga ke publik
      ->where('status', '!=', PerizinanStatus::DRAFT->value);

    if ($dinas) {
      $query->where('dinas_id', $dinas->id);
    }

    $query->where(function ($q) use ($rawSearch, $escapedSearch, $parsedId) {
      if ($parsedId !== null) {
        $q->where('id', $parsedId);
        return;
      }

      $q->whereHas('lembaga', function ($lq) use ($rawSearch, $escapedSearch) {
        $lq->where('npsn', $rawSearch)
          ->orWhere('nama_lembaga', 'like', "%{$escapedSearch}%");
      })->orWhere('nomor_surat', 'like', "%{$escapedSearch}%");
    });

    $maxResults = 20;
    $totalMatched = (clone $query)->count();

    if ($totalMatched === 0) {
      return response()->json([
        'success' => false,
        'data' => [],
        'total' => 0,
        'message' => 'Data pengajuan untuk "' . $rawSearch . '" tidak ditemukan. Pastikan NPSN, nama lembaga, atau nomor pengajuan sudah benar.',
      ], 404);
    }

    $results = $query
      ->latest()
      ->latest('id')
      ->limit($maxResults)
      ->get();

    $formattedData = $results->map(function (Perizinan $perizinan) {
      $status = PerizinanStatus::tryFrom((string) $perizinan->status) ?? PerizinanStatus::DIAJUKAN;
      $isReady = in_array($status, [PerizinanStatus::SIAP_DIAMBIL, PerizinanStatus::SELESAI], true);
      $verifyToken = $perizinan->document_hash ?: $perizinan->qr_token;

      return [
        'id' => $perizinan->id,
        'kode_pengajuan' => '#' . str_pad((string) $perizinan->id, 5, '0', STR_PAD_LEFT),
        'lembaga' => $perizinan->lembaga->nama_lembaga ?? 'Lembaga Tidak Diketahui',
        'npsn' => $perizinan->lembaga->npsn ?? null,
        'kecamatan' => $perizinan->lembaga->kecamatan ?? null,
        'jenis' => $perizinan->jenisPerizinan->nama ?? 'Layanan Perizinan',
        'jenis_kode' => $perizinan->jenisPerizinan->kode ?? null,
        'status' => $status->label(),
        'status_code' => $status->value,
        'status_color' => $status->color(),
        'tanggal' => $perizinan->created_at ? $perizinan->created_at->translatedFormat('d F Y') : '-',
        'updated_at' => $perizinan->updated_at ? $perizinan->updated_at->diffForHumans() : null,
        // Gunakan deskripsi status publik agar catatan verifikator & diskusi internal tetap privat
        'keterangan' => $status->description(),
        'latest_discussion' => null,
        'is_ready' => $isReady,
        'nomor_surat' => $isReady ? $perizinan->nomor_surat : null,
        'verify_url' => ($isReady && !empty($verifyToken))
          ? route('perizinan.verify', $verifyToken)
          : null,
      ];
    })->values();

    return response()->json([
      'success' => true,
      'data' => $formattedData,
      'total' => $totalMatched,
      'truncated' => $totalMatched > $maxResults,
    ]);
  }
}
