@extends('layouts.backend')

@section('title', 'Manajemen Lembaga')
@section('breadcrumb', 'Manajemen Lembaga')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card card-outline card-primary shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                    <h3 class="card-title font-weight-bold mb-0">
                        <i class="fas fa-university mr-2 text-primary"></i> Daftar Lembaga Pendidikan
                    </h3>
                    <div class="card-tools d-flex align-items-center" style="gap: 6px;">
                        <a href="{{ route('super_admin.lembaga.create') }}" class="btn btn-primary btn-sm shadow-sm">
                            <i class="fas fa-plus-circle mr-1"></i> Tambah Lembaga
                        </a>
                        <button type="button" class="btn btn-danger btn-sm shadow-sm d-none" id="btn-bulk-delete" onclick="confirmBulkDelete()">
                            <i class="fas fa-trash-alt mr-1"></i> Hapus Terpilih (<span id="selected-count">0</span>)
                        </button>
                        <button type="button" class="btn btn-tool" data-card-widget="maximize">
                            <i class="fas fa-expand"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Quick Summary Filter Chips -->
                    <div class="d-flex flex-wrap mb-3" style="gap: 8px;">
                        <a href="{{ route('super_admin.lembaga.index', request()->except(['page', 'status_admin'])) }}"
                           class="btn btn-sm {{ ($statusAdmin ?? '') === '' ? 'btn-primary' : 'btn-outline-secondary' }} rounded-pill font-weight-bold">
                            Semua Lembaga <span class="badge badge-light ml-1">{{ $totalLembaga ?? $lembagas->total() }}</span>
                        </a>
                        <a href="{{ route('super_admin.lembaga.index', array_merge(request()->except('page'), ['status_admin' => 'has_admin'])) }}"
                           class="btn btn-sm {{ ($statusAdmin ?? '') === 'has_admin' ? 'btn-success' : 'btn-outline-success' }} rounded-pill font-weight-bold">
                            <i class="fas fa-user-check mr-1"></i> Sudah Ada Admin <span class="badge badge-light ml-1">{{ $hasAdminCount ?? 0 }}</span>
                        </a>
                        <a href="{{ route('super_admin.lembaga.index', array_merge(request()->except('page'), ['status_admin' => 'no_admin'])) }}"
                           class="btn btn-sm {{ ($statusAdmin ?? '') === 'no_admin' ? 'btn-danger' : 'btn-outline-danger' }} rounded-pill font-weight-bold">
                            <i class="fas fa-user-times mr-1"></i> Belum Ada Admin <span class="badge badge-light ml-1">{{ $noAdminCount ?? 0 }}</span>
                        </a>
                    </div>

                    <!-- Toolbar & Filter -->
                    <form action="{{ route('super_admin.lembaga.index') }}" method="GET" class="mb-3 p-3 bg-light rounded border">
                        <div class="row align-items-end">
                            <div class="col-lg-3 col-md-6 mb-2">
                                <label class="small font-weight-bold text-muted text-uppercase">Cari Lembaga</label>
                                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Nama, NPSN, Kecamatan, atau Alamat...">
                            </div>
                            <div class="col-lg-2 col-md-3 mb-2">
                                <label class="small font-weight-bold text-muted text-uppercase">Jenjang</label>
                                <select name="jenjang" class="form-control form-control-sm">
                                    <option value="">Semua Jenjang</option>
                                    @foreach($jenjangList ?? [] as $j)
                                        <option value="{{ $j }}" {{ request('jenjang') === $j ? 'selected' : '' }}>{{ $j }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-lg-2 col-md-3 mb-2">
                                <label class="small font-weight-bold text-muted text-uppercase">Kecamatan</label>
                                <select name="kecamatan" class="form-control form-control-sm">
                                    <option value="">Semua Kecamatan</option>
                                    @foreach($kecamatanList ?? [] as $kec)
                                        <option value="{{ $kec }}" {{ request('kecamatan') === $kec ? 'selected' : '' }}>{{ $kec }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-lg-2 col-md-4 mb-2">
                                <label class="small font-weight-bold text-muted text-uppercase">Akun Admin</label>
                                <select name="status_admin" class="form-control form-control-sm">
                                    <option value="">Semua</option>
                                    <option value="has_admin" {{ ($statusAdmin ?? '') === 'has_admin' ? 'selected' : '' }}>Sudah Ada Admin</option>
                                    <option value="no_admin" {{ ($statusAdmin ?? '') === 'no_admin' ? 'selected' : '' }}>Belum Ada Admin</option>
                                </select>
                            </div>
                            <div class="col-lg-3 col-md-8 mb-2">
                                <label class="small font-weight-bold text-muted text-uppercase">Urutkan & Tampil</label>
                                <div class="d-flex" style="gap: 4px;">
                                    <select name="sort" class="form-control form-control-sm">
                                        <option value="terbaru" {{ ($sort ?? 'terbaru') === 'terbaru' ? 'selected' : '' }}>Terbaru</option>
                                        <option value="terlama" {{ ($sort ?? '') === 'terlama' ? 'selected' : '' }}>Terlama</option>
                                        <option value="az" {{ ($sort ?? '') === 'az' ? 'selected' : '' }}>Nama A-Z</option>
                                        <option value="za" {{ ($sort ?? '') === 'za' ? 'selected' : '' }}>Nama Z-A</option>
                                    </select>
                                    <select name="per_page" class="form-control form-control-sm" style="max-width: 78px;" title="Baris per halaman">
                                        @foreach([10, 25, 50, 100] as $pp)
                                            <option value="{{ $pp }}" {{ (int) ($perPage ?? 10) === $pp ? 'selected' : '' }}>{{ $pp }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-primary btn-sm px-2" type="submit" title="Terapkan Filter">
                                        <i class="fas fa-search"></i>
                                    </button>
                                    @if(request()->anyFilled(['search', 'jenjang', 'kecamatan', 'status_admin', 'sort', 'per_page']))
                                        <a href="{{ route('super_admin.lembaga.index') }}" class="btn btn-outline-secondary btn-sm px-2" title="Reset Filter">
                                            <i class="fas fa-undo"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </form>

                    <!-- Standalone Bulk Delete Form (outside table to avoid invalid nested <form>) -->
                    <form id="bulk-delete-form" action="{{ route('super_admin.lembaga.bulk_destroy') }}" method="POST" class="d-none">
                        @csrf
                        @method('DELETE')
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover table-striped border mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="text-center" style="width: 40px;">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" id="check-all">
                                            <label class="custom-control-label" for="check-all"></label>
                                        </div>
                                    </th>
                                    <th class="text-center" style="width: 50px;">No</th>
                                    <th class="text-center" style="width: 75px;">Logo</th>
                                    <th>Identitas Lembaga</th>
                                    <th class="text-center">Jenjang</th>
                                    <th>Admin Utama</th>
                                    <th class="text-center">Pengajuan Izin</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($lembagas as $index => $lembaga)
                                    @php
                                        $admin = $lembaga->users->first();
                                        $canDelete = ($lembaga->users_count ?? 0) === 0 && ($lembaga->total_perizinans_count ?? 0) === 0;
                                    @endphp
                                    <tr>
                                        <td class="text-center align-middle">
                                            @if($canDelete)
                                                <div class="custom-control custom-checkbox">
                                                    <input type="checkbox" class="custom-control-input checkbox-item" value="{{ $lembaga->id }}" id="check-{{ $lembaga->id }}">
                                                    <label class="custom-control-label" for="check-{{ $lembaga->id }}"></label>
                                                </div>
                                            @else
                                                <span class="text-muted" title="Tidak dapat dihapus karena sudah memiliki akun user atau riwayat pengajuan izin">
                                                    <i class="fas fa-lock small"></i>
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-center align-middle">{{ ($lembagas->firstItem() ?? 0) + $index }}</td>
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
                                            <div class="small text-muted">
                                                <i class="fas fa-id-card-alt mr-1"></i> NPSN: {{ $lembaga->npsn }}
                                                @if($lembaga->kecamatan)
                                                    <span class="mx-1">&bull;</span>
                                                    <i class="fas fa-map-marker-alt mr-1 text-danger"></i> Kec. {{ $lembaga->kecamatan }}
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-center align-middle">
                                            <span class="badge badge-secondary px-2 py-1 shadow-sm">{{ $lembaga->jenjang ?? 'N/A' }}</span>
                                        </td>
                                        <td class="align-middle">
                                            @if($admin)
                                                <div class="small font-weight-bold text-dark">
                                                    <i class="fas fa-user-check mr-1 text-success"></i> {{ $admin->name }}
                                                    @if(($lembaga->users_count ?? 0) > 1)
                                                        <span class="badge badge-light border ml-1">+{{ $lembaga->users_count - 1 }}</span>
                                                    @endif
                                                </div>
                                                <div class="extra-small text-muted">{{ $admin->email }}</div>
                                            @else
                                                <span class="text-danger small font-italic"><i class="fas fa-exclamation-circle mr-1"></i> Belum ada admin</span>
                                            @endif
                                        </td>
                                        <td class="text-center align-middle">
                                            @if(($lembaga->perizinans_count ?? 0) > 0)
                                                <a href="{{ route('super_admin.perizinan.index', ['search' => $lembaga->npsn]) }}"
                                                   class="badge badge-info px-2 py-1 shadow-sm"
                                                   title="Lihat daftar pengajuan lembaga ini">
                                                    <i class="fas fa-file-signature mr-1"></i> {{ $lembaga->perizinans_count }} Pengajuan
                                                </a>
                                            @else
                                                <span class="badge badge-light border text-muted px-2 py-1">Belum ada</span>
                                            @endif
                                        </td>
                                        <td class="text-right align-middle">
                                            <div class="btn-group">
                                                <a href="{{ route('super_admin.lembaga.show', $lembaga) }}" class="btn btn-sm btn-info shadow-sm" title="Detail">
                                                    <i class="fas fa-eye"></i>
                                                </a>

                                                @if(!$admin)
                                                    <a href="{{ route('super_admin.users.index', ['role' => 'admin_lembaga', 'lembaga_id' => $lembaga->id, 'create' => 1]) }}" class="btn btn-sm btn-success shadow-sm" title="Buat Akun Admin">
                                                        <i class="fas fa-user-plus"></i>
                                                    </a>
                                                @endif

                                                <a href="{{ route('super_admin.lembaga.edit', $lembaga) }}" class="btn btn-sm btn-warning shadow-sm" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>

                                                @if($canDelete)
                                                    <form action="{{ route('super_admin.lembaga.destroy', $lembaga) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus lembaga {{ addslashes($lembaga->nama_lembaga) }} secara permanen?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-danger shadow-sm" title="Hapus Lembaga">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                @else
                                                    <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="Tidak dapat dihapus (memiliki akun admin / riwayat pengajuan)">
                                                        <i class="fas fa-lock"></i>
                                                    </button>
                                                @endif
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
                </div>
                <div class="card-footer bg-white border-top">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center">
                        <small class="text-muted mb-3 mb-md-0">
                            Menampilkan <b>{{ $lembagas->firstItem() ?? 0 }}</b> - <b>{{ $lembagas->lastItem() ?? 0 }}</b> dari <b>{{ $lembagas->total() }}</b> lembaga
                        </small>
                        <div>
                            {{ $lembagas->links('pagination::bootstrap-4') }}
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
        const checkboxes = Array.from(document.querySelectorAll('.checkbox-item'));
        const btnBulkDelete = document.getElementById('btn-bulk-delete');
        const selectedCount = document.getElementById('selected-count');

        if (checkAll && checkboxes.length === 0) {
            checkAll.disabled = true;
        }

        function updateBulkDeleteButton() {
            const checkedCount = checkboxes.filter(cb => cb.checked).length;
            selectedCount.textContent = checkedCount;

            if (checkedCount > 0) {
                btnBulkDelete.classList.remove('d-none');
            } else {
                btnBulkDelete.classList.add('d-none');
            }

            if (checkAll && checkboxes.length > 0) {
                checkAll.checked = checkedCount === checkboxes.length;
                checkAll.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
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
        const checkedBoxes = Array.from(document.querySelectorAll('.checkbox-item:checked'));
        if (checkedBoxes.length === 0) {
            return;
        }

        if (!confirm(`Apakah Anda yakin ingin menghapus ${checkedBoxes.length} lembaga terpilih secara permanen?`)) {
            return;
        }

        const form = document.getElementById('bulk-delete-form');
        form.querySelectorAll('input[name="ids[]"]').forEach(el => el.remove());

        checkedBoxes.forEach(cb => {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'ids[]';
            hidden.value = cb.value;
            form.appendChild(hidden);
        });

        form.submit();
    }
</script>
@endpush
@endsection
