@extends('layouts.backend')

@section('title', 'Pusat Unduhan')
@section('breadcrumb', 'Unduhan')

@section('content')
  <div class="container-fluid">
    <div class="card card-outline card-primary shadow-sm border-0">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
        <h3 class="card-title font-weight-bold text-dark mb-0">
          <i class="fas fa-download mr-2 text-primary"></i> Pusat Unduhan &amp; Dokumen Publik
        </h3>
        <div class="card-tools d-flex align-items-center" style="gap: 6px;">
          <a href="{{ route('landing.unduhan') }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm shadow-sm">
            <i class="fas fa-external-link-alt mr-1"></i> Lihat Halaman Publik
          </a>
          <a href="{{ route('super_admin.downloads.create') }}" class="btn btn-primary btn-sm shadow-sm font-weight-bold">
            <i class="fas fa-plus-circle mr-1"></i> Tambah File
          </a>
        </div>
      </div>

      <div class="card-body">
        <!-- Quick Filter Chips -->
        <div class="d-flex flex-wrap mb-3" style="gap: 8px;">
          <a href="{{ route('super_admin.downloads.index', request()->except(['page', 'status'])) }}"
            class="btn btn-sm rounded-pill font-weight-bold {{ ($status ?? '') === '' ? 'btn-primary' : 'btn-outline-secondary' }}">
            Semua File <span class="badge badge-light ml-1">{{ $totalCount ?? $downloads->total() }}</span>
          </a>
          <a href="{{ route('super_admin.downloads.index', array_merge(request()->except('page'), ['status' => 'aktif'])) }}"
            class="btn btn-sm rounded-pill font-weight-bold {{ ($status ?? '') === 'aktif' ? 'btn-success' : 'btn-outline-success' }}">
            <i class="fas fa-check-circle mr-1"></i> Aktif (Publik) <span class="badge badge-light ml-1">{{ $activeCount ?? 0 }}</span>
          </a>
          <a href="{{ route('super_admin.downloads.index', array_merge(request()->except('page'), ['status' => 'nonaktif'])) }}"
            class="btn btn-sm rounded-pill font-weight-bold {{ ($status ?? '') === 'nonaktif' ? 'btn-secondary' : 'btn-outline-secondary' }}">
            <i class="fas fa-eye-slash mr-1"></i> Non-Aktif <span class="badge badge-light ml-1">{{ $inactiveCount ?? 0 }}</span>
          </a>
        </div>

        <!-- Toolbar Search, Sort, & Per-Page -->
        <form action="{{ route('super_admin.downloads.index') }}" method="GET" class="mb-3 p-3 bg-light rounded border">
          <div class="row align-items-end">
            <div class="col-lg-5 col-md-6 mb-2 mb-lg-0">
              <label class="small font-weight-bold text-muted text-uppercase">Cari File Unduhan</label>
              <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm"
                placeholder="Cari judul atau keterangan file...">
            </div>
            <div class="col-lg-2 col-md-6 mb-2 mb-lg-0">
              <label class="small font-weight-bold text-muted text-uppercase">Status</label>
              <select name="status" class="form-control form-control-sm">
                <option value="">Semua Status</option>
                <option value="aktif" {{ ($status ?? '') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="nonaktif" {{ ($status ?? '') === 'nonaktif' ? 'selected' : '' }}>Non-Aktif</option>
              </select>
            </div>
            <div class="col-lg-5 col-md-12">
              <label class="small font-weight-bold text-muted text-uppercase">Urutkan &amp; Tampil</label>
              <div class="d-flex" style="gap: 4px;">
                <select name="sort" class="form-control form-control-sm">
                  <option value="terbaru" {{ ($sort ?? 'terbaru') === 'terbaru' ? 'selected' : '' }}>Terbaru</option>
                  <option value="terlama" {{ ($sort ?? '') === 'terlama' ? 'selected' : '' }}>Terlama</option>
                  <option value="az" {{ ($sort ?? '') === 'az' ? 'selected' : '' }}>Judul A-Z</option>
                  <option value="za" {{ ($sort ?? '') === 'za' ? 'selected' : '' }}>Judul Z-A</option>
                </select>
                <select name="per_page" class="form-control form-control-sm" style="max-width: 78px;" title="Data per halaman" onchange="this.form.submit()">
                  @foreach([10, 25, 50, 100] as $pp)
                    <option value="{{ $pp }}" {{ (int) ($perPage ?? 10) === $pp ? 'selected' : '' }}>{{ $pp }}</option>
                  @endforeach
                </select>
                <button type="submit" class="btn btn-primary btn-sm px-3" title="Terapkan Filter">
                  <i class="fas fa-search"></i>
                </button>
                @if(request()->anyFilled(['search', 'status', 'sort', 'per_page']))
                  <a href="{{ route('super_admin.downloads.index') }}" class="btn btn-outline-secondary btn-sm px-2" title="Reset Filter">
                    <i class="fas fa-undo"></i>
                  </a>
                @endif
              </div>
            </div>
          </div>
        </form>

        <div class="table-responsive">
          <table class="table table-hover table-striped border mb-0">
            <thead class="bg-light">
              <tr>
                <th style="width: 50px;" class="text-center">No</th>
                <th>Judul &amp; File</th>
                <th>Keterangan</th>
                <th style="width: 110px;" class="text-center">Status</th>
                <th style="width: 150px;" class="text-right pr-3">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse($downloads as $index => $item)
                @php
                  $ext = strtolower(pathinfo((string) $item->file_path, PATHINFO_EXTENSION));
                  [$iconClass, $badgeColor] = match ($ext) {
                    'pdf' => ['fa-file-pdf text-danger', 'badge-danger'],
                    'doc', 'docx' => ['fa-file-word text-primary', 'badge-primary'],
                    'xls', 'xlsx' => ['fa-file-excel text-success', 'badge-success'],
                    'zip', 'rar' => ['fa-file-archive text-warning', 'badge-warning text-dark'],
                    default => ['fa-file-alt text-secondary', 'badge-secondary'],
                  };
                  $fileExists = $item->resolveStorageLocation() !== null;
                  $fileSize = $fileExists ? $item->human_file_size : null;
                @endphp
                <tr>
                  <td class="text-center align-middle text-muted">{{ ($downloads->firstItem() ?? 0) + $index }}</td>
                  <td class="align-middle">
                    <div class="d-flex align-items-center" style="gap: 10px;">
                      <i class="fas {{ $iconClass }} fa-lg flex-shrink-0"></i>
                      <div style="min-width: 0;">
                        <div class="font-weight-bold text-dark">{{ $item->judul }}</div>
                        <div class="small text-muted d-flex flex-wrap align-items-center" style="gap: 6px;">
                          @if($ext)
                            <span class="badge {{ $badgeColor }} text-uppercase" style="font-size: 9px;">{{ $ext }}</span>
                          @endif
                          @if($fileSize)
                            <span>{{ $fileSize }}</span>
                          @endif
                          @if(!$fileExists)
                            <span class="badge badge-danger"><i class="fas fa-exclamation-triangle mr-1"></i> File Fisik Hilang</span>
                          @endif
                          <span>&bull; {{ $item->created_at?->format('d M Y') ?? '-' }}</span>
                        </div>
                      </div>
                    </div>
                  </td>
                  <td class="align-middle small text-muted">
                    {{ $item->keterangan ? \Illuminate\Support\Str::limit($item->keterangan, 75) : '-' }}
                  </td>
                  <td class="text-center align-middle">
                    @if($item->is_active)
                      <span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle mr-1"></i> Aktif</span>
                    @else
                      <span class="badge badge-secondary px-2 py-1"><i class="fas fa-eye-slash mr-1"></i> Non-Aktif</span>
                    @endif
                  </td>
                  <td class="text-right align-middle pr-3">
                    <div class="btn-group">
                      @if($fileExists)
                        <a href="{{ route('super_admin.downloads.download', $item) }}" class="btn btn-info btn-sm shadow-sm" title="Download File">
                          <i class="fas fa-download"></i>
                        </a>
                      @endif
                      <a href="{{ route('super_admin.downloads.edit', $item) }}" class="btn btn-warning btn-sm shadow-sm" title="Edit">
                        <i class="fas fa-edit"></i>
                      </a>
                      <form action="{{ route('super_admin.downloads.destroy', $item) }}" method="POST" class="d-inline"
                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus file {{ addslashes($item->judul) }} secara permanen?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm shadow-sm" title="Hapus">
                          <i class="fas fa-trash"></i>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="text-center py-5 text-muted">
                    <i class="fas fa-folder-open fa-3x mb-2 opacity-25 d-block"></i>
                    <p class="mb-0 font-italic">Belum ada data file unduhan yang sesuai.</p>
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <div class="card-footer bg-white border-top">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center">
          <small class="text-muted mb-2 mb-md-0">
            Menampilkan <b>{{ $downloads->firstItem() ?? 0 }}</b> - <b>{{ $downloads->lastItem() ?? 0 }}</b> dari <b>{{ $downloads->total() }}</b> file
          </small>
          <div>
            {{ $downloads->links('pagination::bootstrap-4') }}
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
