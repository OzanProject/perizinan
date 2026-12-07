<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Lembaga;
use App\Models\Perizinan;
use App\Enums\PerizinanStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
  public function index()
  {
    $user = Auth::user();

    if ($user->hasAnyRole(['super_admin', 'bidang_dikmas', 'bidang_paud'])) {
      return $this->superAdminDashboard($user);
    } elseif ($user->hasRole('admin_lembaga')) {
      return $this->adminLembagaDashboard($user);
    }

    return view('backend.dashboard');
  }

  private function superAdminDashboard($user)
  {
    $baseLembagaQuery = Lembaga::where('dinas_id', $user->dinas_id);
    $basePerizinanQuery = Perizinan::where('dinas_id', $user->dinas_id);

    // Filter berdasarkan role bidang
    if ($user->hasRole('bidang_dikmas')) {
      $baseLembagaQuery->whereIn('jenjang', ['PKBM', 'LKP']);
      $basePerizinanQuery->whereHas('lembaga', function ($q) {
        $q->whereIn('jenjang', ['PKBM', 'LKP']);
      });
    } elseif ($user->hasRole('bidang_paud')) {
      $baseLembagaQuery->whereIn('jenjang', ['KB', 'TK', 'PAUD', 'SPS', 'TPA']);
      $basePerizinanQuery->whereHas('lembaga', function ($q) {
        $q->whereIn('jenjang', ['KB', 'TK', 'PAUD', 'SPS', 'TPA']);
      });
    }

    $stats = [
      'total_lembaga' => (clone $baseLembagaQuery)->count(),
      'pending' => (clone $basePerizinanQuery)
        ->where('status', PerizinanStatus::DIAJUKAN->value)
        ->count(),
      'disetujui' => (clone $basePerizinanQuery)
        ->whereIn('status', [
          PerizinanStatus::DISETUJUI->value,
          PerizinanStatus::SIAP_DIAMBIL->value,
          PerizinanStatus::SELESAI->value
        ])->count(),
      'perbaikan' => (clone $basePerizinanQuery)
        ->where('status', PerizinanStatus::PERBAIKAN->value)
        ->count(),
    ];

    $pengajuanTerbaru = (clone $basePerizinanQuery)
      ->with(['lembaga', 'jenisPerizinan'])
      ->latest()
      ->latest('id')
      ->limit(5)
      ->get();

    // Chart Data: 6 Bulan Terakhir
    $chartData = [
      'labels' => [],
      'data' => []
    ];

    for ($i = 5; $i >= 0; $i--) {
      $date = now()->subMonths($i);
      $monthName = $date->translatedFormat('F');
      $count = (clone $basePerizinanQuery)
        ->whereMonth('created_at', $date->month)
        ->whereYear('created_at', $date->year)
        ->count();

      $chartData['labels'][] = $monthName;
      $chartData['data'][] = $count;
    }

    return view('backend.super_admin.dashboard', compact('stats', 'pengajuanTerbaru', 'chartData'));
  }

  private function adminLembagaDashboard($user)
  {
    $lembaga = $user->lembaga;
    if ($lembaga) {
      $lembaga->loadMissing('dinas');
    }

    $lembagaId = $user->lembaga_id;
    $maxActive = 3;

    $statusCounts = Perizinan::where('lembaga_id', $lembagaId)
      ->selectRaw('status, COUNT(*) as total')
      ->groupBy('status')
      ->pluck('total', 'status');

    $total = (int) $statusCounts->sum();
    $draft = (int) $statusCounts->get(PerizinanStatus::DRAFT->value, 0);
    $diajukan = (int) $statusCounts->get(PerizinanStatus::DIAJUKAN->value, 0);
    $perbaikan = (int) $statusCounts->get(PerizinanStatus::PERBAIKAN->value, 0);
    $disetujuiOnly = (int) $statusCounts->get(PerizinanStatus::DISETUJUI->value, 0);
    $siapDiambil = (int) $statusCounts->get(PerizinanStatus::SIAP_DIAMBIL->value, 0);
    $selesai = (int) $statusCounts->get(PerizinanStatus::SELESAI->value, 0);
    $ditolak = (int) $statusCounts->get(PerizinanStatus::DITOLAK->value, 0);
    $active = max(0, $total - $selesai - $ditolak);

    $stats = [
      'total_pengajuan' => $total,
      'draft' => $draft,
      'sedang_proses' => $diajukan + $perbaikan + $disetujuiOnly,
      'perbaikan' => $perbaikan,
      'siap_diambil' => $siapDiambil,
      'disetujui' => $disetujuiOnly + $siapDiambil + $selesai,
      'selesai' => $selesai,
      'ditolak' => $ditolak,
      'active' => $active,
      'max_active' => $maxActive,
      'remaining_slots' => max(0, $maxActive - $active),
    ];

    $recentPerizinans = Perizinan::where('lembaga_id', $lembagaId)
      ->with(['jenisPerizinan'])
      ->withCount([
        'dokumens as revision_dokumens_count' => function ($q) {
          $q->where('verification_status', 'revision');
        },
      ])
      ->latest()
      ->latest('id')
      ->limit(5)
      ->get();

    $perizinan = $recentPerizinans->first();

    $profileCompleteness = 0;
    if ($lembaga) {
      $trackedFields = [
        'nama_lembaga', 'npsn', 'kecamatan', 'alamat', 'logo',
        'telepon', 'email', 'sk_pendirian', 'sk_izin_operasional', 'visi',
      ];
      $filled = 0;
      foreach ($trackedFields as $field) {
        if (!empty($lembaga->{$field})) {
          $filled++;
        }
      }
      $profileCompleteness = (int) round(($filled / count($trackedFields)) * 100);
    }

    return view('backend.admin_lembaga.dashboard', compact(
      'lembaga',
      'perizinan',
      'recentPerizinans',
      'stats',
      'profileCompleteness'
    ));
  }
}
