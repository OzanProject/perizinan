@extends('layouts.backend')

@section('title', 'Manajemen Jenis Perizinan')
@section('breadcrumb', 'Jenis Perizinan')

@push('styles')
<style>
  .premium-card {
    border-radius: 12px;
    border: none;
    box-shadow: 0 4px 24px rgba(0, 0, 0, 0.06);
    overflow: hidden;
    background: #ffffff;
  }
  .premium-card .card-header {
    background: #ffffff;
    border-bottom: 1px solid #f1f3f5;
    padding: 1.25rem 1.5rem;
  }
  .stat-mini-card {
    border-radius: 12px;
    border: none;
    box-shadow: 0 4px 18px rgba(0, 0, 0, 0.05);
    transition: transform 0.2s ease;
  }
  .stat-mini-card:hover {
    transform: translateY(-2px);
  }
  .table-premium th {
    text-transform: uppercase;
    font-size: 0.74rem;
    letter-spacing: 0.5px;
    color: #87929d;
    border-top: none !important;
    border-bottom: 2px solid #f1f3f5 !important;
    padding-top: 0.9rem;
    padding-bottom: 0.9rem;
    white-space: nowrap;
  }
  .table-premium td {
    vertical-align: middle;
    padding: 1rem 0.75rem;
    border-bottom: 1px solid #f8f9fa;
    color: #495057;
  }
  .table-premium tbody tr {
    transition: background-color 0.15s ease;
  }
  .table-premium tbody tr:hover {
    background-color: #f9fbff;
  }
  .badge-soft-success {
    background-color: #d1e7dd;
    color: #0f5132;
    font-weight: 600;
  }
  .badge-soft-secondary {
    background-color: #e9ecef;
    color: #495057;
    font-weight: 600;
  }
  .badge-soft-info {
    background-color: #cff4fc;
    color: #055160;
    font-weight: 600;
  }
  .badge-soft-warning {
    background-color: #fff3cd;
    color: #856404;
    font-weight: 600;
  }
  .btn-action {
    border-radius: 8px;
    transition: all 0.2s ease;
    font-weight: 600;
    font-size: 0.82rem;
  }
  .btn-action:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
  }
  .icon-wrapper {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background: #f8f9fa;
  }
  .icon-wrapper.primary { color: #0d6efd; background: #ebf3ff; }
  .action-group {
    display: flex;
    gap: 6px;
    align-items: center;
    flex-wrap: nowrap;
  }
</style>
@endpush

@section('content')
  <div class="container-fluid text-dark pb-4">

    <!-- Header & Action -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
      <div>
        <p class="text-muted mb-0">Kelola master kategori perizinan, syarat dokumen, form dinamis, dan template sertifikat F4.</p>
      </div>
      <div class="mt-3 mt-md-0 d-flex align-items-center" style="gap: 8px;">
        <button type="button" id="btnBulkDelete" onclick="submitBulkDelete()" class="btn btn-danger btn-action shadow-sm px-3" style="display: none;">
          <i class="fas fa-trash-alt mr-1"></i> Hapus Terpilih (<span id="selectedCount">0</span>)
        </button>
        <button type="button" onclick="openModal('add')" class="btn btn-primary btn-action shadow-sm px-4">
          <i class="fas fa-plus mr-2"></i> Tambah Kategori
        </button>
      </div>
    </div>

    <!-- Summary Stats -->
    <div class="row mb-4">
      <div class="col-6 col-lg-3 mb-3 mb-lg-0">
        <div class="card stat-mini-card bg-white h-100">
          <div class="card-body d-flex align-items-center justify-content-between py-3">
            <div>
              <div class="text-muted small text-uppercase font-weight-bold">Total Kategori</div>
              <h3 class="font-weight-bold mb-0 text-dark">{{ $stats['total'] }}</h3>
            </div>
            <div class="icon-wrapper primary"><i class="fas fa-layer-group"></i></div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3 mb-3 mb-lg-0">
        <div class="card stat-mini-card bg-white h-100">
          <div class="card-body d-flex align-items-center justify-content-between py-3">
            <div>
              <div class="text-muted small text-uppercase font-weight-bold">Aktif</div>
              <h3 class="font-weight-bold mb-0 text-success">{{ $stats['aktif'] }}</h3>
            </div>
            <div class="icon-wrapper" style="background:#d1e7dd; color:#0f5132;"><i class="fas fa-check-circle"></i></div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card stat-mini-card bg-white h-100">
          <div class="card-body d-flex align-items-center justify-content-between py-3">
            <div>
              <div class="text-muted small text-uppercase font-weight-bold">Nonaktif</div>
              <h3 class="font-weight-bold mb-0 text-secondary">{{ $stats['nonaktif'] }}</h3>
            </div>
            <div class="icon-wrapper" style="background:#e9ecef; color:#495057;"><i class="fas fa-pause-circle"></i></div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card stat-mini-card bg-white h-100">
          <div class="card-body d-flex align-items-center justify-content-between py-3">
            <div>
              <div class="text-muted small text-uppercase font-weight-bold">Template Siap</div>
              <h3 class="font-weight-bold mb-0 text-info">{{ $stats['template_siap'] }}</h3>
            </div>
            <div class="icon-wrapper" style="background:#cff4fc; color:#055160;"><i class="fas fa-file-signature"></i></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Filter & Search Card -->
    <div class="card premium-card mb-4">
      <div class="card-body py-3 px-4">
        <form id="filterForm" action="{{ route('super_admin.jenis_perizinan.index') }}" method="GET">
          <div class="row align-items-end">
            <div class="col-md-4 form-group mb-2 mb-md-0">
              <label class="small font-weight-bold text-muted text-uppercase mb-1">Cari Kategori</label>
              <div class="input-group input-group-sm">
                <div class="input-group-prepend">
                  <span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted"></i></span>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control border-left-0"
                  placeholder="Nama, kode, atau deskripsi...">
              </div>
            </div>

            <div class="col-6 col-md-2 form-group mb-2 mb-md-0">
              <label class="small font-weight-bold text-muted text-uppercase mb-1">Status</label>
              <select name="status" class="form-control form-control-sm auto-submit-filter">
                <option value="">Semua Status</option>
                <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="nonaktif" {{ request('status') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
              </select>
            </div>

            <div class="col-6 col-md-2 form-group mb-2 mb-md-0">
              <label class="small font-weight-bold text-muted text-uppercase mb-1">Orientasi</label>
              <select name="orientation" class="form-control form-control-sm auto-submit-filter">
                <option value="">Semua Layout</option>
                <option value="portrait" {{ request('orientation') === 'portrait' ? 'selected' : '' }}>Portrait</option>
                <option value="landscape" {{ request('orientation') === 'landscape' ? 'selected' : '' }}>Landscape</option>
              </select>
            </div>

            <div class="col-6 col-md-2 form-group mb-2 mb-md-0">
              <label class="small font-weight-bold text-muted text-uppercase mb-1">Urutkan</label>
              <select name="sort" class="form-control form-control-sm auto-submit-filter">
                <option value="az" {{ $sort === 'az' ? 'selected' : '' }}>Nama (A - Z)</option>
                <option value="za" {{ $sort === 'za' ? 'selected' : '' }}>Nama (Z - A)</option>
                <option value="terbaru" {{ $sort === 'terbaru' ? 'selected' : '' }}>Terbaru</option>
                <option value="terlama" {{ $sort === 'terlama' ? 'selected' : '' }}>Terlama</option>
                <option value="populer" {{ $sort === 'populer' ? 'selected' : '' }}>Pengajuan Terbanyak</option>
              </select>
            </div>

            <div class="col-6 col-md-2 d-flex align-items-center" style="gap: 6px;">
              <select name="per_page" class="form-control form-control-sm auto-submit-filter" style="width: 70px;" title="Jumlah baris per halaman">
                @foreach([10, 25, 50] as $size)
                  <option value="{{ $size }}" {{ $perPage === $size ? 'selected' : '' }}>{{ $size }}</option>
                @endforeach
              </select>
              <button type="submit" class="btn btn-primary btn-sm btn-action flex-fill" title="Terapkan Filter">
                <i class="fas fa-filter"></i>
              </button>
              @if(request()->hasAny(['search', 'status', 'orientation', 'sort', 'per_page']))
                <a href="{{ route('super_admin.jenis_perizinan.index') }}" class="btn btn-light border btn-sm btn-action" title="Reset Filter">
                  <i class="fas fa-undo text-muted"></i>
                </a>
              @endif
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- Main Table Card -->
    <div class="card premium-card">
      <div class="card-header d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
        <div class="d-flex align-items-center">
          <div class="icon-wrapper primary mr-3">
            <i class="fas fa-list-ul"></i>
          </div>
          <div>
            <h5 class="mb-0 font-weight-bold text-dark">Data Kategori Perizinan</h5>
            <small class="text-muted">
              Menampilkan {{ $jenisPerizinans->firstItem() ?? 0 }}–{{ $jenisPerizinans->lastItem() ?? 0 }} dari {{ $jenisPerizinans->total() }} kategori
              @if(request('search')) · Pencarian: "<strong>{{ request('search') }}</strong>"@endif
            </small>
          </div>
        </div>
      </div>

      <div class="card-body p-0">
        <form id="bulkDeleteForm" action="{{ route('super_admin.jenis_perizinan.bulk_destroy') }}" method="POST" style="display: none;">
          @csrf
          @method('DELETE')
        </form>

        <div class="table-responsive">
          <table class="table table-premium mb-0">
            <thead>
              <tr>
                <th class="text-center" style="width: 48px; padding-left: 1.5rem;">
                  <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" id="checkAll">
                    <label class="custom-control-label" for="checkAll"></label>
                  </div>
                </th>
                <th style="width: 48px;">No</th>
                <th style="min-width: 260px;">Informasi Perizinan</th>
                <th style="min-width: 190px;">Layout & Kelengkapan</th>
                <th class="text-center" style="min-width: 130px;">Masa Berlaku</th>
                <th class="text-center" style="min-width: 110px;">Status</th>
                <th class="text-right" style="min-width: 340px; padding-right: 1.5rem;">Opsi & Pengaturan</th>
              </tr>
            </thead>
            <tbody>
              @forelse($jenisPerizinans as $index => $item)
                @php
                  $paper = strtoupper($item->paper_size ?: 'F4');
                  $orient = ucfirst(strtolower($item->orientation ?: 'portrait'));
                  $hasTemplate = !empty($item->template_html) && trim(strip_tags($item->template_html)) !== '';
                  $formCount = is_array($item->form_config) ? count($item->form_config) : 0;
                @endphp
                <tr>
                  <td class="text-center" style="padding-left: 1.5rem;">
                    <div class="custom-control custom-checkbox">
                      <input type="checkbox" class="custom-control-input check-item" id="check_{{ $item->id }}" value="{{ $item->id }}">
                      <label class="custom-control-label" for="check_{{ $item->id }}"></label>
                    </div>
                  </td>
                  <td class="text-muted font-weight-bold">{{ $jenisPerizinans->firstItem() + $index }}</td>
                  <td>
                    <div class="d-flex flex-column">
                      <span class="font-weight-bold text-dark mb-1" style="font-size: 0.96rem;">{{ $item->nama }}</span>
                      <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                        <span class="badge badge-light border text-primary px-2 py-1">Kode: {{ $item->kode ?: '-' }}</span>
                        <span class="badge badge-light border text-muted px-2 py-1" title="Jumlah pengajuan lembaga">
                          <i class="fas fa-file-alt mr-1"></i>{{ $item->perizinans_count }} pengajuan
                        </span>
                      </div>
                      @if($item->deskripsi)
                        <small class="text-muted mt-1">{{ \Illuminate\Support\Str::limit($item->deskripsi, 75) }}</small>
                      @endif
                    </div>
                  </td>
                  <td>
                    <div class="d-flex flex-wrap align-items-center" style="gap: 4px;">
                      <span class="badge badge-light border text-dark px-2 py-1">
                        <i class="fas {{ strtolower($orient) === 'landscape' ? 'fa-arrows-alt-h' : 'fa-file' }} mr-1 text-primary"></i>
                        {{ $paper }} · {{ $orient }}
                      </span>
                      @if($item->use_border)
                        <span class="badge badge-soft-warning px-2 py-1"><i class="fas fa-border-style mr-1"></i>Bingkai</span>
                      @endif
                      @if($hasTemplate)
                        <span class="badge badge-soft-success px-2 py-1"><i class="fas fa-check mr-1"></i>Template</span>
                      @else
                        <span class="badge badge-soft-secondary px-2 py-1">Template Kosong</span>
                      @endif
                    </div>
                  </td>
                  <td class="text-center">
                    <span class="badge badge-light border px-3 py-2 text-dark font-weight-bold rounded" style="font-size: 0.82rem;">
                      <i class="far fa-clock mr-1 text-info"></i> {{ $item->masa_berlaku_nilai }} {{ $item->masa_berlaku_unit }}
                    </span>
                  </td>
                  <td class="text-center">
                    @if($item->is_active)
                      <span class="badge badge-soft-success px-3 py-2 rounded-pill">
                        <i class="fas fa-circle mr-1" style="font-size: 0.5rem; vertical-align: middle;"></i> Aktif
                      </span>
                    @else
                      <span class="badge badge-soft-secondary px-3 py-2 rounded-pill">
                        <i class="fas fa-circle mr-1" style="font-size: 0.5rem; vertical-align: middle;"></i> Nonaktif
                      </span>
                    @endif
                  </td>
                  <td class="text-right" style="padding-right: 1.5rem;">
                    <div class="action-group justify-content-end">
                      <a href="{{ route('super_admin.jenis_perizinan.template', $item) }}" class="btn btn-sm btn-outline-primary btn-action" title="Desain Template">
                        <i class="fas fa-paint-brush mr-1"></i> Template
                      </a>
                      <a href="{{ route('super_admin.jenis_perizinan.syarat.index', $item) }}" class="btn btn-sm btn-outline-info btn-action" title="Kelola Persyaratan">
                        <i class="fas fa-list-check mr-1"></i> Syarat <span class="badge badge-info ml-1">{{ $item->syarats_count }}</span>
                      </a>
                      <a href="{{ route('super_admin.jenis_perizinan.form', $item) }}" class="btn btn-sm btn-outline-dark btn-action" title="Konfigurasi Form">
                        <i class="fab fa-wpforms mr-1"></i> Form <span class="badge badge-secondary ml-1">{{ $formCount }}</span>
                      </a>

                      <div class="border-left ml-1 pl-2 d-flex" style="gap: 4px;">
                        <button type="button" onclick="openModal('edit', this)"
                          data-id="{{ $item->id }}" data-nama="{{ $item->nama }}" data-kode="{{ $item->kode }}"
                          data-masa-nilai="{{ $item->masa_berlaku_nilai }}" data-masa-unit="{{ $item->masa_berlaku_unit }}"
                          data-deskripsi="{{ $item->deskripsi }}" data-is-active="{{ $item->is_active ? '1' : '0' }}"
                          class="btn btn-sm btn-light border btn-action text-warning" title="Edit Kategori">
                          <i class="fas fa-pencil-alt"></i>
                        </button>
                        <form action="{{ route('super_admin.jenis_perizinan.destroy', $item) }}" method="POST" class="d-inline mb-0"
                          onsubmit="return confirm({{ $item->perizinans_count > 0 ? json_encode('Kategori ini sudah memiliki ' . $item->perizinans_count . ' pengajuan dan tidak bisa dihapus. Lanjutkan pengecekan?') : json_encode('Hapus jenis perizinan ini secara permanen?') }})">
                          @csrf @method('DELETE')
                          <button type="submit" class="btn btn-sm btn-light border btn-action text-danger {{ $item->perizinans_count > 0 ? 'opacity-50' : '' }}"
                            title="{{ $item->perizinans_count > 0 ? 'Tidak dapat dihapus karena sudah ada pengajuan (nonaktifkan saja)' : 'Hapus Kategori' }}">
                            <i class="fas fa-trash"></i>
                          </button>
                        </form>
                      </div>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" class="text-center py-5">
                    <div class="d-flex flex-column align-items-center py-4">
                      <div class="icon-wrapper mb-3" style="width: 64px; height: 64px; background: #f8f9fa;">
                        <i class="fas fa-folder-open fa-2x text-muted"></i>
                      </div>
                      <h6 class="font-weight-bold text-dark">Data kategori perizinan tidak ditemukan</h6>
                      <p class="text-muted font-italic mb-3">
                        @if(request()->hasAny(['search', 'status', 'orientation']))
                          Coba ubah kata kunci pencarian atau reset filter Anda.
                        @else
                          Mulai dengan menambahkan kategori perizinan pertama Anda.
                        @endif
                      </p>
                      @if(request()->hasAny(['search', 'status', 'orientation']))
                        <a href="{{ route('super_admin.jenis_perizinan.index') }}" class="btn btn-outline-secondary btn-action px-4">
                          <i class="fas fa-undo mr-2"></i> Reset Filter
                        </a>
                      @else
                        <button type="button" onclick="openModal('add')" class="btn btn-primary btn-action px-4">
                          <i class="fas fa-plus mr-2"></i> Tambah Kategori
                        </button>
                      @endif
                    </div>
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
      @if($jenisPerizinans->hasPages())
        <div class="card-footer bg-white border-top py-3 px-4">
          <div class="d-flex justify-content-center m-0">
            {{ $jenisPerizinans->withQueryString()->links('pagination::bootstrap-4') }}
          </div>
        </div>
      @endif
    </div>
  </div>

  <!-- Modal Popup for Add/Edit -->
  <div class="modal fade" id="modalJenisPerizinan" tabindex="-1" role="dialog" aria-labelledby="modalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content shadow-lg border-0">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title font-weight-bold" id="modalTitle">Tambah Jenis Perizinan</h5>
          <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form id="formJenisPerizinan" method="POST">
          @csrf
          <input type="hidden" id="formMethod" name="_method" value="{{ old('_method', 'POST') }}">
          <input type="hidden" id="editId" name="edit_id" value="{{ old('edit_id') }}">
          <div class="modal-body">
            @if($errors->any())
              <div class="alert alert-danger py-2 px-3 small">
                <ul class="mb-0 pl-3">
                  @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                  @endforeach
                </ul>
              </div>
            @endif

            <div class="row">
              <div class="col-md-8">
                <div class="form-group">
                  <label for="nama" class="font-weight-bold">Nama Perizinan <span class="text-danger">*</span></label>
                  <input required class="form-control @error('nama') is-invalid @enderror" id="nama" name="nama"
                    value="{{ old('nama') }}" placeholder="Contoh: Surat Keterangan Daftar Ulang PKBM" type="text" />
                </div>
              </div>
              <div class="col-md-4">
                <div class="form-group">
                  <label for="kode" class="font-weight-bold">Kode Perizinan</label>
                  <input class="form-control @error('kode') is-invalid @enderror" id="kode" name="kode"
                    value="{{ old('kode') }}" placeholder="Contoh: PKBM-01" type="text" />
                </div>
              </div>
            </div>

            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label class="font-weight-bold" for="masa_berlaku_nilai">Masa Berlaku <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <input required class="form-control @error('masa_berlaku_nilai') is-invalid @enderror" id="masa_berlaku_nilai"
                      name="masa_berlaku_nilai" value="{{ old('masa_berlaku_nilai', 2) }}" min="1" max="100" placeholder="2" type="number" />
                    <div class="input-group-append">
                      <select name="masa_berlaku_unit" id="masa_berlaku_unit" class="form-control bg-light"
                        style="border-top-left-radius: 0; border-bottom-left-radius: 0;">
                        <option value="Tahun" {{ old('masa_berlaku_unit') === 'Tahun' ? 'selected' : '' }}>Tahun</option>
                        <option value="Bulan" {{ old('masa_berlaku_unit') === 'Bulan' ? 'selected' : '' }}>Bulan</option>
                      </select>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label class="font-weight-bold d-block">Status Aktif</label>
                  <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success mt-2">
                    <input type="checkbox" name="is_active" class="custom-control-input" id="is_active" value="1"
                      {{ old('is_active', '1') ? 'checked' : '' }}>
                    <label class="custom-control-label" for="is_active">Aktifkan jenis perizinan ini</label>
                  </div>
                </div>
              </div>
            </div>

            <div class="form-group mb-0">
              <label class="font-weight-bold" for="deskripsi">Deskripsi Singkat (Opsional)</label>
              <textarea class="form-control @error('deskripsi') is-invalid @enderror" id="deskripsi" name="deskripsi"
                placeholder="Berikan penjelasan singkat mengenai kategori izin ini..." rows="3">{{ old('deskripsi') }}</textarea>
            </div>
          </div>
          <div class="modal-footer bg-light">
            <button type="button" class="btn btn-default shadow-sm px-4" data-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary shadow-sm px-4 font-weight-bold">
              <i class="fas fa-save mr-1"></i> Simpan Data
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  @push('scripts')
    <script>
      const updateUrlTemplate = "{{ route('super_admin.jenis_perizinan.update', 'ID_PLACEHOLDER') }}";
      const storeUrl = "{{ route('super_admin.jenis_perizinan.store') }}";

      function openModal(mode, element = null) {
        const form = document.getElementById('formJenisPerizinan');
        const title = document.getElementById('modalTitle');
        const methodInput = document.getElementById('formMethod');
        const editIdInput = document.getElementById('editId');

        if (mode === 'edit' && element) {
          title.innerText = 'Edit Jenis Perizinan';
          form.action = updateUrlTemplate.replace('ID_PLACEHOLDER', element.dataset.id);
          methodInput.value = 'PUT';
          editIdInput.value = element.dataset.id;

          document.getElementById('nama').value = element.dataset.nama || '';
          document.getElementById('kode').value = element.dataset.kode || '';
          document.getElementById('masa_berlaku_nilai').value = element.dataset.masaNilai || 1;
          document.getElementById('masa_berlaku_unit').value = element.dataset.masaUnit || 'Tahun';
          document.getElementById('deskripsi').value = element.dataset.deskripsi || '';
          document.getElementById('is_active').checked = element.dataset.isActive === '1';
        } else {
          title.innerText = 'Tambah Jenis Perizinan';
          form.action = storeUrl;
          methodInput.value = 'POST';
          editIdInput.value = '';
          form.reset();
          document.getElementById('masa_berlaku_nilai').value = 2;
          document.getElementById('is_active').checked = true;
        }

        $('#modalJenisPerizinan').modal('show');
      }

      // Auto-submit select filters
      document.querySelectorAll('.auto-submit-filter').forEach(el => {
        el.addEventListener('change', () => document.getElementById('filterForm').submit());
      });

      // Bulk Delete Logic
      const checkAll = document.getElementById('checkAll');
      const checkItems = document.querySelectorAll('.check-item');
      const btnBulkDelete = document.getElementById('btnBulkDelete');
      const selectedCountSpan = document.getElementById('selectedCount');
      const bulkDeleteForm = document.getElementById('bulkDeleteForm');

      function updateBulkDeleteButton() {
        const checkedCount = document.querySelectorAll('.check-item:checked').length;
        if (checkedCount > 0) {
          btnBulkDelete.style.display = 'inline-block';
          selectedCountSpan.innerText = checkedCount;
        } else {
          btnBulkDelete.style.display = 'none';
        }
        if (checkAll) {
          checkAll.checked = checkedCount === checkItems.length && checkItems.length > 0;
        }
      }

      if (checkAll) {
        checkAll.addEventListener('change', function () {
          checkItems.forEach(item => { item.checked = this.checked; });
          updateBulkDeleteButton();
        });
      }

      checkItems.forEach(item => item.addEventListener('change', updateBulkDeleteButton));

      function submitBulkDelete() {
        const checkedItems = document.querySelectorAll('.check-item:checked');
        if (checkedItems.length === 0) return;

        if (confirm(`Yakin ingin menghapus ${checkedItems.length} jenis perizinan terpilih? Kategori yang sudah memiliki pengajuan akan otomatis dilewati.`)) {
          bulkDeleteForm.querySelectorAll('input[name="ids[]"]').forEach(el => el.remove());
          checkedItems.forEach(item => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = item.value;
            bulkDeleteForm.appendChild(input);
          });
          bulkDeleteForm.submit();
        }
      }

      @if($errors->any())
        $(document).ready(function () {
          const form = document.getElementById('formJenisPerizinan');
          const oldMethod = "{{ old('_method', 'POST') }}";
          const oldEditId = "{{ old('edit_id') }}";
          if (oldMethod === 'PUT' && oldEditId) {
            document.getElementById('modalTitle').innerText = 'Edit Jenis Perizinan';
            form.action = updateUrlTemplate.replace('ID_PLACEHOLDER', oldEditId);
          } else {
            document.getElementById('modalTitle').innerText = 'Tambah Jenis Perizinan';
            form.action = storeUrl;
          }
          $('#modalJenisPerizinan').modal('show');
        });
      @endif
    </script>
  @endpush
@endsection
