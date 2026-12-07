@extends('layouts.backend')

@section('title', 'Dashboard ' . ($roleLabel ?? 'Dinas'))

@section('content')
  @php
    $dinasNama = $dinas?->nama ?? 'Dinas Pendidikan';
    $lembagaLink = ($isSuperAdmin ?? false)
      ? route('super_admin.lembaga.index')
      : route('super_admin.laporan.kecamatan');
    $statusChartSum = array_sum($statusChart['data'] ?? []);
  @endphp

  <div class="container-fluid py-2">
    <!-- Executive Header Card -->
    <div class="card border-0 shadow-sm mb-4 overflow-hidden sa-hero-card text-white">
      <div class="card-body p-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center" style="gap: 14px;">
          <div>
            <div class="d-flex align-items-center flex-wrap mb-1" style="gap: 8px;">
              <span class="badge badge-light text-primary font-weight-bold px-2 py-1 text-uppercase" style="font-size: 10px;">
                <i class="fas fa-user-shield mr-1"></i> {{ $roleLabel ?? 'Super Admin Dinas' }}
              </span>
              <span class="small text-white-50">
                <i class="far fa-calendar-alt mr-1"></i> {{ now()->translatedFormat('l, d F Y') }}
              </span>
            </div>
            <h1 class="h4 font-weight-bold text-white mb-1">{{ $dinasNama }}</h1>
            <p class="small text-white-50 mb-0">
              Ringkasan operasional layanan perizinan, antrian verifikasi, dan penerbitan sertifikat.
            </p>
          </div>

          <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
            <a href="{{ route('super_admin.penerbitan.antrian') }}" class="btn btn-outline-light btn-sm font-weight-bold px-3">
              <i class="fas fa-certificate mr-1"></i> Antrian SK
              @if(($stats['antrian_cetak'] ?? 0) > 0)
                <span class="badge badge-warning text-dark ml-1">{{ $stats['antrian_cetak'] }}</span>
              @endif
            </a>
            <div class="btn-group">
              <a href="{{ route('super_admin.laporan.index') }}" class="btn btn-light text-primary btn-sm font-weight-bold shadow-sm px-3">
                <i class="fas fa-file-invoice mr-1"></i> Buka Laporan
              </a>
              <button type="button" class="btn btn-light text-primary btn-sm dropdown-toggle dropdown-toggle-split shadow-sm"
                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <span class="sr-only">Toggle Dropdown</span>
              </button>
              <div class="dropdown-menu dropdown-menu-right shadow border-0">
                <a class="dropdown-item" href="{{ route('super_admin.laporan.export_excel') }}">
                  <i class="fas fa-file-excel mr-2 text-success"></i> Export Excel
                </a>
                <a class="dropdown-item" href="{{ route('super_admin.laporan.export_pdf') }}">
                  <i class="fas fa-file-pdf mr-2 text-danger"></i> Export PDF
                </a>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item" href="{{ route('super_admin.laporan.kecamatan') }}">
                  <i class="fas fa-map-marked-alt mr-2 text-info"></i> Rekap Per Kecamatan
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Action Priority Alerts -->
    @if(($stats['pending'] ?? 0) > 0 || ($stats['antrian_cetak'] ?? 0) > 0)
      <div class="alert alert-light border shadow-sm mb-4 py-2 px-3 d-flex flex-wrap align-items-center justify-content-between" style="gap: 10px;">
        <div class="d-flex flex-wrap align-items-center small" style="gap: 12px;">
          <span class="font-weight-bold text-dark"><i class="fas fa-bell text-warning mr-1"></i> Prioritas Hari Ini:</span>
          @if(($stats['pending'] ?? 0) > 0)
            <a href="{{ route('super_admin.perizinan.index', ['status' => 'diajukan']) }}" class="badge badge-warning text-dark px-2 py-1">
              <i class="fas fa-clock mr-1"></i> {{ $stats['pending'] }} Menunggu Verifikasi
            </a>
          @endif
          @if(($stats['antrian_cetak'] ?? 0) > 0)
            <a href="{{ route('super_admin.penerbitan.antrian') }}" class="badge badge-primary px-2 py-1">
              <i class="fas fa-print mr-1"></i> {{ $stats['antrian_cetak'] }} Siap Diterbitkan (Antrian SK)
            </a>
          @endif
          @if(($isSuperAdmin ?? false) && ($stats['lembaga_tanpa_admin'] ?? 0) > 0)
            <a href="{{ route('super_admin.lembaga.index', ['status_admin' => 'no_admin']) }}" class="badge badge-danger px-2 py-1">
              <i class="fas fa-user-times mr-1"></i> {{ $stats['lembaga_tanpa_admin'] }} Lembaga Belum Ada Admin
            </a>
          @endif
        </div>
        <a href="{{ route('super_admin.perizinan.index') }}" class="small font-weight-bold text-primary">
          Kelola Semua Pengajuan <i class="fas fa-arrow-right ml-1"></i>
        </a>
      </div>
    @endif

    <!-- 4 KPI Cards (exact lowercase enum filters + role-safe links) -->
    <div class="row mb-2">
      <div class="col-lg-3 col-6 mb-3">
        <div class="small-box bg-info shadow-sm mb-0">
          <div class="inner">
            <h3>{{ number_format($stats['total_lembaga'] ?? 0) }}</h3>
            <p>Total Lembaga</p>
          </div>
          <div class="icon">
            <i class="fas fa-university"></i>
          </div>
          <a href="{{ $lembagaLink }}" class="small-box-footer">
            {{ ($isSuperAdmin ?? false) ? 'Kelola Lembaga' : 'Rekap Kecamatan' }} <i class="fas fa-arrow-circle-right"></i>
          </a>
        </div>
      </div>

      <div class="col-lg-3 col-6 mb-3">
        <div class="small-box bg-warning shadow-sm mb-0">
          <div class="inner">
            <h3 class="text-dark">{{ number_format($stats['pending'] ?? 0) }}</h3>
            <p class="text-dark">Menunggu Verifikasi</p>
          </div>
          <div class="icon">
            <i class="fas fa-clock"></i>
          </div>
          <a href="{{ route('super_admin.perizinan.index', ['status' => 'diajukan']) }}" class="small-box-footer text-dark">
            Lihat Antrian Verifikasi <i class="fas fa-arrow-circle-right"></i>
          </a>
        </div>
      </div>

      <div class="col-lg-3 col-6 mb-3">
        <div class="small-box bg-success shadow-sm mb-0">
          <div class="inner">
            <h3>{{ number_format($stats['disetujui'] ?? 0) }}</h3>
            <p>Disetujui &amp; Terbit</p>
          </div>
          <div class="icon">
            <i class="fas fa-check-circle"></i>
          </div>
          <a href="{{ route('super_admin.perizinan.index', ['status' => 'disetujui']) }}" class="small-box-footer">
            Lihat Izin Disetujui <i class="fas fa-arrow-circle-right"></i>
          </a>
        </div>
      </div>

      <div class="col-lg-3 col-6 mb-3">
        <div class="small-box bg-danger shadow-sm mb-0">
          <div class="inner">
            <h3>{{ number_format($stats['perbaikan'] ?? 0) }}</h3>
            <p>Perlu Perbaikan</p>
          </div>
          <div class="icon">
            <i class="fas fa-exclamation-triangle"></i>
          </div>
          <a href="{{ route('super_admin.perizinan.index', ['status' => 'perbaikan']) }}" class="small-box-footer">
            Lihat Perbaikan <i class="fas fa-arrow-circle-right"></i>
          </a>
        </div>
      </div>
    </div>

    <!-- Charts Row -->
    <div class="row">
      <div class="col-lg-8 mb-4">
        <div class="card card-outline card-primary shadow-sm border-0 h-100 mb-0">
          <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h3 class="card-title font-weight-bold text-dark small text-uppercase mb-0">
              <i class="fas fa-chart-line mr-2 text-primary"></i> Tren Pengajuan (6 Bulan Terakhir)
            </h3>
            <span class="badge badge-light border text-muted">
              Total: {{ number_format($stats['total_pengajuan'] ?? 0) }} Pengajuan
            </span>
          </div>
          <div class="card-body">
            <div class="chart" style="height: 250px;">
              <canvas id="permitChart"></canvas>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-4 mb-4">
        <div class="card card-outline card-info shadow-sm border-0 h-100 mb-0">
          <div class="card-header bg-white border-bottom py-3">
            <h3 class="card-title font-weight-bold text-dark small text-uppercase mb-0">
              <i class="fas fa-chart-pie mr-2 text-info"></i> Distribusi Status
            </h3>
          </div>
          <div class="card-body d-flex flex-column justify-content-center">
            @if($statusChartSum > 0)
              <div style="height: 210px;">
                <canvas id="statusDoughnutChart"></canvas>
              </div>
            @else
              <div class="text-center py-5 text-muted small">
                <i class="fas fa-chart-pie fa-3x mb-2 opacity-25 d-block"></i>
                Belum ada data pengajuan untuk ditampilkan.
              </div>
            @endif
          </div>
        </div>
      </div>
    </div>

    <!-- Bottom Row: Recent Submissions Table (wide) & Operational Summary Sidebar -->
    <div class="row">
      <div class="col-lg-8 mb-4">
        <div class="card card-outline card-success shadow-sm border-0 mb-0">
          <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h3 class="card-title font-weight-bold text-dark small text-uppercase mb-0">
              <i class="fas fa-list mr-2 text-success"></i> Pengajuan Terbaru
            </h3>
            <a href="{{ route('super_admin.perizinan.index') }}" class="small font-weight-bold text-primary">
              Lihat Semua <i class="fas fa-arrow-right ml-1"></i>
            </a>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-hover mb-0">
                <thead class="bg-light">
                  <tr>
                    <th class="border-top-0 pl-3 small text-uppercase text-muted">Lembaga</th>
                    <th class="border-top-0 small text-uppercase text-muted">Jenis Izin</th>
                    <th class="border-top-0 small text-uppercase text-muted">Tanggal</th>
                    <th class="border-top-0 text-center small text-uppercase text-muted">Status</th>
                    <th class="border-top-0 text-right pr-3 small text-uppercase text-muted">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse($pengajuanTerbaru as $perizinan)
                    @php
                      $statusEnum = \App\Enums\PerizinanStatus::tryFrom($perizinan->status);
                      $statusColor = $statusEnum ? $statusEnum->color() : 'secondary';
                      $statusLabel = $statusEnum ? $statusEnum->label() : ucfirst($perizinan->status);
                      $badgeClass = match ($statusColor) {
                        'warning' => 'badge-warning text-dark',
                        'success' => 'badge-success',
                        'info' => 'badge-info',
                        'primary' => 'badge-primary',
                        'danger' => 'badge-danger',
                        default => 'badge-secondary',
                      };
                    @endphp
                    <tr>
                      <td class="align-middle pl-3">
                        <div class="font-weight-bold text-dark small">{{ $perizinan->lembaga?->nama_lembaga ?? '-' }}</div>
                        <div class="text-muted" style="font-size: 11px;">
                          NPSN: {{ $perizinan->lembaga?->npsn ?? '-' }}
                          @if($perizinan->lembaga?->jenjang)
                            <span class="badge badge-light border ml-1">{{ $perizinan->lembaga->jenjang }}</span>
                          @endif
                        </div>
                      </td>
                      <td class="align-middle small text-secondary">
                        {{ $perizinan->jenisPerizinan?->nama ?? '-' }}
                      </td>
                      <td class="align-middle small text-muted text-nowrap">
                        <i class="far fa-calendar-alt mr-1"></i>
                        {{ $perizinan->created_at?->format('d M Y') ?? '-' }}
                      </td>
                      <td class="align-middle text-center">
                        <span class="badge {{ $badgeClass }} px-2 py-1" style="font-size: 10px;">{{ $statusLabel }}</span>
                      </td>
                      <td class="align-middle text-right pr-3">
                        <a href="{{ route('super_admin.perizinan.show', $perizinan->id) }}"
                          class="btn btn-outline-primary btn-xs px-3 font-weight-bold rounded-pill">
                          Detail <i class="fas fa-chevron-right ml-1" style="font-size: 9px;"></i>
                        </a>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="5" class="text-center py-5 text-muted font-italic">Belum ada pengajuan terbaru.</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-4 mb-4">
        <div class="card card-outline card-secondary shadow-sm border-0 mb-0">
          <div class="card-header bg-white border-bottom py-3">
            <h3 class="card-title font-weight-bold text-dark small text-uppercase mb-0">
              <i class="fas fa-tasks mr-2 text-secondary"></i> Ringkasan Penerbitan &amp; Pintasan
            </h3>
          </div>
          <div class="card-body p-3">
            <ul class="list-group list-group-flush small mb-3">
              <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                <span class="text-muted"><i class="fas fa-print text-primary mr-2"></i> Antrian Penerbitan SK</span>
                <a href="{{ route('super_admin.penerbitan.antrian') }}" class="badge badge-primary px-2 py-1">{{ $stats['antrian_cetak'] ?? 0 }}</a>
              </li>
              <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                <span class="text-muted"><i class="fas fa-box-open text-info mr-2"></i> SK Siap Diambil</span>
                <a href="{{ route('super_admin.perizinan.index', ['status' => 'siap_diambil']) }}" class="badge badge-info px-2 py-1">{{ $stats['siap_diambil'] ?? 0 }}</a>
              </li>
              <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                <span class="text-muted"><i class="fas fa-check-double text-success mr-2"></i> Pengajuan Selesai</span>
                <a href="{{ route('super_admin.perizinan.index', ['status' => 'selesai']) }}" class="badge badge-success px-2 py-1">{{ $stats['selesai'] ?? 0 }}</a>
              </li>
              <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                <span class="text-muted"><i class="fas fa-times-circle text-secondary mr-2"></i> Ditolak</span>
                <a href="{{ route('super_admin.perizinan.index', ['status' => 'ditolak']) }}" class="badge badge-secondary px-2 py-1">{{ $stats['ditolak'] ?? 0 }}</a>
              </li>
              @if($isSuperAdmin ?? false)
                <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                  <span class="text-muted"><i class="fas fa-user-times text-danger mr-2"></i> Lembaga Tanpa Admin</span>
                  <a href="{{ route('super_admin.lembaga.index', ['status_admin' => 'no_admin']) }}" class="badge badge-{{ ($stats['lembaga_tanpa_admin'] ?? 0) > 0 ? 'danger' : 'light border text-muted' }} px-2 py-1">
                    {{ $stats['lembaga_tanpa_admin'] ?? 0 }}
                  </a>
                </li>
              @endif
            </ul>

            <div class="d-flex flex-column" style="gap: 6px;">
              <a href="{{ route('super_admin.penerbitan.pusat_cetak') }}" class="btn btn-outline-primary btn-sm font-weight-bold text-left">
                <i class="fas fa-print mr-2"></i> Pusat Cetak Sertifikat
              </a>
              <a href="{{ route('super_admin.laporan.kecamatan') }}" class="btn btn-outline-info btn-sm font-weight-bold text-left">
                <i class="fas fa-map-marked-alt mr-2"></i> Rekap Pengajuan Per Kecamatan
              </a>
              @if($isSuperAdmin ?? false)
                <a href="{{ route('super_admin.settings.index') }}" class="btn btn-outline-secondary btn-sm font-weight-bold text-left">
                  <i class="fas fa-cog mr-2"></i> Pengaturan Dinas &amp; QR Code
                </a>
              @endif
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('styles')
  <style>
    .sa-hero-card {
      background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 55%, #2563eb 100%);
      border-radius: 12px;
    }
  </style>
