<?php

namespace App\Http\Controllers\Backend\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Download;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DownloadController extends Controller
{
    public function index(Request $request)
    {
        $dinasId = Auth::user()->dinas_id;

        $baseQuery = Download::where('dinas_id', $dinasId);
        $totalCount = (clone $baseQuery)->count();
        $activeCount = (clone $baseQuery)->where('is_active', true)->count();
        $inactiveCount = max(0, $totalCount - $activeCount);

        $query = clone $baseQuery;

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        $status = (string) $request->input('status', '');
        if ($status === 'aktif') {
            $query->where('is_active', true);
        } elseif ($status === 'nonaktif') {
            $query->where('is_active', false);
        } else {
            $status = '';
        }

        $sort = (string) $request->input('sort', 'terbaru');
        match ($sort) {
            'terlama' => $query->oldest(),
            'az' => $query->orderBy('judul', 'asc'),
            'za' => $query->orderBy('judul', 'desc'),
            default => $query->latest()->latest('id'),
        };

        $allowedPerPage = [10, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, $allowedPerPage, true)) {
            $perPage = 10;
        }

        $downloads = $query->paginate($perPage)->withQueryString();

        return view('backend.super_admin.downloads.index', compact(
            'downloads',
            'totalCount',
            'activeCount',
            'inactiveCount',
            'status',
            'sort',
            'perPage'
        ));
    }

    public function create()
    {
        return view('backend.super_admin.downloads.form');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'file' => 'required|file|mimes:pdf,doc,docx,xls,xlsx,zip,rar|max:10240',
            'keterangan' => 'nullable|string|max:2000',
            'is_active' => 'nullable|boolean',
        ], [
            'file.mimes' => 'Format file harus PDF, DOC, DOCX, XLS, XLSX, ZIP, atau RAR.',
            'file.max' => 'Ukuran file maksimal 10MB.',
        ]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        $slug = Str::slug($validated['judul']) ?: 'file';
        $filename = $slug . '-' . time() . '.' . $extension;

        // Simpan di disk 'public' (storage/app/public/downloads/...) agar sinkron dengan Storage::disk('public')
        $path = $file->storeAs('downloads', $filename, 'public');

        Download::create([
            'dinas_id' => Auth::user()->dinas_id,
            'judul' => trim($validated['judul']),
            'file_path' => $path,
            'keterangan' => isset($validated['keterangan']) ? trim((string) $validated['keterangan']) : null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('super_admin.downloads.index')->with('success', 'File unduhan berhasil ditambahkan.');
    }

    public function download(Download $download)
    {
        abort_if($download->dinas_id !== Auth::user()->dinas_id, 403);

        $location = $download->resolveStorageLocation();
        if (!$location) {
            return redirect()
                ->route('super_admin.downloads.index')
                ->with('error', 'File fisik untuk "' . $download->judul . '" tidak ditemukan di server. Silakan edit dan unggah ulang filenya.');
        }

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk($location['disk']);

        return $disk->download(
            $location['path'],
            $download->getDownloadFilename()
        );
    }

    public function edit(Download $download)
    {
        abort_if($download->dinas_id !== Auth::user()->dinas_id, 403);

        return view('backend.super_admin.downloads.form', compact('download'));
    }

    public function update(Request $request, Download $download)
    {
        abort_if($download->dinas_id !== Auth::user()->dinas_id, 403);

        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,zip,rar|max:10240',
            'keterangan' => 'nullable|string|max:2000',
            'is_active' => 'nullable|boolean',
        ], [
            'file.mimes' => 'Format file harus PDF, DOC, DOCX, XLS, XLSX, ZIP, atau RAR.',
            'file.max' => 'Ukuran file maksimal 10MB.',
        ]);

        $data = [
            'judul' => trim($validated['judul']),
            'keterangan' => isset($validated['keterangan']) ? trim((string) $validated['keterangan']) : null,
            'is_active' => $request->boolean('is_active'),
        ];

        $oldLocation = null;
        if ($request->hasFile('file')) {
            $oldLocation = $download->resolveStorageLocation();

            $file = $request->file('file');
            $extension = strtolower($file->getClientOriginalExtension());
            $slug = Str::slug($validated['judul']) ?: 'file';
            $filename = $slug . '-' . time() . '.' . $extension;

            // Simpan file baru terlebih dahulu sebelum menghapus file lama
            $data['file_path'] = $file->storeAs('downloads', $filename, 'public');
        }

        $download->update($data);

        if ($oldLocation && !($oldLocation['disk'] === 'public' && $oldLocation['path'] === ($data['file_path'] ?? ''))) {
            Storage::disk($oldLocation['disk'])->delete($oldLocation['path']);
        }

        return redirect()->route('super_admin.downloads.index')->with('success', 'File unduhan berhasil diperbarui.');
    }

    public function destroy(Download $download)
    {
        abort_if($download->dinas_id !== Auth::user()->dinas_id, 403);

        $download->deleteStoredFile();
        $download->delete();

        return redirect()->route('super_admin.downloads.index')->with('success', 'File unduhan berhasil dihapus.');
    }
}
