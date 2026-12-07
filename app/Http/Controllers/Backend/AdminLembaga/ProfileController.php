<?php

namespace App\Http\Controllers\Backend\AdminLembaga;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
  /**
   * Tampilkan profil lembaga.
   */
  public function index()
  {
    $lembaga = Auth::user()->lembaga;
    abort_if(!$lembaga, 404, 'Data lembaga untuk akun ini belum terhubung.');

    $lembaga->loadMissing('dinas');

    $trackedFields = [
      'nama_lembaga',
      'npsn',
      'kecamatan',
      'alamat',
      'logo',
      'telepon',
      'email',
      'sk_pendirian',
      'sk_izin_operasional',
      'visi',
    ];
    $filledCount = 0;
    foreach ($trackedFields as $field) {
      if (!empty($lembaga->{$field})) {
        $filledCount++;
      }
    }
    $profileCompleteness = (int) round(($filledCount / count($trackedFields)) * 100);

    return view('backend.admin_lembaga.profile.index', compact('lembaga', 'profileCompleteness'));
  }

  /**
   * Update profil lembaga (whitelisted, mencegah perubahan dinas_id & jenjang).
   */
  public function update(Request $request)
  {
    $lembaga = Auth::user()->lembaga;
    abort_if(!$lembaga, 404, 'Data lembaga untuk akun ini belum terhubung.');

    $validated = $request->validate([
      'nama_lembaga' => 'required|string|max:255',
      'npsn' => 'required|string|max:20|unique:lembagas,npsn,' . $lembaga->id,
      'kecamatan' => 'required|string|max:100',
      'alamat' => 'required|string|max:1000',
      'sk_pendirian' => 'nullable|string|max:255',
      'tanggal_sk_pendirian' => 'nullable|date',
      'sk_izin_operasional' => 'nullable|string|max:255',
      'masa_berlaku_izin' => 'nullable|date',
      'akreditasi' => 'nullable|in:A,B,C',
      'visi' => 'nullable|string|max:2000',
      'telepon' => 'nullable|string|max:30',
      'email' => 'nullable|email|max:255',
      'website' => 'nullable|url:http,https|max:255',
      'status_kepemilikan' => 'nullable|in:Yayasan,Negeri,Swasta,Lainnya',
      'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
      'sampul' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
      'remove_logo' => 'nullable|boolean',
      'remove_sampul' => 'nullable|boolean',
    ], [
      'npsn.unique' => 'NPSN ini sudah terdaftar pada lembaga lain.',
      'website.url' => 'Format website harus diawali http:// atau https://.',
      'logo.mimes' => 'Logo harus berformat JPG, JPEG, PNG, atau WebP.',
      'logo.max' => 'Ukuran file logo maksimal 2MB.',
      'sampul.mimes' => 'Banner sampul harus berformat JPG, JPEG, PNG, atau WebP.',
      'sampul.max' => 'Ukuran file sampul maksimal 5MB.',
    ]);

    unset($validated['logo'], $validated['sampul'], $validated['remove_logo'], $validated['remove_sampul']);
    $data = $validated;

    $oldLogoToDelete = null;
    $oldSampulToDelete = null;

    if ($request->hasFile('logo')) {
      $oldLogoToDelete = $lembaga->logo;
      $data['logo'] = $request->file('logo')->store('logos', 'public');
    } elseif ($request->boolean('remove_logo') && $lembaga->logo) {
      $oldLogoToDelete = $lembaga->logo;
      $data['logo'] = null;
    }

    if ($request->hasFile('sampul')) {
      $oldSampulToDelete = $lembaga->sampul;
      $data['sampul'] = $request->file('sampul')->store('sampul', 'public');
    } elseif ($request->boolean('remove_sampul') && $lembaga->sampul) {
      $oldSampulToDelete = $lembaga->sampul;
      $data['sampul'] = null;
    }

    $lembaga->update($data);

    if ($oldLogoToDelete && $oldLogoToDelete !== ($data['logo'] ?? null)) {
      Storage::disk('public')->delete($oldLogoToDelete);
    }
    if ($oldSampulToDelete && $oldSampulToDelete !== ($data['sampul'] ?? null)) {
      Storage::disk('public')->delete($oldSampulToDelete);
    }

    return redirect()->back()->with('success', 'Profil lembaga berhasil diperbarui.');
  }
}