@endpush

@push('scripts')
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script>
    $(function () {
      const trendEl = document.getElementById('permitChart');
      if (trendEl) {
        new Chart(trendEl.getContext('2d'), {
          type: 'line',
          data: {
            labels: @json($chartData['labels'] ?? []),
            datasets: [{
              label: 'Jumlah Pengajuan',
              data: @json($chartData['data'] ?? []),
              backgroundColor: 'rgba(37, 99, 235, 0.14)',
              borderColor: 'rgba(37, 99, 235, 1)',
              borderWidth: 2.5,
              fill: true,
              tension: 0.35,
              pointRadius: 4,
              pointHoverRadius: 6,
              pointBackgroundColor: 'rgba(37, 99, 235, 1)',
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
              y: {
                beginAtZero: true,
                ticks: { stepSize: 1, precision: 0 },
                grid: { color: 'rgba(0,0,0,0.05)' }
              },
              x: {
                grid: { display: false }
              }
            },
            plugins: {
              legend: { display: false }
            }
          }
        });
      }

      const doughnutEl = document.getElementById('statusDoughnutChart');
      if (doughnutEl) {
        new Chart(doughnutEl.getContext('2d'), {
          type: 'doughnut',
          data: {
            labels: @json($statusChart['labels'] ?? []),
            datasets: [{
              data: @json($statusChart['data'] ?? []),
              backgroundColor: @json($statusChart['colors'] ?? []),
              borderWidth: 2,
              borderColor: '#ffffff'
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: {
              legend: {
                position: 'bottom',
                labels: { boxWidth: 10, font: { size: 11 } }
              }
            }
          }
        });
      }
    });
  </script>
@endpush
