<?php

namespace App\Http\Controllers\Backend\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Dinas;
use App\Models\Perizinan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingController extends Controller
{
  public function index()
  {
    $user = Auth::user();
    $dinas = $user->dinas;

    $effectiveQrBaseUrl = $dinas ? $dinas->getEffectiveQrBaseUrl() : rtrim(url('/'), '/');
    $isQrUrlLocal = $dinas ? $dinas->isQrBaseUrlLocal($effectiveQrBaseUrl) : false;

    $samplePerizinan = $dinas
      ? Perizinan::where('dinas_id', $dinas->id)
          ->whereNotNull('qr_token')
          ->latest()
          ->first()
      : null;

    $sampleQrToken = $samplePerizinan?->qr_token ?: 'contoh-token-verifikasi';
    $sampleQrUrl = $effectiveQrBaseUrl . '/verify/' . rawurlencode($sampleQrToken);

    $sampleQrSvgDataUri = null;
    try {
      $svg = QrCode::format('svg')->size(110)->margin(1)->generate($sampleQrUrl);
      if (!str_contains($svg, '<?xml')) {
        $svg = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $svg;
      }
      $sampleQrSvgDataUri = 'data:image/svg+xml;base64,' . base64_encode($svg);
    } catch (\Throwable) {
      $sampleQrSvgDataUri = null;
    }

    return view('backend.super_admin.settings.index', compact(
      'user',
      'dinas',
      'effectiveQrBaseUrl',
      'isQrUrlLocal',
      'sampleQrToken',
      'sampleQrUrl',
      'sampleQrSvgDataUri'
    ));
  }

  public function updateProfile(Request $request)
  {
    $user = Auth::user();
    $request->validate([
      'name' => 'required|string|max:255',
      'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
      'photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
    ]);

    $user->name = $request->name;
    $user->email = $request->email;

    if ($request->hasFile('photo')) {
      // Hapus foto lama jika ada
      if ($user->photo) {
        Storage::disk('public')->delete($user->photo);
      }

      // Store file and get path relative to storage/app/public
      $path = $request->file('photo')->store('profiles', 'public');
      $user->photo = $path;
    }

    $user->save();

    return back()->with('success', 'Profil berhasil diperbarui.');
  }

  public function updateApp(Request $request)
  {
    $dinas = Auth::user()->dinas;

    $request->validate([
      'app_name' => 'required|string|max:255',
      'kode_surat' => 'required|string|max:50',
      'alamat' => 'nullable|string|max:500',
      'telepon' => 'nullable|string|max:50',
      'email' => 'nullable|email|max:100',
      'website' => 'nullable|string|max:100',
      'qr_verify_base_url' => [
        'nullable',
        'string',
        'max:255',
        function ($attribute, $value, $fail) {
          if (trim((string) $value) !== '' && Dinas::normalizeQrVerifyBaseUrl($value) === null) {
            $fail('URL Verifikasi QR harus diawali http:// atau https:// dengan domain yang valid (contoh: https://perizinan.disdik.garutkab.go.id).');
          }
        },
      ],
      'kabupaten' => 'nullable|string|max:255',
      'provinsi' => 'nullable|string|max:255',
      'pimpinan_nama' => 'required|string|max:255',
      'pimpinan_jabatan' => 'required|string|max:255',
      'pimpinan_pangkat' => 'nullable|string|max:255',
      'pimpinan_nip' => 'nullable|string|max:255',
      'footer_text' => 'nullable|string',
      'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:2048',
      'stempel_img' => 'nullable|image|mimes:png|max:2048', // PNG only for transparency
      'watermark_img' => 'nullable|image|mimes:png,jpeg,jpg,webp|max:2048',
      'watermark_border_img' => 'nullable|image|mimes:png,jpeg,jpg,webp|max:2048',
      'watermark_border_paud_img' => 'nullable|image|mimes:png,jpeg,jpg,webp|max:2048', // Validasi Bingkai PAUD
      'tinymce_api_key' => 'nullable|string',
      'watermark_enabled' => 'nullable|string', // Checkbox
      'watermark_opacity' => 'required|numeric|min:0.01|max:1',
      'watermark_border_opacity' => 'required|numeric|min:0.01|max:1',
      'watermark_size' => 'required|integer|min:50|max:1000',
    ]);

    $dinas->app_name = $request->app_name;
    $dinas->kode_surat = $request->kode_surat;
    $dinas->alamat = $request->alamat;
    $dinas->telepon = $request->telepon;
    $dinas->email = $request->email;
    $dinas->website = $request->website;
    $dinas->qr_verify_base_url = Dinas::normalizeQrVerifyBaseUrl($request->qr_verify_base_url);
    $dinas->kabupaten = $request->filled('kabupaten') ? $request->kabupaten : ($dinas->kabupaten ?? '');
    $dinas->provinsi = $request->provinsi;
    $dinas->pimpinan_nama = $request->pimpinan_nama;
    $dinas->pimpinan_jabatan = $request->pimpinan_jabatan;
    $dinas->pimpinan_pangkat = $request->pimpinan_pangkat;
    $dinas->pimpinan_nip = $request->pimpinan_nip;
    $dinas->footer_text = $request->footer_text;
    $dinas->tinymce_api_key = $request->tinymce_api_key;
    $dinas->watermark_enabled = $request->has('watermark_enabled');
    $dinas->watermark_opacity = $request->watermark_opacity;
    $dinas->watermark_border_opacity = $request->watermark_border_opacity;
    $dinas->watermark_size = $request->watermark_size;

    if ($request->hasFile('logo')) {
      // Hapus logo lama jika ada
      if ($dinas->logo) {
        $oldLogo = str_replace('public/', '', $dinas->logo);
        Storage::disk('public')->delete($oldLogo);
      }
      $path = $request->file('logo')->store('logos', 'public');
      $dinas->logo = $path;
    }

    if ($request->hasFile('stempel_img')) {
      if ($dinas->stempel_img) {
        $oldStempel = str_replace('public/', '', $dinas->stempel_img);
        Storage::disk('public')->delete($oldStempel);
      }
      $dinas->stempel_img = $request->file('stempel_img')->store('stempels', 'public');
    }

    if ($request->hasFile('watermark_img')) {
      if ($dinas->watermark_img) {
        $oldWatermark = str_replace('public/', '', $dinas->watermark_img);
        Storage::disk('public')->delete($oldWatermark);
      }
      $dinas->watermark_img = $request->file('watermark_img')->store('watermarks', 'public');
    }

    if ($request->hasFile('watermark_border_img')) {
      if ($dinas->watermark_border_img) {
        $oldBorder = str_replace('public/', '', $dinas->watermark_border_img);
        Storage::disk('public')->delete($oldBorder);
      }
      $dinas->watermark_border_img = $request->file('watermark_border_img')->store('watermarks', 'public');
    }

    // LOGIKA UPLOAD BINGKAI PAUD
    if ($request->hasFile('watermark_border_paud_img')) {
      if ($dinas->watermark_border_paud_img) {
        $oldBorderPaud = str_replace('public/', '', $dinas->watermark_border_paud_img);
        Storage::disk('public')->delete($oldBorderPaud);
      }
      $dinas->watermark_border_paud_img = $request->file('watermark_border_paud_img')->store('watermarks', 'public');
    }

    $dinas->save();

    return back()->with('success', 'Pengaturan aplikasi berhasil diperbarui.');
  }

  public function updateSmtp(Request $request)
  {
    $dinas = Auth::user()->dinas;

    $request->validate([
      'mail_host' => 'required|string',
      'mail_port' => 'required|string',
      'mail_username' => 'required|string',
      'mail_password' => 'required|string',
      'mail_from_address' => 'required|email',
      'mail_from_name' => 'required|string',
    ]);

    $dinas->update($request->only([
      'mail_host',
      'mail_port',
      'mail_username',
      'mail_password',
      'mail_encryption',
      'mail_from_address',
      'mail_from_name'
    ]));

    return back()->with('success', 'Konfigurasi SMTP berhasil diperbarui.');
  }

  public function testEmail(Request $request)
  {
    $request->validate([
      'email' => 'required|email',
      'mail_host' => 'nullable|string',
      'mail_port' => 'nullable|string',
      'mail_username' => 'nullable|string',
      'mail_password' => 'nullable|string',
      'mail_encryption' => 'nullable|string',
      'mail_from_address' => 'nullable|email',
      'mail_from_name' => 'nullable|string',
    ]);

    $dinas = Auth::user()->dinas;

    // Create a temporary object if host is provided to test before saving
    if ($request->filled('mail_host')) {
      $configTarget = (object) [
        'mail_host' => $request->mail_host,
        'mail_port' => $request->mail_port,
        'mail_username' => $request->mail_username,
        'mail_password' => $request->mail_password,
        'mail_encryption' => $request->mail_encryption,
        'mail_from_address' => $request->mail_from_address,
        'mail_from_name' => $request->mail_from_name,
        'app_name' => $dinas->app_name
      ];
    } else {
      $configTarget = $dinas;
    }

    if (!$configTarget->mail_host) {
      return response()->json(['success' => false, 'message' => 'Konfigurasi SMTP belum lengkap.']);
    }

    try {
      \App\Helpers\MailConfigHelper::set($configTarget);

      \Illuminate\Support\Facades\Mail::raw('Ini adalah email percobaan dari Sistem Perizinan OzanProject. Jika Anda menerima ini, konfigurasi SMTP Anda sudah benar.', function ($message) use ($request, $configTarget) {
        $message->to($request->email)
          ->subject('Tes Koneksi SMTP - ' . $configTarget->app_name);
      });

      return response()->json(['success' => true, 'message' => 'Email percobaan berhasil dikirim ke ' . $request->email]);
    } catch (\Exception $e) {
      return response()->json(['success' => false, 'message' => 'Gagal mengirim email: ' . $e->getMessage()]);
    }
  }

  public function updateSecurity(Request $request)
  {
    $request->validate([
      'current_password' => 'required|current_password',
      'password' => 'required|string|min:8|confirmed',
    ]);

    $user = Auth::user();
    $user->password = Hash::make($request->password);
    $user->save();

    return back()->with('success', 'Kata sandi berhasil diubah.');
  }

  public function clearCache()
  {
    Artisan::call('cache:clear');
    Artisan::call('view:clear');
    Artisan::call('config:clear');
    Artisan::call('route:clear');

    return back()->with('success', 'Cache sistem berhasil dibersihkan.');
  }

  public function backupDb()
  {
    $connection = config('database.default');
    if (config("database.connections.{$connection}.driver") !== 'mysql') {
      return back()->with('error', 'Backup otomatis hanya mendukung database MySQL/MariaDB.');
    }

    $host = config("database.connections.{$connection}.host", '127.0.0.1');
    $port = config("database.connections.{$connection}.port", '3306');
    $username = config("database.connections.{$connection}.username", 'root');
    $password = (string) config("database.connections.{$connection}.password", '');
    $database = config("database.connections.{$connection}.database");

    $safeDb = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $database);
    $filename = "backup-" . $safeDb . "-" . date('Y-m-d-H-i-s') . ".sql";

    $args = [
      'mysqldump',
      '--host=' . $host,
      '--port=' . $port,
      '--user=' . $username,
    ];
    if ($password !== '') {
      $args[] = '--password=' . $password;
    }
    $args[] = $database;

    $command = implode(' ', array_map('escapeshellarg', $args));

    return response()->streamDownload(function () use ($command) {
      $handle = popen($command, 'r');
      if ($handle === false) {
        return;
      }
      while (!feof($handle)) {
        echo fread($handle, 8192);
      }
      pclose($handle);
    }, $filename, [
      'Content-Type' => 'application/sql',
    ]);
  }

  public function restoreDb(Request $request)
  {
    $request->validate([
      'db_file' => 'required|file|max:51200',
    ]);

    $ext = strtolower($request->file('db_file')->getClientOriginalExtension());
    if ($ext !== 'sql') {
      return back()->with('error', 'Format file tidak valid. Harap unggah file .sql');
    }

    try {
      $path = $request->file('db_file')->getRealPath();
      $sql = file_get_contents($path);

      // Clear database first or just run? 
      // Safe strategy: Run the SQL. Usually dumps contain DROP TABLE IF EXISTS.
      DB::unprepared($sql);

      return back()->with('success', 'Database berhasil dipulihkan dari file.');
    } catch (\Exception $e) {
      return back()->with('error', 'Terjadi kesalahan saat memulihkan database: ' . $e->getMessage());
    }
  }

  public function deleteImage(Request $request)
  {
    // Tambahkan watermark_border_paud_img ke daftar Field yang diizinkan untuk dihapus
    $allowedFields = ['watermark_img', 'watermark_border_img', 'watermark_border_paud_img', 'logo', 'stempel_img'];
    $field = $request->input('field');

    if (!in_array($field, $allowedFields)) {
      return back()->with('error', 'Field tidak diizinkan untuk dihapus.');
    }

    $dinas = Auth::user()->dinas;

    if ($dinas->$field) {
      Storage::disk('public')->delete($dinas->$field);
      $dinas->$field = null;
      $dinas->save();
    }

    return back()->with('success', 'Gambar berhasil dihapus.');
  }
}