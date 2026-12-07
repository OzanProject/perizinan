<?php

namespace App\Http\Controllers\Backend\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Jenjang;
use App\Models\Lembaga;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LembagaController extends Controller
{
  private const FALLBACK_JENJANG = [
    'KB', 'TK', 'PAUD', 'SPS', 'TPA', 'SD', 'SMP', 'SMA', 'SMK', 'PKBM', 'LKP',
  ];

  public function index(Request $request)
  {
    $dinasId = Auth::user()->dinas_id;
    $query = Lembaga::where('dinas_id', $dinasId)
      ->with([
        'users' => function ($q) {
          $q->role('admin_lembaga');
        },
      ])
      ->withCount([
        'users',
        'perizinans',
        'perizinans as total_perizinans_count' => function ($q) {
          $q->withTrashed();
        },
      ]);

    if ($request->filled('search')) {
      $search = trim((string) $request->get('search'));
      $query->where(function ($q) use ($search) {
        $q->where('nama_lembaga', 'like', "%{$search}%")
          ->orWhere('npsn', 'like', "%{$search}%")
          ->orWhere('kecamatan', 'like', "%{$search}%")
          ->orWhere('alamat', 'like', "%{$search}%");
      });
    }

    if ($request->filled('jenjang')) {
      $query->where('jenjang', $request->get('jenjang'));
    }

    if ($request->filled('kecamatan')) {
      $query->where('kecamatan', $request->get('kecamatan'));
    }

    $statusAdmin = (string) $request->get('status_admin', '');
    if ($statusAdmin === 'has_admin') {
      $query->whereHas('users', function ($q) {
        $q->role('admin_lembaga');
      });
    } elseif ($statusAdmin === 'no_admin') {
      $query->whereDoesntHave('users', function ($q) {
        $q->role('admin_lembaga');
      });
    }

    $sort = $request->get('sort', 'terbaru');
    match ($sort) {
      'az' => $query->orderBy('nama_lembaga', 'asc'),
      'za' => $query->orderBy('nama_lembaga', 'desc'),
      'terlama' => $query->oldest(),
      default => $query->latest(),
    };

    $allowedPerPage = [10, 25, 50, 100];
    $perPage = (int) $request->get('per_page', 10);
    if (!in_array($perPage, $allowedPerPage, true)) {
      $perPage = 10;
    }

    $lembagas = $query->paginate($perPage)->withQueryString();

    $masterJenjang = Jenjang::where('is_active', true)->orderBy('nama')->pluck('nama');
    $existingJenjang = Lembaga::where('dinas_id', $dinasId)
      ->whereNotNull('jenjang')
      ->where('jenjang', '!=', '')
      ->distinct()
      ->pluck('jenjang');

    $jenjangList = $masterJenjang
      ->merge($existingJenjang)
      ->filter()
      ->unique()
      ->sort()
      ->values();

    $kecamatanList = Lembaga::where('dinas_id', $dinasId)
      ->whereNotNull('kecamatan')
      ->where('kecamatan', '!=', '')
      ->distinct()
      ->orderBy('kecamatan')
      ->pluck('kecamatan');

    $totalLembaga = Lembaga::where('dinas_id', $dinasId)->count();
    $hasAdminCount = Lembaga::where('dinas_id', $dinasId)
      ->whereHas('users', function ($q) {
        $q->role('admin_lembaga');
      })
      ->count();
    $noAdminCount = max(0, $totalLembaga - $hasAdminCount);

    return view('backend.super_admin.lembaga.index', compact(
      'lembagas',
      'jenjangList',
      'kecamatanList',
      'sort',
      'perPage',
      'statusAdmin',
      'totalLembaga',
      'hasAdminCount',
      'noAdminCount'
    ));
  }

  public function create()
  {
    $jenjangOptions = $this->getJenjangOptions();
    return view('backend.super_admin.lembaga.create', compact('jenjangOptions'));
  }

  public function store(Request $request)
  {
    $validated = $request->validate([
      'nama_lembaga' => 'required|string|max:255',
      'jenjang' => 'required|string|max:50',
      'npsn' => 'required|string|max:20|unique:lembagas,npsn',
      'kecamatan' => 'required|string|max:255',
      'alamat' => 'required|string',
      'telepon' => 'nullable|string|max:50',
      'email' => 'nullable|email|max:255',
      'website' => 'nullable|string|max:255',
      'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
    ], [
      'npsn.unique' => 'NPSN ini sudah terdaftar di sistem. Jika tidak muncul di daftar Anda, kemungkinan terdaftar di Dinas lain.',
    ]);

    unset($validated['logo']);
    $data = $validated;
    $data['dinas_id'] = Auth::user()->dinas_id;

    if ($request->hasFile('logo')) {
      $file = $request->file('logo');
      $filename = 'logo_' . $validated['npsn'] . '_' . time() . '.' . $file->getClientOriginalExtension();
      $data['logo'] = $file->storeAs('logos', $filename, 'public');
    }

    Lembaga::create($data);

    return redirect()->route('super_admin.lembaga.index')->with('success', 'Lembaga berhasil ditambahkan.');
  }

  public function show(Lembaga $lembaga)
  {
    $this->authorizeSuperAdmin($lembaga);
    $lembaga->load([
      'users',
      'perizinans' => function ($q) {
        $q->latest()->with('jenisPerizinan');
      },
    ]);
    return view('backend.super_admin.lembaga.show', compact('lembaga'));
  }

  public function edit(Lembaga $lembaga)
  {
    $this->authorizeSuperAdmin($lembaga);
    $jenjangOptions = $this->getJenjangOptions($lembaga->jenjang);
    return view('backend.super_admin.lembaga.edit', compact('lembaga', 'jenjangOptions'));
  }

  public function update(Request $request, Lembaga $lembaga)
  {
    $this->authorizeSuperAdmin($lembaga);

    $validated = $request->validate([
      'nama_lembaga' => 'required|string|max:255',
      'jenjang' => 'required|string|max:50',
      'npsn' => 'required|string|max:20|unique:lembagas,npsn,' . $lembaga->id,
      'kecamatan' => 'required|string|max:255',
      'alamat' => 'required|string',
      'telepon' => 'nullable|string|max:50',
      'email' => 'nullable|email|max:255',
      'website' => 'nullable|string|max:255',
      'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
    ]);

    unset($validated['logo']);
    $data = $validated;

    if ($request->hasFile('logo')) {
      if ($lembaga->logo) {
        Storage::disk('public')->delete($lembaga->logo);
      }

      $file = $request->file('logo');
      $filename = 'logo_' . $validated['npsn'] . '_' . time() . '.' . $file->getClientOriginalExtension();
      $data['logo'] = $file->storeAs('logos', $filename, 'public');
    }

    $lembaga->update($data);

    return redirect()->route('super_admin.lembaga.index')->with('success', 'Data lembaga berhasil diperbarui.');
  }

  public function destroy(Lembaga $lembaga)
  {
    $this->authorizeSuperAdmin($lembaga);

    if ($lembaga->users()->exists() || $lembaga->perizinans()->withTrashed()->exists()) {
      return back()->with('error', 'Lembaga tidak dapat dihapus karena memiliki data terkait (user/pengajuan).');
    }

    if ($lembaga->logo) {
      Storage::disk('public')->delete($lembaga->logo);
    }

    $lembaga->delete();

    return redirect()->route('super_admin.lembaga.index')->with('success', 'Lembaga berhasil dihapus.');
  }

  public function bulkDestroy(Request $request)
  {
    $request->validate([
      'ids' => 'required|array|min:1',
      'ids.*' => 'integer|exists:lembagas,id',
    ]);

    $dinasId = Auth::user()->dinas_id;
    $lembagas = Lembaga::whereIn('id', $request->ids)
      ->where('dinas_id', $dinasId)
      ->withCount([
        'users',
        'perizinans as total_perizinans_count' => function ($q) {
          $q->withTrashed();
        },
      ])
      ->get();

    $deleted = 0;
    $failed = 0;

    foreach ($lembagas as $lembaga) {
      if ($lembaga->users_count > 0 || $lembaga->total_perizinans_count > 0) {
        $failed++;
        continue;
      }

      if ($lembaga->logo) {
        Storage::disk('public')->delete($lembaga->logo);
      }

      $lembaga->delete();
      $deleted++;
    }

    if ($deleted === 0 && $failed > 0) {
      return back()->with('warning', "$failed lembaga tidak dapat dihapus karena memiliki data terkait (user/pengajuan).");
    }

    $message = "$deleted lembaga berhasil dihapus.";
    if ($failed > 0) {
      $message .= " $failed lembaga gagal dihapus karena memiliki data terkait (user/pengajuan).";
      return back()->with('warning', $message);
    }

    return back()->with('success', $message);
  }

  private function getJenjangOptions(?string $currentJenjang = null): array
  {
    $options = Jenjang::where('is_active', true)
      ->orderBy('nama')
      ->pluck('nama')
      ->filter()
      ->values()
      ->all();

    if (empty($options)) {
      $options = self::FALLBACK_JENJANG;
    }

    if ($currentJenjang && !in_array($currentJenjang, $options, true)) {
      $options[] = $currentJenjang;
    }

    return $options;
  }

  private function authorizeSuperAdmin(Lembaga $lembaga)
  {
    if ($lembaga->dinas_id !== Auth::user()->dinas_id) {
      abort(403, 'Anda tidak memiliki akses ke lembaga ini.');
    }
  }
}
