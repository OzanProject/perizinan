@extends('layouts.admin_lembaga')

@section('title', 'Lengkapi Pengajuan - ' . ($perizinan->jenisPerizinan?->nama ?? 'Perizinan'))

@push('styles')
    <style>
        .step-indicator {
            position: relative;
            z-index: 1;
        }

        .step-line {
            position: absolute;
            top: 20px;
            left: 16%;
            right: 16%;
            height: 2px;
            background: #dee2e6;
            z-index: 0;
        }

        .step-line-progress {
            position: absolute;
            top: 20px;
            left: 16%;
            height: 2px;
            background: #007bff;
            z-index: 0;
            transition: width 0.4s ease;
        }

        .step-item {
            position: relative;
            z-index: 1;
            cursor: pointer;
            background: transparent;
            border: none;
            outline: none !important;
        }

        .step-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #fff;
            border: 2px solid #dee2e6;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            transition: all 0.25s;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .active .step-circle {
            background: #007bff;
            border-color: #007bff;
            color: #fff;
        }

        .completed .step-circle {
            background: #28a745;
            border-color: #28a745;
            color: #fff;
        }

        [x-cloak] {
            display: none !important;
        }

        .rotate-n90 {
            transform: rotate(-90deg);
        }

        .stroke-light {
            stroke: #f4f6f9;
        }

        .stroke-primary {
            stroke: #007bff;
        }

        .progress-circle svg {
            width: 100%;
            height: 100%;
        }

        /* Direct Chat Slide-Over */
        #chat-panel {
            position: fixed;
            right: -450px;
            top: 0;
            bottom: 0;
            width: 450px;
            z-index: 1050;
            transition: right 0.35s ease;
            box-shadow: -5px 0 20px rgba(0, 0, 0, 0.14);
        }

        #chat-panel.open {
            right: 0;
        }

        .direct-chat-text:after,
        .direct-chat-text:before {
            border-right-color: transparent !important;
            border-left-color: transparent !important;
        }

        @media (max-width: 575.98px) {
            #chat-panel {
                width: 100%;
                right: -100%;
            }

            #chat-panel.open {
                right: 0;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $requiredSyarats = $syarats->where('is_required', true);
        $requiredCount = $requiredSyarats->count();
        $uploadedRequiredCount = $uploadedDokumens->whereIn('syarat_perizinan_id', $requiredSyarats->pluck('id'))->count();
        $percentage = $requiredCount > 0 ? round(($uploadedRequiredCount / $requiredCount) * 100) : 100;
        $revisionDokumens = $perizinan->dokumens->where('verification_status', 'revision');
        $revisionCount = $revisionDokumens->count();
        $isPerbaikan = $perizinan->status === \App\Enums\PerizinanStatus::PERBAIKAN->value;
    @endphp

    <div class="container-fluid py-4" x-data="wizard({{ (int) $initialStep }})">
        <!-- Header -->
        <div class="row mb-4 align-items-center">
            <div class="col-md-9">
                <div class="d-flex align-items-center flex-wrap mb-1" style="gap: 8px;">
                    <h1 class="h3 font-weight-bold text-dark mb-0">Lengkapi Pengajuan Izin</h1>
                    <span class="badge badge-{{ $isPerbaikan ? 'warning text-dark' : 'secondary' }} px-2 py-1">
                        {{ $isPerbaikan ? 'Perlu Perbaikan' : 'Draf #' . $perizinan->id }}
                    </span>
                </div>
                <p class="text-muted small mb-0">
                    Lengkapi informasi detail dan berkas persyaratan untuk layanan
                    <strong>{{ $perizinan->jenisPerizinan?->nama ?? '-' }}</strong>.
                </p>
            </div>
            <div class="col-md-3 text-md-right mt-3 mt-md-0">
                <a href="{{ route('admin_lembaga.perizinan.index') }}" class="btn btn-outline-secondary px-4 shadow-sm">
                    <i class="fas fa-arrow-left mr-2"></i> Kembali ke Daftar
                </a>
            </div>
        </div>

        <!-- Banner Catatan Perbaikan / Revisi Berkas dari Verifikator -->
        @if($isPerbaikan || $revisionCount > 0)
            <div class="alert alert-warning border-warning shadow-sm mb-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start" style="gap: 12px;">
                    <div class="d-flex align-items-start">
                        <i class="fas fa-exclamation-triangle fa-lg text-warning mt-1 mr-3"></i>
                        <div>
                            <h6 class="font-weight-bold text-dark mb-1">Pengajuan Memerlukan Perbaikan</h6>
                            @if(!empty($perizinan->catatan_verifikator))
                                <p class="small text-dark mb-2">
                                    <strong>Catatan Verifikator:</strong> {{ $perizinan->catatan_verifikator }}
                                </p>
                            @endif
                            @if($revisionCount > 0)
                                <div class="small text-dark">
                                    <strong>Berkas yang harus diganti ({{ $revisionCount }}):</strong>
                                    <ul class="mb-0 pl-3 mt-1">
                                        @foreach($revisionDokumens as $revDoc)
                                            <li>
                                                <strong>{{ $revDoc->syarat?->nama_dokumen ?? $revDoc->nama_file }}</strong>
                                                @if($revDoc->revision_note)
                                                    &mdash; <em>{{ $revDoc->revision_note }}</em>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>
                    </div>
                    @if($revisionCount > 0)
                        <button type="button" @click="goToStep(2)" class="btn btn-warning btn-sm font-weight-bold text-nowrap">
                            <i class="fas fa-upload mr-1"></i> Perbaiki Berkas (Langkah 2)
                        </button>
                    @endif
                </div>
            </div>
        @endif

        <!-- Stepper -->
        <div class="card shadow-sm border-0 mb-4 overflow-hidden">
            <div class="card-body p-4">
                <div class="row position-relative px-lg-5">
                    <div class="step-line"></div>
                    <div class="step-line-progress" :style="'width: ' + progressWidth + '%'"></div>

                    <!-- Step 1 -->
                    <div class="col-4 text-center">
                        <button type="button" @click="goToStep(1)" class="step-item d-inline-flex flex-column align-items-center mx-auto"
                            :class="step >= 1 ? (step > 1 ? 'completed' : 'active') : ''">
                            <div class="step-circle mb-2">
                                <template x-if="step > 1"><i class="fas fa-check"></i></template>
                                <template x-if="step <= 1"><span>1</span></template>
                            </div>
                            <span class="small font-weight-bold text-uppercase d-none d-sm-block"
                                :class="step >= 1 ? 'text-dark' : 'text-muted'">Info Detail</span>
                        </button>
                    </div>

                    <!-- Step 2 -->
                    <div class="col-4 text-center">
                        <button type="button" @click="goToStep(2)" class="step-item d-inline-flex flex-column align-items-center mx-auto"
                            :class="step >= 2 ? (step > 2 ? 'completed' : 'active') : ''">
                            <div class="step-circle mb-2">
                                <template x-if="step > 2"><i class="fas fa-check"></i></template>
                                <template x-if="step <= 2"><span>2</span></template>
                            </div>
                            <span class="small font-weight-bold text-uppercase d-none d-sm-block"
                                :class="step >= 2 ? 'text-dark' : 'text-muted'">Upload Berkas</span>
                        </button>
                    </div>

                    <!-- Step 3 -->
                    <div class="col-4 text-center">
                        <button type="button" @click="goToStep(3)" class="step-item d-inline-flex flex-column align-items-center mx-auto"
                            :class="step >= 3 ? 'active' : ''">
                            <div class="step-circle mb-2">
                                <span>3</span>
                            </div>
                            <span class="small font-weight-bold text-uppercase d-none d-sm-block"
                                :class="step >= 3 ? 'text-dark' : 'text-muted'">Review &amp; Kirim</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Main Form Column -->
            <div class="col-lg-8">

                <!-- STEP 1: INFORMASI DETAIL -->
                <div x-show="step === 1" class="mb-4">
                    <div class="card card-outline card-primary shadow-sm">
                        <div class="card-header bg-white">
                            <h3 class="card-title font-weight-bold text-dark">
                                <i class="fas fa-edit text-primary mr-2"></i> Lengkapi Informasi Pengajuan
                            </h3>
                        </div>
                        <form id="form-data-perizinan"
                            action="{{ route('admin_lembaga.perizinan.update_data', $perizinan) }}" method="POST">
                            @csrf
                            <div class="card-body p-4">
                                <p class="text-muted small mb-4">Informasi di bawah ini akan digunakan sebagai data
                                    identitas pada sertifikat izin Anda.</p>

                                <div class="row">
                                    @if($perizinan->jenisPerizinan->form_config)
                                        @foreach($perizinan->jenisPerizinan->form_config as $field)
                                            @php
                                                $fName = $field['name'];
                                                $fType = $field['type'] ?? 'text';
                                                $fRequired = !empty($field['required']) && $field['required'] !== '0';
                                                $fHelp = trim((string) ($field['help_text'] ?? ''));
                                                $fValue = old('data.' . $fName, $perizinan->perizinan_data[$fName] ?? '');
                                            @endphp
                                            <div class="col-md-{{ $fType === 'textarea' ? '12' : '6' }} mb-3">
                                                <div class="form-group">
                                                    <label class="text-uppercase small font-weight-bold text-muted mb-2 tracking-wider">
                                                        {{ $field['label'] }}
                                                        @if($fRequired)
                                                            <span class="text-danger">*</span>
                                                        @else
                                                            <span class="text-muted font-weight-normal text-lowercase">(opsional)</span>
                                                        @endif
                                                    </label>
                                                    @if($fType === 'textarea')
                                                        <textarea name="data[{{ $fName }}]"
                                                            class="form-control form-control-lg font-weight-bold @error('data.' . $fName) is-invalid @enderror"
                                                            rows="3"
                                                            @if($fRequired) required @endif>{{ $fValue }}</textarea>
                                                    @else
                                                        <input type="{{ $fType }}" name="data[{{ $fName }}]"
                                                            value="{{ $fValue }}"
                                                            class="form-control form-control-lg font-weight-bold @error('data.' . $fName) is-invalid @enderror"
                                                            @if($fRequired) required @endif>
                                                    @endif
                                                    @error('data.' . $fName)
                                                        <span class="invalid-feedback">{{ $message }}</span>
                                                    @enderror
                                                    @if($fHelp !== '')
                                                        <small class="form-text text-muted mt-1">
                                                            <i class="fas fa-info-circle text-info mr-1"></i> {{ $fHelp }}
                                                        </small>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    @else
                                        <div class="col-12 text-center py-5">
                                            <i class="fas fa-info-circle text-muted fa-3x mb-3"></i>
                                            <p class="text-muted font-italic">Tidak ada data tambahan yang diperlukan untuk
                                                jenis izin ini. Anda dapat langsung melanjutkan ke unggah berkas.</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <div class="card-footer bg-light px-4 py-3 text-right">
                                <button type="button" @click="submitStep1()" :disabled="savingStep1"
                                    class="btn btn-primary px-5 py-2 font-weight-bold shadow-sm">
                                    <span x-show="!savingStep1">Simpan &amp; Lanjut <i class="fas fa-arrow-right ml-2"></i></span>
                                    <span x-show="savingStep1" x-cloak><i class="fas fa-spinner fa-spin mr-2"></i> Menyimpan...</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- STEP 2: UPLOAD BERKAS -->
                <div x-show="step === 2" class="mb-4" x-cloak>
                    <div class="card card-outline card-primary shadow-sm">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                            <h3 class="card-title font-weight-bold text-dark mb-0">
                                <i class="fas fa-cloud-upload-alt text-primary mr-2"></i> Unggah Dokumen Persyaratan
                            </h3>
                            <span class="badge badge-light border text-muted px-2 py-1 small">
                                Format: PDF, JPG, PNG &bull; Maks 5MB/file
                            </span>
                        </div>
                        <div class="card-body p-4">
                            <p class="text-muted small mb-4">Pastikan dokumen hasil scan jelas dan terbaca. Jika berkas ditandai <strong>Perlu Revisi</strong>, unggah file baru untuk menggantinya.</p>

                            <div class="list-group list-group-flush border-top border-bottom">
                                @forelse($syarats as $syarat)
                                    @php
                                        $dokumen = $uploadedDokumens->get($syarat->id);
                                        $docExt = $dokumen ? strtolower(pathinfo($dokumen->path ?? '', PATHINFO_EXTENSION)) : '';
                                        $isImageDoc = in_array($docExt, ['jpg', 'jpeg', 'png'], true);
                                        $docStatus = $dokumen?->verification_status ?? 'pending';
                                    @endphp
                                    <div class="list-group-item px-0 py-4 border-light">
                                        <div class="row align-items-start">
                                            <div class="col-md-8">
                                                <div class="d-flex align-items-center flex-wrap mb-1" style="gap: 6px;">
                                                    <h6 class="font-weight-bold mb-0">{{ $syarat->nama_dokumen }}</h6>
                                                    @if($syarat->is_required)
                                                        <span class="badge badge-danger text-uppercase px-2 py-1" style="font-size: 9px;">Wajib</span>
                                                    @else
                                                        <span class="badge badge-light border text-muted text-uppercase px-2 py-1" style="font-size: 9px;">Opsional</span>
                                                    @endif
                                                </div>
                                                <p class="text-muted small mb-3">
                                                    {{ $syarat->deskripsi ?? 'Silakan unggah dokumen yang sah untuk persyaratan ini.' }}
                                                </p>

                                                @if($dokumen)
                                                    <div class="d-flex align-items-center p-3 rounded bg-light border {{ $docStatus === 'revision' ? 'border-warning' : 'border-success' }}">
                                                        <div class="bg-white rounded p-2 mr-3 border shadow-sm">
                                                            <i class="fas {{ $isImageDoc ? 'fa-file-image text-info' : 'fa-file-pdf text-danger' }} fa-lg"></i>
                                                        </div>
                                                        <div class="flex-grow-1" style="min-width: 0;">
                                                            <span class="d-block font-weight-bold text-truncate small" title="{{ $dokumen->nama_file }}">{{ $dokumen->nama_file }}</span>
                                                            @if($docStatus === 'revision')
                                                                <span class="text-warning small font-weight-bold d-block">
                                                                    <i class="fas fa-exclamation-triangle mr-1"></i>
                                                                    Perlu Revisi{{ $dokumen->revision_note ? ': ' . $dokumen->revision_note : '' }}
                                                                </span>
                                                            @elseif($docStatus === 'approved')
                                                                <span class="text-success small font-weight-bold">
                                                                    <i class="fas fa-check-circle mr-1"></i> Terunggah (Sesuai)
                                                                </span>
                                                            @else
                                                                <span class="text-success small font-weight-bold">
                                                                    <i class="fas fa-check-circle mr-1"></i> Terunggah
                                                                </span>
                                                            @endif
                                                        </div>
                                                        <div class="ml-3 d-flex align-items-center" style="gap: 4px;">
                                                            <a href="{{ Storage::url($dokumen->path) }}" target="_blank" rel="noopener"
                                                                class="btn btn-sm btn-light border" title="Lihat Berkas">
                                                                <i class="fas fa-eye text-muted"></i>
                                                            </a>
                                                            <button type="button"
                                                                @click="deleteFile({{ $perizinan->id }}, {{ $dokumen->id }})"
                                                                class="btn btn-sm btn-light border" title="Hapus Berkas">
                                                                <i class="fas fa-trash-alt text-danger"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="col-md-4 text-md-right mt-3 mt-md-0">
                                                <input type="file" id="file-{{ $syarat->id }}" class="d-none"
                                                    accept=".pdf,.jpg,.jpeg,.png"
                                                    @change="uploadFile($event, {{ $syarat->id }})">
                                                <button type="button"
                                                    @click="document.getElementById('file-{{ $syarat->id }}').click()"
                                                    class="btn btn-sm font-weight-bold text-uppercase px-3 py-2 shadow-sm {{ $dokumen ? ($docStatus === 'revision' ? 'btn-warning text-dark' : 'btn-outline-secondary') : 'btn-primary' }}">
                                                    <i class="fas {{ $dokumen ? 'fa-sync-alt' : 'fa-upload' }} mr-2"></i>
                                                    {{ $dokumen ? ($docStatus === 'revision' ? 'Unggah Revisi' : 'Ganti') : 'Unggah' }}
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="py-5 text-center text-muted">
                                        <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                        <p class="mb-0">Tidak ada dokumen persyaratan khusus untuk layanan ini. Silakan lanjut ke Review &amp; Kirim.</p>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                        <div class="card-footer bg-light px-4 py-3 d-flex justify-content-between">
                            <button type="button" @click="goToStep(1)"
                                class="btn btn-outline-secondary font-weight-bold px-4">
                                <i class="fas fa-arrow-left mr-2"></i> Kembali
                            </button>
                            <button type="button" @click="validateStep2()"
                                class="btn btn-primary px-5 py-2 font-weight-bold shadow-sm">
                                Lanjut ke Review <i class="fas fa-arrow-right ml-2"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- STEP 3: REVIEW & SUBMIT -->
                <div x-show="step === 3" class="mb-4" x-cloak>
                    <div class="card card-outline card-success shadow-sm">
                        <div class="card-header bg-white">
                            <h3 class="card-title font-weight-bold text-dark">
                                <i class="fas fa-clipboard-check text-success mr-2"></i> Ringkasan &amp; Konfirmasi Pengajuan
                            </h3>
                        </div>
                        <div class="card-body p-4">
                            <p class="text-muted small mb-4">Pastikan seluruh data dan berkas yang Anda unggah sudah benar
                                dan sesuai dokumen asli sebelum dikirim ke Dinas Pendidikan.</p>

                            <!-- Summary Detail -->
                            @if($perizinan->jenisPerizinan->form_config && count($perizinan->jenisPerizinan->form_config) > 0)
                                <h6 class="text-uppercase small font-weight-bold text-muted mb-2">Ringkasan Informasi Pengajuan</h6>
                                <div class="card bg-light border shadow-none mb-4">
                                    <div class="card-body p-3">
                                        <div class="row">
                                            @foreach($perizinan->jenisPerizinan->form_config as $field)
                                                @php $summaryVal = $perizinan->perizinan_data[$field['name']] ?? null; @endphp
                                                <div class="col-md-6 mb-3">
                                                    <label class="text-uppercase small font-weight-bold text-muted mb-1">{{ $field['label'] }}</label>
                                                    <div class="font-weight-bold text-dark">
                                                        {{ ($summaryVal !== null && $summaryVal !== '') ? (is_array($summaryVal) ? implode(', ', $summaryVal) : $summaryVal) : '-' }}
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <!-- Document Status -->
                            <div class="mb-4">
                                <h6 class="text-uppercase small font-weight-bold text-muted mb-2">Ringkasan Dokumen</h6>
                                <div class="list-group list-group-sm rounded border">
                                    @forelse($syarats as $syarat)
                                        @php $dokumen = $uploadedDokumens->get($syarat->id); @endphp
                                        <div class="list-group-item d-flex align-items-center justify-content-between py-2">
                                            <div class="d-flex align-items-center">
                                                @if($dokumen)
                                                    <i class="fas fa-check-circle text-success mr-2"></i>
                                                @elseif($syarat->is_required)
                                                    <i class="fas fa-times-circle text-danger mr-2"></i>
                                                @else
                                                    <i class="fas fa-minus-circle text-muted mr-2"></i>
                                                @endif
                                                <span class="small font-weight-bold">{{ $syarat->nama_dokumen }}</span>
                                            </div>
                                            @if($dokumen)
                                                <span class="badge badge-light border text-success font-weight-bold text-uppercase" style="font-size: 9px;">Terlampir</span>
                                            @elseif($syarat->is_required)
                                                <span class="badge badge-danger font-weight-bold text-uppercase" style="font-size: 9px;">Wajib (Kosong)</span>
                                            @else
                                                <span class="badge badge-light border text-muted font-weight-bold text-uppercase" style="font-size: 9px;">Opsional</span>
                                            @endif
                                        </div>
                                    @empty
                                        <div class="list-group-item text-muted small font-italic py-2">Tidak ada dokumen persyaratan khusus.</div>
                                    @endforelse
                                </div>
                            </div>

                            <div class="alert alert-warning border shadow-none small d-flex align-items-start">
                                <i class="fas fa-exclamation-triangle mt-1 mr-3"></i>
                                <div>
                                    Dengan menekan tombol <strong>Ajukan Sekarang</strong>, data dan berkas akan dikirim ke tim
                                    verifikasi Dinas Pendidikan dan terkunci hingga proses verifikasi selesai atau ada permintaan perbaikan.
                                </div>
                            </div>
                        </div>
                        <div class="card-footer bg-light px-4 py-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center" style="gap: 10px;">
                            <button type="button" @click="goToStep(2)"
                                class="btn btn-outline-secondary font-weight-bold px-4">
                                <i class="fas fa-arrow-left mr-1"></i> Periksa Ulang Berkas
                            </button>
                            <form id="form-submit-final" action="{{ route('admin_lembaga.perizinan.submit', $perizinan) }}" method="POST"
                                @submit="handleFinalSubmit($event)">
                                @csrf
                                <button type="submit" id="btn-submit-final" :disabled="submittingFinal"
                                    class="btn btn-success btn-lg px-5 font-weight-bold shadow">
                                    <span x-show="!submittingFinal"><i class="fas fa-paper-plane mr-2"></i> AJUKAN SEKARANG</span>
                                    <span x-show="submittingFinal" x-cloak><i class="fas fa-spinner fa-spin mr-2"></i> Mengirim Pengajuan...</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar Components -->
            <div class="col-lg-4">
                <!-- Progress Circle Card -->
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white">
                        <h3 class="card-title font-weight-bold small text-uppercase tracking-wider">
                            <i class="fas fa-chart-pie text-primary mr-2"></i> Progres Berkas Wajib
                        </h3>
                    </div>
                    <div class="card-body p-4 text-center">
                        <div class="position-relative d-inline-block mb-3">
                            <div class="progress-circle" style="width: 120px; height: 120px;">
                                <svg viewBox="0 0 36 36" class="w-100 h-100 rotate-n90">
                                    <circle cx="18" cy="18" r="16" fill="none" class="stroke-light" stroke-width="3"></circle>
                                    <circle cx="18" cy="18" r="16" fill="none" class="stroke-primary" stroke-width="3"
                                        stroke-dasharray="100" stroke-dashoffset="{{ 100 - $percentage }}"
                                        style="transition: stroke-dashoffset 0.8s ease;"></circle>
                                </svg>
                                <div class="position-absolute w-100 h-100 d-flex align-items-center justify-content-center"
                                    style="top:0; left:0;">
                                    <span class="h4 font-weight-bold mb-0">{{ $percentage }}%</span>
                                </div>
                            </div>
                        </div>

                        <div class="row text-center mt-2">
                            <div class="col-6 border-right">
                                <div class="text-muted small text-uppercase font-weight-bold mb-1">Terunggah</div>
                                <div class="h6 font-weight-bold mb-0">{{ $uploadedRequiredCount }} / {{ $requiredCount }}</div>
                            </div>
                            <div class="col-6">
                                <div class="text-muted small text-uppercase font-weight-bold mb-1">Kekurangan</div>
                                <div class="h6 font-weight-bold {{ ($requiredCount - $uploadedRequiredCount) > 0 ? 'text-danger' : 'text-success' }} mb-0">
                                    {{ max(0, $requiredCount - $uploadedRequiredCount) }} Berkas
                                </div>
                            </div>
                        </div>

                        @if($revisionCount > 0)
                            <div class="alert alert-warning py-2 px-3 small mt-3 mb-0">
                                <i class="fas fa-exclamation-circle mr-1"></i> <strong>{{ $revisionCount }} berkas</strong> perlu direvisi ulang.
                            </div>
                        @endif

                        <hr class="my-4">

                        <button type="button" @click="toggleChat()"
                            class="btn btn-info btn-block py-2 font-weight-bold shadow-sm">
                            <div class="d-flex align-items-center justify-content-between">
                                <span><i class="fas fa-comments mr-2"></i> BUKA DISKUSI</span>
                                @if($perizinan->discussions->count() > 0)
                                    <span class="badge badge-light text-info">{{ $perizinan->discussions->count() }}</span>
                                @else
                                    <i class="fas fa-chevron-right small"></i>
                                @endif
                            </div>
                        </button>
                    </div>
                </div>

                <!-- Guidelines Card -->
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white border-bottom-0 pb-0">
                        <h3 class="card-title font-weight-bold small text-uppercase">Tips Pengajuan</h3>
                    </div>
                    <div class="card-body p-4 pt-2">
                        <ul class="list-unstyled small mb-0">
                            <li class="d-flex align-items-start border-bottom pb-2 mb-2">
                                <i class="fas fa-lightbulb text-warning mr-3 mt-1"></i>
                                <span>Gunakan file PDF hasil scan asli yang jelas terbaca (maksimal 5MB per file).</span>
                            </li>
                            <li class="d-flex align-items-start">
                                <i class="fas fa-file-contract text-info mr-3 mt-1"></i>
                                <span>Jika satu persyaratan terdiri dari beberapa halaman, gabungkan menjadi 1 file PDF.</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Floating Chat Panel -->
        <div id="chat-panel" class="card direct-chat direct-chat-primary h-100 rounded-0 border-0">
            <div class="card-header rounded-0 bg-primary d-flex align-items-center py-3">
                <h3 class="card-title font-weight-bold text-white"><i class="fas fa-comments mr-2"></i> Pusat Diskusi</h3>
                <div class="card-tools ml-auto">
                    <button type="button" class="btn btn-tool text-white" @click="toggleChat()">
                        <i class="fas fa-times fa-lg"></i>
                    </button>
                </div>
            </div>
            <div class="card-body bg-light p-0">
                <div class="direct-chat-messages h-100 p-4" id="chat-box" style="height: calc(100vh - 150px) !important;">
                    @forelse($perizinan->discussions as $chat)
                        <div class="direct-chat-msg {{ $chat->user_id == Auth::id() ? 'right' : '' }} mb-4">
                            <div class="direct-chat-infos clearfix mb-1">
                                <span class="direct-chat-name {{ $chat->user_id == Auth::id() ? 'float-right' : 'float-left' }} font-weight-bold small text-uppercase">
                                    {{ $chat->user?->name ?? 'Pengguna' }}
                                </span>
                                <span class="direct-chat-timestamp {{ $chat->user_id == Auth::id() ? 'float-left' : 'float-right' }} small">
                                    {{ $chat->created_at?->format('H:i, d M') ?? '-' }}
                                </span>
                            </div>
                            <div class="direct-chat-text shadow-sm border-0 py-2 px-3 {{ $chat->user_id == Auth::id() ? 'bg-primary text-white' : 'bg-white text-dark' }}"
                                style="border-radius: 12px; font-size: 13px;">
                                {{ $chat->message }}
                            </div>
                        </div>
                    @empty
                        <div class="h-100 d-flex flex-column align-items-center justify-content-center opacity-25 font-italic py-5">
                            <i class="fas fa-comment-dots fa-4x mb-3"></i>
                            <p class="font-weight-bold h5">Belum ada diskusi.</p>
                            <p class="small">Tanyakan kendala pengajuan Anda di sini.</p>
                        </div>
                    @endforelse
                </div>
            </div>
            <div class="card-footer bg-white border-top p-4">
                <form action="{{ route('admin_lembaga.perizinan.discussion.store', $perizinan) }}" method="POST">
                    @csrf
                    <div class="input-group">
                        <input type="text" name="message" placeholder="Tanyakan kendala Anda..."
                            class="form-control border-light bg-light" required>
                        <div class="input-group-append">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="fas fa-paper-plane px-1"></i>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <script>
        function wizard(initialStep) {
            const editBaseUrl = @json(route('admin_lembaga.perizinan.edit', $perizinan));
            const uploadUrl = @json(route('admin_lembaga.perizinan.upload_dokumen', $perizinan));
            const csrfToken = @json(csrf_token());
            const requiredDocCount = {{ (int) $requiredCount }};
            const uploadedRequiredDocCount = {{ (int) $uploadedRequiredCount }};
            const revisionDocCount = {{ (int) $revisionCount }};

            return {
                step: initialStep,
                progressWidth: 0,
                savingStep1: false,
                submittingFinal: false,

                init() {
                    this.updateProgress();
                    const chatBox = document.getElementById('chat-box');
                    if (chatBox) {
                        chatBox.scrollTop = chatBox.scrollHeight;
                    }
                },

                goToStep(n) {
                    if (n === this.step) {
                        return;
                    }
                    if (n < this.step) {
                        this.step = n;
                        this.updateProgress();
                        this.syncUrlStep(n);
                        return;
                    }
                    if (n === 2) {
                        // Jika dari Step 1, simpan & validasi Step 1 terlebih dahulu agar ketikan tidak hilang
                        if (this.step === 1) {
                            this.submitStep1();
                            return;
                        }
                        this.step = 2;
                        this.updateProgress();
                        this.syncUrlStep(2);
                        return;
                    }
                    if (n === 3) {
                        if (this.step === 1) {
                            this.submitStep1();
                            return;
                        }
                        this.validateStep2();
                    }
                },

                syncUrlStep(n) {
                    const url = new URL(window.location);
                    url.searchParams.set('step', n);
                    window.history.pushState({}, '', url);
                },

                updateProgress() {
                    // Garis latar dari 16% sampai 84% (lebar total 68%)
                    this.progressWidth = ((this.step - 1) / 2) * 68;
                },

                submitStep1() {
                    const form = document.getElementById('form-data-perizinan');
                    if (form && !form.reportValidity()) {
                        return;
                    }
                    this.savingStep1 = true;
                    const formData = new FormData(form);

                    fetch(form.action, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    }).then(async res => {
                        if (!res.ok) {
                            let errMsg = 'Gagal menyimpan informasi pengajuan. Periksa kembali isian Anda.';
                            try {
                                const data = await res.json();
                                if (data?.errors) {
                                    errMsg = Object.values(data.errors).flat().join('\n');
                                } else if (data?.message) {
                                    errMsg = data.message;
                                }
                            } catch (e) {}
                            alert(errMsg);
                            this.savingStep1 = false;
                            return;
                        }
                        window.location.href = `${editBaseUrl}?step=2`;
                    }).catch(() => {
                        alert('Gagal menghubungi server. Silakan coba lagi.');
                        this.savingStep1 = false;
                    });
                },

                validateStep2() {
                    if (uploadedRequiredDocCount < requiredDocCount) {
                        alert('Perhatian: Masih ada berkas wajib yang belum diunggah. Silakan lengkapi terlebih dahulu.');
                        return;
                    }
                    if (revisionDocCount > 0) {
                        alert('Perhatian: Masih ada berkas bertanda "Perlu Revisi" yang belum diganti. Silakan unggah ulang berkas tersebut.');
                        return;
                    }
                    this.step = 3;
                    this.updateProgress();
                    this.syncUrlStep(3);
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                },

                uploadFile(event, syaratId) {
                    const file = event.target.files[0];
                    if (!file) return;

                    const maxBytes = 5 * 1024 * 1024;
                    if (file.size > maxBytes) {
                        alert('Ukuran file melebihi batas maksimal 5MB. Silakan kompres file terlebih dahulu.');
                        event.target.value = '';
                        return;
                    }

                    const allowedExt = ['pdf', 'jpg', 'jpeg', 'png'];
                    const ext = (file.name.split('.').pop() || '').toLowerCase();
                    if (!allowedExt.includes(ext)) {
                        alert('Format file tidak didukung. Harap unggah file PDF, JPG, JPEG, atau PNG.');
                        event.target.value = '';
                        return;
                    }

                    const formData = new FormData();
                    formData.append('file', file);
                    formData.append('syarat_id', syaratId);
                    formData.append('_token', csrfToken);

                    const btn = event.target.nextElementSibling;
                    const originalContent = btn.innerHTML;
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Mengunggah...';

                    fetch(uploadUrl, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    })
                        .then(async res => {
                            let data = null;
                            try {
                                data = await res.json();
                            } catch (e) {}

                            if (!res.ok) {
                                let msg = data?.message || 'Gagal mengunggah file.';
                                if (data?.errors) {
                                    msg = Object.values(data.errors).flat().join('\n');
                                }
                                throw new Error(msg);
                            }
                            return data;
                        })
                        .then(data => {
                            if (data && data.success) {
                                window.location.href = `${editBaseUrl}?step=2`;
                            } else {
                                alert(data?.message || 'Gagal mengunggah file.');
                                btn.disabled = false;
                                btn.innerHTML = originalContent;
                                event.target.value = '';
                            }
                        })
                        .catch(err => {
                            alert('Error: ' + (err.message || 'Gagal mengunggah file.'));
                            btn.disabled = false;
                            btn.innerHTML = originalContent;
                            event.target.value = '';
                        });
                },

                deleteFile(pId, dId) {
                    if (!confirm('Hapus dokumen ini?')) return;

                    fetch(`/admin-lembaga/perizinan/${pId}/dokumen/${dId}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    })
                        .then(async res => {
                            if (res.ok) {
                                window.location.href = `${editBaseUrl}?step=2`;
                            } else {
                                let msg = 'Gagal menghapus dokumen.';
                                try {
                                    const data = await res.json();
                                    if (data?.message) msg = data.message;
                                } catch (e) {}
                                alert(msg);
                            }
                        })
                        .catch(() => {
                            alert('Gagal menghubungi server saat menghapus dokumen.');
                        });
                },

                handleFinalSubmit(event) {
                    if (this.submittingFinal) {
                        event.preventDefault();
                        return;
                    }
                    if (!confirm('Yakin ingin mengirim pengajuan ini ke Dinas Pendidikan untuk diverifikasi?')) {
                        event.preventDefault();
                        return;
                    }
                    this.submittingFinal = true;
                },

                toggleChat() {
                    const panel = document.getElementById('chat-panel');
                    if (panel) {
                        panel.classList.toggle('open');
                    }
                }
            };
        }
    </script>
@endpush
