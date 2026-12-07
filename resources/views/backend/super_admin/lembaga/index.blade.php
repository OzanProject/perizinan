@extends('layouts.backend')

@section('title', 'Manajemen Lembaga')
@section('breadcrumb', 'Manajemen Lembaga')

@section('content')
<div class="container-fluid">
    <!-- Stats Row (Optional, for better AdminLTE feel) -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card card-outline card-primary shadow-sm">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-university mr-2 text-primary"></i> Daftar Lembaga Pendidikan</h3>
                    <div class="card-tools">
                        <a href="{{ route('super_admin.lembaga.create') }}" class="btn btn-primary btn-sm shadow-sm">
                            <i class="fas fa-plus-circle mr-1"></i> Tambah Lembaga
                        </a>
                        <button type="button" class="btn btn-danger btn-sm shadow-sm ml-2 d-none" id="btn-bulk-delete" onclick="confirmBulkDelete()">
                            <i class="fas fa-trash-alt mr-1"></i> Hapus Terpilih (<span id="selected-count">0</span>)
                        </button>
                        <button type="button" class="btn btn-tool" data-card-widget="maximize">
                            <i class="fas fa-expand"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Toolbar & Filter -->
                    <form action="{{ route('super_admin.lembaga.index') }}" method="GET" class="mb-3 p-3 bg-light rounded border">
                        <div class="row align-items-end">
                            <div class="col-md-4 mb-2 mb-md-0">
                                <label class="small font-weight-bold text-muted text-uppercase">Cari Lembaga</label>
                                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Nama, NPSN, Kecamatan, atau Alamat...">
                            </div>
                            <div class="col-md-2 mb-2 mb-md-0">
                                <label class="small font-weight-bold text-muted text-uppercase">Jenjang</label>
                                <select name="jenjang" class="form-control form-control-sm">
                                    <option value="">Semua Jenjang</option>
                                    @foreach($jenjangList ?? [] as $j)
                                        <option value="{{ $j }}" {{ request('jenjang') === $j ? 'selected' : '' }}>{{ $j }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 mb-2 mb-md-0">
                                <label class="small font-weight-bold text-muted text-uppercase">Kecamatan</label>
                                <select name="kecamatan" class="form-control form-control-sm">
                                    <option value="">Semua Kecamatan</option>
                                    @foreach($kecamatanList ?? [] as $kec)
                                        <option value="{{ $kec }}" {{ request('kecamatan') === $kec ? 'selected' : '' }}>{{ $kec }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="small font-weight-bold text-muted text-uppercase">Urutkan</label>
                                <div class="d-flex" style="gap: 4px;">
                                    <select name="sort" class="form-control form-control-sm">
                                        <option value="terbaru" {{ ($sort ?? 'terbaru') === 'terbaru' ? 'selected' : '' }}>Terbaru</option>
                                        <option value="terlama" {{ ($sort ?? '') === 'terlama' ? 'selected' : '' }}>Terlama</option>
                                        <option value="az" {{ ($sort ?? '') === 'az' ? 'selected' : '' }}>Nama A-Z</option>
                                        <option value="za" {{ ($sort ?? '') === 'za' ? 'selected' : '' }}>Nama Z-A</option>
                                    </select>
                                    <button class="btn btn-primary btn-sm px-2" type="submit" title="Filter">
                                        <i class="fas fa-search"></i>
                                    </button>
                                    @if(request()->anyFilled(['search', 'jenjang', 'kecamatan', 'sort']))
                                        <a href="{{ route('super_admin.lembaga.index') }}" class="btn btn-outline-secondary btn-sm px-2" title="Reset Filter">
                                            <i class="fas fa-undo"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </form>

                    <!-- Table wrapped in bulk delete form -->
                    <form id="bulk-delete-form" action="{{ route('super_admin.lembaga.bulk_destroy') }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <div class="table-responsive">
                            <table class="table table-hover table-striped border">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="text-center" style="width: 40px;">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input" id="check-all">
                                                <label class="custom-control-label" for="check-all"></label>
                                            </div>
                                        </th>
                                        <th class="text-center" style="width: 50px;">No</th>
                                    <th style="width: 80px;">Logo</th>
                                    <th>Identitas Lembaga</th>
                                    <th class="text-center">Jenjang</th>
                                    <th>Admin Utama</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($lembagas as $index => $lembaga)
                                    <tr>
                                        <td class="text-center align-middle">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input checkbox-item" name="ids[]" value="{{ $lembaga->id }}" id="check-{{ $lembaga->id }}">
                                                <label class="custom-control-label" for="check-{{ $lembaga->id }}"></label>
                                            </div>
                                        </td>
                                        <td class="text-center align-middle">{{ $lembagas->firstItem() + $index }}</td>
                                        <td class="align-middle text-center">
                                            @if($lembaga->logo)
                                                <img src="{{ asset('storage/' . $lembaga->logo) }}" alt="Logo" class="img-thumbnail shadow-sm" style="width: 45px; height: 45px; object-fit: cover;">
                                            @else
                                                <div class="bg-light border rounded d-flex align-items-center justify-content-center mx-auto" style="width: 45px; height: 45px;">
                                                    <i class="fas fa-school text-muted small"></i>
                                                </div>
                                            @endif
                                        </td>
                                        <td class="align-middle">
                                            <div class="font-weight-bold text-primary">{{ $lembaga->nama_lembaga }}</div>
                                            <div class="small text-muted"><i class="fas fa-id-card-alt mr-1"></i> NPSN: {{ $lembaga->npsn }}</div>
                                        </td>
                                        <td class="text-center align-middle">
                                            <span class="badge badge-secondary px-2 py-1 shadow-sm">{{ $lembaga->jenjang ?? 'N/A' }}</span>
                                        </td>
                                        <td class="align-middle">
                                            @php $admin = $lembaga->users->first(); @endphp
                                            @if($admin)
                                                <div class="small"><i class="fas fa-user mr-1 text-muted"></i> {{ $admin->name }}</div>
                                                <div class="extra-small text-muted">{{ $admin->email }}</div>
                                            @else
                                                <span class="text-danger small font-italic"><i class="fas fa-exclamation-circle mr-1"></i> Belum ada admin</span>
                                            @endif
                                        </td>
                                        <td class="text-center align-middle">
                                            <span class="badge badge-success px-3 py-1">Aktif</span>
                                        </td>
                                        <td class="text-right align-middle">
                                            <div class="btn-group">
                                                <a href="{{ route('super_admin.lembaga.show', $lembaga) }}" class="btn btn-sm btn-info shadow-sm" title="Detail">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                
                                                @if(!$admin)
                                                    <a href="{{ route('super_admin.users.index', ['role' => 'admin_lembaga', 'lembaga_id' => $lembaga->id, 'create' => 1]) }}" class="btn btn-sm btn-success shadow-sm" title="Buat Akun">
                                                        <i class="fas fa-user-plus"></i>
                                                    </a>
                                                @endif

                                                <a href="{{ route('super_admin.lembaga.edit', $lembaga) }}" class="btn btn-sm btn-warning shadow-sm" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form action="{{ route('super_admin.lembaga.destroy', $lembaga) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus lembaga ini secara permanen?')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger shadow-sm" title="Hapus">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-5 text-muted">
                                            <i class="fas fa-folder-open fa-3x mb-3 opacity-25"></i>
                                            <p class="mb-0">Tidak ada data lembaga ditemukan.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    </form>
                </div>
                <div class="card-footer bg-white border-top">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center">
                        <small class="text-muted mb-3 mb-md-0">
                            Menampilkan <b>{{ $lembagas->firstItem() }}</b> - <b>{{ $lembagas->lastItem() }}</b> dari <b>{{ $lembagas->total() }}</b> lembaga
                        </small>
                        <div>
                            {{ $lembagas->appends(request()->query())->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const checkAll = document.getElementById('check-all');
        const checkboxes = document.querySelectorAll('.checkbox-item');
        const btnBulkDelete = document.getElementById('btn-bulk-delete');
        const selectedCount = document.getElementById('selected-count');

        function updateBulkDeleteButton() {
            const checkedCount = document.querySelectorAll('.checkbox-item:checked').length;
            selectedCount.textContent = checkedCount;
            
            if (checkedCount > 0) {
                btnBulkDelete.classList.remove('d-none');
            } else {
                btnBulkDelete.classList.add('d-none');
                checkAll.checked = false;
            }
        }

        if (checkAll) {
            checkAll.addEventListener('change', function () {
                checkboxes.forEach(cb => cb.checked = this.checked);
                updateBulkDeleteButton();
            });
        }

        checkboxes.forEach(cb => {
            cb.addEventListener('change', updateBulkDeleteButton);
        });
    });

    function confirmBulkDelete() {
        if (confirm('Apakah Anda yakin ingin menghapus semua lembaga yang dipilih secara permanen?')) {
            document.getElementById('bulk-delete-form').submit();
        }
    }
</script>
@endpush
@endsection
