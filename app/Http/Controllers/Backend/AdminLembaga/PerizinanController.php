<?php

namespace App\Http\Controllers\Backend\AdminLembaga;

use App\Http\Controllers\Controller;
use App\Models\Perizinan;
use App\Models\JenisPerizinan;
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
    $query = Perizinan::where('lembaga_id', Auth::user()->lembaga_id)
      ->with('jenisPerizinan');

    // Filtering
    if ($request->has('status') && $request->status != '') {
      $query->where('status', $request->status);
    }

    if ($request->has('search') && $request->search != '') {
      $search = $request->search;
      $query->where(function ($q) use ($search) {
        $q->where('id', 'like', "%$search%")
          ->orWhereHas('jenisPerizinan', function ($jq) use ($search) {
            $jq->where('nama', 'like', "%$search%");
          });
      });
    }

    // Stats
    $stats = [
      'total' => Perizinan::where('lembaga_id', Auth::user()->lembaga_id)->count(),
      'pending' => Perizinan::where('lembaga_id', Auth::user()->lembaga_id)
        ->whereIn('status', [PerizinanStatus::DIAJUKAN->value, PerizinanStatus::PERBAIKAN->value])->count(),
      'siap_diambil' => Perizinan::where('lembaga_id', Auth::user()->lembaga_id)
        ->where('status', PerizinanStatus::SIAP_DIAMBIL->value)->count(),
      'selesai' => Perizinan::where('lembaga_id', Auth::user()->lembaga_id)
        ->where('status', PerizinanStatus::SELESAI->value)->count(),
    ];

    $perizinans = $query->latest()->paginate(6)->withQueryString();

    return view('backend.admin_lembaga.perizinan.index', compact('perizinans', 'stats'));
  }


  public function create()
  {
    $jenisPerizinans = JenisPerizinan::where('is_active', true)->get();
    return view('backend.admin_lembaga.perizinan.create', compact('jenisPerizinans'));
  }

  public function store(Request $request)
  {
    $user = Auth::user();

    $request->validate([
      'jenis_perizinan_ids' => 'required|array|min:1|max:3',
      'jenis_perizinan_ids.*' => [
        Rule::exists('jenis_perizinans', 'id')
          ->where('dinas_id', $user->dinas_id)
          ->where('is_active', true),
      ],
    ]);

    // Hitung berapa pengajuan aktif yang sudah dimiliki (tidak termasuk selesai atau ditolak)
    $activeCount = Perizinan::where('lembaga_id', $user->lembaga_id)
      ->whereNotIn('status', [PerizinanStatus::SELESAI->value, PerizinanStatus::DITOLAK->value])
      ->count();

    $newCount = count($request->jenis_perizinan_ids);

    if ($activeCount + $newCount > 3) {
      return back()->with('error', 'Maksimal total pengajuan aktif (sedang diproses) adalah 3. Anda saat ini memiliki ' . $activeCount . ' pengajuan aktif.');
    }

    // Cari izin sebelumnya yang sudah selesai untuk menyalin perizinan_data
    $lastPerizinan = Perizinan::where('lembaga_id', Auth::user()->lembaga_id)
      ->where('status', PerizinanStatus::SELESAI->value)
      ->latest()
      ->first();

    foreach ($request->jenis_perizinan_ids as $jp_id) {
        Perizinan::create([
          'dinas_id' => Auth::user()->dinas_id,
          'lembaga_id' => Auth::user()->lembaga_id,
          'jenis_perizinan_id' => $jp_id,
          'status' => PerizinanStatus::DRAFT->value,
          'perizinan_data' => $lastPerizinan ? $lastPerizinan->perizinan_data : null,
        ]);
    }

    return redirect()->route('admin_lembaga.perizinan.index')->with('success', $newCount . ' draf pengajuan berhasil dibuat. Silakan lengkapi berkas untuk masing-masing pengajuan.');
  }

  public function submit(Perizinan $perizinan)
  {
    $this->authorize('update', $perizinan);

    // Validasi Kelengkapan Data Detail (Form Config)
    if ($perizinan->jenisPerizinan->form_config) {
      $missing = [];
      foreach ($perizinan->jenisPerizinan->form_config as $field) {
        if (($field['required'] ?? false) && (!isset($perizinan->perizinan_data[$field['name']]) || empty($perizinan->perizinan_data[$field['name']]))) {
          $missing[] = $field['label'];
        }
      }

      if (count($missing) > 0) {
        return back()->with('error', 'Mohon lengkapi informasi detail pengajuan: ' . implode(', ', $missing));
      }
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
    $perizinan->load(['jenisPerizinan', 'discussions.user', 'dokumens']);
    $statusValue = $perizinan->status;
    return view('backend.admin_lembaga.perizinan.show', compact('perizinan', 'statusValue'));
  }

  public function edit(Request $request, Perizinan $perizinan)
  {
    $this->authorize('update', $perizinan);
    $initialStep = $request->query('step', 1);

    // Eager load everything needed for the multi-step form
    $perizinan->load(['jenisPerizinan.syarats', 'dokumens.syarat']);

    $syarats = $perizinan->jenisPerizinan->syarats;
    $uploadedDokumens = $perizinan->dokumens->keyBy('syarat_perizinan_id');

    // Server-side validation to prevent bypassing step 1
    if ($initialStep >= 2) {
      if ($perizinan->jenisPerizinan->form_config) {
        $missing = [];
        foreach ($perizinan->jenisPerizinan->form_config as $field) {
          if (($field['required'] ?? false) && (!isset($perizinan->perizinan_data[$field['name']]) || empty($perizinan->perizinan_data[$field['name']]))) {
            $missing[] = $field['label'];
          }
        }
        if (count($missing) > 0) {
          return redirect()->route('admin_lembaga.perizinan.edit', ['perizinan' => $perizinan->id, 'step' => 1])
                           ->with('error', 'Akses ditolak. Mohon lengkapi informasi detail pengajuan terlebih dahulu.');
        }
      }
    }

    // Server-side validation to prevent bypassing step 2
    if ($initialStep == 3) {
      $requiredCount = $syarats->where('is_required', true)->count();
      $uploadedCount = $uploadedDokumens->whereIn('syarat_perizinan_id', $syarats->where('is_required', true)->pluck('id'))->count();
      
      if ($uploadedCount < $requiredCount) {
        return redirect()->route('admin_lembaga.perizinan.edit', ['perizinan' => $perizinan->id, 'step' => 2])
                         ->with('error', 'Akses ditolak. Anda harus melengkapi semua dokumen wajib terlebih dahulu.');
      }
    }

    return view('backend.admin_lembaga.perizinan.edit', compact('perizinan', 'syarats', 'uploadedDokumens', 'initialStep'));
  }

  public function uploadDokumen(Request $request, Perizinan $perizinan)
  {
    $this->authorize('update', $perizinan);

    $request->validate([
      'syarat_id' => 'required|exists:syarat_perizinans,id',
      'file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120', // 5MB limit
    ]);

    $syarat = \App\Models\SyaratPerizinan::findOrFail($request->syarat_id);

    // Hapus file lama jika ada
    /** @var \App\Models\Dokumen|null $oldDokumen */
    $oldDokumen = $perizinan->dokumens()->where('syarat_perizinan_id', $syarat->id)->first();
    if ($oldDokumen) {
      \Illuminate\Support\Facades\Storage::disk('public')->delete($oldDokumen->path);
      $oldDokumen->delete();
    }

    $file = $request->file('file');
    $path = $file->store('perizinan/' . $perizinan->id, 'public');

    $perizinan->dokumens()->create([
      'syarat_perizinan_id' => $syarat->id,
      'nama_file' => $file->getClientOriginalName(),
      'path' => $path,
      'verification_status' => 'pending',
      'revision_note' => null,
      'reviewed_by' => null,
      'reviewed_at' => null,
    ]);

    return response()->json([
      'success' => true,
      'message' => 'Dokumen berhasil diunggah.',
      'path' => \Illuminate\Support\Facades\Storage::url($path),
      'id' => $perizinan->dokumens()->where('syarat_perizinan_id', $syarat->id)->first()->id,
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
      $allowedKeys = array_filter(array_column($formConfig, 'name'));
      $inputData = array_intersect_key($inputData, array_flip($allowedKeys));
    }

    $perizinan->update([
      'perizinan_data' => $inputData,
    ]);

    return back()->with('success', 'Informasi detail pengajuan berhasil disimpan.');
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
