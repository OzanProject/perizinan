@extends('layouts.admin_lembaga')

@section('title', 'Dashboard Lembaga')

@section('content')
  @php
    $user = Auth::user();
    $namaLembaga = $lembaga?->nama_lembaga ?? 'Lembaga Pendidikan';
    $quotaFull = ($stats['remaining_slots'] ?? 3) <= 0;
    $quotaPercent = min(100, (int) round((($stats['active'] ?? 0) / max(1, ($stats['max_active'] ?? 3))) * 100));
    $completeness = (int) ($profileCompleteness ?? 0);
    $completenessColor = $completeness >= 80 ? 'success' : ($completeness >= 50 ? 'warning' : 'danger');
  @endphp

  <div class="container-fluid py-3">
    <!-- Hero Welcome Banner -->
    <div class="card border-0 shadow-sm mb-4 overflow-hidden dashboard-hero-card text-white">
      <div class="card-body p-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center" style="gap: 16px;">
          <div class="d-flex align-items-center" style="gap: 16px;">
            <div class="bg-white rounded-lg shadow-sm d-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden p-1"
              style="width: 64px; height: 64px;">
              @if($lembaga?->logo)
                <img src="{{ Storage::url($lembaga->logo) }}" alt="Logo" class="w-100 h-100" style="object-fit: contain;">
              @else
                <i class="fas fa-school fa-2x text-primary"></i>
              @endif
            </div>
            <div>
              <div class="small text-white-50 font-weight-bold text-uppercase mb-1" style="letter-spacing: 0.06em;">
                Portal Layanan Perizinan Digital &bull; {{ $lembaga?->dinas?->nama ?? 'Dinas Pendidikan' }}
              </div>
              <h1 class="h4 font-weight-bold text-white mb-1">{{ $namaLembaga }}</h1>
              <div class="small text-white-50 d-flex flex-wrap align-items-center" style="gap: 10px;">
                <span><i class="fas fa-user-circle mr-1"></i> {{ $user->name }}</span>
                <span><i class="fas fa-id-card mr-1"></i> NPSN: <strong class="text-white">{{ $lembaga?->npsn ?? '-' }}</strong></span>
                @if($lembaga?->jenjang)
                  <span class="badge badge-light text-primary font-weight-bold px-2 py-1">{{ $lembaga->jenjang }}</span>
                @endif
              </div>
            </div>
          </div>

          <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
            <a href="{{ route('admin_lembaga.profile.index') }}" class="btn btn-outline-light btn-sm font-weight-bold px-3">
              <i class="fas fa-university mr-1"></i> Profil Lembaga
            </a>
            <a href="{{ route('admin_lembaga.perizinan.create') }}"
              class="btn btn-light text-primary font-weight-bold shadow-sm px-4 {{ $quotaFull ? 'opacity-75' : '' }}">
              <i class="fas fa-plus-circle mr-1"></i>
              {{ $quotaFull ? 'Kuota Aktif Penuh (' . $stats['active'] . '/' . $stats['max_active'] . ')' : 'Buat Pengajuan Baru' }}
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- Action Priority Alerts -->
    @if(($stats['perbaikan'] ?? 0) > 0)
      <div class="alert alert-warning border-warning shadow-sm mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between" style="gap: 10px;">
        <div class="d-flex align-items-center">
          <i class="fas fa-exclamation-triangle fa-lg text-warning mr-3"></i>
          <div>
            <strong class="text-dark">Tindakan Diperlukan:</strong>
            <span class="text-dark small">Terdapat <strong>{{ $stats['perbaikan'] }} pengajuan</strong> berstatus <em>Perlu Perbaikan</em>. Segera lengkapi berkas sesuai arahan verifikator.</span>
          </div>
        </div>
        <a href="{{ route('admin_lembaga.perizinan.index', ['status' => 'perbaikan']) }}" class="btn btn-warning btn-sm text-dark font-weight-bold text-nowrap">
          <i class="fas fa-tools mr-1"></i> Lihat Perbaikan
        </a>
      </div>
    @endif

    @if(($stats['siap_diambil'] ?? 0) > 0)
      <div class="alert alert-success border-success shadow-sm mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between" style="gap: 10px;">
        <div class="d-flex align-items-center">
          <i class="fas fa-certificate fa-lg mr-3"></i>
          <div>
            <strong>SK Siap Diambil!</strong>
            <span class="small">Terdapat <strong>{{ $stats['siap_diambil'] }} sertifikat izin</strong> yang telah terbit dan siap diambil di kantor Dinas Pendidikan.</span>
          </div>
        </div>
        <a href="{{ route('admin_lembaga.perizinan.index', ['status' => 'siap_diambil']) }}" class="btn btn-light text-success btn-sm font-weight-bold text-nowrap">
          <i class="fas fa-eye mr-1"></i> Lihat SK Terbit
        </a>
      </div>
    @endif

    <!-- 4 KPI Stat Cards -->
    <div class="row mb-2">
      <div class="col-lg-3 col-6 mb-3">
        <a href="{{ route('admin_lembaga.perizinan.index') }}" class="text-decoration-none">
          <div class="card border-0 shadow-sm h-100 kpi-card">
            <div class="card-body p-3 d-flex align-items-center">
              <div class="kpi-icon bg-primary-soft text-primary rounded-lg d-flex align-items-center justify-content-center mr-3">
                <i class="fas fa-file-invoice fa-lg"></i>
              </div>
              <div>
                <div class="text-muted text-uppercase font-weight-bold" style="font-size: 10px; letter-spacing: 0.05em;">Total Pengajuan</div>
                <div class="h4 font-weight-bold text-dark mb-0">{{ number_format($stats['total_pengajuan'] ?? 0) }}</div>
              </div>
            </div>
          </div>
        </a>
      </div>

      <div class="col-lg-3 col-6 mb-3">
        <a href="{{ route('admin_lembaga.perizinan.index', ['status' => ($stats['perbaikan'] ?? 0) > 0 ? 'perbaikan' : 'diajukan']) }}" class="text-decoration-none">
          <div class="card border-0 shadow-sm h-100 kpi-card">
            <div class="card-body p-3 d-flex align-items-center">
              <div class="kpi-icon bg-warning-soft text-warning rounded-lg d-flex align-items-center justify-content-center mr-3">
                <i class="fas fa-clock fa-lg"></i>
              </div>
              <div>
                <div class="text-muted text-uppercase font-weight-bold" style="font-size: 10px; letter-spacing: 0.05em;">Dalam Proses</div>
                <div class="d-flex align-items-center" style="gap: 6px;">
                  <span class="h4 font-weight-bold text-dark mb-0">{{ number_format($stats['sedang_proses'] ?? 0) }}</span>
                  @if(($stats['perbaikan'] ?? 0) > 0)
                    <span class="badge badge-danger" style="font-size: 10px;">{{ $stats['perbaikan'] }} Revisi</span>
                  @endif
                </div>
              </div>
            </div>
          </div>
        </a>
      </div>

      <div class="col-lg-3 col-6 mb-3">
        <a href="{{ route('admin_lembaga.perizinan.index', ['status' => 'siap_diambil']) }}" class="text-decoration-none">
          <div class="card border-0 shadow-sm h-100 kpi-card">
            <div class="card-body p-3 d-flex align-items-center">
              <div class="kpi-icon bg-info-soft text-info rounded-lg d-flex align-items-center justify-content-center mr-3">
                <i class="fas fa-certificate fa-lg"></i>
              </div>
              <div>
                <div class="text-muted text-uppercase font-weight-bold" style="font-size: 10px; letter-spacing: 0.05em;">Siap Diambil</div>
                <div class="h4 font-weight-bold text-dark mb-0">{{ number_format($stats['siap_diambil'] ?? 0) }}</div>
              </div>
            </div>
          </div>
        </a>
      </div>

      <div class="col-lg-3 col-6 mb-3">
        <a href="{{ route('admin_lembaga.perizinan.index', ['status' => 'selesai']) }}" class="text-decoration-none">
          <div class="card border-0 shadow-sm h-100 kpi-card">
            <div class="card-body p-3 d-flex align-items-center">
              <div class="kpi-icon bg-success-soft text-success rounded-lg d-flex align-items-center justify-content-center mr-3">
                <i class="fas fa-check-double fa-lg"></i>
              </div>
              <div>
                <div class="text-muted text-uppercase font-weight-bold" style="font-size: 10px; letter-spacing: 0.05em;">Selesai / Terbit</div>
                <div class="h4 font-weight-bold text-dark mb-0">{{ number_format($stats['selesai'] ?? 0) }}</div>
              </div>
            </div>
          </div>
        </a>
      </div>
    </div>

    <!-- Main 2-Column Workspace -->
    <div class="row">
      <!-- Left Column: Latest Application Tracker & Recent Submissions Table -->
      <div class="col-lg-8">
        @if(!$perizinan)
          <!-- Empty State -->
          <div class="card border-0 shadow-sm mb-4">
            <div class="card-body text-center p-5">
              <div class="mb-3 text-primary opacity-50">
                <i class="fas fa-file-signature fa-4x"></i>
              </div>
              <h4 class="font-weight-bold text-dark mb-2">Belum Ada Pengajuan Perizinan</h4>
              <p class="text-muted small mx-auto mb-4" style="max-width: 460px;">
                Anda belum memiliki riwayat pengajuan izin operasional. Pastikan profil lembaga sudah lengkap lalu mulai pengajuan pertama Anda.
              </p>
              <a href="{{ route('admin_lembaga.perizinan.create') }}" class="btn btn-primary px-4 py-2 font-weight-bold shadow-sm">
                <i class="fas fa-plus-circle mr-2"></i> Buat Pengajuan Pertama
              </a>
            </div>
          </div>
        @else
          @php
            $status = $perizinan->status;
            $statusEnum = \App\Enums\PerizinanStatus::tryFrom($status);
            $statusLabel = $statusEnum ? $statusEnum->label() : ucfirst($status);
            $statusColor = $statusEnum ? $statusEnum->color() : 'secondary';
            $badgeClass = match ($statusColor) {
              'warning' => 'badge-warning text-dark',
              'success' => 'badge-success text-white',
              'info' => 'badge-info text-white',
              'primary' => 'badge-primary text-white',
              'danger' => 'badge-danger text-white',
              default => 'badge-secondary text-white',
            };

            $steps = [
              ['id' => 'draft', 'label' => 'Draf', 'icon' => 'fa-file-alt'],
              ['id' => 'diajukan', 'label' => 'Verifikasi', 'icon' => 'fa-search'],
              ['id' => 'disetujui', 'label' => 'Disetujui', 'icon' => 'fa-check-double'],
              ['id' => 'siap_diambil', 'label' => 'Siap Diambil', 'icon' => 'fa-certificate'],
              ['id' => 'selesai', 'label' => 'Selesai', 'icon' => 'fa-flag-checkered'],
            ];

            $currentIndex = match ($status) {
              'draft' => 0,
              'diajukan', 'perbaikan' => 1,
              'disetujui' => 2,
              'siap_diambil' => 3,
              'selesai' => 4,
              default => 1,
            };
            $fillPercent = ($currentIndex / (count($steps) - 1)) * 80;
            $isIssued = in_array($status, ['siap_diambil', 'selesai'], true);
          @endphp

          <!-- Pengajuan Terakhir Card -->
          <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
              <div>
                <div class="text-muted text-uppercase font-weight-bold" style="font-size: 10px; letter-spacing: 0.05em;">Pengajuan Terbaru</div>
                <h5 class="font-weight-bold text-dark mb-0">{{ $perizinan->jenisPerizinan?->nama ?? 'Perizinan' }}</h5>
              </div>
              <div class="d-flex align-items-center" style="gap: 6px;">
                <span class="badge badge-light border text-monospace text-muted">#{{ str_pad($perizinan->id, 5, '0', STR_PAD_LEFT) }}</span>
                <span class="badge {{ $badgeClass }} px-2 py-1 text-uppercase" style="font-size: 10px;">{{ $statusLabel }}</span>
              </div>
            </div>

            <div class="card-body p-4">
              @if($status === 'ditolak')
                <div class="alert alert-danger border-danger mb-3">
                  <div class="font-weight-bold mb-1"><i class="fas fa-times-circle mr-1"></i> Pengajuan Ditolak</div>
                  <div class="small">{{ $perizinan->catatan_verifikator ?: 'Silakan buka halaman detail untuk melihat keterangan penolakan dan diskusi verifikator.' }}</div>
                </div>
              @else
                <!-- Clean 5-Step Progress Tracker -->
                <div class="dash-stepper position-relative mb-4">
                  <div class="dash-line-bg"></div>
                  <div class="dash-line-fill bg-{{ $status === 'perbaikan' ? 'warning' : ($status === 'selesai' ? 'success' : 'primary') }}"
                    style="width: {{ $fillPercent }}%;"></div>
                  <div class="row text-center position-relative" style="z-index: 2;">
                    @foreach($steps as $i => $step)
                      @php
                        $isDone = $i < $currentIndex || ($status === 'selesai' && $i === $currentIndex);
                        $isCurrent = $i === $currentIndex && $status !== 'selesai';
                        $isWarn = $isCurrent && $status === 'perbaikan';
                        $cClass = $isDone
                          ? 'bg-success border-success text-white'
                          : ($isWarn
                            ? 'bg-warning border-warning text-dark'
                            : ($isCurrent ? 'bg-primary border-primary text-white shadow-sm' : 'bg-white text-muted'));
                      @endphp
                      <div class="col px-1">
                        <div class="dash-circle mx-auto rounded-circle border d-flex align-items-center justify-content-center {{ $cClass }}">
                          @if($isDone)
                            <i class="fas fa-check"></i>
                          @elseif($isWarn)
                            <i class="fas fa-exclamation"></i>
                          @else
                            <i class="fas {{ $step['icon'] }}"></i>
                          @endif
                        </div>
                        <div class="small font-weight-bold mt-2 {{ $isDone ? 'text-success' : ($isWarn ? 'text-warning' : ($isCurrent ? 'text-primary' : 'text-muted')) }}" style="font-size: 11px;">
                          {{ $isWarn ? 'Revisi' : $step['label'] }}
                        </div>
                      </div>
                    @endforeach
                  </div>
                </div>
              @endif

              <!-- Contextual Description -->
              <div class="p-3 bg-light rounded border mb-3 small">
                @if($status === 'draft')
                  <div class="font-weight-bold text-dark mb-1"><i class="fas fa-edit text-primary mr-1"></i> Draf Belum Dikirim</div>
                  <p class="text-muted mb-0">Lengkapi formulir data dan unggah seluruh berkas persyaratan, lalu kirim agar segera diproses oleh Dinas Pendidikan.</p>
                @elseif($status === 'perbaikan')
                  <div class="font-weight-bold text-dark mb-1"><i class="fas fa-exclamation-triangle text-warning mr-1"></i> Catatan Verifikator</div>
                  <p class="text-dark mb-0">{{ $perizinan->catatan_verifikator ?: 'Terdapat berkas atau isian yang perlu diperbaiki. Klik Perbaiki Sekarang untuk menindaklanjuti.' }}</p>
                @elseif($status === 'diajukan')
                  <div class="font-weight-bold text-dark mb-1"><i class="fas fa-hourglass-half text-info mr-1"></i> Menunggu Verifikasi Dinas</div>
                  <p class="text-muted mb-0">Pengajuan Anda telah masuk antrian verifikasi tim Dinas Pendidikan. Pantau progres dan diskusi pada halaman detail.</p>
                @elseif($status === 'disetujui')
                  <div class="font-weight-bold text-dark mb-1"><i class="fas fa-check-double text-primary mr-1"></i> Pengajuan Disetujui &bull; Menunggu Penerbitan SK</div>
                  <p class="text-muted mb-0">Berkas Anda telah disetujui. Saat ini tim Dinas sedang menyiapkan finalisasi dan pencetakan sertifikat SK.</p>
                @elseif($status === 'siap_diambil')
                  <div class="font-weight-bold text-success mb-1"><i class="fas fa-certificate mr-1"></i> Sertifikat SK Siap Diambil</div>
                  <p class="text-dark mb-0">SK Izin (No. <strong>{{ $perizinan->nomor_surat ?? '-' }}</strong>) sudah terbit dan dapat diambil di kantor Dinas Pendidikan dengan membawa tanda terima.</p>
                @elseif($status === 'selesai')
                  <div class="font-weight-bold text-success mb-1"><i class="fas fa-flag-checkered mr-1"></i> Izin Terbit &amp; Selesai</div>
                  <p class="text-muted mb-0">Nomor SK: <strong class="text-dark">{{ $perizinan->nomor_surat ?? '-' }}</strong> &bull; Diterbitkan: <strong class="text-dark">{{ $perizinan->tanggal_terbit?->translatedFormat('d F Y') ?? '-' }}</strong>.</p>
                @endif
              </div>

              <!-- Key Meta & Actions -->
              <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center" style="gap: 10px;">
                <div class="small text-muted">
                  <i class="far fa-calendar-alt mr-1"></i> Diajukan: <strong>{{ $perizinan->created_at?->translatedFormat('d M Y') ?? '-' }}</strong>
                  @if($perizinan->nomor_surat)
                    <span class="mx-1">&bull;</span>
                    <span class="text-success font-weight-bold"><i class="fas fa-hashtag mr-1"></i>{{ $perizinan->nomor_surat }}</span>
                  @endif
                </div>
                <div class="d-flex flex-wrap" style="gap: 6px;">
                  @if($status === 'draft')
                    <a href="{{ route('admin_lembaga.perizinan.edit', $perizinan) }}" class="btn btn-primary btn-sm font-weight-bold px-3">
                      <i class="fas fa-edit mr-1"></i> Lanjutkan Pengisian
                    </a>
                  @elseif($status === 'perbaikan')
                    <a href="{{ route('admin_lembaga.perizinan.edit', $perizinan) }}" class="btn btn-warning text-dark btn-sm font-weight-bold px-3">
                      <i class="fas fa-tools mr-1"></i> Perbaiki Sekarang
                    </a>
                    <a href="{{ route('admin_lembaga.perizinan.show', $perizinan) }}" class="btn btn-outline-secondary btn-sm font-weight-bold">
                      <i class="fas fa-comments mr-1"></i> Diskusi
                    </a>
                  @else
                    <a href="{{ route('admin_lembaga.perizinan.show', $perizinan) }}" class="btn btn-primary btn-sm font-weight-bold px-3">
                      <i class="fas fa-eye mr-1"></i> Lihat Detail
                    </a>
                    @if($isIssued)
                      <a href="{{ route('admin_lembaga.perizinan.receipt', $perizinan) }}" target="_blank" rel="noopener"
                        class="btn btn-outline-secondary btn-sm font-weight-bold">
                        <i class="fas fa-print mr-1"></i> Tanda Terima
                      </a>
                    @endif
                    @if($isIssued && $perizinan->qr_token)
                      <a href="{{ route('perizinan.verify', $perizinan->qr_token) }}" target="_blank" rel="noopener"
                        class="btn btn-outline-success btn-sm font-weight-bold">
                        <i class="fas fa-qrcode mr-1"></i> Verifikasi SK
                      </a>
                    @endif
                  @endif
                </div>
              </div>
            </div>
          </div>

          <!-- Tabel 5 Pengajuan Terakhir -->
          <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
              <h3 class="card-title font-weight-bold text-dark small text-uppercase mb-0">
                <i class="fas fa-history mr-2 text-primary"></i> Riwayat Pengajuan Terbaru
              </h3>
              <a href="{{ route('admin_lembaga.perizinan.index') }}" class="small font-weight-bold text-primary">
                Lihat Semua <i class="fas fa-arrow-right ml-1"></i>
              </a>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-hover mb-0">
                  <thead class="bg-light">
                    <tr>
                      <th class="border-top-0 pl-4 small text-uppercase text-muted">Pengajuan</th>
                      <th class="border-top-0 small text-uppercase text-muted">Tanggal</th>
                      <th class="border-top-0 text-center small text-uppercase text-muted">Status</th>
                      <th class="border-top-0 text-right pr-4 small text-uppercase text-muted">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach($recentPerizinans as $item)
                      @php
                        $iEnum = \App\Enums\PerizinanStatus::tryFrom($item->status);
                        $iLabel = $iEnum ? $iEnum->label() : ucfirst($item->status);
                        $iColor = $iEnum ? $iEnum->color() : 'secondary';
                      @endphp
                      <tr>
                        <td class="pl-4 align-middle">
                          <div class="font-weight-bold text-dark small">{{ $item->jenisPerizinan?->nama ?? '-' }}</div>
                          <div class="text-muted" style="font-size: 11px;">
                            #{{ str_pad($item->id, 5, '0', STR_PAD_LEFT) }}
                            @if($item->nomor_surat)
                              &bull; <span class="text-success font-weight-bold">{{ $item->nomor_surat }}</span>
                            @endif
                          </div>
                        </td>
                        <td class="align-middle small text-muted text-nowrap">
                          {{ $item->created_at?->format('d M Y') ?? '-' }}
                        </td>
                        <td class="align-middle text-center">
                          <span class="badge badge-{{ $iColor }} {{ $iColor === 'warning' ? 'text-dark' : '' }} px-2 py-1" style="font-size: 10px;">
                            {{ $iLabel }}
                          </span>
                        </td>
                        <td class="align-middle text-right pr-4">
                          @if(in_array($item->status, ['draft', 'perbaikan'], true))
                            <a href="{{ route('admin_lembaga.perizinan.edit', $item) }}" class="btn btn-xs btn-{{ $item->status === 'perbaikan' ? 'warning text-dark' : 'primary' }} font-weight-bold px-2">
                              {{ $item->status === 'perbaikan' ? 'Perbaiki' : 'Lanjutkan' }}
                            </a>
                          @else
                            <a href="{{ route('admin_lembaga.perizinan.show', $item) }}" class="btn btn-xs btn-outline-primary font-weight-bold px-2">
                              Detail
                            </a>
                          @endif
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        @endif
      </div>

      <!-- Right Column: Profile Completeness, Quota & Quick Links -->
      <div class="col-lg-4">
        <!-- Kelengkapan Profil Lembaga -->
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h3 class="card-title font-weight-bold text-dark small text-uppercase mb-0">
              <i class="fas fa-school mr-2 text-primary"></i> Profil Lembaga
            </h3>
            <span class="badge badge-{{ $completenessColor }}">{{ $completeness }}%</span>
          </div>
          <div class="card-body p-4">
            <div class="progress mb-3" style="height: 7px;">
              <div class="progress-bar bg-{{ $completenessColor }}" role="progressbar" style="width: {{ $completeness }}%"></div>
            </div>
            <ul class="list-unstyled small mb-3">
              <li class="d-flex justify-content-between py-1 border-bottom">
                <span class="text-muted">NPSN</span>
                <strong class="text-dark">{{ $lembaga?->npsn ?? '-' }}</strong>
              </li>
              <li class="d-flex justify-content-between py-1 border-bottom">
                <span class="text-muted">Jenjang</span>
                <strong class="text-dark">{{ $lembaga?->jenjang ?? '-' }}</strong>
              </li>
              <li class="d-flex justify-content-between py-1 border-bottom">
                <span class="text-muted">Kecamatan</span>
                <strong class="text-dark">{{ $lembaga?->kecamatan ?? '-' }}</strong>
              </li>
              <li class="d-flex justify-content-between py-1">
                <span class="text-muted">Akreditasi</span>
                <strong class="text-dark">{{ $lembaga?->akreditasi ? 'Grade ' . $lembaga->akreditasi : 'Belum Diatur' }}</strong>
              </li>
            </ul>
            <a href="{{ route('admin_lembaga.profile.index') }}" class="btn btn-outline-primary btn-sm btn-block font-weight-bold">
              <i class="fas fa-edit mr-1"></i> {{ $completeness < 100 ? 'Lengkapi Profil Lembaga' : 'Kelola Profil Lembaga' }}
            </a>
          </div>
        </div>

        <!-- Kuota Pengajuan Aktif & Akses Cepat -->
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-header bg-white border-bottom py-3">
            <h3 class="card-title font-weight-bold text-dark small text-uppercase mb-0">
              <i class="fas fa-bolt mr-2 text-warning"></i> Kuota &amp; Akses Cepat
            </h3>
          </div>
          <div class="card-body p-4">
            <div class="p-3 bg-light rounded border mb-3">
              <div class="d-flex justify-content-between align-items-center small mb-1">
                <span class="font-weight-bold text-muted">Kuota Pengajuan Aktif</span>
                <span class="font-weight-bold {{ $quotaFull ? 'text-danger' : 'text-primary' }}">
                  {{ $stats['active'] ?? 0 }} / {{ $stats['max_active'] ?? 3 }}
                </span>
              </div>
              <div class="progress mb-2" style="height: 6px;">
                <div class="progress-bar {{ $quotaFull ? 'bg-danger' : 'bg-primary' }}" role="progressbar" style="width: {{ $quotaPercent }}%"></div>
              </div>
              <div class="text-muted" style="font-size: 11px;">
                @if($quotaFull)
                  Kuota aktif penuh. Selesaikan atau hapus draf sebelum mengajukan baru.
                @else
                  Tersisa <strong>{{ $stats['remaining_slots'] }} slot</strong> untuk pengajuan baru.
                @endif
              </div>
            </div>

            <div class="list-group list-group-flush small">
              <a href="{{ route('admin_lembaga.perizinan.create') }}" class="list-group-item list-group-item-action px-0 d-flex justify-content-between align-items-center">
                <span><i class="fas fa-plus-circle text-primary mr-2"></i> Buat Pengajuan Baru</span>
                <i class="fas fa-chevron-right text-muted small"></i>
              </a>
              <a href="{{ route('admin_lembaga.perizinan.index') }}" class="list-group-item list-group-item-action px-0 d-flex justify-content-between align-items-center">
                <span><i class="fas fa-folder-open text-info mr-2"></i> Semua Riwayat Pengajuan</span>
                <i class="fas fa-chevron-right text-muted small"></i>
              </a>
              <a href="{{ route('admin_lembaga.guide.index') }}" class="list-group-item list-group-item-action px-0 d-flex justify-content-between align-items-center">
                <span><i class="fas fa-book-open text-success mr-2"></i> Panduan Penggunaan Sistem</span>
                <i class="fas fa-chevron-right text-muted small"></i>
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('styles')
  <style>
    .dashboard-hero-card {
      background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 60%, #3b82f6 100%);
      border-radius: 12px;
    }
    .kpi-card {
      border-radius: 10px;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .kpi-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08) !important;
    }
    .kpi-icon {
      width: 46px;
      height: 46px;
      flex-shrink: 0;
    }
    .bg-primary-soft { background-color: rgba(37, 99, 235, 0.12); }
    .bg-warning-soft { background-color: rgba(245, 158, 11, 0.15); }
    .bg-info-soft    { background-color: rgba(14, 165, 233, 0.14); }
    .bg-success-soft { background-color: rgba(34, 197, 94, 0.14); }

    .dash-line-bg,
    .dash-line-fill {
      position: absolute;
      top: 19px;
      left: 10%;
      height: 3px;
      border-radius: 2px;
      z-index: 1;
    }
    .dash-line-bg {
      width: 80%;
      background: #e9ecef;
    }
    .dash-line-fill {
      max-width: 80%;
      transition: width 0.4s ease;
    }
    .dash-circle {
      width: 38px;
      height: 38px;
      font-size: 13px;
      border-width: 2px !important;
    }
  </style>
@endpush
