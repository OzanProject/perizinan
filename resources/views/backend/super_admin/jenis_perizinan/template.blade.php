@extends('layouts.backend')

@section('title', 'Editor Template Sertifikat')
@section('breadcrumb', 'Desain Template')

@section('content')
  @push('styles')
    <link rel="stylesheet" href="{{ asset('css/template-editor.css') }}?v={{ filemtime(public_path('css/template-editor.css')) }}">
  @endpush

  @php
    $hasPresetFormErrors = $errors->preset->any() || session()->has('preset_error');
    $useMainOldInput = !$hasPresetFormErrors && ($errors->default->any() || session()->has('error'));

    $selectedPaper = strtoupper($useMainOldInput ? old('paper_size', $jenisPerizinan->paper_size ?? $activePreset->paper_size ?? 'F4') : ($jenisPerizinan->paper_size ?? $activePreset->paper_size ?? 'F4'));
    $selectedOrient = strtolower($useMainOldInput ? old('orientation', $jenisPerizinan->orientation ?? $activePreset->orientation ?? 'portrait') : ($jenisPerizinan->orientation ?? $activePreset->orientation ?? 'portrait'));
    $selectedUseBorder = ($useMainOldInput ? old('use_border', $jenisPerizinan->use_border ? '1' : '0') : ($jenisPerizinan->use_border ? '1' : '0')) == '1';
    $selectedUseWatermark = ($useMainOldInput ? old('use_watermark', $jenisPerizinan->use_watermark ? '1' : '0') : ($jenisPerizinan->use_watermark ? '1' : '0')) == '1';
    $selectedBorderType = $useMainOldInput ? old('border_type', $jenisPerizinan->border_type) : $jenisPerizinan->border_type;
    $initialHtml = $useMainOldInput ? old('template_html', $jenisPerizinan->template_html) : $jenisPerizinan->template_html;

    $openPresetUpload = $hasPresetFormErrors || (bool) session('open_preset_upload', false);
    $openPresetModal = $openPresetUpload || (bool) session('open_preset_modal', false);
    $createdPresetKey = session('created_preset_key');
  @endphp

  <div class="container-fluid text-dark">

    <div class="row mb-3 align-items-center">
      <div class="col-sm-7 text-center text-sm-left">
        <h3 class="m-0 font-weight-bold text-dark"><i class="fas fa-file-word text-primary mr-2"></i> Editor Dokumen Sertifikat</h3>
        <p class="text-muted small mt-1 mb-0">Desain Template: <strong>{{ $jenisPerizinan->nama }}</strong></p>
      </div>
      <div class="col-sm-5 text-center text-sm-right mt-2 mt-sm-0">
        <a href="{{ route('super_admin.jenis_perizinan.index') }}" class="btn btn-light border btn-sm shadow-sm font-weight-bold">
          <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar
        </a>
        <a href="{{ route('super_admin.jenis_perizinan.form', $jenisPerizinan) }}" class="btn btn-outline-dark btn-sm shadow-sm font-weight-bold ml-1">
          <i class="fab fa-wpforms mr-1"></i> Form Dinamis
        </a>
      </div>
    </div>

    @if(session('success'))
      <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
        <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
    @endif

    @if(session('error'))
      <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
        <i class="fas fa-exclamation-triangle mr-2"></i> {{ session('error') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
    @endif

    @if($errors->default->any())
      <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
        <strong>Gagal menyimpan template:</strong>
        <ul class="mb-0 mt-1 pl-3">
          @foreach($errors->default->all() as $err)
            <li>{{ $err }}</li>
          @endforeach
        </ul>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
    @endif

    <div id="tinymce-load-warning" class="alert alert-warning d-none shadow-sm">
      <i class="fas fa-wifi mr-2"></i> Editor TinyMCE CDN tidak termuat. Anda masih dapat mengedit teks HTML langsung atau muat ulang halaman saat koneksi stabil.
    </div>

    <div class="card card-outline card-primary shadow-sm border-0">

      <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
        <div id="toolbar-container" class="mb-1 mb-md-0 flex-grow-1" style="min-height: 40px; overflow-x: auto;">
        </div>

        <div class="d-flex align-items-center ml-auto flex-wrap" style="gap: 6px;">

          <div class="custom-control custom-switch custom-switch-off-light custom-switch-on-success mr-2"
            title="{{ $watermarkEnabled ? 'Tampilkan logo watermark di tengah PDF' : 'Watermark dinonaktifkan secara global di Pengaturan Dinas' }}">
            <input type="checkbox" class="custom-control-input" id="use-watermark-checkbox" {{ $selectedUseWatermark ? 'checked' : '' }}>
            <label class="custom-control-label font-weight-bold text-dark small pt-1" for="use-watermark-checkbox"
              style="cursor: pointer;">Logo Watermark</label>
          </div>

          <div class="custom-control custom-switch custom-switch-off-light custom-switch-on-success mr-2"
            title="Tampilkan bingkai pada PDF (otomatis memberi safe-area)">
            <input type="checkbox" class="custom-control-input" id="use-border-checkbox" {{ $selectedUseBorder ? 'checked' : '' }}>
            <label class="custom-control-label font-weight-bold text-dark small pt-1" for="use-border-checkbox"
              style="cursor: pointer;">Bingkai</label>
          </div>

          <div class="btn-group btn-group-sm mr-2" id="frame-selector-group"
            style="display: {{ $selectedUseBorder ? 'flex' : 'none' }};">
            <button type="button" class="btn btn-outline-secondary font-weight-bold btn-change-frame" data-frame-type="default"
              id="btn-frame-default">Utama</button>
            <button type="button" class="btn btn-outline-primary font-weight-bold btn-change-frame" data-frame-type="paud"
              id="btn-frame-paud">PAUD</button>
            <button type="button" class="btn btn-outline-info font-weight-bold btn-change-frame" data-frame-type="lkp"
              id="btn-frame-lkp">LKP</button>
          </div>

          <select class="form-control form-control-sm font-weight-bold text-dark" id="paper-size-selector" style="width: 155px;">
            <option value="f4" {{ $selectedPaper === 'F4' ? 'selected' : '' }}>F4 / Folio (21.5 × 33 cm)</option>
            <option value="a4" {{ $selectedPaper === 'A4' ? 'selected' : '' }}>A4 (21 × 29.7 cm)</option>
          </select>

          <select class="form-control form-control-sm font-weight-bold text-dark" id="paper-orientation" style="width: 115px;">
            <option value="portrait" {{ $selectedOrient === 'portrait' ? 'selected' : '' }}>Portrait</option>
            <option value="landscape" {{ $selectedOrient === 'landscape' ? 'selected' : '' }}>Landscape</option>
          </select>

          <button type="button" id="btn-open-preset" onclick="TemplateEditor.openPresetModal()"
            class="btn btn-warning btn-sm shadow-sm font-weight-bold">
            <i class="fas fa-magic mr-1"></i> Pilih Layout
          </button>

          <button type="button" id="btn-live-preview"
            class="btn btn-success btn-sm shadow-sm font-weight-bold" title="Lihat pratinjau hasil cetak F4/PDF secara langsung">
            <i class="fas fa-eye mr-1"></i> Preview Cetak
          </button>

          <div class="d-inline-flex align-items-center position-relative">
            <button type="button" class="btn btn-info btn-sm shadow-sm font-weight-bold" onclick="document.getElementById('template_word').click()">
              <i class="fas fa-file-word mr-1"></i> DOCX
            </button>
            <button type="button" class="btn btn-outline-info btn-sm shadow-sm ml-1" data-toggle="modal" data-target="#docxGuideModal" title="Panduan variabel template DOCX">
              <i class="fas fa-question-circle"></i>
            </button>
            @if($jenisPerizinan->template_word_path)
              <span class="badge badge-success ml-1" title="{{ basename($jenisPerizinan->template_word_path) }}">Aktif</span>
            @endif
            <span id="docx-selected-name" class="badge badge-primary ml-1 d-none"></span>
          </div>

          <button type="button" id="btn-submit-template" class="btn btn-primary btn-sm shadow-sm font-weight-bold px-3">
            <i class="fas fa-save mr-1"></i> Simpan
          </button>
        </div>
      </div>

      <div class="card-body p-0 d-flex flex-column overflow-hidden" style="background-color: #e9ecef;">

        <div class="overflow-auto custom-scrollbar text-center py-4 px-3" id="workspace-container"
          style="height: 62vh; transition: all 0.3s ease;">

          <form id="template-form" class="d-inline-block text-left" action="{{ route('super_admin.jenis_perizinan.template.update', $jenisPerizinan) }}"
            method="POST" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="template_html" id="template-input">
            <input type="hidden" name="use_border" id="use-border-input" value="{{ $selectedUseBorder ? '1' : '0' }}">
            <input type="hidden" name="border_type" id="border-type-input" value="{{ $selectedBorderType }}">
            <input type="hidden" name="use_watermark" id="use-watermark-input" value="{{ $selectedUseWatermark ? '1' : '0' }}">
            <input type="hidden" name="paper_size" id="paper-size-input" value="{{ $selectedPaper }}">
            <input type="hidden" name="orientation" id="orientation-input" value="{{ $selectedOrient }}">
            <input type="hidden" name="preset_word_id" id="preset-word-id-input" value="">
            <input type="file" name="template_word" id="template_word" style="display: none;" accept=".docx">

            <div id="preset-docx-applied-note" class="mx-3 mb-2 px-3 py-2 bg-info text-white rounded shadow-sm d-none small font-weight-bold">
              <i class="fas fa-file-word mr-1"></i> <span id="preset-docx-applied-text"></span>
            </div>

            <div id="preset-placeholder-hint" class="mx-3 mb-2 px-3 py-2 bg-warning text-dark rounded shadow-sm d-none small font-weight-bold">
              <i class="fas fa-exclamation-circle mr-1"></i> <span id="preset-placeholder-hint-text"></span>
            </div>

            @if($jenisPerizinan->template_word_path)
              <div class="mx-3 mb-2 px-3 py-2 bg-white rounded shadow-sm d-flex align-items-center justify-content-between small">
                <span>
                  <i class="fas fa-file-word text-info mr-1"></i>
                  Template DOCX aktif: <strong>{{ basename($jenisPerizinan->template_word_path) }}</strong>
                </span>
                <label class="mb-0 text-danger font-weight-bold" style="cursor: pointer;">
                  <input type="checkbox" name="remove_template_word" value="1" class="mr-1"> Hapus DOCX saat simpan
                </label>
              </div>
            @endif

            <div id="document-wrapper" class="shadow-lg position-relative mx-3"
              style="background: white; transition: all 0.3s ease;">

              <div id="watermark-overlay" style="
                  position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
                  pointer-events: none; z-index: 0;
                  opacity: {{ $watermarkOpacity }};
                  display: {{ ($selectedUseWatermark && $watermarkEnabled) ? 'block' : 'none' }};
              ">
                  <img src="{{ $watermarkUrl }}" style="width: {{ $selectedOrient === 'landscape' ? '115mm' : '140mm' }}; height: auto; object-fit: contain;">
              </div>

              <div id="frame-overlay" style="
                  position: absolute; top: 0; left: 0; right: 0; bottom: 0;
                  pointer-events: none; z-index: 2;
                  background-image: url('{{ $framePaths[$selectedBorderType ?: 'default'] ?? $framePaths['default'] }}');
                  background-size: 100% 100%; background-repeat: no-repeat;
                  opacity: {{ $dinas->watermark_border_opacity ?? 0.9 }};
                  display: {{ $selectedUseBorder ? 'block' : 'none' }};
              "></div>

              <div id="editor-canvas" class="document-editor__editable paper-{{ strtolower($selectedPaper) }}-{{ $selectedOrient }} {{ $selectedUseBorder ? 'has-border' : '' }}" contenteditable="true">
                {!! $initialHtml ?: '<div style="text-align:center; padding-top:50px; color:#ccc;"><h2>Kanvas Kosong</h2><p>Klik tombol kuning "Pilih Layout" di atas untuk memulai desain secara otomatis.</p></div>' !!}
              </div>
            </div>
          </form>
        </div>

        <div id="variable-panel" class="bg-white border-top shadow-lg w-100" style="z-index: 10;">
          <div class="p-2 bg-dark text-white text-center font-weight-bold small text-uppercase" style="cursor: pointer;"
            id="toggle-var-panel">
            <i class="fas fa-code mr-1"></i> Panel Data Otomatis & Alat <i class="fas fa-chevron-down ml-2"
              id="icon-toggle-var"></i>
          </div>

          <div id="variable-content" class="p-3 bg-light custom-scrollbar" style="max-height: 25vh; overflow-y: auto;">
            <input type="text" id="search-var" class="form-control form-control-sm rounded-pill text-center mb-3 mx-auto"
              placeholder="Cari data (cth: nama, nip)..." style="max-width: 400px;">

            <div class="row">
              <div class="col-md-4 mb-3 border-right border-secondary">
                <div class="text-sm font-weight-bold text-dark text-uppercase mb-2 border-bottom border-secondary pb-1">1.
                  Kop & Pejabat</div>

                <button data-insert-var="GARIS_KOP" type="button"
                  class="btn btn-warning btn-sm mb-2 shadow-sm font-weight-bold d-block w-100 mb-3 var-btn"
                  style="border: 1px solid #333;">
                  <i class="fas fa-grip-lines mr-1"></i> Sisip Garis Kop Surat
                </button>

                <button data-insert-var="[LOGO_DINAS]" class="btn btn-outline-dark btn-sm mb-1 mr-1 var-btn"><i
                    class="fas fa-image text-info mr-1"></i> Logo Dinas</button>
                <button data-insert-var="[KOTA_DINAS]" class="btn btn-outline-dark btn-sm mb-1 mr-1 var-btn"><i
                    class="fas fa-city text-info mr-1"></i> Kota</button>
                <button data-insert-var="[ALAMAT_DINAS]" class="btn btn-outline-dark btn-sm mb-1 mr-1 var-btn"><i
                    class="fas fa-map-marker-alt text-info mr-1"></i> Alamat Dinas</button>
                <button data-insert-var="[PIMPINAN_NAMA]" class="btn btn-outline-dark btn-sm mb-1 mr-1 var-btn"><i
                    class="fas fa-user-tie text-warning mr-1"></i> Nama Kadis</button>
                <button data-insert-var="[PIMPINAN_NIP]" class="btn btn-outline-dark btn-sm mb-1 mr-1 var-btn"><i
                    class="fas fa-id-card text-warning mr-1"></i> NIP Kadis</button>
                <button data-insert-var="[PIMPINAN_JABATAN]" class="btn btn-outline-dark btn-sm mb-1 mr-1 var-btn"><i
                    class="fas fa-briefcase text-warning mr-1"></i> Jabatan</button>
                <button data-insert-var="[PIMPINAN_PANGKAT]" class="btn btn-outline-dark btn-sm mb-1 mr-1 var-btn"><i
                    class="fas fa-star text-warning mr-1"></i> Pangkat</button>
              </div>

              <div class="col-md-4 mb-3 border-right border-secondary">
                <div class="text-sm font-weight-bold text-dark text-uppercase mb-2 border-bottom border-secondary pb-1">2.
                  Info Surat & Lembaga</div>
                <button data-insert-var="[NOMOR_SURAT]" class="btn btn-outline-dark btn-sm mb-1 mr-1 var-btn"><i
                    class="fas fa-hashtag text-primary mr-1"></i> No Surat</button>
                <button data-insert-var="[TANGGAL_TERBIT]" class="btn btn-outline-dark btn-sm mb-1 mr-1 var-btn"><i
                    class="fas fa-calendar-alt text-primary mr-1"></i> Tgl Terbit</button>
                <button data-insert-var="[MASA_BERLAKU]" class="btn btn-outline-dark btn-sm mb-1 mr-1 var-btn"><i
                    class="fas fa-clock text-primary mr-1"></i> Masa Berlaku</button>
                <button data-insert-var="[NAMA_LEMBAGA]" class="btn btn-outline-dark btn-sm mb-1 mr-1 var-btn"><i
                    class="fas fa-school text-primary mr-1"></i> Nama Lembaga</button>
                <button data-insert-var="[NPSN]" class="btn btn-outline-dark btn-sm mb-1 mr-1 var-btn"><i
                    class="fas fa-barcode text-primary mr-1"></i> NPSN</button>
                <button data-insert-var="[ALAMAT_LEMBAGA]" class="btn btn-outline-dark btn-sm mb-1 mr-1 var-btn"><i
                    class="fas fa-map text-primary mr-1"></i> Alamat Lembaga</button>
                <button data-insert-var="[QR_CODE]" class="btn btn-outline-dark btn-sm mb-1 mr-1 var-btn"><i
                    class="fas fa-qrcode text-primary mr-1"></i> QR Verifikasi</button>
              </div>

              <div class="col-md-4 mb-3">
                <div class="text-sm font-weight-bold text-dark text-uppercase mb-2 border-bottom border-secondary pb-1">3.
                  Data Pemohon (Form)</div>
                <button data-insert-var="[DATA:NAMA_PIMPINAN]"
                  class="btn btn-outline-dark btn-sm mb-1 mr-1 var-btn"><i class="fas fa-user text-success mr-1"></i> Nama
                  Pimpinan</button>
                <button data-insert-var="[DATA:NAMA_PENYELENGGARA]"
                  class="btn btn-outline-dark btn-sm mb-1 mr-1 var-btn"><i class="fas fa-users text-success mr-1"></i>
                  Penyelenggara</button>
                @if($jenisPerizinan->form_config)
                  @foreach($jenisPerizinan->form_config as $field)
                    <button data-insert-var="[DATA:{{ strtoupper($field['name']) }}]"
                      class="btn btn-outline-dark btn-sm mb-1 mr-1 var-btn">
                      <i class="fas fa-check-circle text-success mr-1"></i> {{ $field['label'] }}
                    </button>
                  @endforeach
                @endif
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>

  <!-- Modal Pilih Preset & Upload Contoh Asli Dinas -->
  <div class="modal fade" id="presetModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
      <div class="modal-content border-0 shadow-lg">
        <div class="modal-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
          <h5 class="modal-title font-weight-bold mb-0"><i class="fas fa-magic text-warning mr-2"></i> Pilih Tata Letak Otomatis (Preset)</h5>
          <div class="d-flex align-items-center" style="gap: 8px;">
            <button type="button" class="btn btn-success btn-sm font-weight-bold shadow-sm" onclick="TemplateEditor.toggleUploadPresetPanel()">
              <i class="fas fa-plus-circle mr-1"></i> Upload Contoh Asli Dinas
            </button>
            <button type="button" class="close ml-2" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        </div>
        <div class="modal-body p-4 bg-light">
          @if($createdPresetKey && session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm small mb-3" role="alert">
              <i class="fas fa-check-circle mr-1"></i> {{ session('success') }} Klik <strong>Gunakan Layout Ini</strong> pada kartu yang ditandai hijau di bawah untuk langsung menerapkannya.
              <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
          @endif

          <!-- Form Upload Contoh Asli Dinas / Simpan Kanvas Jadi Preset -->
          <div id="upload-preset-panel" class="card border-success shadow-sm mb-4 {{ $openPresetUpload ? '' : 'd-none' }}">
            <div class="card-header bg-success text-white py-2 d-flex justify-content-between align-items-center">
              <span class="font-weight-bold small"><i class="fas fa-university mr-1"></i> Tambah Preset Contoh Asli Dinas</span>
              <button type="button" class="close text-white" onclick="TemplateEditor.toggleUploadPresetPanel()"><span>&times;</span></button>
            </div>
            <form id="preset-upload-form" action="{{ route('super_admin.jenis_perizinan.presets.store', $jenisPerizinan) }}" method="POST" enctype="multipart/form-data" onsubmit="return TemplateEditor.preparePresetForm()">
              @csrf
              <input type="hidden" name="canvas_html" id="preset-canvas-html">
              <div class="card-body">
                @if(session('preset_error'))
                  <div class="alert alert-danger small py-2 px-3 mb-3">
                    <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('preset_error') }}
                  </div>
                @endif

                @if($errors->preset->any())
                  <div class="alert alert-danger small py-2 px-3 mb-3">
                    <strong>Gagal mengunggah preset:</strong>
                    <ul class="mb-0 mt-1 pl-3">
                      @foreach($errors->preset->all() as $presetErr)
                        <li>{{ $presetErr }}</li>
                      @endforeach
                    </ul>
                  </div>
                @endif

                @php
                  $presetOldSource = $hasPresetFormErrors ? old('source_type', 'upload') : 'upload';
                  $presetOldPaper = strtoupper($hasPresetFormErrors ? old('paper_size', $selectedPaper) : $selectedPaper);
                  $presetOldOrient = strtolower($hasPresetFormErrors ? old('orientation', $selectedOrient) : $selectedOrient);
                  $presetOldBorder = $hasPresetFormErrors ? old('use_border') == '1' : $selectedUseBorder;
                  $presetOldBorderType = $hasPresetFormErrors ? old('border_type', $selectedBorderType ?: 'default') : ($selectedBorderType ?: 'default');
                @endphp

                <div class="row">
                  <div class="col-md-4 form-group">
                    <label class="small font-weight-bold text-muted text-uppercase">Sumber Layout <span class="text-danger">*</span></label>
                    <select name="source_type" id="preset-source-type" class="form-control form-control-sm" onchange="TemplateEditor.onPresetSourceChange()">
                      <option value="upload" {{ $presetOldSource === 'upload' ? 'selected' : '' }}>Upload File Asli Dinas (.docx / .html)</option>
                      <option value="canvas" {{ $presetOldSource === 'canvas' ? 'selected' : '' }}>Simpan Desain Kanvas Editor Saat Ini</option>
                    </select>
                  </div>
                  <div class="col-md-4 form-group">
                    <label class="small font-weight-bold text-muted text-uppercase">Nama Preset <span class="text-danger">*</span></label>
                    <input type="text" name="name" value="{{ $hasPresetFormErrors ? old('name') : '' }}" class="form-control form-control-sm" required placeholder="Cth: Format Asli Her-Registrasi PAUD Garut">
                  </div>
                  <div class="col-md-4 form-group">
                    <label class="small font-weight-bold text-muted text-uppercase">Keterangan Singkat</label>
                    <input type="text" name="description" value="{{ $hasPresetFormErrors ? old('description') : '' }}" class="form-control form-control-sm" placeholder="Opsional (cth: Resmi Disdik F4 Landscape)">
                  </div>
                </div>

                <div class="row align-items-end">
                  <div class="col-md-5 form-group mb-md-0" id="preset-file-wrapper" style="{{ $presetOldSource === 'canvas' ? 'display: none;' : '' }}">
                    <label class="small font-weight-bold text-muted text-uppercase">File Contoh Asli (.docx / .html) <span class="text-danger">*</span></label>
                    <input type="file" name="preset_file" id="preset-file-input" class="form-control-file border rounded p-1 bg-light" accept=".docx,.html,.htm" {{ $presetOldSource === 'upload' ? 'required' : '' }}>
                    <small class="text-muted d-block mt-1">Mendukung <code>.docx</code> MS Word (termasuk tabel &amp; TextBox) dan <code>.html</code>, maks. 5 MB.</small>
                  </div>
                  <div class="col-md-2 form-group mb-md-0">
                    <label class="small font-weight-bold text-muted text-uppercase">Ukuran Kertas</label>
                    <select name="paper_size" id="preset-paper-size" class="form-control form-control-sm">
                      <option value="F4" {{ $presetOldPaper === 'F4' ? 'selected' : '' }}>F4 / Folio</option>
                      <option value="A4" {{ $presetOldPaper === 'A4' ? 'selected' : '' }}>A4</option>
                    </select>
                  </div>
                  <div class="col-md-2 form-group mb-md-0">
                    <label class="small font-weight-bold text-muted text-uppercase">Orientasi</label>
                    <select name="orientation" id="preset-orientation" class="form-control form-control-sm">
                      <option value="portrait" {{ $presetOldOrient === 'portrait' ? 'selected' : '' }}>Portrait</option>
                      <option value="landscape" {{ $presetOldOrient === 'landscape' ? 'selected' : '' }}>Landscape</option>
                    </select>
                  </div>
                  <div class="col-md-3 form-group mb-md-0">
                    <div class="custom-control custom-checkbox mb-2">
                      <input type="checkbox" class="custom-control-input" id="preset-use-border" name="use_border" value="1" {{ $presetOldBorder ? 'checked' : '' }}>
                      <label class="custom-control-label small font-weight-bold text-dark" for="preset-use-border">Pakai Bingkai</label>
                    </div>
                    <select name="border_type" id="preset-border-type" class="form-control form-control-sm">
                      <option value="default" {{ $presetOldBorderType === 'default' ? 'selected' : '' }}>Bingkai Utama</option>
                      <option value="paud" {{ $presetOldBorderType === 'paud' ? 'selected' : '' }}>Bingkai PAUD</option>
                      <option value="lkp" {{ in_array($presetOldBorderType, ['lkp', 'pkbm'], true) ? 'selected' : '' }}>Bingkai LKP/PKBM</option>
                    </select>
                  </div>
                </div>
              </div>
              <div class="card-footer bg-white text-right py-2">
                <button type="submit" id="btn-submit-preset" class="btn btn-success btn-sm font-weight-bold px-4 shadow-sm">
                  <i class="fas fa-save mr-1"></i> Simpan ke Preset Dinas
                </button>
              </div>
            </form>
          </div>

          @php
            $customPresets = collect($presets ?? [])->filter(fn($p) => !empty($p['is_custom']));
            $systemPresets = collect($presets ?? [])->filter(fn($p) => empty($p['is_custom']));
          @endphp

          @if($customPresets->isNotEmpty())
            <h6 class="font-weight-bold text-success text-uppercase small mb-3">
              <i class="fas fa-star mr-1"></i> Preset Asli Milik Dinas ({{ $customPresets->count() }})
            </h6>
            <div class="row mb-3">
              @foreach($customPresets as $key => $preset)
                <div class="col-md-4 mb-4">
                  <div class="card h-100 border {{ $createdPresetKey === $key ? 'border-success shadow' : 'border-success shadow-sm' }}" style="{{ $createdPresetKey === $key ? 'box-shadow: 0 0 0 3px rgba(40,167,69,0.25) !important;' : '' }}">
                    <div class="card-body p-0 cursor-pointer btn-apply-preset" data-preset-key="{{ $key }}" onclick="TemplateEditor.applyPreset('{{ $key }}')" style="cursor: pointer;">
                      <div class="bg-white p-3 border-bottom overflow-hidden d-flex flex-column justify-content-center align-items-center position-relative"
                        style="height: 150px; background-color: #f4fbf6 !important;">
                        <span class="badge badge-success position-absolute" style="top: 10px; left: 10px;">Asli Dinas</span>
                        @if(!empty($preset['has_docx']))
                          <span class="badge badge-info position-absolute" style="top: 10px; right: 10px;"><i class="fas fa-file-word mr-1"></i> DOCX Asli</span>
                        @endif
                        <i class="fas {{ ($preset['orientation'] ?? 'portrait') == 'landscape' ? 'fa-file-invoice' : 'fa-file-alt' }} fa-4x text-success opacity-75"></i>
                      </div>
                      <div class="p-3">
                        <h6 class="font-weight-bold text-dark mb-1">{{ $preset['name'] ?? 'Preset Dinas' }}</h6>
                        <p class="text-muted small mb-0">{{ $preset['description'] ?? '' }}</p>
                        <div class="mt-2">
                          <span class="badge badge-light border">{{ $preset['paper_size'] ?? 'F4' }}</span>
                          <span class="badge badge-light border">{{ ucfirst($preset['orientation'] ?? 'Portrait') }}</span>
                          @if($preset['use_border'] ?? false)
                            <span class="badge badge-warning text-dark"><i class="fas fa-border-style"></i> Ada Bingkai</span>
                          @endif
                        </div>
                      </div>
                    </div>
                    <div class="card-footer bg-white border-top d-flex justify-content-between align-items-center py-2 px-3">
                      <button type="button" class="btn btn-success btn-sm font-weight-bold flex-grow-1 mr-2" onclick="TemplateEditor.applyPreset('{{ $key }}')">
                        <i class="fas fa-check mr-1"></i> Gunakan Layout
                      </button>
                      <form action="{{ route('super_admin.jenis_perizinan.presets.destroy', [$jenisPerizinan, $preset['id']]) }}" method="POST"
                        onsubmit="return confirm('Hapus preset asli dinas &quot;{{ addslashes($preset['name'] ?? 'Preset ini') }}&quot; secara permanen?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm font-weight-bold" title="Hapus Preset Asli Dinas">
                          <i class="fas fa-trash mr-1"></i> Hapus
                        </button>
                      </form>
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
            <hr class="my-3">
          @else
            <div class="alert alert-light border small text-muted mb-3 d-flex align-items-center justify-content-between flex-wrap" style="gap: 8px;">
              <span>
                <i class="fas fa-info-circle text-info mr-1"></i>
                Belum ada <strong>Preset Asli Milik Dinas</strong>. Klik <strong>Upload Contoh Asli Dinas</strong> di atas — preset yang Anda unggah dapat dipakai ulang dan <strong>dihapus</strong> kapan saja (sedangkan preset bawaan sistem tidak dapat dihapus).
              </span>
            </div>
          @endif

          <h6 class="font-weight-bold text-muted text-uppercase small mb-3">
            <i class="fas fa-lock mr-1"></i> Preset Bawaan Sistem <span class="font-weight-normal text-lowercase">(permanen, tidak dapat dihapus)</span>
          </h6>
          <div class="row">
            @foreach($systemPresets as $key => $preset)
              <div class="col-md-4 mb-4">
                <div class="card h-100 border-0 shadow-sm transition-all cursor-pointer btn-apply-preset" data-preset-key="{{ $key }}" onclick="TemplateEditor.applyPreset('{{ $key }}')"
                  style="cursor: pointer;">
                  <div class="card-body p-0">
                    <div class="bg-white p-3 border-bottom overflow-hidden d-flex justify-content-center align-items-center position-relative"
                      style="height: 150px; background-color: #f8f9fa !important;">
                      <span class="badge badge-secondary position-absolute" style="top: 10px; left: 10px;"><i class="fas fa-lock mr-1"></i> Bawaan Sistem</span>
                      <i class="fas {{ ($preset['orientation'] ?? 'portrait') == 'landscape' ? 'fa-file-invoice' : 'fa-file-alt' }} fa-4x text-{{ ($preset['use_border'] ?? false) ? 'warning' : 'primary' }} opacity-50"></i>
                    </div>
                    <div class="p-3">
                      <h6 class="font-weight-bold text-dark mb-1">{{ $preset['name'] ?? 'Template' }}</h6>
                      <p class="text-muted small mb-0">{{ $preset['description'] ?? '' }}</p>
                      <div class="mt-2">
                        <span class="badge badge-light border">{{ $preset['paper_size'] ?? 'F4' }}</span>
                        <span class="badge badge-light border">{{ ucfirst($preset['orientation'] ?? 'Portrait') }}</span>
                        @if($preset['use_border'] ?? false)
                          <span class="badge badge-warning text-dark"><i class="fas fa-border-style"></i> Ada Bingkai</span>
                        @endif
                      </div>
                    </div>
                  </div>
                  <div class="card-footer bg-primary text-white border-0 text-center py-2">
                    <span class="font-weight-bold small">Gunakan Layout Ini</span>
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Live Preview Cetak F4 (Komunikasi 2 Arah Editor ↔ RenderHtmlAction) -->
  <div class="modal fade" id="livePreviewModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document" style="max-width: 92vw;">
      <div class="modal-content border-0 shadow-lg">
        <div class="modal-header bg-dark text-white py-2 px-4 d-flex align-items-center justify-content-between">
          <div>
            <h5 class="modal-title font-weight-bold mb-0"><i class="fas fa-print mr-2 text-success"></i> Live Preview Hasil Cetak</h5>
            <small id="live-preview-meta" class="text-light opacity-75">F4 · Portrait</small>
          </div>
          <div class="d-flex align-items-center" style="gap: 8px;">
            <div class="btn-group btn-group-sm">
              <button type="button" class="btn btn-outline-light" onclick="TemplateEditor.zoomLivePreview(-0.1)"><i class="fas fa-minus"></i></button>
              <span class="btn btn-outline-light disabled" id="preview-zoom-text">72%</span>
              <button type="button" class="btn btn-outline-light" onclick="TemplateEditor.zoomLivePreview(0.1)"><i class="fas fa-plus"></i></button>
            </div>
            <button type="button" class="close text-white ml-2" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        </div>
        <div class="modal-body p-4 bg-secondary overflow-auto text-center" style="height: 80vh;">
          <iframe id="live-preview-iframe" style="border: none; background: #fff; box-shadow: 0 10px 30px rgba(0,0,0,0.4); transform-origin: top center; display: block; margin: 0 auto;"></iframe>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Panduan Variabel Template DOCX -->
  <div class="modal fade" id="docxGuideModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content border-0 shadow-lg">
        <div class="modal-header bg-info text-white py-3">
          <h5 class="modal-title font-weight-bold">
            <i class="fas fa-file-word mr-2"></i> Panduan Upload Template Word (.docx)
          </h5>
          <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body p-4">
          <div class="alert alert-info small mb-3">
            <strong>Cara Kerja:</strong> Template <code>.docx</code> menggunakan sintaks <code>${NAMA_VARIABEL}</code> (berbeda dengan editor HTML web yang memakai <code>[...]</code>).
            Saat template <code>.docx</code> diupload dan aktif, fitur <strong>Export Word</strong> (dan cetak berbasis DOCX) akan mengisi otomatis seluruh variabel di bawah ini, termasuk gambar QR Code.
          </div>

          <h6 class="font-weight-bold text-dark mb-2">Variabel Utama &amp; Dinas</h6>
          <div class="row small mb-3">
            <div class="col-md-6">
              <ul class="list-unstyled mb-0">
                <li class="mb-1"><code>${NOMOR_SURAT}</code> &mdash; Nomor SK / Surat</li>
                <li class="mb-1"><code>${JENIS_IZIN}</code> &mdash; Nama Jenis Perizinan</li>
                <li class="mb-1"><code>${NAMA_LEMBAGA}</code> &mdash; Nama Lembaga</li>
                <li class="mb-1"><code>${NPSN}</code> &mdash; NPSN Lembaga</li>
                <li class="mb-1"><code>${ALAMAT_LEMBAGA}</code> &mdash; Alamat Lembaga</li>
                <li class="mb-1"><code>${TANGGAL_TERBIT}</code> &mdash; Tanggal Terbit SK</li>
                <li class="mb-1"><code>${MASA_BERLAKU}</code> &mdash; Masa Berlaku Izin</li>
              </ul>
            </div>
            <div class="col-md-6">
              <ul class="list-unstyled mb-0">
                <li class="mb-1"><code>${KOTA_DINAS}</code> &mdash; Kabupaten/Kota Dinas</li>
                <li class="mb-1"><code>${PROVINSI_DINAS}</code> &mdash; Provinsi Dinas</li>
                <li class="mb-1"><code>${ALAMAT_DINAS}</code> &mdash; Alamat Lengkap Dinas</li>
                <li class="mb-1"><code>${PIMPINAN_NAMA}</code> &mdash; Nama Kepala Dinas</li>
                <li class="mb-1"><code>${PIMPINAN_JABATAN}</code> &mdash; Jabatan Pimpinan</li>
                <li class="mb-1"><code>${PIMPINAN_PANGKAT}</code> &mdash; Pangkat/Golongan</li>
                <li class="mb-1"><code>${PIMPINAN_NIP}</code> &mdash; NIP Pimpinan</li>
              </ul>
            </div>
          </div>

          <h6 class="font-weight-bold text-dark mb-2">Variabel QR Code</h6>
          <p class="small text-muted mb-3">
            Letakkan <code>${QR_CODE}</code> di posisi tanda tangan/verifikasi pada dokumen Word. Sistem otomatis menggantinya dengan gambar QR PNG (termasuk di server tanpa Imagick lewat fallback GD).
          </p>

          @if($jenisPerizinan->form_config && count($jenisPerizinan->form_config) > 0)
            <h6 class="font-weight-bold text-dark mb-2">Variabel Dinamis Khusus Izin Ini</h6>
            <div class="d-flex flex-wrap" style="gap: 6px;">
              @foreach($jenisPerizinan->form_config as $field)
                <span class="badge badge-light border px-2 py-1 font-weight-normal">
                  <code>${DATA:{{ strtoupper($field['name']) }}}</code>
                  <span class="text-muted ml-1">({{ $field['label'] }})</span>
                </span>
              @endforeach
            </div>
          @endif
        </div>
        <div class="modal-footer bg-light py-2">
          <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  {{-- TinyMCE & Editor Integration --}}
  @push('scripts')
    @php
      $tinymceKey = trim((string) ($dinas->tinymce_api_key ?: env('TINYMCE_API_KEY', '')));
      $tinymceSrc = ($tinymceKey !== '' && $tinymceKey !== 'no-api-key')
          ? "https://cdn.tiny.cloud/1/{$tinymceKey}/tinymce/7/tinymce.min.js"
          : 'https://cdn.jsdelivr.net/npm/tinymce@6.8.3/tinymce.min.js';
    @endphp
    <script src="{{ $tinymceSrc }}" referrerpolicy="origin"></script>

    <script>
      window.TemplateEditorConfig = {
        tinymceApiKey: @json($tinymceKey),
        logoUrl: @json($logoUrl ?? ''),
        presets: @json($presets ?? []),
        savedBorderType: @json($selectedBorderType),
        namaIzin: @json(strtolower($jenisPerizinan->nama ?? '')),
        watermarkEnabled: @json($watermarkEnabled),
        previewUrl: @json(route('super_admin.jenis_perizinan.template.preview', $jenisPerizinan)),
        csrfToken: @json(csrf_token()),
        framePaths: @json($framePaths),
        autoOpenPresetModal: @json($openPresetModal)
      };
    </script>
    <script src="{{ asset('js/template-editor.js') }}?v={{ filemtime(public_path('js/template-editor.js')) }}"></script>
  @endpush
@endsection
