@extends('layouts.admin_lembaga')

@section('title', 'Profil Lembaga')

@section('content')
  @php
    $completeness = (int) ($profileCompleteness ?? 0);
    $completenessColor = $completeness >= 80 ? 'success' : ($completeness >= 50 ? 'warning' : 'danger');
  @endphp

  <div class="container-fluid py-3">
    <!-- Breadcrumb & Header -->
    <div class="row mb-4 align-items-end">
      <div class="col-md-8">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb bg-transparent p-0 mb-2 small">
            <li class="breadcrumb-item"><a href="{{ route('admin_lembaga.dashboard') }}"><i class="fas fa-home mr-1"></i> Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Profil Lembaga</li>
          </ol>
        </nav>
        <h1 class="h3 font-weight-bold text-dark mb-1">
          <i class="fas fa-university mr-2 text-primary"></i> Profil &amp; Identitas Lembaga
        </h1>
        <p class="text-muted small mb-0">
          Lengkapi identitas lembaga di bawah ini. Nama, NPSN, dan alamat akan tersinkronisasi otomatis ke dokumen sertifikat perizinan.
        </p>
      </div>
      <div class="col-md-4 text-md-right mt-3 mt-md-0">
        <button type="submit" form="profile-form" class="btn btn-primary shadow-sm px-4 font-weight-bold btn-save-profile">
          <i class="fas fa-save mr-1"></i> Simpan Perubahan
        </button>
      </div>
    </div>

    <!-- Kelengkapan Profil Bar -->
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body py-3 px-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span class="small font-weight-bold text-dark">
            <i class="fas fa-tasks text-{{ $completenessColor }} mr-1"></i> Kelengkapan Profil Lembaga
          </span>
          <span class="badge badge-{{ $completenessColor }} px-2 py-1">{{ $completeness }}% Lengkap</span>
        </div>
        <div class="progress" style="height: 8px;">
          <div class="progress-bar bg-{{ $completenessColor }}" role="progressbar"
            style="width: {{ $completeness }}%" aria-valuenow="{{ $completeness }}" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
      </div>
    </div>

    @if(session('success'))
      <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
        <button type="button" class="close text-white" data-dismiss="alert" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
    @endif

    @if($errors->any())
      <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <h6 class="font-weight-bold mb-1"><i class="fas fa-exclamation-triangle mr-1"></i> Periksa kembali isian profil:</h6>
        <ul class="mb-0 pl-3 small">
          @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
        <button type="button" class="close text-white" data-dismiss="alert" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
    @endif

    <form action="{{ route('admin_lembaga.profile.update') }}" method="POST" enctype="multipart/form-data" id="profile-form">
      @csrf

      <!-- Banner / Sampul Lembaga -->
      <div class="card card-outline card-primary shadow-sm border-0 mb-4 overflow-hidden">
        <div class="card-body p-0 position-relative">
          <div class="sampul-container bg-light" style="height: 200px; cursor: pointer; overflow: hidden; position: relative;"
            onclick="document.getElementById('sampul-input').click()">
            @if($lembaga->sampul)
              <img src="{{ Storage::url($lembaga->sampul) }}" id="sampul-preview" alt="Sampul Lembaga"
                class="w-100 h-100" style="object-fit: cover;">
              <div id="sampul-fallback" class="d-none h-100 flex-column align-items-center justify-content-center text-muted">
                <i class="fas fa-image fa-3x mb-2 opacity-50"></i>
                <span class="small font-weight-bold">Klik untuk unggah Banner / Sampul Lembaga</span>
                <span class="x-small">Rekomendasi: 1200&times;400 px (JPG/PNG/WebP, Maks 5MB)</span>
              </div>
            @else
              <img src="" id="sampul-preview" alt="Sampul Lembaga" class="w-100 h-100 d-none" style="object-fit: cover;">
              <div id="sampul-fallback" class="d-flex h-100 flex-column align-items-center justify-content-center text-muted">
                <i class="fas fa-image fa-3x mb-2 opacity-50"></i>
                <span class="small font-weight-bold">Klik untuk unggah Banner / Sampul Lembaga</span>
                <span class="x-small">Rekomendasi: 1200&times;400 px (JPG/PNG/WebP, Maks 5MB)</span>
              </div>
            @endif
            <div class="position-absolute bg-primary text-white px-3 py-1 rounded-pill shadow small font-weight-bold"
              style="bottom: 14px; right: 14px;">
              <i class="fas fa-camera mr-1"></i> Ganti Sampul
            </div>
          </div>
          <input type="file" name="sampul" id="sampul-input" class="d-none"
            accept="image/jpeg,image/png,image/webp"
            onchange="previewImage(this, 'sampul-preview', 'sampul-fallback', 5, 'remove_sampul')">
        </div>
        @if($lembaga->sampul || $errors->has('sampul'))
          <div class="card-footer bg-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
            <div>
              @error('sampul')
                <span class="text-danger small font-weight-bold">{{ $message }}</span>
              @enderror
            </div>
            @if($lembaga->sampul)
              <div class="custom-control custom-checkbox">
                <input type="checkbox" name="remove_sampul" value="1" class="custom-control-input" id="remove_sampul">
                <label class="custom-control-label small text-danger" for="remove_sampul">Hapus banner sampul saat disimpan</label>
              </div>
            @endif
          </div>
        @endif
      </div>

      <div class="row">
        <!-- Left Column: Logo & Contacts -->
        <div class="col-lg-4">
          <!-- Logo Card -->
          <div class="card card-outline card-primary shadow-sm border-0 mb-4">
            <div class="card-header bg-white border-bottom py-3 text-center">
              <h3 class="card-title font-weight-bold small text-uppercase text-muted w-100 mb-0">
                <i class="fas fa-shield-alt text-primary mr-1"></i> Logo Institusi Resmi
              </h3>
            </div>
            <div class="card-body text-center p-4">
              <div class="logo-dropzone rounded-circle shadow-sm border d-flex align-items-center justify-content-center bg-white position-relative mx-auto mb-3"
                style="width: 140px; height: 140px; padding: 10px; cursor: pointer;"
                onclick="document.getElementById('logo-input').click()">
                @if($lembaga->logo)
                  <img src="{{ Storage::url($lembaga->logo) }}" id="logo-preview" alt="Logo Lembaga"
                    class="w-100 h-100" style="object-fit: contain;">
                  <i id="logo-fallback" class="fas fa-school fa-3x text-muted opacity-50 d-none"></i>
                @else
                  <img src="" id="logo-preview" alt="Logo Lembaga" class="w-100 h-100 d-none" style="object-fit: contain;">
                  <i id="logo-fallback" class="fas fa-school fa-3x text-muted opacity-50"></i>
                @endif
                <div class="position-absolute bg-primary text-white rounded-circle shadow d-flex align-items-center justify-content-center"
                  style="width: 34px; height: 34px; bottom: 4px; right: 4px;">
                  <i class="fas fa-camera small"></i>
                </div>
              </div>
              <input type="file" name="logo" id="logo-input" class="d-none"
                accept="image/jpeg,image/png,image/webp"
                onchange="previewImage(this, 'logo-preview', 'logo-fallback', 2, 'remove_logo')">

              @error('logo')
                <div class="text-danger small font-weight-bold mb-2">{{ $message }}</div>
              @enderror

              <p class="text-muted x-small mb-2">
                Format: JPG, PNG, WebP (Maks 2MB). Disarankan PNG latar transparan.
              </p>

              @if($lembaga->logo)
                <div class="custom-control custom-checkbox d-inline-block mt-1">
                  <input type="checkbox" name="remove_logo" value="1" class="custom-control-input" id="remove_logo">
                  <label class="custom-control-label small text-danger" for="remove_logo">Hapus logo saat disimpan</label>
                </div>
              @endif
            </div>
          </div>

          <!-- Contact Card -->
          <div class="card card-outline card-success shadow-sm border-0 mb-4">
            <div class="card-header bg-white border-bottom py-3">
              <h3 class="card-title font-weight-bold small text-uppercase text-dark mb-0">
                <i class="fas fa-address-book mr-2 text-success"></i> Kontak &amp; Lokasi
              </h3>
            </div>
            <div class="card-body p-4">
              <div class="form-group">
                <label class="small font-weight-bold text-uppercase text-muted">Nomor Telepon</label>
                <input type="text" name="telepon" value="{{ old('telepon', $lembaga->telepon) }}"
                  class="form-control @error('telepon') is-invalid @enderror" placeholder="0262-xxx-xxx / 08xx">
                @error('telepon')
                  <span class="invalid-feedback">{{ $message }}</span>
                @enderror
              </div>
              <div class="form-group">
                <label class="small font-weight-bold text-uppercase text-muted">Email Resmi</label>
                <input type="email" name="email" value="{{ old('email', $lembaga->email) }}"
                  class="form-control @error('email') is-invalid @enderror" placeholder="admin@lembaga.sch.id">
                @error('email')
                  <span class="invalid-feedback">{{ $message }}</span>
                @enderror
              </div>
              <div class="form-group">
                <label class="small font-weight-bold text-uppercase text-muted">Website</label>
                <input type="url" name="website" value="{{ old('website', $lembaga->website) }}"
                  class="form-control @error('website') is-invalid @enderror" placeholder="https://pkbm.sch.id">
                @error('website')
                  <span class="invalid-feedback">{{ $message }}</span>
                @enderror
              </div>
              <div class="form-group">
                <label class="small font-weight-bold text-uppercase text-muted">Kecamatan <span class="text-danger">*</span></label>
                <input type="text" name="kecamatan" value="{{ old('kecamatan', $lembaga->kecamatan) }}"
                  class="form-control @error('kecamatan') is-invalid @enderror" placeholder="Contoh: GARUT KOTA" required>
                @error('kecamatan')
                  <span class="invalid-feedback">{{ $message }}</span>
                @enderror
              </div>
              <div class="form-group mb-0">
                <label class="small font-weight-bold text-uppercase text-muted">Alamat Lengkap <span class="text-danger">*</span></label>
                <textarea name="alamat" rows="4" class="form-control @error('alamat') is-invalid @enderror"
                  placeholder="Jl. Raya Garut - Tasikmalaya No. 123, Garut" required>{{ old('alamat', $lembaga->alamat) }}</textarea>
                @error('alamat')
                  <span class="invalid-feedback">{{ $message }}</span>
                @enderror
                <small class="text-muted font-italic">Alamat ini akan dicetak langsung pada sertifikat perizinan.</small>
              </div>
            </div>
          </div>
        </div>

        <!-- Right Column: Identity, Legalities, & Vision -->
        <div class="col-lg-8">
          <!-- Main Identity Card -->
          <div class="card card-outline card-primary shadow-sm border-0 mb-4">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
              <h3 class="card-title font-weight-bold small text-uppercase text-dark mb-0">
                <i class="fas fa-id-card mr-2 text-primary"></i> Identitas Satuan Pendidikan
              </h3>
              <div class="small">
                <span class="badge badge-primary px-2 py-1">Jenjang: {{ $lembaga->jenjang ?? '-' }}</span>
                @if($lembaga->dinas?->nama)
                  <span class="badge badge-light border text-muted px-2 py-1 ml-1">{{ $lembaga->dinas->nama }}</span>
                @endif
              </div>
            </div>
            <div class="card-body p-4">
              <div class="row">
                <div class="col-md-8 form-group">
                  <label class="small font-weight-bold text-uppercase text-muted">Nama Lembaga <span class="text-danger">*</span></label>
                  <input type="text" name="nama_lembaga" value="{{ old('nama_lembaga', $lembaga->nama_lembaga) }}"
                    class="form-control font-weight-bold @error('nama_lembaga') is-invalid @enderror"
                    required placeholder="Contoh: PKBM HARAPAN BANGSA">
                  @error('nama_lembaga')
                    <span class="invalid-feedback">{{ $message }}</span>
                  @enderror
                </div>
                <div class="col-md-4 form-group">
                  <label class="small font-weight-bold text-uppercase text-muted">NPSN <span class="text-danger">*</span></label>
                  <input type="text" name="npsn" value="{{ old('npsn', $lembaga->npsn) }}"
                    class="form-control font-weight-bold @error('npsn') is-invalid @enderror"
                    required placeholder="8 Digit NPSN">
                  @error('npsn')
                    <span class="invalid-feedback">{{ $message }}</span>
                  @enderror
                </div>
              </div>
              <div class="row">
                <div class="col-md-6 form-group mb-md-0">
                  <label class="small font-weight-bold text-uppercase text-muted">Status Kepemilikan</label>
                  @php $selectedOwner = old('status_kepemilikan', $lembaga->status_kepemilikan); @endphp
                  <select name="status_kepemilikan" class="form-control custom-select @error('status_kepemilikan') is-invalid @enderror">
                    <option value="">-- Pilih Status --</option>
                    @foreach(['Yayasan', 'Negeri', 'Swasta', 'Lainnya'] as $ownerOpt)
                      <option value="{{ $ownerOpt }}" {{ $selectedOwner === $ownerOpt ? 'selected' : '' }}>{{ $ownerOpt }}</option>
                    @endforeach
                  </select>
                  @error('status_kepemilikan')
                    <span class="invalid-feedback">{{ $message }}</span>
                  @enderror
                </div>
                <div class="col-md-6 form-group mb-0">
                  <label class="small font-weight-bold text-uppercase text-muted">Akreditasi</label>
                  @php $selectedAkred = old('akreditasi', $lembaga->akreditasi); @endphp
                  <select name="akreditasi" class="form-control custom-select @error('akreditasi') is-invalid @enderror">
                    <option value="">Belum Terakreditasi</option>
                    <option value="A" {{ $selectedAkred === 'A' ? 'selected' : '' }}>Grade A</option>
                    <option value="B" {{ $selectedAkred === 'B' ? 'selected' : '' }}>Grade B</option>
                    <option value="C" {{ $selectedAkred === 'C' ? 'selected' : '' }}>Grade C</option>
                  </select>
                  @error('akreditasi')
                    <span class="invalid-feedback">{{ $message }}</span>
                  @enderror
                </div>
              </div>
              <small class="text-muted d-block mt-3">
                <i class="fas fa-lock mr-1"></i> Jenjang pendidikan (<strong>{{ $lembaga->jenjang ?? '-' }}</strong>) dikelola oleh Super Admin Dinas untuk menjaga akurasi alur verifikasi bidang.
              </small>
            </div>
          </div>

          <!-- Legalities Card -->
          <div class="card card-outline card-indigo shadow-sm border-0 mb-4" style="border-top-color: #6610f2;">
            <div class="card-header bg-white border-bottom py-3">
              <h3 class="card-title font-weight-bold small text-uppercase text-dark mb-0">
                <i class="fas fa-file-signature mr-2 text-indigo"></i> Legalitas &amp; SK Pendirian
              </h3>
            </div>
            <div class="card-body p-4">
              <div class="row">
                <div class="col-md-6 form-group">
                  <label class="small font-weight-bold text-uppercase text-muted">SK Pendirian Lembaga</label>
                  <input type="text" name="sk_pendirian" value="{{ old('sk_pendirian', $lembaga->sk_pendirian) }}"
                    class="form-control @error('sk_pendirian') is-invalid @enderror" placeholder="Nomor SK Pendirian">
                  @error('sk_pendirian')
                    <span class="invalid-feedback">{{ $message }}</span>
                  @enderror
                </div>
                <div class="col-md-6 form-group">
                  <label class="small font-weight-bold text-uppercase text-muted">Tanggal SK Pendirian</label>
                  <input type="date" name="tanggal_sk_pendirian"
                    value="{{ old('tanggal_sk_pendirian', $lembaga->tanggal_sk_pendirian ? $lembaga->tanggal_sk_pendirian->format('Y-m-d') : '') }}"
                    class="form-control @error('tanggal_sk_pendirian') is-invalid @enderror">
                  @error('tanggal_sk_pendirian')
                    <span class="invalid-feedback">{{ $message }}</span>
                  @enderror
                </div>
              </div>
              <div class="row">
                <div class="col-md-6 form-group mb-md-0">
                  <label class="small font-weight-bold text-uppercase text-muted">SK Izin Operasional</label>
                  <input type="text" name="sk_izin_operasional"
                    value="{{ old('sk_izin_operasional', $lembaga->sk_izin_operasional) }}"
                    class="form-control @error('sk_izin_operasional') is-invalid @enderror"
                    placeholder="Nomor SK Izin Operasional">
                  @error('sk_izin_operasional')
                    <span class="invalid-feedback">{{ $message }}</span>
                  @enderror
                </div>
                <div class="col-md-6 form-group mb-0">
                  <label class="small font-weight-bold text-uppercase text-muted">Masa Berlaku Izin</label>
                  <input type="date" name="masa_berlaku_izin"
                    value="{{ old('masa_berlaku_izin', $lembaga->masa_berlaku_izin ? $lembaga->masa_berlaku_izin->format('Y-m-d') : '') }}"
                    class="form-control @error('masa_berlaku_izin') is-invalid @enderror">
                  @error('masa_berlaku_izin')
                    <span class="invalid-feedback">{{ $message }}</span>
                  @enderror
                </div>
              </div>
            </div>
          </div>

          <!-- Vision Card -->
          <div class="card card-outline card-warning shadow-sm border-0 mb-4">
            <div class="card-header bg-white border-bottom py-3">
              <h3 class="card-title font-weight-bold small text-uppercase text-dark mb-0">
                <i class="fas fa-lightbulb mr-2 text-warning"></i> Visi Lembaga
              </h3>
            </div>
            <div class="card-body p-4">
              <div class="form-group mb-0">
                <label class="small font-weight-bold text-uppercase text-muted">Kalimat Visi</label>
                <textarea name="visi" rows="3" class="form-control @error('visi') is-invalid @enderror"
                  placeholder="Contoh: Menjadi lembaga pendidikan yang unggul, berkarakter, dan inklusif.">{{ old('visi', $lembaga->visi) }}</textarea>
                @error('visi')
                  <span class="invalid-feedback">{{ $message }}</span>
                @enderror
                <small class="text-muted">Visi ini mencerminkan orientasi dan tujuan pendidikan lembaga Anda.</small>
              </div>
            </div>
          </div>

          <!-- Bottom Save Bar -->
          <div class="text-right mb-4">
            <button type="submit" class="btn btn-primary btn-lg px-5 shadow-sm font-weight-bold btn-save-profile">
              <i class="fas fa-save mr-2"></i> Simpan Perubahan Profil
            </button>
          </div>
        </div>
      </div>
    </form>
  </div>
