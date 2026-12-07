<?php

namespace App\Http\Controllers\Backend\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Lembaga;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LembagaController extends Controller
{
  public function index(Request $request)
  {
    $dinasId = Auth::user()->dinas_id;
    $query = Lembaga::where('dinas_id', $dinasId)
      ->with([
        'users' => function ($q) {
          $q->role('admin_lembaga');
        }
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

    $sort = $request->get('sort', 'terbaru');
    match ($sort) {
      'az' => $query->orderBy('nama_lembaga', 'asc'),
      'za' => $query->orderBy('nama_lembaga', 'desc'),
      'terlama' => $query->oldest(),
      default => $query->latest(),
    };

    $lembagas = $query->paginate(10)->withQueryString();

    $jenjangList = Lembaga::where('dinas_id', $dinasId)
      ->whereNotNull('jenjang')
      ->where('jenjang', '!=', '')
      ->distinct()
      ->orderBy('jenjang')
      ->pluck('jenjang');

    $kecamatanList = Lembaga::where('dinas_id', $dinasId)
      ->whereNotNull('kecamatan')
      ->where('kecamatan', '!=', '')
      ->distinct()
      ->orderBy('kecamatan')
      ->pluck('kecamatan');

    return view('backend.super_admin.lembaga.index', compact(
      'lembagas',
      'jenjangList',
      'kecamatanList',
      'sort'
    ));
  }

  public function create()
  {
    return view('backend.super_admin.lembaga.create');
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
    $lembaga->load(['users', 'perizinans.jenisPerizinan']);
    return view('backend.super_admin.lembaga.show', compact('lembaga'));
  }

  public function edit(Lembaga $lembaga)
  {
    $this->authorizeSuperAdmin($lembaga);
    return view('backend.super_admin.lembaga.edit', compact('lembaga'));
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

    if ($lembaga->users()->exists() || $lembaga->perizinans()->exists()) {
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
          'ids' => 'required|array',
          'ids.*' => 'exists:lembagas,id'
      ]);

      $dinasId = Auth::user()->dinas_id;
      $lembagas = Lembaga::whereIn('id', $request->ids)
                         ->where('dinas_id', $dinasId)
                         ->get();

      $deleted = 0;
      $failed = 0;

      foreach ($lembagas as $lembaga) {
          if ($lembaga->users()->exists() || $lembaga->perizinans()->exists()) {
              $failed++;
              continue;
          }

          if ($lembaga->logo) {
              Storage::disk('public')->delete($lembaga->logo);
          }

          $lembaga->delete();
          $deleted++;
      }

      $message = "$deleted lembaga berhasil dihapus.";
      if ($failed > 0) {
          $message .= " $failed lembaga gagal dihapus karena memiliki data terkait (user/pengajuan).";
          return back()->with('warning', $message);
      }

      return back()->with('success', $message);
  }

  private function authorizeSuperAdmin(Lembaga $lembaga)
  {
    if ($lembaga->dinas_id !== Auth::user()->dinas_id) {
      abort(403, 'Anda tidak memiliki akses ke lembaga ini.');
    }
  }
}
