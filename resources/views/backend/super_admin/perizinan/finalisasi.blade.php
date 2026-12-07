@extends('layouts.backend')

@section('title', 'Finalisasi Sertifikat')

@php
    // Prioritaskan jenis perizinan, jika kosong baru ambil dari preset (default F4)
    $paperSize = strtoupper($perizinan->jenisPerizinan->paper_size ?: ($activePreset->paper_size ?? 'F4'));
    $orientation = strtolower($perizinan->jenisPerizinan->orientation ?: ($activePreset->orientation ?? 'portrait'));
    
    $width = '210mm';
    $height = '297mm';
    $isF4 = $paperSize === 'F4';
    
    if ($isF4) {
        $width = '215mm';
        $height = '330mm';
    }
    
    if ($orientation === 'landscape') {
        $temp = $width;
        $width = $height;
        $height = $temp;
    }

    // MENGAMBIL PADDING (SAFE AREA) DARI PRESET AGAR PREVIEW IDENTIK DENGAN PDF
    if ($activePreset) {
        $mt = $activePreset->margin_top ?? 2.5;
        $mr = $activePreset->margin_right ?? 3.0;
        $mb = $activePreset->margin_bottom ?? 2.0;
        $ml = $activePreset->margin_left ?? 3.0;
        $padding = "{$mt}cm {$mr}cm {$mb}cm {$ml}cm";
    } else {
        $padding = "2.5cm 3cm 2cm 3cm";
    }
@endphp