@endsection

@push('styles')
  <style>
    .x-small {
      font-size: 0.75rem;
    }

    .text-indigo {
      color: #6610f2;
    }

    .card-indigo {
      border-top-color: #6610f2 !important;
    }

    .logo-dropzone {
      transition: all 0.2s ease-in-out;
    }

    .logo-dropzone:hover {
      border-color: #007bff !important;
      transform: scale(1.03);
    }
  </style>
@endpush

@push('scripts')
  <script>
    function previewImage(input, previewId, fallbackId, maxMb, removeCheckboxId) {
      if (!input.files || !input.files[0]) return;
      const file = input.files[0];

      if (file.size > maxMb * 1024 * 1024) {
        alert(`Ukuran file melebihi batas maksimal ${maxMb}MB.`);
        input.value = '';
        return;
      }

      const removeCheckbox = removeCheckboxId ? document.getElementById(removeCheckboxId) : null;
      if (removeCheckbox) {
        removeCheckbox.checked = false;
      }

      const reader = new FileReader();
      reader.onload = function (e) {
        const preview = document.getElementById(previewId);
        const fallback = document.getElementById(fallbackId);

        if (preview) {
          preview.src = e.target.result;
          preview.classList.remove('d-none');
        }
        if (fallback) {
          fallback.classList.add('d-none');
          fallback.classList.remove('d-flex');
        }
      };
      reader.readAsDataURL(file);
    }

    document.addEventListener('DOMContentLoaded', function () {
      const form = document.getElementById('profile-form');
      const saveButtons = document.querySelectorAll('.btn-save-profile');
      if (form) {
        form.addEventListener('submit', function () {
          saveButtons.forEach(btn => {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...';
          });
        });
      }
    });
  </script>
@endpush
