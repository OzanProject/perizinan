@extends('layouts.admin_lembaga')

@section('title', 'Manajemen Pengajuan')

@section('content')
  @php
    $quotaFull = ($stats['remaining_slots'] ?? 3) <= 0;
  @endphp

  <div class="container-fluid py-3">
    <!-- Header -->
    <div class="row mb-4 align-items-end">
      <div class="col-md-7">
        <div class="d-flex align-items-center flex-wrap mb-1" style="gap: 8px;">
          <h1 class="h3 font-weight-bold text-dark mb-0">Manajemen Pengajuan</h1>
          <span class="badge badge-{{ $quotaFull ? 'danger' : 'light border text-primary' }} px-2 py-1"
            title="Maksimal {{ $stats['max_active'] ?? 3 }} pengajuan aktif dalam satu waktu">
            <i class="fas fa-layer-group mr-1"></i> Kuota Aktif: {{ $stats['active'] ?? 0 }}/{{ $stats['max_active'] ?? 3 }}
          </span>
        </div>
        <p class="text-muted mb-0">Kelola, lengkapi, dan pantau progres pengajuan izin operasional lembaga Anda.</p>
      </div>
      <div class="col-md-5 text-md-right mt-3 mt-md-0">
        @if($quotaFull)
          <a href="{{ route('admin_lembaga.perizinan.create') }}" class="btn btn-outline-secondary shadow-sm font-weight-bold"
            title="Kuota pengajuan aktif penuh (3/3)">
            <i class="fas fa-ban mr-2"></i> Kuota Aktif Penuh ({{ $stats['active'] }}/{{ $stats['max_active'] }})
          </a>
        @else
          <a href="{{ route('admin_lembaga.perizinan.create') }}" class="btn btn-primary shadow-sm font-weight-bold">
            <i class="fas fa-plus mr-2"></i> Buat Pengajuan Baru
          </a>
        @endif
      </div>
    </div>

    <!-- Stats Row (4 KPI Cards) -->
    <div class="row mb-3">
      <div class="col-lg-3 col-6 mb-3">
        <a href="{{ route('admin_lembaga.perizinan.index') }}" class="text-decoration-none">
          <div class="info-box shadow-sm border mb-0">
            <span class="info-box-icon bg-primary"><i class="fas fa-folder-open"></i></span>
            <div class="info-box-content">
              <span class="info-box-text text-muted font-weight-bold small">TOTAL PENGAJUAN</span>
              <span class="info-box-number h4 text-dark mb-0 font-weight-bold">{{ $stats['total'] ?? 0 }}</span>
            </div>
          </div>
        </a>
      </div>
      <div class="col-lg-3 col-6 mb-3">
        <a href="{{ route('admin_lembaga.perizinan.index', ['status' => ($stats['perbaikan'] ?? 0) > 0 ? 'perbaikan' : 'diajukan']) }}"
          class="text-decoration-none">
          <div class="info-box shadow-sm border mb-0">
            <span class="info-box-icon bg-warning text-white"><i class="fas fa-hourglass-half"></i></span>
            <div class="info-box-content">
              <span class="info-box-text text-muted font-weight-bold small">PROSES &amp; REVISI</span>
              <div class="d-flex align-items-center" style="gap: 6px;">
                <span class="info-box-number h4 text-dark mb-0 font-weight-bold">{{ $stats['pending'] ?? 0 }}</span>
                @if(($stats['perbaikan'] ?? 0) > 0)
                  <span class="badge badge-danger" style="font-size: 10px;">{{ $stats['perbaikan'] }} Revisi</span>
                @endif
              </div>
            </div>
          </div>
        </a>
      </div>
      <div class="col-lg-3 col-6 mb-3">
        <a href="{{ route('admin_lembaga.perizinan.index', ['status' => 'siap_diambil']) }}" class="text-decoration-none">
          <div class="info-box shadow-sm border mb-0">
            <span class="info-box-icon bg-info text-white"><i class="fas fa-certificate"></i></span>
            <div class="info-box-content">
              <span class="info-box-text text-muted font-weight-bold small">SIAP DIAMBIL</span>
              <span class="info-box-number h4 text-dark mb-0 font-weight-bold">{{ $stats['siap_diambil'] ?? 0 }}</span>
            </div>
          </div>
        </a>
      </div>
      <div class="col-lg-3 col-6 mb-3">
        <a href="{{ route('admin_lembaga.perizinan.index', ['status' => 'selesai']) }}" class="text-decoration-none">
          <div class="info-box shadow-sm border mb-0">
            <span class="info-box-icon bg-success text-white"><i class="fas fa-check-double"></i></span>
            <div class="info-box-content">
              <span class="info-box-text text-muted font-weight-bold small">SELESAI</span>
              <span class="info-box-number h4 text-dark mb-0 font-weight-bold">{{ $stats['selesai'] ?? 0 }}</span>
            </div>
          </div>
        </a>
      </div>
    </div>

    <!-- Filter Chips & Search/Sort Toolbar -->
    <div class="card shadow-sm border-0 mb-4">
      <div class="card-body p-3">
        <!-- Quick Status Filter Chips (preserving search/sort/per_page) -->
        <div class="d-flex flex-wrap mb-3 pb-3 border-bottom" style="gap: 6px;">
          <a href="{{ route('admin_lembaga.perizinan.index', request()->except(['page', 'status'])) }}"
            class="btn btn-sm rounded-pill px-3 font-weight-bold {{ ($activeStatus ?? '') === '' ? 'btn-primary' : 'btn-outline-secondary' }}">
            Semua <span class="badge badge-light ml-1">{{ $stats['total'] ?? 0 }}</span>
          </a>
          @foreach(\App\Enums\PerizinanStatus::cases() as $statusCase)
            @php $caseCount = (int) ($statusCounts[$statusCase->value] ?? 0); @endphp
            @if($caseCount > 0 || ($activeStatus ?? '') === $statusCase->value)
              <a href="{{ route('admin_lembaga.perizinan.index', array_merge(request()->except('page'), ['status' => $statusCase->value])) }}"
                class="btn btn-sm rounded-pill px-3 font-weight-bold {{ ($activeStatus ?? '') === $statusCase->value ? 'btn-' . $statusCase->color() : 'btn-outline-' . $statusCase->color() }}">
                {{ $statusCase->label() }} <span class="badge badge-light ml-1">{{ $caseCount }}</span>
              </a>
            @endif
          @endforeach
        </div>

        <!-- Search, Sort, & Per-Page Form -->
        <form action="{{ route('admin_lembaga.perizinan.index') }}" method="GET">
          @if(!empty($activeStatus))
            <input type="hidden" name="status" value="{{ $activeStatus }}">
          @endif
          <div class="row align-items-end">
            <div class="col-md-6 mb-2 mb-md-0">
              <label class="small font-weight-bold text-muted text-uppercase mb-1">Cari Pengajuan</label>
              <input type="text" name="search" value="{{ request('search') }}"
                class="form-control form-control-sm" placeholder="Cari ID (#00001), Nomor Surat, atau Jenis Izin...">
            </div>
            <div class="col-md-6">
              <label class="small font-weight-bold text-muted text-uppercase mb-1">Urutkan &amp; Tampil</label>
              <div class="d-flex" style="gap: 6px;">
                <select name="sort" class="form-control form-control-sm">
                  <option value="terbaru" {{ ($sort ?? 'terbaru') === 'terbaru' ? 'selected' : '' }}>Terbaru Dibuat</option>
                  <option value="diperbarui" {{ ($sort ?? '') === 'diperbarui' ? 'selected' : '' }}>Terakhir Diperbarui</option>
                  <option value="terlama" {{ ($sort ?? '') === 'terlama' ? 'selected' : '' }}>Terlama Dibuat</option>
                </select>
                <select name="per_page" class="form-control form-control-sm" style="max-width: 78px;" title="Jumlah kartu per halaman">
                  @foreach([6, 12, 24] as $pp)
                    <option value="{{ $pp }}" {{ (int) ($perPage ?? 6) === $pp ? 'selected' : '' }}>{{ $pp }}</option>
                  @endforeach
                </select>
                <button class="btn btn-primary btn-sm px-3" type="submit" title="Cari & Filter">
                  <i class="fas fa-search"></i>
                </button>
                @if(request()->anyFilled(['search', 'status', 'sort', 'per_page']))
                  <a href="{{ route('admin_lembaga.perizinan.index') }}" class="btn btn-outline-secondary btn-sm px-2" title="Reset Filter">
                    <i class="fas fa-undo"></i>
                  </a>
                @endif
              </div>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- Application List Grid -->
    <div class="row">
      @forelse($perizinans as $perizinan)
        @php
          $statusEnum = \App\Enums\PerizinanStatus::tryFrom($perizinan->status);
          $statusLabel = $statusEnum ? $statusEnum->label() : ucfirst($perizinan->status);
          $statusColor = $statusEnum ? $statusEnum->color() : 'secondary';

          [$progress, $progressLabel] = match ($perizinan->status) {
            'draft' => [15, 'Menyiapkan Data & Berkas'],
            'perbaikan' => [30, 'Perlu Revisi Berkas/Data'],
            'diajukan' => [50, 'Menunggu Verifikasi Dinas'],
            'disetujui' => [80, 'Proses Penerbitan SK'],
            'siap_diambil' => [95, 'SK Siap Diambil'],
            'selesai' => [100, 'Selesai'],
            'ditolak' => [100, 'Ditolak'],
            default => [0, ucfirst($perizinan->status)],
          };

          $badgeClass = match ($statusColor) {
            'warning' => 'badge-warning text-dark',
            'success' => 'badge-success text-white',
            'info' => 'badge-info text-white',
            'primary' => 'badge-primary text-white',
            'danger' => 'badge-danger text-white',
            default => 'badge-secondary text-white',
          };

          $namaLembaga = $perizinan->lembaga?->nama_lembaga ?? 'Lembaga';
          $kecamatan = $perizinan->lembaga?->kecamatan;
          $revCount = (int) ($perizinan->revision_dokumens_count ?? 0);
        @endphp
        <div class="col-lg-4 col-md-6 mb-4">
          <div class="card h-100 shadow-sm border-0 border-top border-{{ $statusColor }}" style="border-top-width: 3px !important;">
            <div class="card-body d-flex flex-column justify-content-between">
              <div>
                <div class="d-flex justify-content-between align-items-start mb-3" style="gap: 8px;">
                  <div class="d-flex align-items-center" style="min-width: 0;">
                    <div class="bg-light p-2 rounded border mr-3 text-primary font-weight-bold flex-shrink-0"
                      style="width: 40px; text-align: center;">
                      {{ strtoupper(substr($namaLembaga, 0, 2)) }}
                    </div>
                    <div style="min-width: 0;">
                      <h6 class="mb-0 font-weight-bold text-dark text-truncate" title="{{ $namaLembaga }}">
                        {{ $namaLembaga }}
                      </h6>
                      @if($kecamatan)
                        <small class="text-muted d-block text-truncate">Kec. {{ $kecamatan }}</small>
                      @endif
                    </div>
                  </div>
                  <span class="badge {{ $badgeClass }} px-2 py-1 text-uppercase flex-shrink-0"
                    style="font-size: 9px;">{{ $statusLabel }}</span>
                </div>

                <div class="mb-3">
                  <div class="text-muted small font-weight-bold text-uppercase mb-1" style="font-size: 10px; letter-spacing: 0.05em;">
                    Jenis Pengajuan
                  </div>
                  <h6 class="font-weight-bold text-dark mb-1" style="line-height: 1.35;">
                    {{ $perizinan->jenisPerizinan?->nama ?? '-' }}
                  </h6>
                  <div class="small text-muted d-flex flex-wrap align-items-center" style="gap: 8px;">
                    <span class="text-monospace">ID: #{{ str_pad($perizinan->id, 5, '0', STR_PAD_LEFT) }}</span>
                    @if($perizinan->nomor_surat)
                      <span class="text-success font-weight-bold">
                        <i class="fas fa-hashtag mr-1"></i>{{ $perizinan->nomor_surat }}
                      </span>
                    @endif
                  </div>
                </div>

                @if($perizinan->status === 'perbaikan')
                  <div class="alert alert-warning py-2 px-3 small mb-3 border-warning">
                    <div class="font-weight-bold text-dark mb-1">
                      <i class="fas fa-exclamation-triangle mr-1"></i>
                      @if($revCount > 0)
                        {{ $revCount }} Berkas Perlu Direvisi
                      @else
                        Catatan Perbaikan Verifikator
                      @endif
                    </div>
                    @if($perizinan->catatan_verifikator)
                      <div class="text-dark" style="font-size: 11px;">
                        {{ \Illuminate\Support\Str::limit($perizinan->catatan_verifikator, 95) }}
                      </div>
                    @endif
                  </div>
                @elseif($perizinan->status === 'siap_diambil')
                  <div class="alert alert-success py-2 px-3 small mb-3 border-success">
                    <i class="fas fa-certificate mr-1"></i>
                    <strong>SK telah terbit!</strong> Silakan ambil di kantor Dinas &amp; konfirmasi penerimaan.
                  </div>
                @endif
              </div>

              <div>
                <div class="progress mb-2" style="height: 6px;">
                  <div class="progress-bar bg-{{ $statusColor }}" role="progressbar" style="width: {{ $progress }}%"
                    aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <div class="d-flex justify-content-between small">
                  <span class="text-muted">Progres: {{ $progress }}%</span>
                  <span class="font-weight-bold text-dark">{{ $progressLabel }}</span>
                </div>
              </div>
            </div>

            <div class="card-footer bg-light border-top d-flex justify-content-between align-items-center py-2 px-3">
              <small class="text-muted" title="Dibuat {{ $perizinan->created_at?->format('d M Y, H:i') }}">
                <i class="far fa-calendar-alt mr-1"></i> {{ $perizinan->created_at?->format('d M Y') ?? '-' }}
              </small>
              <div class="d-flex align-items-center" style="gap: 10px;">
                @if($perizinan->status === 'draft')
                  <form action="{{ route('admin_lembaga.perizinan.destroy', $perizinan) }}" method="POST" class="d-inline"
                    onsubmit="return confirm('Hapus draf pengajuan ini secara permanen?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-link btn-sm text-danger font-weight-bold p-0">Hapus</button>
                  </form>
                  <a href="{{ route('admin_lembaga.perizinan.edit', $perizinan) }}"
                    class="btn btn-primary btn-xs px-3 font-weight-bold shadow-sm">
                    Lanjutkan <i class="fas fa-arrow-right ml-1"></i>
                  </a>
                @elseif($perizinan->status === 'perbaikan')
                  <a href="{{ route('admin_lembaga.perizinan.show', $perizinan) }}"
                    class="btn btn-link btn-sm text-muted font-weight-bold p-0" title="Lihat Detail & Riwayat">
                    Detail
                  </a>
                  <form action="{{ route('admin_lembaga.perizinan.destroy', $perizinan) }}" method="POST" class="d-inline"
                    onsubmit="return confirm('Hapus pengajuan berstatus Perbaikan ini beserta berkasnya?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-link btn-sm text-danger font-weight-bold p-0">Hapus</button>
                  </form>
                  <a href="{{ route('admin_lembaga.perizinan.edit', $perizinan) }}"
                    class="btn btn-warning btn-xs px-3 font-weight-bold text-dark shadow-sm">
                    Perbaiki <i class="fas fa-edit ml-1"></i>
                  </a>
                @else
                  <a href="{{ route('admin_lembaga.perizinan.show', $perizinan) }}"
                    class="btn btn-outline-primary btn-xs px-3 font-weight-bold">
                    Detail <i class="fas fa-arrow-right ml-1"></i>
                  </a>
                @endif
              </div>
            </div>
          </div>
        </div>
      @empty
        <div class="col-12">
          <div class="card shadow-sm border-0">
            <div class="card-body py-5 text-center">
              <div class="text-muted opacity-25 mb-3">
                <i class="fas fa-folder-open fa-4x"></i>
              </div>
              <h6 class="font-weight-bold text-dark mb-1">
                @if(request()->anyFilled(['search', 'status']))
                  Tidak ada pengajuan yang sesuai filter
                @else
                  Belum ada pengajuan perizinan
                @endif
              </h6>
              <p class="text-muted small mb-3">
                @if(request()->anyFilled(['search', 'status']))
                  Coba ubah kata kunci pencarian atau reset filter status.
                @else
                  Mulai pengajuan izin operasional lembaga Anda secara digital sekarang.
                @endif
              </p>
              @if(request()->anyFilled(['search', 'status']))
                <a href="{{ route('admin_lembaga.perizinan.index') }}" class="btn btn-outline-secondary btn-sm px-4">
                  <i class="fas fa-undo mr-1"></i> Reset Filter
                </a>
              @elseif(!$quotaFull)
                <a href="{{ route('admin_lembaga.perizinan.create') }}" class="btn btn-primary btn-sm px-4 font-weight-bold">
                  <i class="fas fa-plus mr-1"></i> Buat Pengajuan Pertama
                </a>
              @endif
            </div>
          </div>
        </div>
      @endforelse
    </div>

    <!-- Pagination -->
    @if($perizinans->total() > 0)
      <div class="card shadow-sm border-0 mt-1">
        <div class="card-body py-3">
          <div class="d-flex flex-column flex-md-row justify-content-between align-items-center">
            <p class="text-muted small mb-2 mb-md-0">
              Menampilkan <strong>{{ $perizinans->firstItem() ?? 0 }}</strong> -
              <strong>{{ $perizinans->lastItem() ?? 0 }}</strong> dari <strong>{{ $perizinans->total() }}</strong> pengajuan
            </p>
            <div>
              {{ $perizinans->links('pagination::bootstrap-4') }}
            </div>
          </div>
        </div>
      </div>
    @endif
  </div>
@endsection
