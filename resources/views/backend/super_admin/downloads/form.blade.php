@extends('layouts.backend')

@section('title', isset($download) ? 'Edit File Unduhan' : 'Tambah File Unduhan')
@section('breadcrumb', isset($download) ? 'Edit Unduhan' : 'Tambah Unduhan')

@section('content')
  <div class="container-fluid">
    <div class="mb-3">
      <a href="{{ route('super_admin.downloads.index') }}" class="btn btn-default btn-sm shadow-sm">
        <i class="fas fa-arrow-left mr-1"></i> Kembali ke Pusat Unduhan
      </a>
    </div>

    <div class="card card-outline card-primary shadow-sm border-0">
      <div class="card-header bg-white py-3">
        <h3 class="card-title font-weight-bold text-dark mb-0">
          <i class="fas {{ isset($download) ? 'fa-edit text-warning' : 'fa-upload text-primary' }} mr-2"></i>
          {{ isset($download) ? 'Perbarui File Unduhan' : 'Tambah File Unduhan Baru' }}
        </h3>
      </div>

      <form action="{{ isset($download) ? route('super_admin.downloads.update', $download) : route('super_admin.downloads.store') }}"
        method="POST" enctype="multipart/form-data" id="download-form">
        @csrf
        @if(isset($download))
          @method('PUT')
        @endif

        <div class="card-body">
          @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              <h6 class="font-weight-bold mb-1"><i class="fas fa-exclamation-triangle mr-1"></i> Periksa kembali isian formulir:</h6>
              <ul class="mb-0 pl-3 small">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
              <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
          @endif

          <div class="form-group">
            <label for="judul">Judul / Nama File <span class="text-danger">*</span></label>
            <input type="text" class="form-control @error('judul') is-invalid @enderror" id="judul" name="judul"
              value="{{ old('judul', $download->judul ?? '') }}" required placeholder="Contoh: Formulir Pendaftaran Izin Operasional PAUD">
            @error('judul')
              <span class="invalid-feedback">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group">
            <label for="file">File Unduhan @if(!isset($download)) <span class="text-danger">*</span> @endif</label>
            <div class="custom-file">
              <input type="file" class="custom-file-input @error('file') is-invalid @enderror" id="file" name="file"
                accept=".pdf,.doc,.docx,.xls,.xlsx,.zip,.rar" {{ !isset($download) ? 'required' : '' }}>
              <label class="custom-file-label" for="file">Pilih file...</label>
            </div>
            @error('file')
              <div class="text-danger small mt-1 font-weight-bold">{{ $message }}</div>
            @enderror
            <small class="form-text text-muted">Format yang didukung: PDF, DOC, DOCX, XLS, XLSX, ZIP, RAR. Maksimal 10MB.</small>

            @if(isset($download) && $download->file_path)
              @php $hasFile = $download->resolveStorageLocation() !== null; @endphp
              <div class="mt-2 p-2 bg-light rounded border small d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                <div>
                  <span class="badge badge-info mr-1">File saat ini</span>
                  <strong>{{ basename($download->file_path) }}</strong>
                  @if($hasFile && $download->human_file_size)
                    <span class="text-muted ml-1">({{ $download->human_file_size }})</span>
                  @elseif(!$hasFile)
                    <span class="badge badge-danger ml-1">File fisik tidak ditemukan — silakan unggah ulang</span>
                  @endif
                </div>
                @if($hasFile)
                  <a href="{{ route('super_admin.downloads.download', $download) }}" class="btn btn-xs btn-outline-primary font-weight-bold">
                    <i class="fas fa-download mr-1"></i> Unduh File Lama
                  </a>
                @endif
              </div>
              <small class="text-muted d-block mt-1">Kosongkan input file jika tidak ingin mengganti file yang sudah ada.</small>
            @endif
          </div>

          <div class="form-group">
            <label for="keterangan">Keterangan / Deskripsi</label>
            <textarea class="form-control @error('keterangan') is-invalid @enderror" id="keterangan" name="keterangan"
              rows="3" placeholder="Penjelasan singkat kegunaan file ini (opsional)...">{{ old('keterangan', $download->keterangan ?? '') }}</textarea>
            @error('keterangan')
              <span class="invalid-feedback">{{ $message }}</span>
            @enderror
          </div>

          <div class="form-group mb-0">
            <input type="hidden" name="is_active" value="0">
            <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success">
              <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1"
                {{ old('is_active', isset($download) ? ($download->is_active ? '1' : '0') : '1') == '1' ? 'checked' : '' }}>
              <label class="custom-control-label font-weight-bold" for="is_active">Aktifkan File Ini (Tampil &amp; Bisa Diunduh Publik)</label>
            </div>
          </div>
        </div>

        <div class="card-footer bg-light text-right">
          <a href="{{ route('super_admin.downloads.index') }}" class="btn btn-default mr-2">Batal</a>
          <button type="submit" id="btn-save-download" class="btn btn-primary px-4 font-weight-bold shadow-sm">
            <i class="fas fa-save mr-1"></i> {{ isset($download) ? 'Simpan Perubahan' : 'Simpan File' }}
          </button>
        </div>
      </form>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  $(document).ready(function () {
    $('#file').on('change', function () {
      const file = this.files && this.files[0];
      if (!file) {
        $(this).next('.custom-file-label').text('Pilih file...');
        return;
      }
      if (file.size > 10 * 1024 * 1024) {
        alert('Ukuran file melebihi batas maksimal 10MB.');
        this.value = '';
        $(this).next('.custom-file-label').text('Pilih file...');
        return;
      }
      $(this).next('.custom-file-label').text(file.name);
    });

    $('#download-form').on('submit', function () {
      const btn = $('#btn-save-download');
      btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');
    });
  });
</script>
@endpush
