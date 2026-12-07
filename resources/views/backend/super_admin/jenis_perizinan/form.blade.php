@extends('layouts.backend')

@section('title', 'Konfigurasi Formulir - ' . $jenisPerizinan->nama)
@section('breadcrumb', 'Form Builder')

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
  .btn-action {
    border-radius: 8px;
    transition: all 0.2s ease;
    font-weight: 600;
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
  .field-item {
    border-radius: 10px;
    border: 1px solid #e9ecef;
    transition: all 0.2s ease;
  }
  .field-item:hover {
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
  }
  .bg-info-soft { background-color: rgba(13, 202, 240, 0.12); }
  .border-left-4 { border-left-width: 4px !important; }
  .custom-control-label::before { border-radius: 4px; }
</style>
@endpush

@section('content')
  @php
    $templateKeyLookup = array_flip($templateKeys ?? []);
    $oldFields = old('fields');
    if (is_array($oldFields)) {
        $renderFields = array_values($oldFields);
        $renderSuggested = [];
    } else {
        $renderFields = is_array($jenisPerizinan->form_config) ? array_values($jenisPerizinan->form_config) : [];
        $renderSuggested = $suggestedFields ?? [];
    }
    $totalRenderedCount = count($renderFields) + count($renderSuggested);
  @endphp

  <div class="content pb-4 text-dark">
    <div class="container-fluid">

      <!-- Header -->
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 mt-2">
        <div>
          <h2 class="h4 font-weight-bold mb-1 text-dark">Konfigurasi Form Dinamis</h2>
          <p class="text-muted mb-0">
            Atur field &amp; keterangan pengisian untuk izin <strong>{{ $jenisPerizinan->nama }}</strong>
            (terhubung otomatis ke Admin Lembaga, Finalisasi, &amp; Template Sertifikat).
          </p>
        </div>
        <div class="mt-3 mt-md-0 d-flex flex-wrap" style="gap: 8px;">
          <a href="{{ route('super_admin.jenis_perizinan.index') }}" class="btn btn-light border btn-action">
            <i class="fas fa-arrow-left mr-1"></i> Kembali
          </a>
          <a href="{{ route('super_admin.jenis_perizinan.template', $jenisPerizinan) }}" class="btn btn-outline-info btn-action">
            <i class="fas fa-file-code mr-1"></i> Template Editor
          </a>
          <div class="btn-group">
            <button type="button" class="btn btn-outline-success btn-action dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
              <i class="fas fa-file-excel mr-1"></i> Excel
            </button>
            <div class="dropdown-menu dropdown-menu-right shadow-sm">
              <button type="button" class="dropdown-item font-weight-bold text-success" data-toggle="modal" data-target="#modalImportExcel">
                <i class="fas fa-file-upload mr-2"></i> Import dari Excel (.xlsx/.csv)
              </button>
              <div class="dropdown-divider"></div>
              <a class="dropdown-item" href="{{ route('super_admin.jenis_perizinan.form.template_excel', $jenisPerizinan) }}">
                <i class="fas fa-download mr-2 text-primary"></i> Download Template Excel
              </a>
              <a class="dropdown-item" href="{{ route('super_admin.jenis_perizinan.form.export_excel', $jenisPerizinan) }}">
                <i class="fas fa-file-export mr-2 text-info"></i> Export Form Saat Ini (.xlsx)
              </a>
            </div>
          </div>
          <button type="button" onclick="addField()" class="btn btn-primary btn-action">
            <i class="fas fa-plus-circle mr-1"></i> Tambah Field
          </button>
        </div>
      </div>

      @if(session('import_errors') && is_array(session('import_errors')))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
          <h6 class="font-weight-bold mb-1"><i class="fas fa-file-excel mr-1"></i> Detail Kesalahan Baris Excel:</h6>
          <ul class="mb-0 pl-3 small">
            @foreach(session('import_errors') as $impErr)
              <li>{{ $impErr }}</li>
            @endforeach
          </ul>
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
      @endif

      @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
          <h6 class="font-weight-bold mb-1"><i class="fas fa-exclamation-triangle mr-1"></i> Gagal menyimpan konfigurasi formulir:</h6>
          <ul class="mb-0 pl-3 small">
            @foreach($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
      @endif

      @if(($existingSubmissionsCount ?? 0) > 0)
        <div class="alert alert-warning border-warning shadow-sm small d-flex align-items-center mb-3">
          <i class="fas fa-exclamation-circle fa-lg mr-2 text-warning"></i>
          <div>
            Sudah terdapat <strong>{{ $existingSubmissionsCount }} pengajuan</strong> untuk jenis izin ini.
            Anda aman menambah field baru atau mengubah <strong>Label</strong> &amp; <strong>Keterangan Pengisian</strong>, namun hindari mengubah <strong>Key</strong> lama agar data pengajuan yang sudah masuk tetap terbaca.
          </div>
        </div>
      @endif

      <div class="row">
        <div class="col-md-12">
          <form action="{{ route('super_admin.jenis_perizinan.form.update', $jenisPerizinan) }}" method="POST" id="form-builder">
            @csrf

            <div class="card premium-card">
              <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                <div class="d-flex align-items-center">
                  <div class="icon-wrapper primary mr-3">
                    <i class="fas fa-vials"></i>
                  </div>
                  <div>
                    <h5 class="mb-0 font-weight-bold text-dark">Struktur Input Formulir &amp; Sinkronisasi Template</h5>
                    <small class="text-muted">
                      Terdeteksi <strong>{{ count($templateKeys ?? []) }}</strong> placeholder <code>[DATA:*]</code> dari Template HTML/Word.
                    </small>
                  </div>
                </div>
                <div class="small">
                  <span class="badge badge-success px-2 py-1 mr-1"><i class="fas fa-link mr-1"></i> Terpakai di Template</span>
                  <span class="badge badge-warning px-2 py-1"><i class="fas fa-unlink mr-1"></i> Belum di Template</span>
                </div>
              </div>

              <div class="card-body p-4 bg-light">
                @if(count($renderSuggested) > 0)
                  <div class="alert alert-info border-0 shadow-sm d-flex align-items-center mb-4">
                    <div class="mr-3 bg-white text-info rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; flex-shrink: 0;">
                      <i class="fas fa-magic fa-lg"></i>
                    </div>
                    <div>
                      <h6 class="font-weight-bold mb-1">Sinkronisasi 2 Arah: {{ count($renderSuggested) }} Field Baru Terdeteksi dari Template!</h6>
                      <p class="mb-0 small">Placeholder <code>[DATA:...]</code> / <code>${DATA:...}</code> dari Template Editor otomatis ditambahkan di bawah ini. Lengkapi label &amp; keterangan pengisian lalu klik <strong>Simpan Konfigurasi Form</strong>.</p>
                    </div>
                  </div>
                @endif

                <div id="fields-container">
                  @foreach($renderFields as $index => $field)
                    @php
                      $fName = strtolower((string) ($field['name'] ?? ''));
                      $fLabel = (string) ($field['label'] ?? '');
                      $fType = (string) ($field['type'] ?? 'text');
                      $fReq = !empty($field['required']) && $field['required'] !== '0';
                      $fHelp = (string) ($field['help_text'] ?? '');
                      $inTemplate = $fName !== '' && isset($templateKeyLookup[$fName]);
                    @endphp
                    <div class="field-item card shadow-sm mb-3 border-left-4 border-primary" data-existing="1">
                      <div class="card-header border-0 bg-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                        <div class="d-flex align-items-center" style="gap: 8px;">
                          <h6 class="card-title font-weight-bold text-muted small text-uppercase mb-0 field-number">Field #{{ $loop->iteration }}</h6>
                          @if($inTemplate)
                            <span class="badge badge-success small" title="Key ini ditemukan sebagai placeholder di Template Sertifikat">
                              <i class="fas fa-link mr-1"></i> Terpakai di Template
                            </span>
                          @else
                            <span class="badge badge-warning small" title="Key ini belum dipasang sebagai [DATA:{{ strtoupper($fName) }}] di Template">
                              <i class="fas fa-unlink mr-1"></i> Belum di Template
                            </span>
                          @endif
                        </div>
                        <div class="btn-group btn-group-sm">
                          <button type="button" onclick="moveField(this, -1)" class="btn btn-outline-secondary" title="Geser ke Atas">
                            <i class="fas fa-arrow-up"></i>
                          </button>
                          <button type="button" onclick="moveField(this, 1)" class="btn btn-outline-secondary" title="Geser ke Bawah">
                            <i class="fas fa-arrow-down"></i>
                          </button>
                          <button type="button" onclick="removeField(this)" class="btn btn-outline-danger" title="Hapus Field">
                            <i class="fas fa-times mr-1"></i> Hapus
                          </button>
                        </div>
                      </div>
                      <div class="card-body pt-2 pb-3">
                        <div class="row">
                          <div class="col-md-4 mb-3">
                            <label class="small font-weight-bold text-uppercase text-muted mb-1">Label Field <span class="text-danger">*</span></label>
                            <input type="text" name="fields[{{ $index }}][label]" value="{{ $fLabel }}"
                              class="form-control font-weight-bold @error('fields.' . $index . '.label') is-invalid @enderror"
                              placeholder="Contoh: Nama Pimpinan" required>
                            @error('fields.' . $index . '.label')
                              <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                          </div>
                          <div class="col-md-3 mb-3">
                            <label class="small font-weight-bold text-uppercase text-muted mb-1">Key (Unique ID) <span class="text-danger">*</span></label>
                            <input type="text" name="fields[{{ $index }}][name]" value="{{ $fName }}"
                              oninput="handleKeyInput(this)"
                              class="form-control text-monospace bg-light field-key-input @error('fields.' . $index . '.name') is-invalid @enderror"
                              placeholder="nama_pimpinan" required>
                            @error('fields.' . $index . '.name')
                              <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                          </div>
                          <div class="col-md-3 mb-3">
                            <label class="small font-weight-bold text-uppercase text-muted mb-1">Tipe Input</label>
                            <select name="fields[{{ $index }}][type]" class="form-control custom-select font-weight-bold @error('fields.' . $index . '.type') is-invalid @enderror">
                              <option value="text" {{ $fType === 'text' ? 'selected' : '' }}>Teks Biasa</option>
                              <option value="number" {{ $fType === 'number' ? 'selected' : '' }}>Angka</option>
                              <option value="date" {{ $fType === 'date' ? 'selected' : '' }}>Tanggal</option>
                              <option value="textarea" {{ $fType === 'textarea' ? 'selected' : '' }}>Paragraf</option>
                            </select>
                          </div>
                          <div class="col-md-2 mb-3 d-flex align-items-end">
                            <div class="custom-control custom-checkbox mb-2">
                              <input type="checkbox" name="fields[{{ $index }}][required]" value="1" {{ $fReq ? 'checked' : '' }} id="req-{{ $index }}" class="custom-control-input">
                              <label for="req-{{ $index }}" class="custom-control-label small font-weight-bold text-uppercase text-muted" style="padding-top: 2px;">Wajib Diisi</label>
                            </div>
                          </div>
                        </div>

                        <div class="form-group mb-2">
                          <label class="small font-weight-bold text-uppercase text-muted mb-1">
                            <i class="fas fa-info-circle text-info mr-1"></i> Keterangan / Petunjuk Pengisian (Tampil di Form Lembaga)
                          </label>
                          <input type="text" name="fields[{{ $index }}][help_text]" value="{{ $fHelp }}"
                            class="form-control form-control-sm @error('fields.' . $index . '.help_text') is-invalid @enderror"
                            placeholder="Contoh: Silahkan isi dengan huruf kapital, mis. PKBM HARAPAN BANGSA">
                          @error('fields.' . $index . '.help_text')
                            <span class="invalid-feedback">{{ $message }}</span>
                          @enderror
                        </div>

                        <div class="pt-2 border-top d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                          <div class="small text-muted d-flex align-items-center flex-wrap" style="gap: 6px;">
                            <i class="fas fa-code text-primary"></i>
                            <span>Variabel Template:</span>
                            <code class="bg-info-soft px-2 py-1 rounded text-primary font-weight-bold field-placeholder-code">[DATA:{{ strtoupper($fName) }}]</code>
                          </div>
                          <button type="button" class="btn btn-xs btn-outline-primary" onclick="copyPlaceholder(this)">
                            <i class="fas fa-copy mr-1"></i> Salin Variabel
                          </button>
                        </div>
                      </div>
                    </div>
                  @endforeach

                  @foreach($renderSuggested as $sIndex => $field)
                    @php $idx = count($renderFields) + $sIndex; @endphp
                    <div class="field-item card shadow-sm mb-3 border-left-4 border-info" data-existing="0">
                      <div class="card-header border-0 bg-info-soft py-2 px-3 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                        <div class="d-flex align-items-center" style="gap: 8px;">
                          <h6 class="card-title font-weight-bold text-info small text-uppercase mb-0 field-number">
                            <i class="fas fa-magic mr-1"></i> Auto-Generated Field #{{ $idx + 1 }}
                          </h6>
                          <span class="badge badge-info small">Terdeteksi dari Template</span>
                        </div>
                        <div class="btn-group btn-group-sm">
                          <button type="button" onclick="moveField(this, -1)" class="btn btn-outline-secondary bg-white" title="Geser ke Atas">
                            <i class="fas fa-arrow-up"></i>
                          </button>
                          <button type="button" onclick="moveField(this, 1)" class="btn btn-outline-secondary bg-white" title="Geser ke Bawah">
                            <i class="fas fa-arrow-down"></i>
                          </button>
                          <button type="button" onclick="removeField(this)" class="btn btn-outline-danger bg-white" title="Hapus Field">
                            <i class="fas fa-times mr-1"></i> Hapus
                          </button>
                        </div>
                      </div>
                      <div class="card-body pt-2 pb-3">
                        <div class="row">
                          <div class="col-md-4 mb-3">
                            <label class="small font-weight-bold text-uppercase text-muted mb-1">Label Field <span class="text-danger">*</span></label>
                            <input type="text" name="fields[{{ $idx }}][label]" value="{{ $field['label'] }}" class="form-control font-weight-bold border-info" required>
                          </div>
                          <div class="col-md-3 mb-3">
                            <label class="small font-weight-bold text-uppercase text-muted mb-1">Key (Unique ID) <span class="text-danger">*</span></label>
                            <input type="text" name="fields[{{ $idx }}][name]" value="{{ $field['name'] }}" class="form-control text-monospace bg-light border-info field-key-input" readonly required>
                          </div>
                          <div class="col-md-3 mb-3">
                            <label class="small font-weight-bold text-uppercase text-muted mb-1">Tipe Input</label>
                            <select name="fields[{{ $idx }}][type]" class="form-control custom-select font-weight-bold border-info">
                              <option value="text" selected>Teks Biasa</option>
                              <option value="number">Angka</option>
                              <option value="date">Tanggal</option>
                              <option value="textarea">Paragraf</option>
                            </select>
                          </div>
                          <div class="col-md-2 mb-3 d-flex align-items-end">
                            <div class="custom-control custom-checkbox mb-2">
                              <input type="checkbox" name="fields[{{ $idx }}][required]" value="1" checked id="req-{{ $idx }}" class="custom-control-input">
                              <label for="req-{{ $idx }}" class="custom-control-label small font-weight-bold text-uppercase text-muted" style="padding-top: 2px;">Wajib Diisi</label>
                            </div>
                          </div>
                        </div>

                        <div class="form-group mb-2">
                          <label class="small font-weight-bold text-uppercase text-muted mb-1">
                            <i class="fas fa-info-circle text-info mr-1"></i> Keterangan / Petunjuk Pengisian (Tampil di Form Lembaga)
                          </label>
                          <input type="text" name="fields[{{ $idx }}][help_text]" value="{{ $field['help_text'] ?? '' }}"
                            class="form-control form-control-sm"
                            placeholder="Contoh: Silahkan isi dengan huruf kapital">
                        </div>

                        <div class="pt-2 border-top d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                          <div class="small text-muted d-flex align-items-center flex-wrap" style="gap: 6px;">
                            <i class="fas fa-code text-info"></i>
                            <span>Variabel Template:</span>
                            <code class="bg-info-soft px-2 py-1 rounded text-primary font-weight-bold field-placeholder-code">[DATA:{{ strtoupper($field['name']) }}]</code>
                          </div>
                          <button type="button" class="btn btn-xs btn-outline-primary" onclick="copyPlaceholder(this)">
                            <i class="fas fa-copy mr-1"></i> Salin Variabel
                          </button>
                        </div>
                      </div>
                    </div>
                  @endforeach
                </div>

                <div id="empty-state" class="{{ $totalRenderedCount > 0 ? 'd-none' : '' }} py-5 text-center bg-white rounded-lg shadow-sm border border-light">
                  <div class="icon-wrapper mx-auto mb-3" style="width: 70px; height: 70px; background: #f8f9fa;">
                    <i class="fas fa-layer-group fa-2x text-muted opacity-50"></i>
                  </div>
                  <h5 class="font-weight-bold text-dark">Belum ada field tambahan</h5>
                  <p class="text-muted small mx-auto mb-0">Klik tombol <strong>"Tambah Field"</strong> untuk mulai mendefinisikan form perizinan ini.</p>
                </div>
              </div>

              <div class="card-footer bg-white py-3 px-4 border-top d-flex flex-column flex-md-row justify-content-between align-items-center" style="gap: 10px;">
                <div class="small text-muted d-flex align-items-center bg-light px-3 py-2 rounded">
                  <i class="fas fa-lightbulb text-warning mr-2 fa-lg"></i>
                  <span>Gunakan <strong>Key</strong> huruf kecil &amp; underscore (mis. <code>nama_ketua</code>) dan isi <strong>Keterangan Pengisian</strong> agar lembaga tidak salah input.</span>
                </div>
                <button type="submit" class="btn btn-primary shadow-sm px-4 btn-action">
                  <i class="fas fa-save mr-2"></i> Simpan Konfigurasi Form
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Import Excel -->
  <div class="modal fade" id="modalImportExcel" tabindex="-1" role="dialog" aria-labelledby="modalImportExcelLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
        <div class="modal-header bg-success text-white py-3">
          <h5 class="modal-title font-weight-bold" id="modalImportExcelLabel">
            <i class="fas fa-file-excel mr-2"></i> Import Struktur Form dari Excel
          </h5>
          <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form action="{{ route('super_admin.jenis_perizinan.form.import_excel', $jenisPerizinan) }}" method="POST"
          enctype="multipart/form-data" id="form-import-excel">
          @csrf
          <div class="modal-body p-4">
            <div class="alert alert-light border small mb-3">
              <div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap: 6px;">
                <strong class="text-dark"><i class="fas fa-table text-success mr-1"></i> Format Kolom Excel:</strong>
                <a href="{{ route('super_admin.jenis_perizinan.form.template_excel', $jenisPerizinan) }}" class="btn btn-xs btn-outline-primary font-weight-bold">
                  <i class="fas fa-download mr-1"></i> Download Template (.xlsx)
                </a>
              </div>
              <div class="text-muted">
                <code>label</code> (wajib) &bull;
                <code>key</code> (opsional, otomatis snake_case) &bull;
                <code>type</code> (<code>text</code>/<code>number</code>/<code>date</code>/<code>textarea</code>) &bull;
                <code>required</code> (<code>Ya</code>/<code>Tidak</code>) &bull;
                <code>help_text</code> (keterangan pengisian)
              </div>
            </div>

            <div class="form-group">
              <label class="small font-weight-bold text-uppercase text-muted">Pilih File Excel <span class="text-danger">*</span></label>
              <div class="custom-file">
                <input type="file" name="excel_file" id="excel_file" class="custom-file-input"
                  accept=".xlsx,.xls,.csv" required>
                <label class="custom-file-label" for="excel_file">Pilih file .xlsx, .xls, atau .csv...</label>
              </div>
              <small class="text-muted">Maksimal 2MB.</small>
            </div>

            <div class="form-group mb-0">
              <label class="small font-weight-bold text-uppercase text-muted d-block mb-2">Mode Import</label>
              <div class="custom-control custom-radio mb-2">
                <input type="radio" id="importModeMerge" name="import_mode" value="merge" class="custom-control-input" checked>
                <label class="custom-control-label" for="importModeMerge">
                  <strong class="text-dark">Gabung &amp; Perbarui (Disarankan)</strong>
                  <div class="small text-muted">Field baru ditambahkan, key yang sama diperbarui, field lama tetap aman.</div>
                </label>
              </div>
              <div class="custom-control custom-radio">
                <input type="radio" id="importModeReplace" name="import_mode" value="replace" class="custom-control-input">
                <label class="custom-control-label" for="importModeReplace">
                  <strong class="text-danger">Ganti Semua Field</strong>
                  <div class="small text-muted">Seluruh field saat ini akan diganti dengan isi file Excel.</div>
                </label>
              </div>
              @if(($existingSubmissionsCount ?? 0) > 0)
                <div class="alert alert-warning py-2 px-3 small mt-2 mb-0">
                  <i class="fas fa-exclamation-triangle mr-1"></i> Jenis izin ini sudah memiliki <strong>{{ $existingSubmissionsCount }} pengajuan</strong>. Disarankan memakai mode <strong>Gabung &amp; Perbarui</strong>.
                </div>
              @endif
            </div>
          </div>
          <div class="modal-footer bg-light border-0 py-3 px-4">
            <button type="button" class="btn btn-light border font-weight-bold" data-dismiss="modal">Batal</button>
            <button type="submit" id="btn-submit-import-excel" class="btn btn-success font-weight-bold px-4 shadow-sm">
              <i class="fas fa-upload mr-1"></i> Mulai Import
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  @push('scripts')
    <script>
      let fieldCount = {{ $totalRenderedCount }};

      function sanitizeKey(raw) {
        return String(raw || '')
          .toLowerCase()
          .replace(/\s+/g, '_')
          .replace(/[^a-z0-9_]/g, '')
          .replace(/_+/g, '_')
          .replace(/^[^a-z]+/, '');
      }

      function handleKeyInput(input) {
        input.dataset.manual = '1';
        const cleaned = sanitizeKey(input.value);
        if (input.value !== cleaned) {
          input.value = cleaned;
        }
        const card = input.closest('.field-item');
        const codeEl = card ? card.querySelector('.field-placeholder-code') : null;
        if (codeEl) {
          codeEl.textContent = cleaned ? `[DATA:${cleaned.toUpperCase()}]` : '[DATA:KEY]';
        }
      }

      function handleNewLabelInput(labelInput) {
        const card = labelInput.closest('.field-item');
        const keyInput = card ? card.querySelector('.field-key-input') : null;
        if (!keyInput || keyInput.dataset.manual === '1' || keyInput.readOnly) {
          return;
        }
        const suggested = sanitizeKey(labelInput.value);
        keyInput.value = suggested;
        const codeEl = card.querySelector('.field-placeholder-code');
        if (codeEl) {
          codeEl.textContent = suggested ? `[DATA:${suggested.toUpperCase()}]` : '[DATA:KEY]';
        }
      }

      function copyPlaceholder(btn) {
        const card = btn.closest('.field-item');
        const codeEl = card ? card.querySelector('.field-placeholder-code') : null;
        if (!codeEl) return;

        const text = codeEl.textContent.trim();
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(text).then(() => {
            const orig = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check mr-1"></i> Tersalin';
            setTimeout(() => { btn.innerHTML = orig; }, 1200);
          });
        }
      }

      function renumberFields() {
        const items = document.querySelectorAll('#fields-container .field-item');
        items.forEach((item, idx) => {
          const numEl = item.querySelector('.field-number');
          if (numEl && !numEl.innerHTML.includes('fa-magic')) {
            numEl.textContent = `Field #${idx + 1}`;
          }
          // Re-index form input names so server receives exact visual order
          item.querySelectorAll('[name^="fields["]').forEach(el => {
            el.name = el.name.replace(/^fields\[\d+\]/, `fields[${idx}]`);
          });
        });

        const emptyState = document.getElementById('empty-state');
        if (emptyState) {
          emptyState.classList.toggle('d-none', items.length > 0);
        }
      }

      function moveField(btn, direction) {
        const item = btn.closest('.field-item');
        const container = document.getElementById('fields-container');
        if (!item || !container) return;

        if (direction < 0 && item.previousElementSibling) {
          container.insertBefore(item, item.previousElementSibling);
          renumberFields();
        } else if (direction > 0 && item.nextElementSibling) {
          container.insertBefore(item.nextElementSibling, item);
          renumberFields();
        }
      }

      function addField() {
        document.getElementById('empty-state').classList.add('d-none');

        const container = document.getElementById('fields-container');
        const item = document.createElement('div');
        item.className = 'field-item card shadow-sm mb-3 border-left-4 border-success';

        const idx = fieldCount;
        const uid = 'new_' + idx + '_' + Date.now();

        item.innerHTML = `
          <div class="card-header border-0 bg-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
            <div class="d-flex align-items-center" style="gap: 8px;">
              <h6 class="card-title font-weight-bold text-success small text-uppercase mb-0 field-number">Field Baru #${idx + 1}</h6>
              <span class="badge badge-light border text-muted small">Field Baru</span>
            </div>
            <div class="btn-group btn-group-sm">
              <button type="button" onclick="moveField(this, -1)" class="btn btn-outline-secondary" title="Geser ke Atas">
                <i class="fas fa-arrow-up"></i>
              </button>
              <button type="button" onclick="moveField(this, 1)" class="btn btn-outline-secondary" title="Geser ke Bawah">
                <i class="fas fa-arrow-down"></i>
              </button>
              <button type="button" onclick="removeField(this)" class="btn btn-outline-danger" title="Hapus Field">
                <i class="fas fa-times mr-1"></i> Hapus
              </button>
            </div>
          </div>
          <div class="card-body pt-2 pb-3">
            <div class="row">
              <div class="col-md-4 mb-3">
                <label class="small font-weight-bold text-uppercase text-muted mb-1">Label Field <span class="text-danger">*</span></label>
                <input type="text" name="fields[${idx}][label]" oninput="handleNewLabelInput(this)" class="form-control font-weight-bold" placeholder="Contoh: Nama Pimpinan" required>
              </div>
              <div class="col-md-3 mb-3">
                <label class="small font-weight-bold text-uppercase text-muted mb-1">Key (Unique ID) <span class="text-danger">*</span></label>
                <input type="text" name="fields[${idx}][name]" oninput="handleKeyInput(this)" class="form-control text-monospace bg-light field-key-input" placeholder="nama_pimpinan" required>
              </div>
              <div class="col-md-3 mb-3">
                <label class="small font-weight-bold text-uppercase text-muted mb-1">Tipe Input</label>
                <select name="fields[${idx}][type]" class="form-control custom-select font-weight-bold">
                  <option value="text">Teks Biasa</option>
                  <option value="number">Angka</option>
                  <option value="date">Tanggal</option>
                  <option value="textarea">Paragraf</option>
                </select>
              </div>
              <div class="col-md-2 mb-3 d-flex align-items-end">
                <div class="custom-control custom-checkbox mb-2">
                  <input type="checkbox" name="fields[${idx}][required]" value="1" checked id="req-${uid}" class="custom-control-input">
                  <label for="req-${uid}" class="custom-control-label small font-weight-bold text-uppercase text-muted" style="padding-top: 2px;">Wajib Diisi</label>
                </div>
              </div>
            </div>

            <div class="form-group mb-2">
              <label class="small font-weight-bold text-uppercase text-muted mb-1">
                <i class="fas fa-info-circle text-info mr-1"></i> Keterangan / Petunjuk Pengisian (Tampil di Form Lembaga)
              </label>
              <input type="text" name="fields[${idx}][help_text]" class="form-control form-control-sm" placeholder="Contoh: Silahkan isi dengan huruf kapital, mis. PKBM HARAPAN BANGSA">
            </div>

            <div class="pt-2 border-top d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
              <div class="small text-muted d-flex align-items-center flex-wrap" style="gap: 6px;">
                <i class="fas fa-code text-primary"></i>
                <span>Variabel Template:</span>
                <code class="bg-info-soft px-2 py-1 rounded text-primary font-weight-bold field-placeholder-code">[DATA:KEY]</code>
              </div>
              <button type="button" class="btn btn-xs btn-outline-primary" onclick="copyPlaceholder(this)">
                <i class="fas fa-copy mr-1"></i> Salin Variabel
              </button>
            </div>
          </div>
        `;

        container.appendChild(item);
        fieldCount++;
        renumberFields();
      }

      function removeField(btn) {
        if (confirm('Hapus field ini dari konfigurasi formulir?')) {
          const item = btn.closest('.field-item');
          if (item) {
            item.remove();
            renumberFields();
          }
        }
      }

      document.addEventListener('DOMContentLoaded', function () {
        const excelInput = document.getElementById('excel_file');
        if (excelInput) {
          excelInput.addEventListener('change', function () {
            const name = this.files && this.files[0] ? this.files[0].name : 'Pilih file .xlsx, .xls, atau .csv...';
            const label = this.nextElementSibling;
            if (label) label.textContent = name;
          });
        }

        const importForm = document.getElementById('form-import-excel');
        const importBtn = document.getElementById('btn-submit-import-excel');
        if (importForm && importBtn) {
          importForm.addEventListener('submit', function (e) {
            const isReplace = document.getElementById('importModeReplace')?.checked;
            if (isReplace && !confirm('Mode Ganti Semua akan mengganti seluruh konfigurasi field saat ini. Lanjutkan?')) {
              e.preventDefault();
              return;
            }
            importBtn.disabled = true;
            importBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Mengimpor...';
          });
        }
      });
    </script>
  @endpush
@endsection
