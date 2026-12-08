<?php

namespace App\Http\Controllers\Backend\AdminLembaga;

use App\Http\Controllers\Controller;
use App\Models\Perizinan;
use App\Models\JenisPerizinan;
use App\Models\Jenjang;
use App\Models\Dokumen;
use App\Enums\PerizinanStatus;
use App\Services\PerizinanWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PerizinanController extends Controller
{
  protected $workflowService;

  public function __construct(PerizinanWorkflowService $workflowService)
  {
    $this->workflowService = $workflowService;
  }

  public function index(Request $request)
  {
    $user = Auth::user();
    $lembagaId = $user->lembaga_id;
    $maxActive = 3;

    // 1 query GROUP BY untuk seluruh ringkasan status (menggantikan 4 query COUNT terpisah)
    $statusCounts = Perizinan::where('lembaga_id', $lembagaId)
      ->selectRaw('status, COUNT(*) as total')
      ->groupBy('status')
      ->pluck('total', 'status');

    $totalAll = (int) $statusCounts->sum();
    $selesaiCount = (int) $statusCounts->get(PerizinanStatus::SELESAI->value, 0);
    $ditolakCount = (int) $statusCounts->get(PerizinanStatus::DITOLAK->value, 0);
    $siapDiambilCount = (int) $statusCounts->get(PerizinanStatus::SIAP_DIAMBIL->value, 0);
    $perbaikanCount = (int) $statusCounts->get(PerizinanStatus::PERBAIKAN->value, 0);
    $activeCount = max(0, $totalAll - $selesaiCount - $ditolakCount);

    $stats = [
      'total' => $totalAll,
      'pending' => (int) $statusCounts->get(PerizinanStatus::DIAJUKAN->value, 0) + $perbaikanCount,
      'perbaikan' => $perbaikanCount,
      'siap_diambil' => $siapDiambilCount,
      'selesai' => $selesaiCount,
      'active' => $activeCount,
      'remaining_slots' => max(0, $maxActive - $activeCount),
      'max_active' => $maxActive,
    ];

    $query = Perizinan::where('lembaga_id', $lembagaId)
      ->with(['jenisPerizinan', 'lembaga'])
      ->withCount([
        'dokumens as revision_dokumens_count' => function ($q) {
          $q->where('verification_status', 'revision');
        },
      ]);

    // Filter status (validasi terhadap enum yang sah)
    $allowedStatuses = array_map(static fn ($s) => $s->value, PerizinanStatus::cases());
    $activeStatus = (string) $request->input('status', '');
    if ($activeStatus !== '' && in_array($activeStatus, $allowedStatuses, true)) {
      $query->where('status', $activeStatus);
    } else {
      $activeStatus = '';
    }

    // Pencarian (ID / #00013 / #REQ-13, Nomor Surat, Nama Jenis Izin)
    if ($request->filled('search')) {
      $search = trim((string) $request->input('search'));
      $numericId = ltrim(preg_replace('/^#?(?:REQ-)?/i', '', $search) ?? '', '0');
      $query->where(function ($q) use ($search, $numericId) {
        $q->where('nomor_surat', 'like', "%{$search}%")
          ->orWhereHas('jenisPerizinan', function ($jq) use ($search) {
            $jq->where('nama', 'like', "%{$search}%")
              ->orWhere('kode', 'like', "%{$search}%");
          });
        if ($numericId !== '' && ctype_digit($numericId)) {
          $q->orWhere('id', (int) $numericId);
        }
      });
    }

    $sort = (string) $request->input('sort', 'terbaru');
    match ($sort) {
      'terlama' => $query->oldest(),
      'diperbarui' => $query->orderByDesc('updated_at'),
      default => $query->latest(),
    };

    $allowedPerPage = [6, 12, 24];
    $perPage = (int) $request->input('per_page', 6);
    if (!in_array($perPage, $allowedPerPage, true)) {
      $perPage = 6;
    }

    $perizinans = $query->paginate($perPage)->withQueryString();

    return view('backend.admin_lembaga.perizinan.index', compact(
      'perizinans',
      'stats',
      'statusCounts',
      'activeStatus',
      'sort',
      'perPage'
    ));
  }


  public function create(Request $request)
  {
    $user = Auth::user();
    $lembaga = $user->lembaga;
    $maxActive = 3;

    $jenisPerizinans = JenisPerizinan::where('dinas_id', $user->dinas_id)
      ->where('is_active', true)
      ->with([
        'syarats' => function ($q) {
          $q->orderByDesc('is_required')->orderBy('id');
        },
      ])
      ->withCount([
        'syarats',
        'syarats as required_syarats_count' => function ($q) {
          $q->where('is_required', true);
        },
      ])
      ->orderBy('kode')
      ->orderBy('nama')
      ->get();

    $jenjangSeksiMap = Jenjang::all(['nama', 'seksi'])
      ->mapWithKeys(function ($j) {
        return [strtoupper(trim((string) $j->nama)) => $this->normalizeSeksi($j->seksi)];
      })
      ->all();

    $jenisPerizinans->each(function ($jp) use ($jenjangSeksiMap) {
      $jp->resolved_seksi = $this->resolveJenisSeksi($jp, $jenjangSeksiMap);
    });

    $activePerizinans = Perizinan::where('lembaga_id', $user->lembaga_id)
      ->whereNotIn('status', [PerizinanStatus::SELESAI->value, PerizinanStatus::DITOLAK->value])
      ->get(['id', 'jenis_perizinan_id', 'status']);

    $activeCount = $activePerizinans->count();
    $remainingSlots = max(0, $maxActive - $activeCount);
    $activeJenisIds = $activePerizinans->pluck('jenis_perizinan_id')->unique()->values()->all();

    $seksiCounts = [
      'all' => $jenisPerizinans->count(),
      'dikmas' => $jenisPerizinans->where('resolved_seksi', 'dikmas')->count(),
      'paud' => $jenisPerizinans->where('resolved_seksi', 'paud')->count(),
      'lainnya' => $jenisPerizinans->where('resolved_seksi', 'lainnya')->count(),
    ];

    $lembagaJenjangKey = strtoupper(trim((string) ($lembaga?->jenjang ?? '')));
    $recommendedSeksi = $jenjangSeksiMap[$lembagaJenjangKey] ?? 'all';
    if ($recommendedSeksi !== 'all' && ($seksiCounts[$recommendedSeksi] ?? 0) === 0) {
      $recommendedSeksi = 'all';
    }

    $requestedJenisId = (int) $request->query('jenis_perizinan_id', 0);
    $preselectedJenis = $remainingSlots > 0 && $requestedJenisId > 0
      ? $jenisPerizinans->firstWhere('id', $requestedJenisId)
      : null;
    $preselectedJenisId = $preselectedJenis?->id;
    if ($preselectedJenis && $recommendedSeksi !== 'all' && $preselectedJenis->resolved_seksi !== $recommendedSeksi) {
      $recommendedSeksi = 'all';
    }

    return view('backend.admin_lembaga.perizinan.create', compact(
      'lembaga',
      'jenisPerizinans',
      'maxActive',
      'activeCount',
      'remainingSlots',
      'activeJenisIds',
      'seksiCounts',
      'recommendedSeksi',
      'preselectedJenisId'
    ));
  }

  public function store(Request $request)
  {
    $user = Auth::user();

    $request->validate([
      'jenis_perizinan_ids' => 'required|array|min:1|max:3',
      'jenis_perizinan_ids.*' => [
        'distinct',
        Rule::exists('jenis_perizinans', 'id')
          ->where('dinas_id', $user->dinas_id)
          ->where('is_active', true),
      ],
    ], [
      'jenis_perizinan_ids.required' => 'Silakan pilih minimal 1 jenis perizinan terlebih dahulu.',
      'jenis_perizinan_ids.max' => 'Anda hanya dapat memilih maksimal 3 jenis perizinan sekaligus.',
    ]);

    $selectedIds = array_values(array_unique(array_map('intval', $request->input('jenis_perizinan_ids', []))));

    // Hitung berapa pengajuan aktif yang sudah dimiliki (tidak termasuk selesai atau ditolak)
    $activeCount = Perizinan::where('lembaga_id', $user->lembaga_id)
      ->whereNotIn('status', [PerizinanStatus::SELESAI->value, PerizinanStatus::DITOLAK->value])
      ->count();

    $newCount = count($selectedIds);

    if ($activeCount + $newCount > 3) {
      return back()
        ->withInput()
        ->with('error', 'Maksimal total pengajuan aktif (sedang diproses) adalah 3. Anda saat ini memiliki ' . $activeCount . ' pengajuan aktif (tersisa ' . max(0, 3 - $activeCount) . ' slot).');
    }

    $jenisModels = JenisPerizinan::whereIn('id', $selectedIds)
      ->where('dinas_id', $user->dinas_id)
      ->get()
      ->keyBy('id');

    $lastFinishedOverall = Perizinan::where('lembaga_id', $user->lembaga_id)
      ->where('status', PerizinanStatus::SELESAI->value)
      ->whereNotNull('perizinan_data')
      ->latest()
      ->first();

    $created = [];
    foreach ($selectedIds as $jpId) {
      $jenis = $jenisModels->get($jpId);
      $lastSameJenis = Perizinan::where('lembaga_id', $user->lembaga_id)
        ->where('jenis_perizinan_id', $jpId)
        ->where('status', PerizinanStatus::SELESAI->value)
        ->whereNotNull('perizinan_data')
        ->latest()
        ->first();

      $sourceData = $lastSameJenis?->perizinan_data ?? $lastFinishedOverall?->perizinan_data;
      $prefilledData = null;

      if (is_array($sourceData) && is_array($jenis?->form_config) && !empty($jenis->form_config)) {
        $allowedKeys = array_filter(array_column($jenis->form_config, 'name'));
        $filtered = array_intersect_key($sourceData, array_flip($allowedKeys));
        $prefilledData = !empty($filtered) ? $filtered : null;
      }

      $created[] = Perizinan::create([
        'dinas_id' => $user->dinas_id,
        'lembaga_id' => $user->lembaga_id,
        'jenis_perizinan_id' => $jpId,
        'status' => PerizinanStatus::DRAFT->value,
        'perizinan_data' => $prefilledData,
      ]);
    }

    if (count($created) === 1) {
      return redirect()
        ->route('admin_lembaga.perizinan.edit', $created[0])
        ->with('success', 'Draf pengajuan berhasil dibuat. Silakan lengkapi informasi dan unggah berkas persyaratan.');
    }

    return redirect()
      ->route('admin_lembaga.perizinan.index')
      ->with('success', $newCount . ' draf pengajuan berhasil dibuat. Silakan lengkapi data & berkas untuk masing-masing pengajuan.');
  }

  private function normalizeSeksi(?string $seksi): string
  {
    $val = strtolower(trim((string) $seksi));
    if (str_contains($val, 'dikmas')) {
      return 'dikmas';
    }
    if (str_contains($val, 'paud')) {
      return 'paud';
    }
    return 'lainnya';
  }

  private function resolveJenisSeksi(JenisPerizinan $jp, array $jenjangSeksiMap): string
  {
    $kode = strtoupper(trim((string) ($jp->kode ?? '')));
    if ($kode !== '' && isset($jenjangSeksiMap[$kode])) {
      return $jenjangSeksiMap[$kode];
    }

    // Cocokkan prefix kode (mis. PKBM-01 -> PKBM)
    $kodePrefix = strtoupper((string) preg_split('/[\s\-_\/]+/', $kode)[0]);
    if ($kodePrefix !== '' && isset($jenjangSeksiMap[$kodePrefix])) {
      return $jenjangSeksiMap[$kodePrefix];
    }

    // Fallback: cocokkan nama jenjang pada nama layanan (batas kata)
    $namaUpper = strtoupper((string) ($jp->nama ?? ''));
    foreach ($jenjangSeksiMap as $jenjangName => $seksi) {
      if ($jenjangName !== '' && preg_match('/\b' . preg_quote($jenjangName, '/') . '\b/', $namaUpper)) {
        return $seksi;
      }
    }

    return 'lainnya';
  }

  public function submit(Perizinan $perizinan)
  {
    $this->authorize('update', $perizinan);
    $perizinan->loadMissing(['jenisPerizinan.syarats', 'dokumens']);

    // 1. Validasi Kelengkapan Data Detail (Form Config)
    if (is_array($perizinan->jenisPerizinan?->form_config)) {
      $missing = [];
      foreach ($perizinan->jenisPerizinan->form_config as $field) {
        $key = $field['name'] ?? null;
        if ($key && $this->isFieldRequired($field) && $this->isFieldValueEmpty($perizinan->perizinan_data[$key] ?? null)) {
          $missing[] = $field['label'] ?? $key;
        }
      }

      if (count($missing) > 0) {
        return redirect()
          ->route('admin_lembaga.perizinan.edit', ['perizinan' => $perizinan->id, 'step' => 1])
          ->with('error', 'Mohon lengkapi informasi detail pengajuan: ' . implode(', ', $missing));
      }
    }

    // 2. Validasi Kelengkapan Dokumen Persyaratan Wajib
    $requiredSyarats = $perizinan->jenisPerizinan?->syarats->where('is_required', true) ?? collect();
    $uploadedBySyarat = $perizinan->dokumens->keyBy('syarat_perizinan_id');
    $missingDocs = [];
    foreach ($requiredSyarats as $syarat) {
      if (!$uploadedBySyarat->has($syarat->id)) {
        $missingDocs[] = $syarat->nama_dokumen;
      }
    }

    if (count($missingDocs) > 0) {
      return redirect()
        ->route('admin_lembaga.perizinan.edit', ['perizinan' => $perizinan->id, 'step' => 2])
        ->with('error', 'Mohon unggah seluruh berkas wajib terlebih dahulu: ' . implode(', ', $missingDocs));
    }

    // 3. Validasi Tidak Ada Dokumen yang Masih Berstatus Perlu Revisi
    $unfixedRevisions = $perizinan->dokumens->where('verification_status', 'revision');
    if ($unfixedRevisions->isNotEmpty()) {
      return redirect()
        ->route('admin_lembaga.perizinan.edit', ['perizinan' => $perizinan->id, 'step' => 2])
        ->with('error', 'Masih terdapat ' . $unfixedRevisions->count() . ' berkas bertanda "Perlu Revisi" yang belum diganti. Silakan unggah ulang berkas tersebut terlebih dahulu.');
    }

    try {
      $this->workflowService->transitionTo($perizinan, PerizinanStatus::DIAJUKAN, 'Pengajuan oleh lembaga');
      return redirect()->route('admin_lembaga.perizinan.index')->with('success', 'Perizinan berhasil diajukan.');
    } catch (\Exception $e) {
      return back()->with('error', $e->getMessage());
    }
  }

  public function show(Perizinan $perizinan)
  {
    $this->authorize('view', $perizinan);
    $perizinan->load([
      'lembaga',
      'dinas',
      'jenisPerizinan',
      'dokumens.syarat',
      'discussions.user',
      'statusLogs' => function ($q) {
        $q->with('user')->latest();
      },
    ]);
    $statusValue = $perizinan->status;
    return view('backend.admin_lembaga.perizinan.show', compact('perizinan', 'statusValue'));
  }

  public function edit(Request $request, Perizinan $perizinan)
  {
    $this->authorize('update', $perizinan);
    $initialStep = max(1, min(3, (int) $request->query('step', 1)));

    // Eager load everything needed for the multi-step form & discussion panel
    $perizinan->load([
      'jenisPerizinan.syarats' => function ($q) {
        $q->orderByDesc('is_required')->orderBy('id');
      },
      'dokumens.syarat',
      'discussions.user',
    ]);

    $syarats = $perizinan->jenisPerizinan->syarats;
    $uploadedDokumens = $perizinan->dokumens->keyBy('syarat_perizinan_id');

    // Server-side validation to prevent bypassing step 1
    if ($initialStep >= 2) {
      if (is_array($perizinan->jenisPerizinan?->form_config)) {
        $missing = [];
        foreach ($perizinan->jenisPerizinan->form_config as $field) {
          $key = $field['name'] ?? null;
          if ($key && $this->isFieldRequired($field) && $this->isFieldValueEmpty($perizinan->perizinan_data[$key] ?? null)) {
            $missing[] = $field['label'] ?? $key;
          }
        }
        if (count($missing) > 0) {
          return redirect()->route('admin_lembaga.perizinan.edit', ['perizinan' => $perizinan->id, 'step' => 1])
            ->with('error', 'Akses ditolak. Mohon lengkapi informasi detail pengajuan terlebih dahulu: ' . implode(', ', $missing));
        }
      }
    }

    // Server-side validation to prevent bypassing step 2
    if ($initialStep === 3) {
      $requiredIds = $syarats->where('is_required', true)->pluck('id');
      $requiredCount = $requiredIds->count();
      $uploadedCount = $uploadedDokumens->whereIn('syarat_perizinan_id', $requiredIds)->count();

      if ($uploadedCount < $requiredCount) {
        return redirect()->route('admin_lembaga.perizinan.edit', ['perizinan' => $perizinan->id, 'step' => 2])
          ->with('error', 'Akses ditolak. Anda harus melengkapi semua dokumen wajib terlebih dahulu.');
      }

      if ($perizinan->dokumens->where('verification_status', 'revision')->isNotEmpty()) {
        return redirect()->route('admin_lembaga.perizinan.edit', ['perizinan' => $perizinan->id, 'step' => 2])
          ->with('error', 'Masih ada berkas yang ditandai Perlu Revisi. Silakan ganti berkas tersebut sebelum mengirim ulang.');
      }
    }

    return view('backend.admin_lembaga.perizinan.edit', compact('perizinan', 'syarats', 'uploadedDokumens', 'initialStep'));
  }

  public function uploadDokumen(Request $request, Perizinan $perizinan)
  {
    $this->authorize('update', $perizinan);

    $request->validate([
      'syarat_id' => [
        'required',
        Rule::exists('syarat_perizinans', 'id')
          ->where('jenis_perizinan_id', $perizinan->jenis_perizinan_id),
      ],
      'file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120', // 5MB limit
    ], [
      'syarat_id.exists' => 'Jenis berkas persyaratan tidak sesuai dengan layanan perizinan ini.',
      'file.mimes' => 'Format file harus PDF, JPG, JPEG, atau PNG.',
      'file.max' => 'Ukuran file maksimal 5MB.',
    ]);

    $syarat = \App\Models\SyaratPerizinan::where('id', $request->input('syarat_id'))
      ->where('jenis_perizinan_id', $perizinan->jenis_perizinan_id)
      ->firstOrFail();

    $file = $request->file('file');
    $path = $file->store('perizinan/' . $perizinan->id, 'public');

    /** @var \App\Models\Dokumen|null $oldDokumen */
    $oldDokumen = $perizinan->dokumens()->where('syarat_perizinan_id', $syarat->id)->first();
    $oldPath = $oldDokumen?->path;

    if ($oldDokumen) {
      $oldDokumen->update([
        'nama_file' => $file->getClientOriginalName(),
        'path' => $path,
        'verification_status' => 'pending',
        'revision_note' => null,
        'reviewed_by' => null,
        'reviewed_at' => null,
      ]);
      $dokumen = $oldDokumen;
    } else {
      $dokumen = $perizinan->dokumens()->create([
        'syarat_perizinan_id' => $syarat->id,
        'nama_file' => $file->getClientOriginalName(),
        'path' => $path,
        'verification_status' => 'pending',
        'revision_note' => null,
        'reviewed_by' => null,
        'reviewed_at' => null,
      ]);
    }

    if ($oldPath && $oldPath !== $path) {
      \Illuminate\Support\Facades\Storage::disk('public')->delete($oldPath);
    }

    return response()->json([
      'success' => true,
      'message' => 'Dokumen berhasil diunggah.',
      'path' => \Illuminate\Support\Facades\Storage::url($path),
      'id' => $dokumen->id,
    ]);
  }

  public function deleteDokumen(Perizinan $perizinan, Dokumen $dokumen)
  {
    $this->authorize('update', $perizinan);

    if ($dokumen->perizinan_id !== $perizinan->id) {
      return response()->json(['success' => false, 'message' => 'Dokumen tidak valid.'], 403);
    }

    \Illuminate\Support\Facades\Storage::disk('public')->delete($dokumen->path);
    $dokumen->delete();

    return response()->json([
      'success' => true,
      'message' => 'Dokumen berhasil dihapus.'
    ]);
  }

  public function update(Request $request, Perizinan $perizinan)
  {
    $this->authorize('update', $perizinan);
    // This is now likely empty or simple redirect as sub-steps handle the actual updates
    return redirect()->route('admin_lembaga.perizinan.show', $perizinan)->with('success', 'Data pengajuan telah diperbarui.');
  }

  public function updateData(Request $request, Perizinan $perizinan)
  {
    $this->authorize('update', $perizinan);

    $inputData = $request->input('data', []);
    if (!is_array($inputData)) {
      $inputData = [];
    }

    $formConfig = $perizinan->jenisPerizinan?->form_config;
    if (is_array($formConfig) && !empty($formConfig)) {
      $rules = [];
      $attributes = [];
      $allowedKeys = [];

      foreach ($formConfig as $field) {
        $key = $field['name'] ?? null;
        if (!$key) {
          continue;
        }
        $allowedKeys[] = $key;
        $fieldRules = [$this->isFieldRequired($field) ? 'required' : 'nullable'];

        $type = $field['type'] ?? 'text';
        if ($type === 'number') {
          $fieldRules[] = 'numeric';
        } elseif ($type === 'date') {
          $fieldRules[] = 'date';
        } else {
          $fieldRules[] = 'string';
          $fieldRules[] = 'max:5000';
        }

        $rules['data.' . $key] = $fieldRules;
        $attributes['data.' . $key] = $field['label'] ?? $key;
      }

      if (!empty($rules)) {
        $request->validate($rules, [], $attributes);
      }

      $inputData = array_intersect_key($inputData, array_flip($allowedKeys));
    }

    $perizinan->update([
      'perizinan_data' => $inputData,
    ]);

    if ($request->expectsJson()) {
      return response()->json([
        'success' => true,
        'message' => 'Informasi detail pengajuan berhasil disimpan.',
      ]);
    }

    return back()->with('success', 'Informasi detail pengajuan berhasil disimpan.');
  }

  private function isFieldRequired(array $field): bool
  {
    $req = $field['required'] ?? false;
    return $req === true || $req === 1 || $req === '1';
  }

  private function isFieldValueEmpty(mixed $value): bool
  {
    if ($value === null) {
      return true;
    }
    if (is_string($value)) {
      return trim($value) === '';
    }
    if (is_array($value)) {
      return count($value) === 0;
    }
    return false;
  }

  public function confirmTaken(Perizinan $perizinan)
  {
    $this->authorize('confirmTaken', $perizinan);

    if ($perizinan->status !== PerizinanStatus::SIAP_DIAMBIL->value) {
      return back()->with('warning', 'Hanya pengajuan dengan status Siap Diambil yang dapat dikonfirmasi.');
    }

    try {
      $this->workflowService->transitionTo($perizinan, PerizinanStatus::SELESAI, 'Dokumen diterima oleh lembaga');
      return redirect()->route('admin_lembaga.perizinan.show', $perizinan)->with('success', 'Konfirmasi berhasil. Status pengajuan kini Selesai.');
    } catch (\Exception $e) {
      return back()->with('error', $e->getMessage());
    }
  }

  public function destroy(Perizinan $perizinan)
  {
    $this->authorize('delete', $perizinan);

    if (!in_array($perizinan->status, ['draft', 'perbaikan'])) {
      return back()->with('error', 'Pengajuan yang sedang diproses tidak dapat dihapus.');
    }

    $perizinan->delete();
    return redirect()->route('admin_lembaga.perizinan.index')->with('success', 'Pengajuan berhasil dihapus.');
  }

  public function receipt(Perizinan $perizinan)
  {
    $this->authorize('view', $perizinan);
    $perizinan->load(['lembaga', 'jenisPerizinan', 'dinas']);

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('backend.admin_lembaga.perizinan.receipt', compact('perizinan'))
      ->setPaper('a4', 'portrait');

    return $pdf->stream('tanda-terima-' . $perizinan->id . '.pdf');
  }
}
