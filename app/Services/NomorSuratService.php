<?php

namespace App\Services;

use App\Models\Perizinan;
use Illuminate\Support\Facades\DB;

class NomorSuratService
{
  /**
   * Generate nomor surat format: {urutan}/{kode_dinas}/{tahun}
   */
  public function generate(Perizinan $perizinan): string
  {
    return DB::transaction(function () use ($perizinan) {
      $year = now()->year;
      $kodeDinas = $perizinan->dinas->kode_surat;

      // Cari urutan terbesar di tahun ini untuk dinas tersebut agar aman jika ada pembatalan persetujuan
      $existingNumbers = Perizinan::where('dinas_id', $perizinan->dinas_id)
        ->whereYear('approved_at', $year)
        ->whereNotNull('nomor_surat')
        ->lockForUpdate() // Mencegah race condition
        ->pluck('nomor_surat');

      $maxSeq = 0;
      foreach ($existingNumbers as $nomor) {
        $parts = explode('/', (string) $nomor);
        if (isset($parts[0]) && is_numeric($parts[0])) {
          $maxSeq = max($maxSeq, (int) $parts[0]);
        }
      }

      $nextNum = str_pad((string) ($maxSeq + 1), 3, '0', STR_PAD_LEFT);

      return "{$nextNum}/{$kodeDinas}/{$year}";
    });
  }
}
