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
    $dinas = $user->dinas;
    $isSuperAdmin = $user->hasRole('super_admin');

    $baseLembagaQuery = Lembaga::where('dinas_id', $user->dinas_id);
    $basePerizinanQuery = Perizinan::where('dinas_id', $user->dinas_id);

    $roleLabel = 'Super Admin Dinas';
    if ($user->hasRole('bidang_dikmas')) {
      $roleLabel = 'Seksi DIKMAS';
      $baseLembagaQuery->whereIn('jenjang', ['PKBM', 'LKP']);
      $basePerizinanQuery->whereHas('lembaga', function ($q) {
        $q->whereIn('jenjang', ['PKBM', 'LKP']);
      });
    } elseif ($user->hasRole('bidang_paud')) {
      $roleLabel = 'Seksi PAUD';
      $baseLembagaQuery->whereIn('jenjang', ['KB', 'TK', 'PAUD', 'SPS', 'TPA']);
      $basePerizinanQuery->whereHas('lembaga', function ($q) {
        $q->whereIn('jenjang', ['KB', 'TK', 'PAUD', 'SPS', 'TPA']);
      });
    }

    // 1 query GROUP BY untuk seluruh status perizinan
    $statusCounts = (clone $basePerizinanQuery)
      ->selectRaw('status, COUNT(*) as total')
      ->groupBy('status')
      ->pluck('total', 'status');

    $diajukanCount = (int) $statusCounts->get(PerizinanStatus::DIAJUKAN->value, 0);
    $perbaikanCount = (int) $statusCounts->get(PerizinanStatus::PERBAIKAN->value, 0);
    $antrianCetakCount = (int) $statusCounts->get(PerizinanStatus::DISETUJUI->value, 0);
    $siapDiambilCount = (int) $statusCounts->get(PerizinanStatus::SIAP_DIAMBIL->value, 0);
    $selesaiCount = (int) $statusCounts->get(PerizinanStatus::SELESAI->value, 0);
    $ditolakCount = (int) $statusCounts->get(PerizinanStatus::DITOLAK->value, 0);
    $draftCount = (int) $statusCounts->get(PerizinanStatus::DRAFT->value, 0);

    $totalLembaga = (clone $baseLembagaQuery)->count();
    $lembagaTanpaAdmin = $isSuperAdmin
      ? (clone $baseLembagaQuery)->whereDoesntHave('users', function ($q) {
          $q->role('admin_lembaga');
        })->count()
      : 0;

    $stats = [
      'total_lembaga' => $totalLembaga,
      'lembaga_tanpa_admin' => $lembagaTanpaAdmin,
      'total_pengajuan' => (int) $statusCounts->sum(),
      'draft' => $draftCount,
      'pending' => $diajukanCount,
      'perbaikan' => $perbaikanCount,
      'antrian_cetak' => $antrianCetakCount,
      'siap_diambil' => $siapDiambilCount,
      'selesai' => $selesaiCount,
      'ditolak' => $ditolakCount,
      'disetujui' => $antrianCetakCount + $siapDiambilCount + $selesaiCount,
    ];

    $pengajuanTerbaru = (clone $basePerizinanQuery)
      ->with(['lembaga', 'jenisPerizinan'])
      ->latest()
      ->latest('id')
      ->limit(6)
      ->get();

    // Chart Data: 6 Bulan Terakhir (1 query + startOfMonth agar bebas bug tgl 29-31)
    $startOfSixMonths = now()->startOfMonth()->subMonths(5);
    $monthlyRows = (clone $basePerizinanQuery)
      ->where('created_at', '>=', $startOfSixMonths)
      ->get(['created_at'])
      ->groupBy(static fn ($row) => $row->created_at?->format('Y-m'))
      ->map->count();

    $chartData = [
      'labels' => [],
      'data' => [],
    ];

    for ($i = 5; $i >= 0; $i--) {
      $monthDate = now()->startOfMonth()->subMonths($i);
      $monthKey = $monthDate->format('Y-m');
      $chartData['labels'][] = $monthDate->translatedFormat('M Y');
      $chartData['data'][] = (int) ($monthlyRows->get($monthKey, 0));
    }

    $statusChart = [
      'labels' => ['Menunggu Verifikasi', 'Perbaikan', 'Antrian SK', 'Siap Diambil', 'Selesai', 'Ditolak'],
      'data' => [$diajukanCount, $perbaikanCount, $antrianCetakCount, $siapDiambilCount, $selesaiCount, $ditolakCount],
      'colors' => ['#f59e0b', '#ef4444', '#3b82f6', '#06b6d4', '#22c55e', '#6b7280'],
    ];

    return view('backend.super_admin.dashboard', compact(
      'dinas',
      'roleLabel',
      'isSuperAdmin',
      'stats',
      'pengajuanTerbaru',
      'chartData',
      'statusChart'
    ));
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
