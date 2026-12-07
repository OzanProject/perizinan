<?php

namespace App\Http\Controllers\Backend\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Dokumen;
use App\Models\Perizinan;
use App\Models\JenisPerizinan;
use App\Models\Lembaga;
use App\Models\SyaratPerizinan;
use App\Models\User;
use App\Enums\PerizinanStatus;
use App\Services\PerizinanWorkflowService;
use App\Services\NomorSuratService;
use App\Models\CetakPreset;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Arr;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class PerizinanController extends Controller
{
  // Menggunakan Constructor Property Promotion (Fitur PHP modern untuk kode lebih ringkas)
  public function __construct(
    protected PerizinanWorkflowService $workflowService,
    protected NomorSuratService $nomorSuratService
  ) {
  }

  public function index(Request $request): View
  {
    $user = Auth::user();
    $isSuperAdmin = $user->hasRole('super_admin');
    $showTrash = $isSuperAdmin && $request->boolean('trash');

    $activeScope = $this->scopePerizinanByActor(Perizinan::query(), $user);

    $statusCounts = (clone $activeScope)
      ->select('status', DB::raw('COUNT(*) as total'))
      ->groupBy('status')
      ->pluck('total', 'status');

    $trashedCount = $isSuperAdmin
      ? Perizinan::onlyTrashed()->where('dinas_id', $user->dinas_id)->count()
      : 0;

    $query = $showTrash
      ? Perizinan::onlyTrashed()->where('dinas_id', $user->dinas_id)->with(['lembaga', 'jenisPerizinan'])
      : (clone $activeScope)->with(['lembaga', 'jenisPerizinan']);

    // Pencarian Dinamis (ID, Nomor Surat, Nama Lembaga, NPSN, Jenis Izin)
    if ($request->filled('search')) {
      $search = trim((string) $request->search);
      $query->where(function ($q) use ($search) {
        $q->whereHas('lembaga', function ($ql) use ($search) {
          $ql->where('nama_lembaga', 'like', "%{$search}%")
            ->orWhere('npsn', 'like', "%{$search}%");
        })->orWhereHas('jenisPerizinan', function ($qj) use ($search) {
          $qj->where('nama', 'like', "%{$search}%");
        })->orWhere('nomor_surat', 'like', "%{$search}%")
          ->orWhere('id', 'like', "%{$search}%");
      });
    }

    // Filter Jenis Izin
    if ($request->filled('jenis_perizinan_id')) {
      $query->where('jenis_perizinan_id', $request->integer('jenis_perizinan_id'));
    }

    // Filter Tahun
    $selectedYear = $request->filled('year') ? (int) $request->input('year') : null;
    if ($selectedYear) {
      $query->whereYear('created_at', $selectedYear);
    }

    // Filter Rentang Tanggal
    if ($request->filled('start_date')) {
      $query->whereDate('created_at', '>=', $request->start_date);
    }
    if ($request->filled('end_date')) {
      $query->whereDate('created_at', '<=', $request->end_date);
    }

    // Filter Status
    if ($request->filled('status')) {
      $query->where('status', $request->status);
    }

    // Pengurutan (Sorting)
    $sort = $request->input('sort', 'terbaru');
    match ($sort) {
      'terlama' => $query->oldest(),
      'lembaga_asc' => $query->orderBy(
        Lembaga::select('nama_lembaga')->whereColumn('lembagas.id', 'perizinans.lembaga_id')->limit(1),
        'asc'
      ),
      'lembaga_desc' => $query->orderBy(
        Lembaga::select('nama_lembaga')->whereColumn('lembagas.id', 'perizinans.lembaga_id')->limit(1),
        'desc'
      ),
      'nomor_asc' => $query->orderByRaw("CASE WHEN nomor_surat IS NULL OR nomor_surat = '' THEN 1 ELSE 0 END, nomor_surat ASC"),
      default => $showTrash ? $query->orderByDesc('deleted_at') : $query->latest(),
    };

    $perPage = (int) $request->input('per_page', 15);
    if (!in_array($perPage, [15, 25, 50, 100], true)) {
      $perPage = 15;
    }

    $perizinans = $query->paginate($perPage)->withQueryString();
    $jenisPerizinans = JenisPerizinan::where('dinas_id', $user->dinas_id)
      ->orderBy('nama')
      ->get(['id', 'nama']);

    $yearExpr = DB::getDriverName() === 'sqlite'
      ? "CAST(strftime('%Y', created_at) AS INTEGER)"
      : 'YEAR(created_at)';

    $availableYears = (clone $activeScope)
      ->selectRaw("DISTINCT {$yearExpr} as yr")
      ->orderByDesc('yr')
      ->pluck('yr')
      ->filter()
      ->values();

    return view('backend.super_admin.perizinan.index', compact(
      'perizinans',
      'jenisPerizinans',
      'statusCounts',
      'sort',
      'perPage',
      'selectedYear',
      'availableYears',
      'showTrash',
      'trashedCount'
    ));
  }

  private function scopePerizinanByActor(Builder $query, User $user): Builder
  {
    $query->where('dinas_id', $user->dinas_id);

    if ($user->hasRole('bidang_dikmas')) {
      $query->whereHas('lembaga', function ($q) {
        $q->whereIn('jenjang', ['PKBM', 'LKP']);
      });
    } elseif ($user->hasRole('bidang_paud')) {
      $query->whereHas('lembaga', function ($q) {
        $q->whereIn('jenjang', ['KB', 'TK', 'PAUD', 'SPS', 'TPA']);
      });
    }

    return $query;
  }

  public function show(Perizinan $perizinan): View
  {
    $this->authorize('view', $perizinan);
    $perizinan->load([
      'lembaga',
      'jenisPerizinan.syarats',
      'discussions.user',
      'dinas',
      'dokumens.syarat',
      'dokumens.reviewer',
    ]);

    return view('backend.super_admin.perizinan.show', compact('perizinan'));
  }

  public function approve(Perizinan $perizinan): RedirectResponse
  {
    if ($perizinan->status !== PerizinanStatus::DIAJUKAN->value) {
      return back()->with('warning', 'Pengajuan ini sudah diproses atau tidak dalam status Menunggu Verifikasi.');
    }

    $this->authorize('verify', $perizinan);

    try {
      DB::beginTransaction();

      $catatan = request('catatan', 'Disetujui oleh Dinas');
      $this->workflowService->transitionTo($perizinan, PerizinanStatus::DISETUJUI, $catatan);

      DB::commit();
      return back()->with('success', 'Perizinan berhasil disetujui.');
    } catch (\Exception $e) {
      DB::rollBack();
      Log::error('Gagal menyetujui perizinan: ' . $e->getMessage());
      return back()->with('error', 'Terjadi kesalahan sistem saat menyetujui perizinan.');
    }
  }

  public function cancelApproval(Request $request, Perizinan $perizinan): RedirectResponse
  {
    if ($perizinan->status !== PerizinanStatus::DISETUJUI->value) {
      return back()->with('warning', 'Hanya pengajuan dengan status Disetujui (sebelum sertifikat dirilis) yang persetujuannya dapat dibatalkan.');
    }

    $this->authorize('verify', $perizinan);

    $validated = $request->validate([
      'target_status' => 'required|in:diajukan,perbaikan',
      'catatan' => 'required|string|max:1000',
    ]);

    try {
      DB::beginTransaction();

      $targetStatus = PerizinanStatus::from($validated['target_status']);
      $this->workflowService->transitionTo($perizinan, $targetStatus, $validated['catatan']);

      DB::commit();

      $message = $targetStatus === PerizinanStatus::PERBAIKAN
        ? 'Persetujuan dibatalkan. Pengajuan dikembalikan ke status Perbaikan untuk direvisi oleh lembaga.'
        : 'Persetujuan dibatalkan. Pengajuan dikembalikan ke antrian verifikasi (Diajukan).';

      return redirect()
        ->route('super_admin.perizinan.show', $perizinan)
        ->with('success', $message);
    } catch (\Exception $e) {
      DB::rollBack();
      Log::error('Gagal membatalkan persetujuan perizinan: ' . $e->getMessage());
      return back()->with('error', 'Terjadi kesalahan sistem saat membatalkan persetujuan.');
    }
  }

  public function needRevision(Request $request, Perizinan $perizinan): RedirectResponse
  {
    if (!in_array($perizinan->status, [PerizinanStatus::DIAJUKAN->value, PerizinanStatus::PERBAIKAN->value], true)) {
      return back()->with('warning', 'Pengajuan ini sudah diproses atau tidak dalam status Menunggu Verifikasi / Perbaikan.');
    }

    $this->authorize('verify', $perizinan);

    $validated = $request->validate([
      'catatan' => 'required|string|max:1000',
    ]);

    try {
      DB::beginTransaction();

      if ($perizinan->status === PerizinanStatus::PERBAIKAN->value) {
        $perizinan->update(['catatan_verifikator' => $validated['catatan']]);
      } else {
        $this->workflowService->transitionTo($perizinan, PerizinanStatus::PERBAIKAN, $validated['catatan']);
      }

      DB::commit();
      return back()->with('success', 'Catatan perbaikan berhasil dikirim ke lembaga.');
    } catch (\Exception $e) {
      DB::rollBack();
      Log::error('Gagal memproses revisi: ' . $e->getMessage());
      return back()->with('error', 'Terjadi kesalahan sistem saat meminta revisi.');
    }
  }

  public function reviewDokumen(Request $request, Perizinan $perizinan, Dokumen $dokumen): RedirectResponse
  {
    $this->authorize('verify', $perizinan);
    abort_if($dokumen->perizinan_id !== $perizinan->id, 403, 'Dokumen tidak terkait dengan pengajuan ini.');

    $validated = $request->validate([
      'verification_status' => 'required|in:approved,revision,pending',
      'revision_note' => 'required_if:verification_status,revision|nullable|string|max:1000',
      'send_to_revision' => 'nullable|boolean',
    ], [
      'revision_note.required_if' => 'Catatan revisi wajib diisi saat menandai berkas perlu perbaikan.',
    ]);

    try {
      DB::beginTransaction();

      $note = $validated['verification_status'] === 'revision'
        ? trim((string) ($validated['revision_note'] ?? ''))
        : null;

      $dokumen->update([
        'verification_status' => $validated['verification_status'],
        'revision_note' => $note,
        'reviewed_by' => Auth::id(),
        'reviewed_at' => now(),
      ]);

      $statusChanged = false;
      if ($request->boolean('send_to_revision')
        && $validated['verification_status'] === 'revision'
        && $perizinan->status === PerizinanStatus::DIAJUKAN->value
      ) {
        $label = $dokumen->syarat?->nama_dokumen ?: $dokumen->nama_file;
        $this->workflowService->transitionTo(
          $perizinan,
          PerizinanStatus::PERBAIKAN,
          "Revisi Berkas ({$label}): {$note}"
        );
        $statusChanged = true;
      }

      DB::commit();

      $msg = match ($validated['verification_status']) {
        'approved' => 'Berkas ditandai Sesuai / Valid.',
        'revision' => $statusChanged
          ? 'Berkas ditandai Perlu Revisi & pengajuan dikembalikan ke status Perbaikan untuk lembaga.'
          : 'Berkas ditandai Perlu Revisi dengan catatan.',
        default => 'Status pemeriksaan berkas dikembalikan ke Belum Diperiksa.',
      };

      return back()->with('success', $msg);
    } catch (\Exception $e) {
      DB::rollBack();
      Log::error('Gagal meninjau berkas perizinan: ' . $e->getMessage());
      return back()->with('error', 'Terjadi kesalahan sistem saat memperbarui status berkas.');
    }
  }

  public function uploadDokumen(Request $request, Perizinan $perizinan): RedirectResponse
  {
    $this->authorize('verify', $perizinan);

    $validated = $request->validate([
      'dokumen_id' => 'nullable|integer',
      'syarat_perizinan_id' => 'nullable|integer',
      'file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
      'revision_note' => 'nullable|string|max:1000',
    ], [
      'file.mimes' => 'Format file revisi harus PDF, JPG, JPEG, atau PNG.',
      'file.max' => 'Ukuran file revisi maksimal 5 MB.',
    ]);

    try {
      DB::beginTransaction();

      $targetDokumen = null;
      if (!empty($validated['dokumen_id'])) {
        $targetDokumen = Dokumen::findOrFail($validated['dokumen_id']);
        abort_if($targetDokumen->perizinan_id !== $perizinan->id, 403, 'Dokumen tidak terkait dengan pengajuan ini.');
        $syaratId = $targetDokumen->syarat_perizinan_id;
      } else {
        $syaratId = $validated['syarat_perizinan_id'] ?? null;
        if ($syaratId) {
          $syarat = SyaratPerizinan::where('id', $syaratId)
            ->where('jenis_perizinan_id', $perizinan->jenis_perizinan_id)
            ->firstOrFail();
          $syaratId = $syarat->id;
          $targetDokumen = $perizinan->dokumens()->where('syarat_perizinan_id', $syaratId)->first();
        }
      }

      $file = $request->file('file');
      $newPath = $file->store('perizinan/' . $perizinan->id, 'public');
      $note = trim((string) ($validated['revision_note'] ?? '')) ?: null;

      if ($targetDokumen) {
        if ($targetDokumen->path) {
          Storage::disk('public')->delete($targetDokumen->path);
        }
        $targetDokumen->update([
          'nama_file' => $file->getClientOriginalName(),
          'path' => $newPath,
          'verification_status' => 'approved',
          'revision_note' => $note,
          'reviewed_by' => Auth::id(),
          'reviewed_at' => now(),
        ]);
      } else {
        $perizinan->dokumens()->create([
          'syarat_perizinan_id' => $syaratId,
          'nama_file' => $file->getClientOriginalName(),
          'path' => $newPath,
          'verification_status' => 'approved',
          'revision_note' => $note,
          'reviewed_by' => Auth::id(),
          'reviewed_at' => now(),
        ]);
      }

      DB::commit();
      return back()->with('success', 'File berkas revisi berhasil diunggah dan diperbarui.');
    } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
      DB::rollBack();
      throw $e;
    } catch (\Exception $e) {
      DB::rollBack();
      Log::error('Gagal mengunggah berkas revisi: ' . $e->getMessage());
      return back()->with('error', 'Gagal mengunggah berkas revisi.');
    }
  }

  public function reject(Perizinan $perizinan): RedirectResponse
  {
    if ($perizinan->status !== PerizinanStatus::DIAJUKAN->value) {
      return back()->with('warning', 'Hanya pengajuan dengan status Diajukan yang dapat ditolak.');
    }

    $this->authorize('verify', $perizinan);

    try {
      DB::beginTransaction();

      $catatan = request('catatan', 'Pengajuan ditolak oleh Dinas');
      $this->workflowService->transitionTo($perizinan, PerizinanStatus::DITOLAK, $catatan);

      DB::commit();
      return back()->with('success', 'Pengajuan berhasil ditolak.');
    } catch (\Exception $e) {
      DB::rollBack();
      Log::error('Gagal menolak perizinan: ' . $e->getMessage());
      return back()->with('error', 'Terjadi kesalahan sistem saat menolak pengajuan.');
    }
  }

  public function showFinalisasi(Perizinan $perizinan)
  {
    $this->authorize('verify', $perizinan);

    $allowedStatuses = [
      PerizinanStatus::DISETUJUI->value,
      PerizinanStatus::SELESAI->value,
      PerizinanStatus::DIAJUKAN->value,
      PerizinanStatus::SIAP_DIAMBIL->value
    ];

    if (!in_array($perizinan->status, $allowedStatuses)) {
      return redirect()->route('super_admin.perizinan.show', $perizinan)
        ->with('warning', 'Pengajuan harus disetujui terlebih dahulu sebelum finalisasi.');
    }

    if (!$perizinan->nomor_surat) {
      $perizinan->nomor_surat_auto = $this->nomorSuratService->generate($perizinan);
    }

    // Render template agar live preview memiliki konten
    $perizinan->load(['lembaga', 'jenisPerizinan', 'dinas']);
    $perizinan->replaceVariables();

    $activePreset = CetakPreset::where('dinas_id', $perizinan->dinas_id)
      ->where('is_active', true)
      ->first();

    return view('backend.super_admin.perizinan.finalisasi', compact('perizinan', 'activePreset'));
  }

  public function release(Request $request, Perizinan $perizinan): RedirectResponse
  {
    $this->authorize('verify', $perizinan);

    if (in_array($perizinan->status, [PerizinanStatus::SIAP_DIAMBIL->value, PerizinanStatus::SELESAI->value], true)) {
      return back()->with('warning', 'Sertifikat sudah dirilis dan bersifat immutable.');
    }

    // Validasi yang lebih ketat, pastikan mimes terisi untuk mencegah upload shell/script
    $validated = $request->validate([
      'nomor_surat' => 'required|string|max:255',
      'tanggal_terbit' => 'required|date',
      'pimpinan_nama' => 'required|string|max:255',
      'pimpinan_jabatan' => 'required|string|max:255',
      'pimpinan_pangkat' => 'nullable|string|max:255',
      'pimpinan_nip' => 'nullable|string|max:255',
      'stempel_img' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
      'perizinan_data' => 'nullable|array',
    ]);

    // Hanya mengambil data yang lolos validasi (Keamanan Mass Assignment)
    $data = Arr::except($validated, ['stempel_img', 'perizinan_data']);

    if ($request->has('perizinan_data') && is_array($request->input('perizinan_data'))) {
      $inputData = $request->input('perizinan_data');
      $formConfig = $perizinan->jenisPerizinan?->form_config;
      if (is_array($formConfig) && !empty($formConfig)) {
        $allowedKeys = array_filter(array_column($formConfig, 'name'));
        $inputData = array_intersect_key($inputData, array_flip($allowedKeys));
      }
      $existingData = is_array($perizinan->perizinan_data) ? $perizinan->perizinan_data : [];
      $data['perizinan_data'] = array_merge($existingData, $inputData);
    }

    if ($request->hasFile('stempel_img')) {
      $data['stempel_img'] = $request->file('stempel_img')->store('perizinan/stempel', 'public');
    }

    try {
      DB::beginTransaction();

      $data['approved_at'] = $perizinan->approved_at ?? now();
      $perizinan->allowImmutableUpdate = true;
      $perizinan->update($data);

      if ($perizinan->status !== PerizinanStatus::SIAP_DIAMBIL->value) {
        $this->workflowService->transitionTo($perizinan, PerizinanStatus::SIAP_DIAMBIL, 'Sertifikat telah dirilis.');
      }

      DB::commit();
      return redirect()->route('super_admin.penerbitan.riwayat')
        ->with('success', 'Sertifikat perizinan berhasil dirilis ke lembaga.');
    } catch (\Exception $e) {
      DB::rollBack();
      Log::error('Gagal merilis sertifikat: ' . $e->getMessage());
      return back()->with('error', 'Terjadi kesalahan sistem saat merilis sertifikat.');
    }
  }

  public function autoRelease(Perizinan $perizinan): RedirectResponse
  {
    $this->authorize('verify', $perizinan);

    if ($perizinan->status !== PerizinanStatus::DIAJUKAN->value && $perizinan->status !== PerizinanStatus::DISETUJUI->value) {
      return back()->with('warning', 'Hanya pengajuan yang diajukan atau disetujui yang dapat diterbitkan otomatis.');
    }

    $dinas = Auth::user()->dinas;

    // Validasi null-safety jika relasi dinas tidak ditemukan
    if (!$dinas) {
      return back()->with('error', 'Data Dinas tidak ditemukan pada akun Anda.');
    }

    try {
      DB::beginTransaction();

      // Generate Nomor Otomatis jika belum ada
      if (!$perizinan->nomor_surat) {
        $perizinan->nomor_surat = $this->nomorSuratService->generate($perizinan);
      }

      // Isi dengan nilai default
      $perizinan->update([
        'approved_at' => $perizinan->approved_at ?? now(),
        'tanggal_terbit' => now(),
        'pimpinan_nama' => $dinas->pimpinan_nama,
        'pimpinan_jabatan' => $dinas->pimpinan_jabatan,
        'pimpinan_pangkat' => $dinas->pimpinan_pangkat,
        'pimpinan_nip' => $dinas->pimpinan_nip,
        'stempel_img' => $dinas->stempel_img,
      ]);

      // Transisi Workflow
      if ($perizinan->status !== PerizinanStatus::SIAP_DIAMBIL->value) {
        $this->workflowService->transitionTo($perizinan, PerizinanStatus::SIAP_DIAMBIL, 'Sertifikat otomatis diterbitkan oleh sistem.');
      }

      DB::commit();
      return redirect()->route('super_admin.perizinan.show', $perizinan)
        ->with('success', 'Sertifikat berhasil diterbitkan secara otomatis dengan data default.');
    } catch (\Exception $e) {
      DB::rollBack();
      Log::error('Gagal auto-release perizinan: ' . $e->getMessage());
      return back()->with('error', 'Gagal menerbitkan otomatis, hubungi tim IT.');
    }
  }

  public function destroy(Perizinan $perizinan): RedirectResponse
  {
    $user = Auth::user();
    abort_if(!$user->hasRole('super_admin') || $perizinan->dinas_id !== $user->dinas_id, 403);

    if (!$perizinan->isDeletableBySuperAdmin()) {
      return back()->with('error', 'Pengajuan yang sudah Disetujui / Terbit tidak dapat dihapus demi menjaga integritas nomor SK dan QR verifikasi.');
    }

    $perizinan->delete();

    return back()->with('success', 'Pengajuan dipindahkan ke Sampah. Anda dapat memulihkannya sewaktu-waktu.');
  }

  public function bulkDestroy(Request $request): RedirectResponse
  {
    $user = Auth::user();
    abort_if(!$user->hasRole('super_admin'), 403);

    $validated = $request->validate([
      'ids' => 'required|array|min:1',
      'ids.*' => 'integer',
    ]);

    $items = Perizinan::where('dinas_id', $user->dinas_id)
      ->whereIn('id', $validated['ids'])
      ->get();

    $deleted = 0;
    $skipped = 0;

    foreach ($items as $item) {
      if (!$item->isDeletableBySuperAdmin()) {
        $skipped++;
        continue;
      }
      $item->delete();
      $deleted++;
    }

    if ($deleted === 0 && $skipped > 0) {
      return back()->with('error', 'Tidak ada data yang dihapus karena semua pengajuan terpilih sudah Disetujui / Terbit.');
    }

    $message = "{$deleted} pengajuan berhasil dipindahkan ke Sampah.";
    if ($skipped > 0) {
      $message .= " {$skipped} pengajuan dilewati karena sudah Disetujui / Terbit.";
      return back()->with('warning', $message);
    }

    return back()->with('success', $message);
  }

  public function restore(int $id): RedirectResponse
  {
    $user = Auth::user();
    abort_if(!$user->hasRole('super_admin'), 403);

    $perizinan = Perizinan::onlyTrashed()
      ->where('dinas_id', $user->dinas_id)
      ->findOrFail($id);

    $perizinan->restore();

    return back()->with('success', 'Pengajuan berhasil dipulihkan dari Sampah.');
  }

  public function forceDelete(int $id): RedirectResponse
  {
    $user = Auth::user();
    abort_if(!$user->hasRole('super_admin'), 403);

    $perizinan = Perizinan::onlyTrashed()
      ->where('dinas_id', $user->dinas_id)
      ->with('dokumens')
      ->findOrFail($id);

    if (!$perizinan->isDeletableBySuperAdmin()) {
      return back()->with('error', 'Pengajuan yang sudah Disetujui / Terbit tidak boleh dihapus permanen.');
    }

    DB::transaction(function () use ($perizinan) {
      foreach ($perizinan->dokumens as $dok) {
        if ($dok->path) {
          Storage::disk('public')->delete($dok->path);
        }
      }
      if ($perizinan->stempel_img) {
        Storage::disk('public')->delete($perizinan->stempel_img);
      }
      $perizinan->dokumens()->delete();
      $perizinan->discussions()->delete();
      $perizinan->statusLogs()->delete();
      $perizinan->forceDelete();
    });

    return back()->with('success', 'Pengajuan beserta berkas lampirannya berhasil dihapus permanen.');
  }
}