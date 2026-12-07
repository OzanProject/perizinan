@extends('layouts.admin_lembaga')

@section('title', 'Detail Pengajuan #' . str_pad($perizinan->id, 5, '0', STR_PAD_LEFT) . ' - ' . ($perizinan->jenisPerizinan?->nama ?? 'Perizinan'))

@section('content')
    @php
        $statusValue = $perizinan->status;
        $statusEnum = \App\Enums\PerizinanStatus::tryFrom($statusValue);
        $statusLabel = $statusEnum ? $statusEnum->label() : ucfirst($statusValue);
        $statusColor = $statusEnum ? $statusEnum->color() : 'secondary';

        $badgeClass = match ($statusColor) {
            'warning' => 'badge-warning text-dark',
            'success' => 'badge-success text-white',
            'info' => 'badge-info text-white',
            'primary' => 'badge-primary text-white',
            'danger' => 'badge-danger text-white',
            default => 'badge-secondary text-white',
        };

        $isIssued = in_array($statusValue, ['siap_diambil', 'selesai'], true);
        $revisionDokumens = $perizinan->dokumens->where('verification_status', 'revision');

        $formLabelMap = collect($perizinan->jenisPerizinan?->form_config ?? [])
            ->mapWithKeys(fn($f) => [($f['name'] ?? '') => ($f['label'] ?? '')])
            ->filter()
            ->all();

        $steps = [
            ['id' => 'draft', 'label' => 'Draf', 'icon' => 'fa-file-alt', 'desc' => 'Pengisian Data'],
            ['id' => 'diajukan', 'label' => 'Verifikasi', 'icon' => 'fa-search', 'desc' => 'Cek Berkas'],
            ['id' => 'disetujui', 'label' => 'Disetujui', 'icon' => 'fa-check-double', 'desc' => 'Finalisasi SK'],
            ['id' => 'siap_diambil', 'label' => 'Siap Diambil', 'icon' => 'fa-certificate', 'desc' => 'SK Terbit'],
            ['id' => 'selesai', 'label' => 'Selesai', 'icon' => 'fa-flag-checkered', 'desc' => 'SK Diterima'],
        ];

        $currentIndex = match ($statusValue) {
            'draft' => 0,
            'diajukan', 'perbaikan' => 1,
            'disetujui' => 2,
            'siap_diambil' => 3,
            'selesai' => 4,
            default => 1,
        };
        $trackFillPercent = ($currentIndex / (count($steps) - 1)) * 80;
        $verifyUrl = $perizinan->qr_token ? route('perizinan.verify', $perizinan->qr_token) : null;
    @endphp

    <div class="container-fluid py-3">
        <!-- Breadcrumb & Top Bar -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3" style="gap: 10px;">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb bg-transparent p-0 mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('admin_lembaga.dashboard') }}"><i class="fas fa-home mr-1"></i> Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin_lembaga.perizinan.index') }}">Pengajuan</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Detail #{{ str_pad($perizinan->id, 5, '0', STR_PAD_LEFT) }}</li>
                </ol>
            </nav>
            <a href="{{ route('admin_lembaga.perizinan.index') }}" class="btn btn-outline-secondary btn-sm shadow-sm">
                <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar Pengajuan
            </a>
        </div>

        <!-- Hero Summary Card -->
        <div class="card border-0 shadow-sm mb-4 border-left-{{ $statusColor }}" style="border-left-width: 4px !important; border-left-style: solid !important;">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center" style="gap: 16px;">
                    <div>
                        <div class="d-flex align-items-center flex-wrap mb-2" style="gap: 8px;">
                            <span class="badge {{ $badgeClass }} px-3 py-1 text-uppercase" style="font-size: 11px;">
                                {{ $statusLabel }}
                            </span>
                            <span class="badge badge-light border text-monospace px-2 py-1 text-muted">
                                #{{ str_pad($perizinan->id, 5, '0', STR_PAD_LEFT) }}
                            </span>
                            @if($perizinan->nomor_surat)
                                <span class="badge badge-light border text-success font-weight-bold px-2 py-1">
                                    <i class="fas fa-hashtag mr-1"></i>{{ $perizinan->nomor_surat }}
                                </span>
                            @endif
                        </div>
                        <h1 class="h4 font-weight-bold text-dark mb-1">
                            {{ $perizinan->jenisPerizinan?->nama ?? 'Pengajuan Perizinan' }}
                        </h1>
                        <div class="small text-muted d-flex flex-wrap align-items-center" style="gap: 14px;">
                            <span><i class="fas fa-school text-primary mr-1"></i> <strong>{{ $perizinan->lembaga?->nama_lembaga ?? '-' }}</strong> ({{ $perizinan->lembaga?->npsn ?? '-' }})</span>
                            <span><i class="far fa-calendar-alt mr-1"></i> Dibuat: {{ $perizinan->created_at?->translatedFormat('d M Y, H:i') ?? '-' }}</span>
                            @if($perizinan->tanggal_terbit)
                                <span><i class="fas fa-certificate text-success mr-1"></i> Terbit: {{ $perizinan->tanggal_terbit->translatedFormat('d M Y') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                        @if($statusValue === 'draft')
                            <a href="{{ route('admin_lembaga.perizinan.edit', $perizinan) }}" class="btn btn-primary font-weight-bold shadow-sm px-4">
                                <i class="fas fa-edit mr-1"></i> Lanjutkan Pengisian
                            </a>
                            <form action="{{ route('admin_lembaga.perizinan.destroy', $perizinan) }}" method="POST"
                                onsubmit="return confirm('Hapus draf pengajuan ini secara permanen?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger font-weight-bold">
                                    <i class="fas fa-trash-alt mr-1"></i> Hapus Draf
                                </button>
                            </form>
                        @elseif($statusValue === 'perbaikan')
                            <a href="{{ route('admin_lembaga.perizinan.edit', $perizinan) }}" class="btn btn-warning text-dark font-weight-bold shadow-sm px-4">
                                <i class="fas fa-tools mr-1"></i> Perbaiki Pengajuan
                            </a>
                        @elseif($statusValue === 'siap_diambil')
                            <form action="{{ route('admin_lembaga.perizinan.confirm_taken', $perizinan) }}" method="POST"
                                onsubmit="return confirm('Apakah Anda yakin sudah menerima dokumen fisik SK dari Dinas Pendidikan?')">
                                @csrf
                                <button type="submit" class="btn btn-success font-weight-bold shadow-sm px-4">
                                    <i class="fas fa-check-circle mr-1"></i> Konfirmasi SK Diterima
                                </button>
                            </form>
                            <a href="{{ route('admin_lembaga.perizinan.receipt', $perizinan) }}" target="_blank" rel="noopener"
                                class="btn btn-outline-secondary font-weight-bold">
                                <i class="fas fa-print mr-1"></i> Tanda Terima
                            </a>
                        @elseif(in_array($statusValue, ['disetujui', 'selesai'], true))
                            <a href="{{ route('admin_lembaga.perizinan.receipt', $perizinan) }}" target="_blank" rel="noopener"
                                class="btn btn-outline-primary font-weight-bold shadow-sm">
                                <i class="fas fa-print mr-1"></i> Print Tanda Terima
                            </a>
                            @if($isIssued && $verifyUrl)
                                <a href="{{ $verifyUrl }}" target="_blank" rel="noopener"
                                    class="btn btn-success font-weight-bold shadow-sm">
                                    <i class="fas fa-qrcode mr-1"></i> Verifikasi SK
                                </a>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Stepper Tracking Status (or Ditolak Banner) -->
        @if($statusValue === 'ditolak')
            <div class="alert alert-danger shadow-sm border-danger mb-4 p-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center" style="gap: 12px;">
                    <div class="d-flex align-items-start">
                        <i class="fas fa-times-circle fa-2x mr-3 mt-1"></i>
                        <div>
                            <h5 class="font-weight-bold mb-1">Pengajuan Ditolak oleh Dinas</h5>
                            <p class="mb-0 small">
                                {{ $perizinan->catatan_verifikator ?: ($perizinan->statusLogs->first()?->catatan ?: 'Pengajuan tidak memenuhi persyaratan. Silakan lihat diskusi atau buat pengajuan baru.') }}
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('admin_lembaga.perizinan.create') }}" class="btn btn-light text-danger font-weight-bold btn-sm text-nowrap">
                        <i class="fas fa-plus mr-1"></i> Buat Pengajuan Baru
                    </a>
                </div>
            </div>
        @else
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold text-dark small text-uppercase mb-0">
                        <i class="fas fa-route mr-2 text-primary"></i> Progres Tahapan Pengajuan
                    </h3>
                    <span class="small text-muted">Diperbarui {{ $perizinan->updated_at?->diffForHumans() ?? '-' }}</span>
                </div>
                <div class="card-body px-3 px-md-5 py-4">
                    <div class="tracking-stepper position-relative">
                        <div class="tracking-line-bg"></div>
                        <div class="tracking-line-fill bg-{{ $statusValue === 'perbaikan' ? 'warning' : ($statusValue === 'selesai' ? 'success' : 'primary') }}"
                            style="width: {{ $trackFillPercent }}%;"></div>

                        <div class="row text-center position-relative" style="z-index: 2;">
                            @foreach($steps as $i => $step)
                                @php
                                    $isDone = $i < $currentIndex || ($statusValue === 'selesai' && $i === $currentIndex);
                                    $isCurrent = $i === $currentIndex && $statusValue !== 'selesai';
                                    $isWarningStep = $isCurrent && $statusValue === 'perbaikan';
                                    $circleClass = $isDone
                                        ? 'bg-success border-success text-white'
                                        : ($isWarningStep
                                            ? 'bg-warning border-warning text-dark'
                                            : ($isCurrent
                                                ? 'bg-primary border-primary text-white shadow'
                                                : 'bg-white border-secondary-subtle text-muted'));
                                @endphp
                                <div class="col px-1">
                                    <div class="tracking-circle mx-auto d-flex align-items-center justify-content-center rounded-circle border {{ $circleClass }}">
                                        @if($isDone)
                                            <i class="fas fa-check"></i>
                                        @elseif($isWarningStep)
                                            <i class="fas fa-exclamation"></i>
                                        @else
                                            <i class="fas {{ $step['icon'] }}"></i>
                                        @endif
                                    </div>
                                    <div class="mt-2">
                                        <div class="font-weight-bold small {{ $isDone ? 'text-success' : ($isWarningStep ? 'text-warning' : ($isCurrent ? 'text-primary' : 'text-muted')) }}">
                                            {{ $isWarningStep ? 'Perlu Revisi' : $step['label'] }}
                                        </div>
                                        <div class="text-muted d-none d-md-block" style="font-size: 11px;">
                                            {{ $isWarningStep ? 'Lengkapi Berkas' : $step['desc'] }}
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Banner Perbaikan -->
        @if($statusValue === 'perbaikan')
            <div class="alert alert-warning border-warning shadow-sm mb-4 p-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start" style="gap: 14px;">
                    <div class="d-flex align-items-start">
                        <i class="fas fa-exclamation-triangle fa-2x text-warning mr-3 mt-1"></i>
                        <div>
                            <h5 class="font-weight-bold text-dark mb-1">Catatan Perbaikan dari Dinas</h5>
                            @php
                                $latestAdminMsg = $perizinan->discussions->where('user_id', '!=', Auth::id())->sortByDesc('created_at')->first();
                                $instructionText = $perizinan->catatan_verifikator ?: ($latestAdminMsg?->message);
                            @endphp
                            @if($instructionText)
                                <div class="bg-white p-3 rounded border mb-2 small text-dark">
                                    <strong>Arahan Verifikator:</strong> {{ $instructionText }}
                                </div>
                            @endif
                            @if($revisionDokumens->isNotEmpty())
                                <div class="small text-dark">
                                    <strong>Berkas yang harus diganti ({{ $revisionDokumens->count() }}):</strong>
                                    <ul class="mb-0 pl-3 mt-1">
                                        @foreach($revisionDokumens as $revDoc)
                                            <li>
                                                <strong>{{ $revDoc->syarat?->nama_dokumen ?? $revDoc->nama_file }}</strong>
                                                @if($revDoc->revision_note) &mdash; <em>{{ $revDoc->revision_note }}</em> @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>
                    </div>
                    <a href="{{ route('admin_lembaga.perizinan.edit', ['perizinan' => $perizinan->id, 'step' => $revisionDokumens->isNotEmpty() ? 2 : 1]) }}"
                        class="btn btn-warning text-dark font-weight-bold shadow-sm text-nowrap">
                        <i class="fas fa-upload mr-1"></i> Perbaiki Sekarang
                    </a>
                </div>
            </div>
        @elseif($statusValue === 'siap_diambil')
            <div class="alert alert-success border-success shadow-sm mb-4 p-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center" style="gap: 12px;">
                    <div class="d-flex align-items-start">
                        <i class="fas fa-certificate fa-2x mr-3 mt-1"></i>
                        <div>
                            <h5 class="font-weight-bold mb-1">Sertifikat Izin Telah Terbit &amp; Siap Diambil</h5>
                            <p class="mb-0 small">
                                Silakan bawa Tanda Terima untuk mengambil dokumen SK fisik di kantor {{ $perizinan->dinas?->nama ?? 'Dinas Pendidikan' }}, lalu klik <strong>Konfirmasi SK Diterima</strong>.
                            </p>
                        </div>
                    </div>
                    <form action="{{ route('admin_lembaga.perizinan.confirm_taken', $perizinan) }}" method="POST"
                        onsubmit="return confirm('Apakah Anda yakin sudah menerima dokumen fisik SK?')">
                        @csrf
                        <button type="submit" class="btn btn-light text-success font-weight-bold shadow-sm text-nowrap">
                            <i class="fas fa-check-circle mr-1"></i> Konfirmasi SK Diterima
                        </button>
                    </form>
                </div>
            </div>
        @endif

        <!-- Main 2-Column Content -->
        <div class="row">
            <!-- Left Column: Form Data, Dokumen, & Timeline Riwayat -->
            <div class="col-lg-7">
                <!-- Data Isian Formulir -->
                @if(!empty($perizinan->perizinan_data) && is_array($perizinan->perizinan_data))
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h3 class="card-title font-weight-bold text-dark small text-uppercase mb-0">
                                <i class="fas fa-list-alt mr-2 text-primary"></i> Informasi Data Pengajuan
                            </h3>
                            <span class="badge badge-light border text-muted">{{ count($perizinan->perizinan_data) }} Isian</span>
                        </div>
                        <div class="card-body p-4">
                            <div class="row">
                                @foreach($perizinan->perizinan_data as $key => $val)
                                    <div class="col-sm-6 mb-3">
                                        <div class="p-3 rounded bg-light border h-100">
                                            <div class="text-muted text-uppercase font-weight-bold mb-1" style="font-size: 10px; letter-spacing: 0.04em;">
                                                {{ $formLabelMap[$key] ?? ucwords(str_replace('_', ' ', (string) $key)) }}
                                            </div>
                                            <div class="font-weight-bold text-dark small text-break">
                                                {{ is_array($val) ? implode(', ', $val) : (($val !== null && $val !== '') ? $val : '-') }}
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Berkas Terlampir -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h3 class="card-title font-weight-bold text-dark small text-uppercase mb-0">
                            <i class="fas fa-folder-open mr-2 text-info"></i> Berkas Persyaratan Terlampir
                        </h3>
                        <span class="badge badge-info px-2 py-1">{{ $perizinan->dokumens->count() }} Dokumen</span>
                    </div>
                    <div class="card-body p-4">
                        <div class="row">
                            @forelse($perizinan->dokumens as $dokumen)
                                @php
                                    $docStatus = $dokumen->verification_status ?? 'pending';
                                    $docExt = strtolower(pathinfo($dokumen->path ?? '', PATHINFO_EXTENSION));
                                    $isImage = in_array($docExt, ['jpg', 'jpeg', 'png', 'webp'], true);
                                    $syaratLabel = $dokumen->syarat?->nama_dokumen ?? 'Dokumen Lampiran';
                                @endphp
                                <div class="col-md-6 mb-3">
                                    <div class="doc-card p-3 border rounded h-100 d-flex flex-column justify-content-between {{ $docStatus === 'revision' ? 'border-warning bg-warning-subtle' : 'bg-light' }}">
                                        <div class="d-flex align-items-start" style="gap: 10px;">
                                            <div class="bg-white border rounded p-2 text-center flex-shrink-0" style="width: 40px;">
                                                <i class="fas {{ $isImage ? 'fa-file-image text-info' : 'fa-file-pdf text-danger' }} fa-lg"></i>
                                            </div>
                                            <div class="flex-grow-1" style="min-width: 0;">
                                                <div class="font-weight-bold text-dark small text-truncate" title="{{ $syaratLabel }}">
                                                    {{ $syaratLabel }}
                                                </div>
                                                <div class="text-muted text-truncate" style="font-size: 11px;" title="{{ $dokumen->nama_file }}">
                                                    {{ $dokumen->nama_file }}
                                                </div>
                                                <div class="mt-1 d-flex align-items-center flex-wrap" style="gap: 4px;">
                                                    <small class="text-muted" style="font-size: 10px;">
                                                        {{ $dokumen->created_at?->translatedFormat('d M Y') ?? '-' }}
                                                    </small>
                                                    @if($docStatus === 'revision')
                                                        <span class="badge badge-warning text-dark" style="font-size: 9px;">Perlu Revisi</span>
                                                    @elseif($docStatus === 'approved')
                                                        <span class="badge badge-success" style="font-size: 9px;">Sesuai</span>
                                                    @else
                                                        <span class="badge badge-light border text-muted" style="font-size: 9px;">Menunggu Cek</span>
                                                    @endif
                                                </div>
                                            </div>
                                            <a href="{{ Storage::url($dokumen->path) }}" target="_blank" rel="noopener"
                                                class="btn btn-sm btn-white bg-white border text-primary flex-shrink-0" title="Lihat Berkas">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </div>

                                        @if($docStatus === 'revision' && $dokumen->revision_note)
                                            <div class="mt-2 pt-2 border-top small text-dark">
                                                <i class="fas fa-exclamation-circle text-warning mr-1"></i>
                                                <strong>Catatan:</strong> {{ $dokumen->revision_note }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="col-12 text-center py-4 text-muted">
                                    <i class="fas fa-folder-open fa-2x mb-2 opacity-25 d-block"></i>
                                    <p class="small font-italic mb-0">Belum ada berkas yang diunggah pada pengajuan ini.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Riwayat Status Pengajuan -->
                @if($perizinan->statusLogs->isNotEmpty())
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white border-bottom py-3">
                            <h3 class="card-title font-weight-bold text-dark small text-uppercase mb-0">
                                <i class="fas fa-history mr-2 text-secondary"></i> Riwayat Status Pengajuan
                            </h3>
                        </div>
                        <div class="card-body p-4">
                            <div class="status-history-list">
                                @foreach($perizinan->statusLogs as $log)
                                    @php
                                        $logEnum = \App\Enums\PerizinanStatus::tryFrom($log->to_status ?? '');
                                        $logColor = $logEnum ? $logEnum->color() : 'secondary';
                                        $logLabel = $logEnum ? $logEnum->label() : ucfirst((string) ($log->to_status ?? '-'));
                                    @endphp
                                    <div class="d-flex align-items-start {{ !$loop->last ? 'pb-3 mb-3 border-bottom' : '' }}" style="gap: 12px;">
                                        <span class="badge badge-{{ $logColor }} rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 mt-1"
                                            style="width: 24px; height: 24px;">
                                            <i class="fas fa-circle" style="font-size: 7px;"></i>
                                        </span>
                                        <div class="flex-grow-1" style="min-width: 0;">
                                            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 6px;">
                                                <span class="font-weight-bold text-dark small">{{ $logLabel }}</span>
                                                <small class="text-muted" style="font-size: 11px;">
                                                    {{ $log->created_at?->translatedFormat('d M Y, H:i') ?? '-' }}
                                                </small>
                                            </div>
                                            @if(!empty($log->catatan))
                                                <div class="small text-muted mt-1">{{ $log->catatan }}</div>
                                            @endif
                                            @if($log->user?->name)
                                                <div class="text-muted mt-1" style="font-size: 11px;">
                                                    <i class="fas fa-user-circle mr-1"></i> {{ $log->user->name }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Right Column: Info SK Terbit + Diskusi Layanan -->
            <div class="col-lg-5">
                @if($isIssued || $perizinan->nomor_surat)
                    <div class="card border-0 shadow-sm mb-4 border-top border-success" style="border-top-width: 3px !important;">
                        <div class="card-header bg-white border-bottom py-3">
                            <h3 class="card-title font-weight-bold text-dark small text-uppercase mb-0">
                                <i class="fas fa-certificate mr-2 text-success"></i> Informasi Penerbitan SK
                            </h3>
                        </div>
                        <div class="card-body p-4">
                            <ul class="list-group list-group-flush small mb-3">
                                <li class="list-group-item px-0 d-flex justify-content-between">
                                    <span class="text-muted">Nomor Surat SK</span>
                                    <strong class="text-dark text-right">{{ $perizinan->nomor_surat ?? '-' }}</strong>
                                </li>
                                <li class="list-group-item px-0 d-flex justify-content-between">
                                    <span class="text-muted">Tanggal Terbit</span>
                                    <strong class="text-dark">{{ $perizinan->tanggal_terbit?->translatedFormat('d F Y') ?? '-' }}</strong>
                                </li>
                                @if($perizinan->pimpinan_nama)
                                    <li class="list-group-item px-0 d-flex justify-content-between">
                                        <span class="text-muted">Penandatangan</span>
                                        <strong class="text-dark text-right">{{ $perizinan->pimpinan_nama }}</strong>
                                    </li>
                                @endif
                                @if($perizinan->taken_at)
                                    <li class="list-group-item px-0 d-flex justify-content-between">
                                        <span class="text-muted">Diterima Lembaga</span>
                                        <strong class="text-success">{{ $perizinan->taken_at->translatedFormat('d M Y, H:i') }}</strong>
                                    </li>
                                @endif
                            </ul>
                            <div class="d-flex flex-wrap" style="gap: 8px;">
                                <a href="{{ route('admin_lembaga.perizinan.receipt', $perizinan) }}" target="_blank" rel="noopener"
                                    class="btn btn-outline-primary btn-sm font-weight-bold flex-fill">
                                    <i class="fas fa-print mr-1"></i> Print Tanda Terima
                                </a>
                                @if($isIssued && $verifyUrl)
                                    <a href="{{ $verifyUrl }}" target="_blank" rel="noopener"
                                        class="btn btn-success btn-sm font-weight-bold flex-fill">
                                        <i class="fas fa-qrcode mr-1"></i> Cek Halaman Verifikasi
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Diskusi Layanan -->
                <div class="card direct-chat direct-chat-primary border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h3 class="card-title font-weight-bold text-dark small text-uppercase mb-0">
                            <i class="fas fa-comments mr-2 text-primary"></i> Diskusi dengan Dinas
                        </h3>
                        <span class="badge badge-light border text-muted">
                            {{ $perizinan->discussions->count() }} Pesan
                        </span>
                    </div>
                    <div class="card-body p-0 bg-light">
                        <div class="direct-chat-messages p-3" style="height: 430px;" id="chat-messages">
                            @forelse($perizinan->discussions->sortBy('created_at') as $chat)
                                @php
                                    $isMe = $chat->user_id == Auth::id();
                                    $senderName = $isMe ? 'Anda' : ($chat->user?->name ?? 'Petugas Dinas');
                                    $initials = strtoupper(substr($senderName, 0, 2));
                                @endphp
                                <div class="d-flex flex-column {{ $isMe ? 'align-items-end' : 'align-items-start' }} mb-3">
                                    <div class="small text-muted mb-1" style="font-size: 11px;">
                                        <strong class="text-dark">{{ $senderName }}</strong>
                                        &bull; {{ $chat->created_at?->translatedFormat('H:i, d M Y') ?? '-' }}
                                    </div>
                                    <div class="p-3 rounded shadow-sm small {{ $isMe ? 'bg-primary text-white' : 'bg-white text-dark border' }}"
                                        style="max-width: 88%; border-radius: 12px !important; line-height: 1.5;">
                                        {!! nl2br(e($chat->message)) !!}
                                    </div>
                                </div>
                            @empty
                                <div class="h-100 d-flex flex-column align-items-center justify-content-center text-muted py-5 text-center">
                                    <i class="fas fa-comments fa-3x mb-2 opacity-25"></i>
                                    <div class="font-weight-bold small">Belum ada pesan diskusi</div>
                                    <p class="small mb-0">Kirim pertanyaan atau konfirmasi kepada verifikator Dinas di bawah ini.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                    <div class="card-footer bg-white border-top p-3">
                        <form action="{{ route('admin_lembaga.perizinan.discussion.store', $perizinan) }}" method="POST" id="discussion-form">
                            @csrf
                            <div class="input-group">
                                <input type="text" name="message" id="chat-input" placeholder="Tulis pesan untuk verifikator Dinas..."
                                    class="form-control @error('message') is-invalid @enderror" autocomplete="off" required>
                                <div class="input-group-append">
                                    <button type="submit" id="btn-send-chat" class="btn btn-primary font-weight-bold px-3">
                                        <i class="fas fa-paper-plane mr-1"></i> Kirim
                                    </button>
                                </div>
                            </div>
                            @error('message')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .tracking-stepper {
            padding: 4px 0;
        }
        .tracking-line-bg,
        .tracking-line-fill {
            position: absolute;
            top: 22px;
            left: 10%;
            height: 3px;
            border-radius: 2px;
            z-index: 1;
        }
        .tracking-line-bg {
            width: 80%;
            background: #e9ecef;
        }
        .tracking-line-fill {
            max-width: 80%;
            transition: width 0.4s ease;
        }
        .tracking-circle {
            width: 40px;
            height: 40px;
            font-size: 14px;
            border-width: 2px !important;
        }
        .doc-card {
            transition: all 0.2s ease;
        }
        .doc-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            transform: translateY(-1px);
        }
        .bg-warning-subtle {
            background-color: rgba(255, 193, 7, 0.1) !important;
        }
    </style>
@endpush

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const chatBox = document.getElementById('chat-messages');
            if (chatBox) {
                chatBox.scrollTop = chatBox.scrollHeight;
            }

            const chatForm = document.getElementById('discussion-form');
            const sendBtn = document.getElementById('btn-send-chat');
            if (chatForm && sendBtn) {
                chatForm.addEventListener('submit', function () {
                    sendBtn.disabled = true;
                    sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                });
            }
        });
    </script>
@endpush
