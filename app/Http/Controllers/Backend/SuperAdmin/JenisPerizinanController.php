<?php

namespace App\Http\Controllers\Backend\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\JenisPerizinan;
use App\Http\Requests\StoreJenisPerizinanRequest;
use App\Http\Requests\UpdateJenisPerizinanRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class JenisPerizinanController extends Controller
{
    public function index(Request $request)
    {
        $dinas = Auth::user()->dinas;
        abort_if(!$dinas, 403, 'Data Dinas tidak ditemukan.');

        $baseQuery = $dinas->jenisPerizinans();

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'aktif' => (clone $baseQuery)->where('is_active', true)->count(),
            'nonaktif' => (clone $baseQuery)->where('is_active', false)->count(),
            'template_siap' => (clone $baseQuery)->whereNotNull('template_html')->where('template_html', '!=', '')->count(),
        ];

        $query = $dinas->jenisPerizinans()->withCount(['syarats', 'perizinans']);

        if ($request->filled('search')) {
            $escaped = addcslashes(trim($request->search), '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('nama', 'like', "%{$escaped}%")
                    ->orWhere('kode', 'like', "%{$escaped}%")
                    ->orWhere('deskripsi', 'like', "%{$escaped}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'aktif') {
                $query->where('is_active', true);
            } elseif ($request->status === 'nonaktif') {
                $query->where('is_active', false);
            }
        }

        if ($request->filled('orientation') && in_array($request->orientation, ['portrait', 'landscape'], true)) {
            $query->where('orientation', $request->orientation);
        }

        $sort = $request->input('sort', 'az');
        match ($sort) {
            'za' => $query->orderBy('nama', 'desc'),
            'terbaru' => $query->latest('id'),
            'terlama' => $query->oldest('id'),
            'populer' => $query->orderByDesc('perizinans_count')->orderBy('nama', 'asc'),
            default => $query->orderBy('nama', 'asc'),
        };

        $perPage = in_array((int) $request->input('per_page', 10), [10, 25, 50], true)
            ? (int) $request->input('per_page', 10)
            : 10;

        $jenisPerizinans = $query->paginate($perPage)->withQueryString();

        return view('backend.super_admin.jenis_perizinan.index', compact('jenisPerizinans', 'stats', 'sort', 'perPage'));
    }

    public function store(StoreJenisPerizinanRequest $request)
    {
        $dinas = Auth::user()->dinas;
        abort_if(!$dinas, 403, 'Data Dinas tidak ditemukan.');

        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $data['paper_size'] = 'F4';
        $data['orientation'] = 'portrait';

        $dinas->jenisPerizinans()->create($data);

        return back()->with('success', 'Jenis perizinan berhasil ditambahkan.');
    }

    public function update(UpdateJenisPerizinanRequest $request, JenisPerizinan $jenisPerizinan)
    {
        abort_if($jenisPerizinan->dinas_id !== Auth::user()->dinas_id, 403);

        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $jenisPerizinan->update($data);

        return back()->with('success', 'Jenis perizinan berhasil diperbarui.');
    }

    public function destroy(JenisPerizinan $jenisPerizinan)
    {
        abort_if($jenisPerizinan->dinas_id !== Auth::user()->dinas_id, 403);

        if ($jenisPerizinan->perizinans()->exists()) {
            return back()->with('error', 'Jenis perizinan tidak dapat dihapus karena sudah memiliki riwayat pengajuan. Silakan nonaktifkan statusnya saja.');
        }

        $jenisPerizinan->delete();
        return back()->with('success', 'Jenis perizinan berhasil dihapus.');
    }

    public function bulkDestroy(Request $request)
    {
        $dinasId = Auth::user()->dinas_id;

        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => [
                Rule::exists('jenis_perizinans', 'id')->where('dinas_id', $dinasId),
            ],
        ]);

        $items = JenisPerizinan::whereIn('id', $request->ids)
            ->where('dinas_id', $dinasId)
            ->get();

        $deleted = 0;
        $skipped = 0;

        foreach ($items as $item) {
            if ($item->perizinans()->exists()) {
                $skipped++;
                continue;
            }
            $item->delete();
            $deleted++;
        }

        if ($deleted === 0 && $skipped > 0) {
            return back()->with('error', "{$skipped} jenis perizinan tidak dapat dihapus karena sudah memiliki riwayat pengajuan.");
        }

        $message = "{$deleted} jenis perizinan berhasil dihapus.";
        if ($skipped > 0) {
            return back()->with('warning', "{$message} {$skipped} kategori dilewati karena memiliki riwayat pengajuan.");
        }

        return back()->with('success', $message);
    }
}
