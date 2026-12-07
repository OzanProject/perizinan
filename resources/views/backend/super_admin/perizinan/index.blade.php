@extends('layouts.backend')

@section('title', 'Kelola Perizinan')

@section('content')
  <div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4 align-items-center">
      <div class="col-sm-6">
        <h1 class="m-0 text-dark font-weight-bold"><i class="fas fa-file-signature mr-2 text-primary"></i> Kelola
          Perizinan</h1>
        <p class="text-muted small mt-1">Pantau dan kelola semua pengajuan perizinan lembaga secara efisien.</p>
      </div>
      <div class="col-sm-6 text-sm-right mt-2 mt-sm-0">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb bg-transparent p-0 mb-0 justify-content-sm-end">
            <li class="breadcrumb-item"><a href="{{ route('super_admin.dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Perizinan</li>
          </ol>
        </nav>
      </div>
    </div>

    @php
      $isSuperAdmin = Auth::user()->hasRole('super_admin');
      $isTrashView = (bool) ($showTrash ?? false);
      $tableColspan = ($isSuperAdmin && !$isTrashView) ? 8 : 7;
    @endphp

    <!-- Main Card -->
    <div class="card card-outline {{ $isTrashView ? 'card-danger' : 'card-primary' }} shadow-sm border-0">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
        <h3 class="card-title font-weight-bold text-dark mb-0">
          @if($isTrashView)
            <i class="fas fa-trash-restore mr-2 text-danger"></i> Sampah Pengajuan (Terhapus)
          @else
            <i class="fas fa-list-ul mr-2 text-primary"></i> Daftar Pengajuan
          @endif
        </h3>
        <div class="card-tools d-flex align-items-center" style="gap: 6px;">
          @if($isSuperAdmin && !$isTrashView)
            <button type="button" id="btn-bulk-delete-perizinan" class="btn btn-danger btn-sm font-weight-bold shadow-sm d-none" onclick="submitBulkDeletePerizinan()">
              <i class="fas fa-trash-alt mr-1"></i> Hapus Terpilih (<span id="selected-perizinan-count">0</span>)
            </button>
          @endif

          @if($isSuperAdmin)
            <div class="btn-group btn-group-sm">
              <a href="{{ route('super_admin.perizinan.index') }}"
                class="btn {{ !$isTrashView ? 'btn-primary font-weight-bold' : 'btn-outline-secondary' }}">
                <i class="fas fa-inbox mr-1"></i> Aktif
              </a>
              <a href="{{ route('super_admin.perizinan.index', ['trash' => 1]) }}"
                class="btn {{ $isTrashView ? 'btn-danger font-weight-bold' : 'btn-outline-danger' }}">
                <i class="fas fa-trash mr-1"></i> Sampah
                @if(($trashedCount ?? 0) > 0)
                  <span class="badge badge-light ml-1">{{ $trashedCount }}</span>
                @endif
              </a>
            </div>
          @endif
        </div>
      </div>

      <div class="card-body">
        @if($isTrashView)
          <div class="alert alert-warning small border-warning mb-3">
            <i class="fas fa-shield-alt mr-1"></i>
            Hanya pengajuan <strong>belum terbit</strong> (<em>Draft, Diajukan, Perbaikan, Ditolak</em>) yang bisa masuk Sampah. Anda dapat memulihkannya kembali atau menghapus permanen beserta file berkasnya.
          </div>
        @else
          <!-- Quick Status Summary Chips -->
          <div class="d-flex flex-wrap mb-3" style="gap: 8px;">
            <a href="{{ route('super_admin.perizinan.index', request()->except(['page', 'status'])) }}"
              class="btn btn-sm {{ !request('status') ? 'btn-primary' : 'btn-outline-secondary' }} rounded-pill font-weight-bold">
              Semua <span class="badge badge-light ml-1">{{ $statusCounts->sum() }}</span>
            </a>
            @foreach(\App\Enums\PerizinanStatus::cases() as $chipStatus)
              @php $chipCount = $statusCounts->get($chipStatus->value, 0); @endphp
              @if($chipCount > 0 || request('status') === $chipStatus->value)
                <a href="{{ route('super_admin.perizinan.index', array_merge(request()->except('page'), ['status' => $chipStatus->value])) }}"
                  class="btn btn-sm {{ request('status') === $chipStatus->value ? 'btn-' . $chipStatus->color() : 'btn-outline-' . $chipStatus->color() }} rounded-pill font-weight-bold">
                  {{ $chipStatus->label() }} <span class="badge badge-light ml-1">{{ $chipCount }}</span>
                </a>
              @endif
            @endforeach
          </div>
        @endif

        <!-- Advanced Filter Form -->
        <form method="GET" action="{{ route('super_admin.perizinan.index') }}" class="mb-4 p-3 bg-light rounded border">
          @if($isTrashView)
            <input type="hidden" name="trash" value="1">
          @endif
          <div class="row align-items-end">
            <div class="col-lg-3 col-md-6 mb-2">
              <label class="small font-weight-bold text-muted uppercase">Cari Data</label>
              <div class="input-group input-group-sm">
                <div class="input-group-prepend">
                  <span class="input-group-text bg-white border-right-0"><i class="fas fa-search"></i></span>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control border-left-0"
                  placeholder="ID, No. Surat, Lembaga, NPSN...">
              </div>
            </div>

            <div class="col-lg-2 col-md-6 mb-2">
              <label class="small font-weight-bold text-muted uppercase">Jenis Izin</label>
              <select name="jenis_perizinan_id" class="form-control form-control-sm custom-select shadow-none">
                <option value="">Semua Jenis</option>
                @foreach($jenisPerizinans ?? [] as $jpItem)
                  <option value="{{ $jpItem->id }}" {{ (string) request('jenis_perizinan_id') === (string) $jpItem->id ? 'selected' : '' }}>
                    {{ $jpItem->nama }}
                  </option>
                @endforeach
              </select>
            </div>

            <div class="col-lg-2 col-md-4 mb-2">
              <label class="small font-weight-bold text-muted uppercase">Status</label>
              <select name="status" class="form-control form-control-sm custom-select shadow-none">
                <option value="">Semua Status</option>
                @foreach(\App\Enums\PerizinanStatus::cases() as $status)
                  <option value="{{ $status->value }}" {{ request('status') == $status->value ? 'selected' : '' }}>
                    {{ $status->label() }}
                  </option>
                @endforeach
              </select>
            </div>

            <div class="col-lg-1 col-md-4 mb-2">
              <label class="small font-weight-bold text-muted uppercase">Tahun</label>
              <select name="year" class="form-control form-control-sm custom-select shadow-none">
                <option value="">Semua</option>
                @foreach($availableYears ?? [] as $yr)
                  <option value="{{ $yr }}" {{ (string) ($selectedYear ?? '') === (string) $yr ? 'selected' : '' }}>{{ $yr }}</option>
                @endforeach
              </select>
            </div>

            <div class="col-lg-2 col-md-4 mb-2">
              <label class="small font-weight-bold text-muted uppercase">Rentang Tanggal</label>
              <div class="input-group input-group-sm">
                <input type="date" name="start_date" value="{{ request('start_date') }}"
                  class="form-control pr-1" title="Mulai">
                <input type="date" name="end_date" value="{{ request('end_date') }}"
                  class="form-control pl-1" title="Selesai">
              </div>
            </div>

            <div class="col-lg-2 col-md-12 mb-2">
              <label class="small font-weight-bold text-muted uppercase">Urut &amp; Tampil</label>
              <div class="d-flex" style="gap: 4px;">
                <select name="sort" class="form-control form-control-sm custom-select shadow-none" title="Urutkan">
                  <option value="terbaru" {{ ($sort ?? 'terbaru') === 'terbaru' ? 'selected' : '' }}>Terbaru</option>
                  <option value="terlama" {{ ($sort ?? '') === 'terlama' ? 'selected' : '' }}>Terlama</option>
                  <option value="lembaga_asc" {{ ($sort ?? '') === 'lembaga_asc' ? 'selected' : '' }}>A-Z</option>
                  <option value="lembaga_desc" {{ ($sort ?? '') === 'lembaga_desc' ? 'selected' : '' }}>Z-A</option>
                  <option value="nomor_asc" {{ ($sort ?? '') === 'nomor_asc' ? 'selected' : '' }}>No. SK</option>
                </select>
                <select name="per_page" class="form-control form-control-sm custom-select shadow-none" style="width: 68px;" title="Baris per halaman">
                  @foreach([15, 25, 50, 100] as $pp)
                    <option value="{{ $pp }}" {{ ($perPage ?? 15) === $pp ? 'selected' : '' }}>{{ $pp }}</option>
                  @endforeach
                </select>
                <button type="submit" class="btn btn-primary btn-sm font-weight-bold shadow-sm px-2" title="Terapkan">
                  <i class="fas fa-search"></i>
                </button>
                @if(request()->anyFilled(['search', 'status', 'jenis_perizinan_id', 'year', 'start_date', 'end_date', 'sort', 'per_page']))
                  <a href="{{ route('super_admin.perizinan.index', $isTrashView ? ['trash' => 1] : []) }}" class="btn btn-outline-secondary btn-sm px-2" title="Reset Filter">
                    <i class="fas fa-undo"></i>
                  </a>
                @endif
              </div>
            </div>
          </div>
        </form>

        @if($isSuperAdmin && !$isTrashView)
          <form id="bulk-delete-perizinan-form" action="{{ route('super_admin.perizinan.bulk_destroy') }}" method="POST" class="d-none">
            @csrf
            @method('DELETE')
          </form>
        @endif

        <!-- Table -->
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="bg-light text-muted uppercase small font-weight-bold">
              <tr>
                @if($isSuperAdmin && !$isTrashView)
                  <th width="40" class="text-center py-3">
                    <div class="custom-control custom-checkbox">
                      <input type="checkbox" class="custom-control-input" id="check-all-perizinan">
                      <label class="custom-control-label" for="check-all-perizinan"></label>
                    </div>
                  </th>
                @endif
                <th width="50" class="text-center py-3">No</th>
                <th class="py-3">Lembaga</th>
                <th class="py-3">Jenis Izin</th>
                <th class="py-3 text-center">{{ $isTrashView ? 'Dihapus' : 'Tanggal' }}</th>
                <th class="py-3 text-center">Status</th>
                <th class="py-3">Nomor Surat</th>
                <th width="240" class="text-right py-3 pr-4">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse($perizinans as $index => $p)
                @php $isDeletable = $p->isDeletableBySuperAdmin(); @endphp
                <tr>
                  @if($isSuperAdmin && !$isTrashView)
                    <td class="text-center">
                      @if($isDeletable)
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" class="custom-control-input perizinan-checkbox" id="chk-p-{{ $p->id }}" value="{{ $p->id }}">
                          <label class="custom-control-label" for="chk-p-{{ $p->id }}"></label>
                        </div>
                      @else
                        <span class="text-muted" title="SK Disetujui / Terbit dilindungi dan tidak dapat dihapus">
                          <i class="fas fa-lock small"></i>
                        </span>
                      @endif
                    </td>
                  @endif
                  <td class="text-center text-muted">{{ $perizinans->firstItem() + $index }}</td>
                  <td>
                    <div class="d-flex flex-column">
                      <span class="font-weight-bold text-dark">{{ $p->lembaga?->nama_lembaga ?? 'Lembaga tidak ditemukan' }}</span>
                      <small class="text-muted"><i class="fas fa-fingerprint mr-1"></i>NPSN: {{ $p->lembaga?->npsn ?? '-' }}</small>
                    </div>
                  </td>
                  <td>
                    <span class="text-sm text-secondary">{{ $p->jenisPerizinan?->nama ?? '-' }}</span>
                  </td>
                  <td class="text-center text-muted small">
                    {{ $isTrashView ? ($p->deleted_at?->translatedFormat('d M Y') ?? '-') : ($p->created_at?->translatedFormat('d M Y') ?? '-') }}
                  </td>
                  <td class="text-center">
                    @php
                      $statusEnum = \App\Enums\PerizinanStatus::from($p->status);
                      $statusColor = $statusEnum->color();
                      $badgeClass = match ($statusColor) {
                        'warning' => 'badge-warning',
                        'success' => 'badge-success',
                        'info' => 'badge-info',
                        'primary' => 'badge-primary',
                        'danger' => 'badge-danger',
                        'dark' => 'badge-dark',
                        default => 'badge-secondary',
                      };
                    @endphp
                    <span class="badge {{ $badgeClass }} px-3 py-2 rounded-pill font-weight-bold shadow-sm"
                      style="font-size: 11px;">
                      {{ $statusEnum->label() }}
                    </span>
                  </td>
                  <td class="font-family-mono text-sm">
                    @if($p->nomor_surat)
                      <span class="text-dark"><i class="fas fa-hashtag mr-1 text-muted"></i>{{ $p->nomor_surat }}</span>
                    @else
                      <span class="text-muted italic small">Belum terbit</span>
                    @endif
                  </td>
                  <td class="text-right pr-4">
                    <div class="d-flex justify-content-end align-items-center" style="gap: 4px;">
                      @if($isTrashView)
                        <form action="{{ route('super_admin.perizinan.restore', $p->id) }}" method="POST" class="d-inline">
                          @csrf
                          <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-3 shadow-sm" title="Pulihkan Pengajuan">
                            <i class="fas fa-trash-restore mr-1"></i> Pulihkan
                          </button>
                        </form>
                        <form action="{{ route('super_admin.perizinan.force_delete', $p->id) }}" method="POST" class="d-inline"
                          onsubmit="return confirm('Hapus PERMANEN pengajuan #{{ $p->id }} beserta seluruh file lampirannya? Tindakan ini tidak dapat dibatalkan.')">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2 shadow-sm" title="Hapus Permanen">
                            <i class="fas fa-times"></i>
                          </button>
                        </form>
                      @else
                        @if($p->status == \App\Enums\PerizinanStatus::DIAJUKAN->value)
                          <form action="{{ route('super_admin.perizinan.approve', $p) }}" method="POST" class="d-inline"
                            onsubmit="return confirm('Setujui pengajuan izin untuk {{ addslashes($p->lembaga?->nama_lembaga ?? 'lembaga ini') }}?')">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-3 shadow-sm" title="Setujui">
                              <i class="fas fa-check mr-1"></i> Setujui
                            </button>
                          </form>
                        @endif

                        @php $canFinalize = in_array($p->status, [\App\Enums\PerizinanStatus::DISETUJUI->value, \App\Enums\PerizinanStatus::SIAP_DIAMBIL->value, \App\Enums\PerizinanStatus::SELESAI->value]); @endphp
                        @if($canFinalize)
                          <a href="{{ route('super_admin.perizinan.finalisasi', $p) }}"
                            class="btn btn-sm btn-info rounded-pill px-3 shadow-sm" title="Finalisasi Template">
                            <i class="fas fa-edit mr-1"></i> Surat
                          </a>
                        @endif

                        <a href="{{ route('super_admin.perizinan.show', $p) }}"
                          class="btn btn-sm btn-outline-primary rounded-pill px-3 shadow-sm" title="Lihat Detail">
                          <i class="fas fa-eye"></i>
                        </a>

                        @if($isSuperAdmin && $isDeletable)
                          <form action="{{ route('super_admin.perizinan.destroy', $p) }}" method="POST" class="d-inline"
                            onsubmit="return confirm('Pindahkan pengajuan {{ addslashes($p->lembaga?->nama_lembaga ?? '#' . $p->id) }} ke Sampah?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2 shadow-sm" title="Pindahkan ke Sampah">
                              <i class="fas fa-trash"></i>
                            </button>
                          </form>
                        @endif
                      @endif
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="{{ $tableColspan }}" class="text-center py-5">
                    <div class="d-flex flex-column align-items-center">
                      <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                      <p class="text-muted">{{ $isTrashView ? 'Keranjang sampah pengajuan kosong.' : 'Tidak ada data pengajuan yang ditemukan.' }}</p>
                      @if(request()->anyFilled(['search', 'status', 'jenis_perizinan_id', 'year', 'start_date', 'end_date', 'sort', 'per_page']))
                        <a href="{{ route('super_admin.perizinan.index', $isTrashView ? ['trash' => 1] : []) }}" class="btn btn-link btn-sm">Reset Filter</a>
                      @endif
                    </div>
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <!-- Card Footer with Smart Pagination -->
      <div class="card-footer bg-white border-top-0 py-3">
        <div class="row align-items-center">
          <div class="col-md-6 mb-3 mb-md-0 text-center text-md-left">
            <span class="small text-muted font-weight-bold">
              Menampilkan {{ $perizinans->firstItem() ?? 0 }} - {{ $perizinans->lastItem() ?? 0 }} dari
              {{ $perizinans->total() }} data
            </span>
          </div>
          <div class="col-md-6">
            <div class="float-md-right d-flex justify-content-center">
              {{ $perizinans->appends(request()->query())->links('pagination::bootstrap-4') }}
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <style>
    .table td {
      vertical-align: middle;
    }

    .badge {
      letter-spacing: 0.5px;
    }

    .hover-row:hover {
      background-color: rgba(0, 123, 255, 0.02);
    }

    @media (max-width: 768px) {
      .btn-sm {
        padding: 0.25rem 0.6rem;
        font-size: 0.75rem;
      }

      .badge {
        padding: 0.3rem 0.6rem !important;
      }
    }
  </style>

  @if($isSuperAdmin && !$isTrashView)
    @push('scripts')
      <script>
        (function () {
          const checkAll = document.getElementById('check-all-perizinan');
          const items = document.querySelectorAll('.perizinan-checkbox');
          const btnBulk = document.getElementById('btn-bulk-delete-perizinan');
          const countEl = document.getElementById('selected-perizinan-count');

          function refreshBulkButton() {
            const checked = document.querySelectorAll('.perizinan-checkbox:checked').length;
            if (countEl) countEl.textContent = checked;
            if (btnBulk) btnBulk.classList.toggle('d-none', checked === 0);
            if (checkAll && items.length > 0) {
              checkAll.checked = checked === items.length;
            }
          }

          if (checkAll) {
            checkAll.addEventListener('change', function () {
              items.forEach(cb => { cb.checked = checkAll.checked; });
              refreshBulkButton();
            });
          }

          items.forEach(cb => cb.addEventListener('change', refreshBulkButton));

          window.submitBulkDeletePerizinan = function () {
            const checked = Array.from(document.querySelectorAll('.perizinan-checkbox:checked'));
            if (checked.length === 0) return;
            if (!confirm('Pindahkan ' + checked.length + ' pengajuan terpilih ke Sampah? (Data Disetujui/Terbit tidak akan terhapus)')) {
              return;
            }
            const form = document.getElementById('bulk-delete-perizinan-form');
            if (!form) return;
            form.querySelectorAll('input[name="ids[]"]').forEach(el => el.remove());
            checked.forEach(cb => {
              const hidden = document.createElement('input');
              hidden.type = 'hidden';
              hidden.name = 'ids[]';
              hidden.value = cb.value;
              form.appendChild(hidden);
            });
            form.submit();
          };
        })();
      </script>
    @endpush
  @endif
@endsection