@push('styles')
    <style>
        .finalisasi-wrapper {
            display: flex;
            flex-direction: row;
            height: calc(100vh - 57px - 57px);
            overflow: hidden;
        }

        .left-panel {
            width: 400px;
            overflow-y: auto;
            background: #fff;
            border-right: 1px solid #dee2e6;
            padding: 24px;
            z-index: 10;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.05);
        }

        .right-panel {
            flex: 1;
            overflow-y: auto;
            background: #f4f6f9;
            display: flex;
            flex-direction: column;
        }

        .preview-container {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 50px;
            background-color: #e9ecef;
            background-image: radial-gradient(#dee2e6 1px, transparent 1px);
            background-size: 20px 20px;
            overflow: auto;
        }

        #draft-preview-iframe {
            background: white;
            width: {{ $width }};
            height: {{ $height }};
            border: none;
            box-shadow: 0 1rem 3rem rgba(0, 0, 0, 0.175);
            transform-origin: top center;
            transition: transform 0.3s ease;
            position: relative;
            margin: 0 auto;
            display: block;
        }

        @media (max-width: 991.98px) {
            .finalisasi-wrapper {
                flex-direction: column;
                height: auto;
                overflow: visible;
            }
            .left-panel {
                width: 100%;
                border-right: none;
                border-bottom: 1px solid #dee2e6;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $isImmutable = in_array($perizinan->status, [
            \App\Enums\PerizinanStatus::SIAP_DIAMBIL->value,
            \App\Enums\PerizinanStatus::SELESAI->value,
        ], true);
        $canCancelApproval = $perizinan->status === \App\Enums\PerizinanStatus::DISETUJUI->value;
    @endphp
    <form id="penerbitan-form" action="{{ route('super_admin.perizinan.release', $perizinan) }}" method="POST"
        enctype="multipart/form-data">
        @csrf
        <div class="finalisasi-wrapper">
            <div class="left-panel">
                <div class="mb-4">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb p-0 bg-transparent mb-2">
                            <li class="breadcrumb-item small"><a href="{{ route('super_admin.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item small"><a href="{{ route('super_admin.perizinan.index') }}">Antrian</a></li>
                            <li class="breadcrumb-item active small" aria-current="page">Finalisasi</li>
                        </ol>
                    </nav>
                    <h4 class="font-weight-bold mb-1">Review &amp; Finalisasi</h4>
                    <p class="text-muted small mb-0">Verifikasi data dan terbitkan sertifikat resmi.</p>
                </div>

                @if($errors->any())
                    <div class="alert alert-danger small shadow-sm mb-3">
                        <strong>Gagal memproses:</strong>
                        <ul class="mb-0 pl-3 mt-1">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if($isImmutable)
                    <div class="alert alert-info border-info small shadow-sm mb-4">
                        <div class="font-weight-bold mb-1">
                            <i class="fas fa-lock mr-1"></i> Sertifikat Sudah Diterbitkan (Terkunci / Immutable)
                        </div>
                        <p class="mb-0">
                            SK ini sudah dirilis resmi dengan PDF permanen &amp; QR verifikasi publik, sehingga isi SK tidak dapat diubah lagi. Anda tetap dapat mengelola/mengganti arsip berkas pendukung melalui halaman Detail Verifikasi.
                        </p>
                    </div>
                @endif

                <div class="card card-sm mb-4 shadow-sm border">
                    <div class="card-header bg-light py-2 px-3">
                        <h3 class="card-title text-uppercase font-weight-bold small mb-0">Informasi Pemohon</h3>
                    </div>
                    <div class="card-body p-3">
                        <table class="table table-sm table-borderless mb-0 small">
                            <tr>
                                <td class="text-muted py-1" width="100">Pemohon</td>
                                <td class="font-weight-bold py-1">{{ $perizinan->lembaga->nama_lembaga }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted py-1">Jenis Izin</td>
                                <td class="font-weight-bold py-1">{{ $perizinan->jenisPerizinan->nama }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted py-1">ID Req</td>
                                <td class="py-1"><span class="badge badge-light font-family-mono">#{{ $perizinan->id }}</span></td>
                            </tr>
                        </table>
                    </div>
                </div>

                @if($perizinan->catatan_verifikator)
                    <div class="card card-sm mb-4 shadow-sm border border-warning">
                        <div class="card-header bg-warning py-2 px-3">
                            <h3 class="card-title text-uppercase font-weight-bold small mb-0 text-dark">Catatan Verifikasi</h3>
                        </div>
                        <div class="card-body p-3 bg-light">
                            <p class="small mb-0 font-italic text-dark">"{{ $perizinan->catatan_verifikator }}"</p>
                        </div>
                    </div>
                @endif

                @if($perizinan->jenisPerizinan->form_config && count($perizinan->jenisPerizinan->form_config) > 0)
                    <div class="card card-sm mb-4 shadow-sm border border-info">
                        <div class="card-header bg-info text-white py-2 px-3 d-flex justify-content-between align-items-center">
                            <h3 class="card-title text-uppercase font-weight-bold small mb-0">Lengkapi Data Izin</h3>
                            <i class="fas fa-edit"></i>
                        </div>
                        <div class="card-body p-3 bg-light">
                            <p class="small text-muted mb-3">Periksa dan lengkapi data yang masih kosong sebelum dicetak (Spt: Nomor SK Lama, dll).</p>
                            
                            @foreach($perizinan->jenisPerizinan->form_config as $field)
                                @php
                                    $fieldName = $field['name'];
                                    $fieldLabel = $field['label'];
                                    $fieldType = $field['type'] ?? 'text';
                                    $fieldHelp = trim((string) ($field['help_text'] ?? ''));
                                    $currentValue = $perizinan->perizinan_data[$fieldName] ?? '';
                                    if(is_array($currentValue)) {
                                        $currentValue = implode(', ', $currentValue);
                                    }
                                @endphp
                                <div class="form-group mb-2">
                                    <label class="font-weight-bold small text-dark mb-1">{{ $fieldLabel }}</label>
                                    @if($fieldType == 'textarea')
                                        <textarea name="perizinan_data[{{ $fieldName }}]" class="form-control form-control-sm border" rows="2" {{ $isImmutable ? 'readonly' : '' }}>{{ old('perizinan_data.' . $fieldName, $currentValue) }}</textarea>
                                    @else
                                        <input type="{{ in_array($fieldType, ['text', 'number', 'date'], true) ? $fieldType : 'text' }}" name="perizinan_data[{{ $fieldName }}]" class="form-control form-control-sm border" value="{{ old('perizinan_data.' . $fieldName, $currentValue) }}" placeholder="Isi {{ strtolower($fieldLabel) }}..." {{ $isImmutable ? 'readonly' : '' }}>
                                    @endif
                                    @if($fieldHelp !== '')
                                        <small class="form-text text-muted" style="font-size: 11px;">
                                            <i class="fas fa-info-circle text-info mr-1"></i> {{ $fieldHelp }}
                                        </small>
                                    @endif
                                </div>
                            @endforeach
                            <small class="text-danger mt-2 d-block">* Mengubah data di sini akan memperbarui teks di dalam sertifikat secara permanen.</small>
                        </div>
                    </div>
                @endif
                <div class="form-group mb-4">
                    <label class="font-weight-bold small text-muted text-uppercase mb-2">
                        Nomor Registrasi SK <span class="text-danger">*</span>
                    </label>
                    <div class="input-group shadow-sm">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-white border-right-0"><i class="fas fa-tag text-muted"></i></span>
                        </div>
                        <input type="text" id="nomor_surat" name="nomor_surat"
                            class="form-control border-left-0 font-weight-bold"
                            value="{{ old('nomor_surat', $perizinan->nomor_surat ?? $perizinan->nomor_surat_auto) }}"
                            placeholder="Ex: 503/001/IUMK/2023" required onkeyup="updatePreview()" {{ $isImmutable ? 'readonly' : '' }}>
                    </div>
                    <small class="form-text text-muted mt-2">Nomor ini akan dicetak pada header sertifikat.</small>
                </div>

                <div class="row">
                    <div class="col-6">
                        <div class="form-group mb-4">
                            <label class="font-weight-bold small text-muted text-uppercase mb-2">Tanggal Terbit</label>
                            <input type="date" id="tanggal_terbit" name="tanggal_terbit" class="form-control"
                                value="{{ old('tanggal_terbit', $perizinan->tanggal_terbit ? $perizinan->tanggal_terbit->format('Y-m-d') : date('Y-m-d')) }}"
                                onchange="updatePreview()">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group mb-4">
                            <label class="font-weight-bold small text-muted text-uppercase mb-2">Masa Berlaku</label>
                            <select id="masa_berlaku" name="masa_berlaku" class="form-control custom-select"
                                onchange="updatePreview()">
                                @php 
                                    $defaultMasa = ($perizinan->jenisPerizinan->masa_berlaku_nilai ?? 2) . ' ' . ($perizinan->jenisPerizinan->masa_berlaku_unit ?? 'Tahun');
                                @endphp
                                <option value="{{ $defaultMasa }}" selected>{{ $defaultMasa }} (Default)</option>
                                <option value="5 Tahun">5 Tahun</option>
                                <option value="Selamanya">Selamanya</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-group mb-4">
                    <label class="font-weight-bold small text-muted text-uppercase mb-2">Pejabat Penandatangan</label>
                    <div class="input-group shadow-sm">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-white border-right-0"><i class="fas fa-pen-nib text-muted"></i></span>
                        </div>
                        <select class="form-control border-left-0 custom-select" id="penandatangan" name="penandatangan_id" onchange="updateSigner(this)">
                            <option value="{{ Auth::user()->dinas_id }}" 
                                    data-nama="{{ Auth::user()->dinas->pimpinan_nama }}"
                                    data-jabatan="{{ Auth::user()->dinas->pimpinan_jabatan }}"
                                    data-nip="{{ Auth::user()->dinas->pimpinan_nip }}"
                                    data-pangkat="{{ Auth::user()->dinas->pimpinan_pangkat }}">
                                {{ Auth::user()->dinas->pimpinan_nama }} ({{ Auth::user()->dinas->pimpinan_jabatan }})
                            </option>
                        </select>
                    </div>
                    <input type="hidden" name="pimpinan_nama" id="pimpinan_nama" value="{{ old('pimpinan_nama', $perizinan->pimpinan_nama ?? Auth::user()->dinas->pimpinan_nama) }}">
                    <input type="hidden" name="pimpinan_jabatan" id="pimpinan_jabatan" value="{{ old('pimpinan_jabatan', $perizinan->pimpinan_jabatan ?? Auth::user()->dinas->pimpinan_jabatan) }}">
                    <input type="hidden" name="pimpinan_nip" id="pimpinan_nip" value="{{ old('pimpinan_nip', $perizinan->pimpinan_nip ?? Auth::user()->dinas->pimpinan_nip) }}">
                    <input type="hidden" name="pimpinan_pangkat" id="pimpinan_pangkat" value="{{ old('pimpinan_pangkat', $perizinan->pimpinan_pangkat ?? Auth::user()->dinas->pimpinan_pangkat) }}">
                </div>

                <div class="card mb-4 bg-light shadow-none border">
                    <div class="card-body p-3">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="generate_qr" name="generate_qr" value="1" checked>
                            <label class="custom-control-label font-weight-bold" for="generate_qr">Generate QR Code Validasi</label>
                            <small class="d-block text-muted">Menambahkan QR Code untuk verifikasi keaslian dokumen secara digital.</small>
                        </div>
                    </div>
                </div>

                <div class="sticky-bottom mt-auto pt-4 bg-white">
                    @if($isImmutable)
                        <a href="{{ route('super_admin.penerbitan.pusat_cetak', ['search' => $perizinan->nomor_surat ?: $perizinan->id]) }}"
                            class="btn btn-success btn-lg btn-block shadow-sm font-weight-bold mb-2">
                            <i class="fas fa-print mr-2"></i> Buka di Pusat Cetak
                        </a>
                        <a href="{{ route('super_admin.perizinan.show', $perizinan) }}"
                            class="btn btn-outline-primary btn-block font-weight-bold mb-2">
                            <i class="fas fa-folder-open mr-2"></i> Detail &amp; Revisi Berkas
                        </a>
                    @else
                        <button type="submit" class="btn btn-primary btn-lg btn-block shadow-lg font-weight-bold mb-2">
                            <i class="fas fa-file-export mr-2"></i> Konfirmasi &amp; Terbitkan
                        </button>

                        @if($canCancelApproval)
                            <button type="button" class="btn btn-outline-warning text-dark btn-block font-weight-bold mb-2"
                                data-toggle="modal" data-target="#modalCancelApprovalFinalisasi">
                                <i class="fas fa-undo-alt mr-1"></i> Batalkan Persetujuan / Minta Perbaikan
                            </button>
                        @endif
                    @endif

                    <div class="row">
                        <div class="col-12">
                            <a href="{{ route('super_admin.perizinan.show', $perizinan) }}" class="btn btn-outline-secondary btn-block">
                                Kembali ke Detail Verifikasi
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="right-panel">
                <div class="bg-white border-bottom py-2 px-4 d-flex justify-content-between align-items-center shadow-sm" style="z-index: 5;">
                    <div class="text-muted font-weight-bold small">
                        <i class="fas fa-eye text-primary mr-2"></i> LIVE PREVIEW: {{ $paperSize }} {{ strtoupper($orientation) }}
                    </div>
                    <div class="btn-group">
                        <button type="button" class="btn btn-light btn-sm border" onclick="zoomPreview(-0.1)"><i class="fas fa-minus"></i></button>
                        <span class="btn btn-light btn-sm border-top border-bottom px-4 font-weight-bold" id="zoom-level">85%</span>
                        <button type="button" class="btn btn-light btn-sm border" onclick="zoomPreview(0.1)"><i class="fas fa-plus"></i></button>
                    </div>
                </div>

                <div class="preview-container">
                    <iframe id="draft-preview-iframe" style="transform: scale(0.85);"></iframe>
                </div>
            </div>
        </div>
    </form>

    @if($canCancelApproval)
        <div class="modal fade" id="modalCancelApprovalFinalisasi" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content shadow-lg border-0" style="border-radius: 15px;">
                    <div class="modal-header bg-warning py-3">
                        <h5 class="modal-title font-weight-bold text-dark">
                            <i class="fas fa-undo-alt mr-2"></i> Batalkan Persetujuan / Minta Perbaikan
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form action="{{ route('super_admin.perizinan.cancel_approval', $perizinan) }}" method="POST">
                        @csrf
                        <div class="modal-body p-4">
                            <div class="alert alert-light border small mb-3">
                                <i class="fas fa-info-circle text-info mr-1"></i>
                                Nomor surat sementara
                                @if($perizinan->nomor_surat)
                                    (<strong>{{ $perizinan->nomor_surat }}</strong>)
                                @endif
                                akan dibatalkan secara otomatis dan tercatat pada riwayat log. Lembaga tidak perlu membuat pengajuan baru.
                            </div>

                            <div class="form-group">
                                <label class="font-weight-bold text-muted small text-uppercase mb-2 d-block">Tujuan Status Setelah Dibatalkan</label>
                                <div class="custom-control custom-radio mb-2">
                                    <input type="radio" id="finCancelPerbaikan" name="target_status" value="perbaikan" class="custom-control-input" checked>
                                    <label class="custom-control-label font-weight-bold text-dark" for="finCancelPerbaikan">
                                        Kembalikan ke Lembaga untuk Perbaikan (Perbaikan)
                                        <small class="d-block text-muted font-weight-normal">Akses edit lembaga langsung terbuka kembali untuk memperbaiki data/berkas lalu mengirim ulang.</small>
                                    </label>
                                </div>
                                <div class="custom-control custom-radio">
                                    <input type="radio" id="finCancelDiajukan" name="target_status" value="diajukan" class="custom-control-input">
                                    <label class="custom-control-label font-weight-bold text-dark" for="finCancelDiajukan">
                                        Kembalikan ke Antrian Verifikasi (Diajukan)
                                        <small class="d-block text-muted font-weight-normal">Gunakan bila petugas salah klik Setujui dan masih ingin meninjau ulang berkas.</small>
                                    </label>
                                </div>
                            </div>

                            <div class="form-group mb-0">
                                <label class="font-weight-bold text-muted small text-uppercase mb-2">Alasan Pembatalan / Catatan Perbaikan <span class="text-danger">*</span></label>
                                <textarea name="catatan" class="form-control bg-light" rows="4" required placeholder="Contoh: Berkas akta notaris belum lengkap, mohon unggah ulang..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer bg-light px-4 border-0 py-3">
                            <button type="button" class="btn btn-light text-muted font-weight-bold px-4 border" data-dismiss="modal">Tutup</button>
                            <button type="submit" class="btn btn-warning text-dark px-4 font-weight-bold shadow-sm">Ya, Batalkan &amp; Kembalikan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        let currentZoom = 0.85;

        window.addEventListener('load', () => {
            const iframe = document.getElementById('draft-preview-iframe');
            iframe.style.transform = `scale(${currentZoom})`;

            iframe.srcdoc = `
                <div style="display:flex; justify-content:center; align-items:center; height:100vh; font-family:sans-serif; color:#666;">
                    <p>Memuat pratinjau dokumen...</p>
                </div>
            `;
            
            fetch("{{ route('super_admin.penerbitan.preview', $perizinan) }}")
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        iframe.srcdoc = data.html;
                    } else {
                        iframe.srcdoc = `<p style="color:red; text-align:center; margin-top:20px;">Gagal memuat pratinjau.</p>`;
                    }
                })
                .catch(err => {
                    iframe.srcdoc = `<p style="color:red; text-align:center; margin-top:20px;">Error: ${err.message}</p>`;
                });

            if (window.innerWidth < 1024) {
                 zoomPreview(-0.25);
            }
        });

        function zoomPreview(delta) {
            currentZoom = Math.min(Math.max(currentZoom + delta, 0.4), 1.5);
            const iframe = document.getElementById('draft-preview-iframe');
            iframe.style.transform = `scale(${currentZoom})`;
            document.getElementById('zoom-level').innerText = `${Math.round(currentZoom * 100)}%`;
        }

        function updateSigner(select) {
            const option = select.options[select.selectedIndex];
            document.getElementById('pimpinan_nama').value = option.dataset.nama || '';
            document.getElementById('pimpinan_jabatan').value = option.dataset.jabatan || '';
            document.getElementById('pimpinan_nip').value = option.dataset.nip || '';
            document.getElementById('pimpinan_pangkat').value = option.dataset.pangkat || '';
        }

        function updatePreview() {
            // Karena perubahan input di sisi kiri baru akan merender PDF setelah disubmit ke Controller,
            // Maka live preview tidak berubah seketika di Javascript. 
            // Admin bisa melihat hasil fix-nya setelah menekan "Terbitkan" dan melihat file PDF-nya.
        }
    </script>
@endpush