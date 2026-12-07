@extends('layouts.backend')

@section('title', 'Pengaturan Akun')
@section('breadcrumb', 'Setting')

@section('content')
  <div class="container-fluid">
    <div class="row">
      <div class="col-md-3">
        <div class="card card-primary card-outline shadow-sm">
          <div class="card-body box-profile">
            <div class="text-center mb-3">
              <div id="profile-preview-card"
                class="profile-user-img img-fluid img-circle shadow-sm overflow-hidden border-2"
                style="width: 100px; height: 100px; padding: 0;">
                @if($user->photo)
                  <img src="{{ Storage::url($user->photo) }}" class="h-100 w-100 object-cover">
                @else
                  <img
                    src="https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&size=128&background=EBF4FF&color=7F9CF5"
                    class="h-100 w-100 object-cover">
                @endif
              </div>
            </div>
            <h3 class="profile-username text-center font-weight-bold">{{ $user->name }}</h3>
            <p class="text-muted text-center text-uppercase small font-weight-bold">
              {{ str_replace('_', ' ', $user->getRoleNames()->first()) }}
            </p>

            <div class="text-center mt-2 mb-4">
              <span class="badge badge-success px-3 py-1 shadow-sm"><i class="fas fa-check-circle mr-1"></i> Aktif</span>
            </div>

            <ul class="list-group list-group-unbordered mb-3">
              <li class="list-group-item px-0 border-top-0">
                <b>Bergabung</b> <a class="float-right text-dark">{{ $user->created_at->format('d M Y') }}</a>
              </li>
              <li class="list-group-item px-0">
                <b>Dinas</b> <a class="float-right text-dark truncate d-inline-block" style="max-width: 150px;"
                  title="{{ $user->dinas->nama ?? 'Dinas Belum Diatur' }}">{{ $user->dinas->nama ?? 'Belum Diatur' }}</a>
              </li>
            </ul>
          </div>
        </div>

        <div class="card card-info shadow-sm bg-light-info border-0">
          <div class="card-body p-3">
            <div class="d-flex align-items-start">
              <i class="fas fa-shield-alt text-info mt-1 mr-3"></i>
              <div>
                <h6 class="font-weight-bold text-info mb-1">Status Keamanan</h6>
                <p class="small text-muted mb-0">Akun Anda dilindungi dengan sistem enkripsi standar dan kebijakan dinas.
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-9">
        <div class="card card-primary card-outline card-tabs shadow-sm">
          <div class="card-header p-0 pt-1 border-bottom-0">
            <ul class="nav nav-tabs" id="settingTabs" role="tablist">
              <li class="nav-item">
                <a class="nav-link active font-weight-bold" id="tab-profile-link" data-toggle="pill" href="#tab-profile"
                  role="tab">
                  <i class="fas fa-user-circle mr-1"></i> Profil Saya
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link font-weight-bold" id="tab-instansi-link" data-toggle="pill" href="#tab-instansi"
                  role="tab">
                  <i class="fas fa-building mr-1"></i> Instansi & Aplikasi
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link font-weight-bold" id="tab-security-link" data-toggle="pill" href="#tab-security"
                  role="tab">
                  <i class="fas fa-lock mr-1"></i> Keamanan
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link font-link font-weight-bold" id="tab-smtp-link" data-toggle="pill" href="#tab-smtp"
                  role="tab">
                  <i class="fas fa-envelope mr-1"></i> Email & SMTP
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link font-weight-bold" id="tab-maintenance-link" data-toggle="pill" href="#tab-maintenance"
                  role="tab">
                  <i class="fas fa-tools mr-1"></i> Pemeliharaan
                </a>
              </li>
            </ul>
          </div>
          <div class="card-body">
            <div class="tab-content" id="settingTabsContent">

              <div class="tab-pane fade show active" id="tab-profile" role="tabpanel">
                <div class="mb-4">
                  <h4 class="font-weight-bold text-dark mb-1">Profil Saya</h4>
                  <p class="text-muted small">Informasi dasar akun pengguna Anda.</p>
                </div>

                <form action="{{ route('super_admin.settings.profile.update') }}" method="POST"
                  enctype="multipart/form-data">
                  @csrf
                  <div class="row">
                    <div class="col-md-3 text-center mb-3">
                      <div class="position-relative d-inline-block">
                        <div id="profile-preview-container"
                          class="rounded-circle shadow-sm overflow-hidden border border-secondary bg-light mx-auto"
                          style="width: 120px; height: 120px;">
                          @if($user->photo)
                            <img src="{{ Storage::url($user->photo) }}" class="h-100 w-100 object-cover">
                          @else
                            <img
                              src="https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&size=128&background=EBF4FF&color=7F9CF5"
                              class="h-100 w-100 object-cover">
                          @endif
                        </div>
                        <label class="btn btn-sm btn-primary btn-circle position-absolute"
                          style="bottom: 5px; right: 5px; width: 32px; height: 32px; padding: 6px 0;">
                          <i class="fas fa-camera fa-sm"></i>
                          <input type="file" name="photo" class="d-none" accept="image/*">
                        </label>
                      </div>
                    </div>
                    <div class="col-md-9">
                      <div class="form-group">
                        <label class="small font-weight-bold text-muted text-uppercase">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control"
                          required>
                      </div>
                      <div class="form-group">
                        <label class="small font-weight-bold text-muted text-uppercase">Email Dinas</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control"
                          required>
                      </div>
                      <div class="text-right mt-4">
                        <button type="submit" class="btn btn-primary px-4 font-weight-bold">
                          <i class="fas fa-save mr-1"></i> Simpan Perubahan
                        </button>
                      </div>
                    </div>
                  </div>
                </form>
              </div>

              <div class="tab-pane fade" id="tab-instansi" role="tabpanel">
                <div class="mb-4">
                  <h4 class="font-weight-bold text-dark mb-1">Instansi & Aplikasi</h4>
                  <p class="text-muted small">Konfigurasi branding untuk seluruh dashboard dinas Anda.</p>
                </div>

                <form action="{{ route('super_admin.settings.app.update') }}" method="POST" enctype="multipart/form-data">
                  @csrf
                  <div class="row">
                    <div class="col-md-6 border-right">
                      <div class="form-group">
                        <label class="small font-weight-bold text-muted text-uppercase">Nama Aplikasi</label>
                        <input type="text" name="app_name"
                          value="{{ old('app_name', $dinas->app_name ?? 'Sistem Perizinan') }}" class="form-control"
                          required>
                      </div>
                      <div class="form-group">
                        <label class="small font-weight-bold text-muted text-uppercase">Logo Instansi</label>
                        <div class="d-flex align-items-center bg-light p-2 rounded">
                          <div id="logo-preview-container"
                            class="bg-white border text-center d-flex align-items-center justify-content-center mr-3 rounded overflow-hidden"
                            style="width: 60px; height: 60px; padding: 5px;">
                            @if($dinas->logo)
                              <img src="{{ Storage::url($dinas->logo) }}"
                                style="max-width: 100%; max-height: 100%; object-fit: contain;">
                            @else
                              <i class="fas fa-image text-light fa-2x"></i>
                            @endif
                          </div>
                          <label class="btn btn-sm btn-link font-weight-bold mb-0 text-primary p-0">
                            Ganti Logo
                            <input type="file" name="logo" class="d-none" accept="image/*">
                          </label>
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="small font-weight-bold text-muted text-uppercase">Stempel Digital (PNG)</label>
                        <div class="d-flex align-items-center bg-light p-2 rounded">
                          <div id="stempel-preview-container"
                            class="bg-white border text-center d-flex align-items-center justify-content-center mr-3 rounded overflow-hidden"
                            style="width: 60px; height: 60px; padding: 5px;">
                            @if($dinas->stempel_img)
                              <img src="{{ Storage::url($dinas->stempel_img) }}"
                                style="max-width: 100%; max-height: 100%; object-fit: contain;">
                            @else
                              <i class="fas fa-stamp text-light fa-2x"></i>
                            @endif
                          </div>
                          <label class="btn btn-sm btn-link font-weight-bold mb-0 text-primary p-0">
                            Ganti Stempel
                            <input type="file" name="stempel_img" class="d-none" accept="image/png">
                          </label>
                        </div>
                      </div>

                      <hr class="my-3">
                      <div class="bg-light p-3 rounded border">
                        <h6 class="font-weight-bold text-dark mb-2">
                          <i class="fas fa-qrcode text-primary mr-1"></i> URL Verifikasi Barcode / QR Code
                        </h6>
                        <div class="form-group mb-2">
                          <label class="x-small font-weight-bold text-muted text-uppercase">Domain Aplikasi Perizinan (Opsional)</label>
                          <input type="text" name="qr_verify_base_url" id="qr_verify_base_url"
                            value="{{ old('qr_verify_base_url', $dinas->qr_verify_base_url) }}"
                            class="form-control form-control-sm @error('qr_verify_base_url') is-invalid @enderror"
                            placeholder="https://perizinan.disdik.garutkab.go.id">
                          @error('qr_verify_base_url')
                            <span class="invalid-feedback" role="alert">
                              <strong>{{ $message }}</strong>
                            </span>
                          @enderror
                          <small class="text-muted d-block mt-1">
                            Kosongkan agar otomatis mengikuti domain web aktif. Isi domain publik aplikasi <strong>perizinan ini</strong> (bukan web profil dinas terpisah) agar QR Code tetap valid meski dicetak dari localhost/IP internal.
                          </small>
                        </div>

                        <div class="p-2 bg-white rounded border mt-2">
                          <div class="d-flex align-items-center">
                            @if(!empty($sampleQrSvgDataUri))
                              <div class="mr-3 text-center flex-shrink-0">
                                <img src="{{ $sampleQrSvgDataUri }}" alt="Preview QR"
                                  class="border rounded p-1 bg-white" style="width: 72px; height: 72px;">
                                <div class="text-muted" style="font-size: 10px;">QR Tersimpan</div>
                              </div>
                            @endif
                            <div class="flex-grow-1" style="min-width: 0;">
                              <div class="x-small font-weight-bold text-muted text-uppercase mb-1">Preview Link Hasil Scan</div>
                              <code id="qr-url-live-preview" class="d-block small text-primary text-break">{{ $sampleQrUrl ?? (rtrim(url('/'), '/') . '/verify/contoh-token-verifikasi') }}</code>
                              <div id="qr-url-local-warning" class="mt-2 {{ ($isQrUrlLocal ?? false) ? '' : 'd-none' }}">
                                <span class="badge badge-warning text-dark">
                                  <i class="fas fa-exclamation-triangle mr-1"></i> Domain Lokal — tidak bisa di-scan dari HP publik
                                </span>
                              </div>
                              <div id="qr-url-invalid-warning" class="mt-2 d-none">
                                <span class="badge badge-danger">
                                  <i class="fas fa-times-circle mr-1"></i> Format harus diawali https:// atau http://
                                </span>
                              </div>
                            </div>
                          </div>
                        </div>
                        <small class="text-muted d-block mt-2" style="font-size: 11px;">
                          <i class="fas fa-info-circle mr-1"></i> Berlaku otomatis untuk cetak HTML, PDF, dan Word — termasuk cetak ulang dokumen lama tanpa mengubah keaslian arsip/hash dokumen.
                        </small>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="row">
                        <div class="col-6 form-group">
                          <label class="small font-weight-bold text-muted text-uppercase">Kode Surat</label>
                          <input type="text" name="kode_surat" value="{{ old('kode_surat', $dinas->kode_surat) }}"
                            class="form-control" placeholder="Ex: DISDIK" required>
                        </div>
                        <div class="col-6 form-group">
                          <label class="small font-weight-bold text-muted text-uppercase">Pangkat</label>
                          <input type="text" name="pimpinan_pangkat"
                            value="{{ old('pimpinan_pangkat', $dinas->pimpinan_pangkat) }}" class="form-control"
                            placeholder="Ex: Pembina, IV/a">
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="small font-weight-bold text-muted text-uppercase">Alamat Dinas</label>
                        <input type="text" name="alamat" value="{{ old('alamat', $dinas->alamat) }}" class="form-control"
                          placeholder="Jl. Jenderal Sudirman No. 1">
                        <small class="text-muted">Tampil di Kop Surat sertifikat dan Tanda Terima.</small>
                      </div>
                      <div class="row">
                        <div class="col-md-4 form-group">
                          <label class="small font-weight-bold text-muted text-uppercase">Telepon</label>
                          <input type="text" name="telepon" value="{{ old('telepon', $dinas->telepon) }}" class="form-control"
                            placeholder="(0262)233155">
                        </div>
                        <div class="col-md-4 form-group">
                          <label class="small font-weight-bold text-muted text-uppercase">Email Dinas</label>
                          <input type="email" name="email" value="{{ old('email', $dinas->email) }}" class="form-control"
                            placeholder="disdik@garutkab.go.id">
                        </div>
                        <div class="col-md-4 form-group">
                          <label class="small font-weight-bold text-muted text-uppercase">Website</label>
                          <input type="text" name="website" value="{{ old('website', $dinas->website) }}" class="form-control"
                            placeholder="www.disdik.garutkab.go.id">
                        </div>
                      </div>
                      <div class="row">
                        <div class="col-6 form-group">
                          <label class="small font-weight-bold text-muted text-uppercase">Kabupaten/Kota</label>
                          <input type="text" name="kabupaten" value="{{ old('kabupaten', $dinas->kabupaten) }}"
                            class="form-control" placeholder="Ex: Garut">
                        </div>
                        <div class="col-6 form-group">
                          <label class="small font-weight-bold text-muted text-uppercase">Provinsi</label>
                          <input type="text" name="provinsi" value="{{ old('provinsi', $dinas->provinsi) }}"
                            class="form-control" placeholder="Ex: Jawa Barat">
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="small font-weight-bold text-muted text-uppercase">Nama Pejabat Penandatangan</label>
                        <input type="text" name="pimpinan_nama" value="{{ old('pimpinan_nama', $dinas->pimpinan_nama) }}"
                          class="form-control" placeholder="Nama Lengkap & Gelar" required>
                      </div>
                      <div class="row">
                        <div class="col-6 form-group">
                          <label class="small font-weight-bold text-muted text-uppercase">Jabatan</label>
                          <input type="text" name="pimpinan_jabatan"
                            value="{{ old('pimpinan_jabatan', $dinas->pimpinan_jabatan) }}" class="form-control"
                            placeholder="Ex: Kepala Dinas" required>
                        </div>
                        <div class="col-6 form-group">
                          <label class="small font-weight-bold text-muted text-uppercase">NIP Pejabat</label>
                          <input type="text" name="pimpinan_nip" value="{{ old('pimpinan_nip', $dinas->pimpinan_nip) }}"
                            class="form-control" placeholder="18 digit NIP">
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="small font-weight-bold text-muted text-uppercase">Teks Footer (Copyright)</label>
                        <textarea name="footer_text" rows="2"
                          class="form-control">{{ old('footer_text', $dinas->footer_text) }}</textarea>
                      </div>
                      <div class="form-group">
                        <label class="small font-weight-bold text-muted text-uppercase">API Key TinyMCE (Editor Surat)</label>
                        <input type="text" name="tinymce_api_key" value="{{ old('tinymce_api_key', $dinas->tinymce_api_key) }}"
                          class="form-control" placeholder="Kosongkan untuk pakai key default (.env)">
                      </div>

                      <hr class="my-4">
                      <h6 class="font-weight-bold mb-3"><i class="fas fa-certificate text-primary mr-2"></i> Watermark &
                        Bingkai</h6>

                      <div class="bg-light p-3 rounded border">
                        {{-- Row 1: THREE watermark upload fields side by side --}}
                        <div class="row mb-3">

                          {{-- Watermark Tengah --}}
                          <div class="col-md-4">
                            <div class="form-group mb-0">
                              <label class="small font-weight-bold text-muted text-uppercase">
                                <i class="fas fa-shield-alt mr-1"></i> WtrMrk Tengah
                              </label>
                              <p class="x-small text-muted mb-2">Logo transparan.</p>
                              <div class="d-flex align-items-center bg-white p-2 rounded border">
                                <div id="watermark-preview-container"
                                  class="bg-light border text-center d-flex align-items-center justify-content-center mr-2 rounded overflow-hidden"
                                  style="width: 50px; height: 50px; padding: 5px;">
                                  @if($dinas->watermark_img)
                                    <img src="{{ Storage::url($dinas->watermark_img) }}"
                                      style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                  @else
                                    <i class="fas fa-tint text-muted"></i>
                                  @endif
                                </div>
                                <div class="d-flex flex-column">
                                  <label class="btn btn-xs btn-outline-primary mb-1">
                                    Pilih File
                                    <input type="file" name="watermark_img" class="d-none" accept="image/*">
                                  </label>
                                  @if($dinas->watermark_img)
                                    <button type="button" onclick="confirmDeleteImage('watermark_img', 'watermark tengah')"
                                      class="btn btn-xs btn-outline-danger">
                                      <i class="fas fa-trash-alt"></i> Hapus
                                    </button>
                                  @endif
                                </div>
                              </div>
                            </div>
                          </div>

                          {{-- Bingkai Default / PKBM --}}
                          <div class="col-md-4">
                            <div class="form-group mb-0">
                              <label class="small font-weight-bold text-muted text-uppercase">
                                <i class="fas fa-border-style mr-1"></i> Bingkai Utama
                              </label>
                              <p class="x-small text-muted mb-2">Border (Default/PKBM).</p>
                              <div class="d-flex align-items-center bg-white p-2 rounded border">
                                <div id="watermark-border-preview-container"
                                  class="bg-light border text-center d-flex align-items-center justify-content-center mr-2 rounded overflow-hidden"
                                  style="width: 50px; height: 50px; padding: 5px;">
                                  @if($dinas->watermark_border_img)
                                    <img src="{{ Storage::url($dinas->watermark_border_img) }}"
                                      style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                  @else
                                    <i class="fas fa-vector-square text-muted"></i>
                                  @endif
                                </div>
                                <div class="d-flex flex-column">
                                  <label class="btn btn-xs btn-outline-primary mb-1">
                                    Pilih File
                                    <input type="file" name="watermark_border_img" class="d-none" accept="image/*">
                                  </label>
                                  @if($dinas->watermark_border_img)
                                    <button type="button"
                                      onclick="confirmDeleteImage('watermark_border_img', 'gambar bingkai')"
                                      class="btn btn-xs btn-outline-danger">
                                      <i class="fas fa-trash-alt"></i> Hapus
                                    </button>
                                  @endif
                                </div>
                              </div>
                            </div>
                          </div>

                          {{-- Bingkai Khusus PAUD --}}
                          <div class="col-md-4">
                            <div class="form-group mb-0">
                              <label class="small font-weight-bold text-primary text-uppercase">
                                <i class="fas fa-border-style mr-1"></i> Bingkai PAUD
                              </label>
                              <p class="x-small text-muted mb-2">Khusus PAUD/TK.</p>
                              <div class="d-flex align-items-center bg-white p-2 rounded border border-primary">
                                <div id="watermark-border-paud-preview-container"
                                  class="bg-light border text-center d-flex align-items-center justify-content-center mr-2 rounded overflow-hidden"
                                  style="width: 50px; height: 50px; padding: 5px;">
                                  @if($dinas->watermark_border_paud_img)
                                    <img src="{{ Storage::url($dinas->watermark_border_paud_img) }}"
                                      style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                  @else
                                    <i class="fas fa-child text-primary"></i>
                                  @endif
                                </div>
                                <div class="d-flex flex-column">
                                  <label class="btn btn-xs btn-outline-primary mb-1">
                                    Pilih File
                                    <input type="file" name="watermark_border_paud_img" class="d-none" accept="image/*">
                                  </label>
                                  @if($dinas->watermark_border_paud_img)
                                    <button type="button"
                                      onclick="confirmDeleteImage('watermark_border_paud_img', 'bingkai khusus PAUD')"
                                      class="btn btn-xs btn-outline-danger">
                                      <i class="fas fa-trash-alt"></i> Hapus
                                    </button>
                                  @endif
                                </div>
                              </div>
                            </div>
                          </div>

                        </div>

                        {{-- Row 2: Settings --}}
                        <div class="row">
                          <div class="col-md-4">
                            <div class="form-group mb-0">
                              <div class="custom-control custom-switch">
                                <input type="checkbox" name="watermark_enabled" class="custom-control-input"
                                  id="watermarkEnabled" {{ ($dinas->watermark_enabled ?? true) ? 'checked' : '' }}>
                                <label class="custom-control-label small font-weight-bold" for="watermarkEnabled">Aktifkan
                                  Watermark Otomatis</label>
                              </div>
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group mb-0">
                              <label class="x-small font-weight-bold text-muted mb-1">Opacity Watermark Tengah</label>
                              <input type="number" name="watermark_opacity" step="0.01" min="0.01" max="1"
                                value="{{ old('watermark_opacity', $dinas->watermark_opacity ?? 0.05) }}"
                                class="form-control form-control-sm">
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group mb-0">
                              <label class="x-small font-weight-bold text-muted mb-1">Opacity Bingkai / Border</label>
                              <input type="number" name="watermark_border_opacity" step="0.01" min="0.01" max="1"
                                value="{{ old('watermark_border_opacity', $dinas->watermark_border_opacity ?? 0.2) }}"
                                class="form-control form-control-sm">
                            </div>
                          </div>
                        </div>
                        <div class="row mt-2">
                          <div class="col-md-4">
                            <div class="form-group mb-0">
                              <label class="x-small font-weight-bold text-muted mb-1">Ukuran Watermark (px)</label>
                              <input type="number" name="watermark_size" min="50" max="1000"
                                value="{{ old('watermark_size', $dinas->watermark_size ?? 400) }}"
                                class="form-control form-control-sm @error('watermark_size') is-invalid @enderror">
                              @error('watermark_size')
                                <span class="invalid-feedback" role="alert">
                                  <strong>{{ $message }}</strong>
                                </span>
                              @enderror
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="text-right mt-3">
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold">
                      <i class="fas fa-check-circle mr-1"></i> Update Branding
                    </button>
                  </div>
                </form>
              </div>

              {{-- Variable Reference Card --}}
              <div class="card card-outline card-info shadow-sm mt-4">
                <div class="card-header border-bottom-0 py-2" data-toggle="collapse" data-target="#varRefCollapse"
                  style="cursor: pointer;">
                  <h3 class="card-title font-weight-bold small">
                    <i class="fas fa-code text-info mr-2"></i> Referensi Variabel Template
                  </h3>
                  <div class="card-tools">
                    <span class="badge badge-info badge-pill">Klik untuk buka/tutup</span>
                  </div>
                </div>
                <div class="collapse" id="varRefCollapse">
                  <div class="card-body pt-2">
                    <p class="text-muted small mb-3">
                      Variabel di bawah ini bisa dipakai di <strong>Template Editor</strong> (halaman Jenis Perizinan).
                      Nilai diambil otomatis dari data yang Anda isi di Settings.
                    </p>

                    <div class="row">
                      {{-- Kop Surat & Dinas --}}
                      <div class="col-md-6">
                        <h6 class="font-weight-bold text-primary small text-uppercase mb-2">
                          <i class="fas fa-building mr-1"></i> Kop Surat & Dinas
                        </h6>
                        <table class="table table-sm table-bordered mb-3" style="font-size: 12px;">
                          <thead class="bg-light">
                            <tr>
                              <th style="width:45%">Variabel</th>
                              <th>Nilai Saat Ini</th>
                            </tr>
                          </thead>
                          <tbody>
                            <tr>
                              <td><code>[LOGO_DINAS]</code></td>
                              <td>{{ $dinas->logo ? '✅ Sudah diupload' : '❌ Belum ada' }}</td>
                            </tr>
                            <tr>
                              <td><code>[ALAMAT_DINAS]</code></td>
                              <td>{{ $dinas->alamat ?: '-' }}</td>
                            </tr>
                            <tr>
                              <td><code>[KOTA_DINAS]</code></td>
                              <td>{{ $dinas->kabupaten ?: '-' }}</td>
                            </tr>
                            <tr>
                              <td><code>[PROVINSI_DINAS]</code></td>
                              <td>{{ $dinas->provinsi ?: '-' }}</td>
                            </tr>
                          </tbody>
                        </table>
                      </div>

                      {{-- Pejabat Penandatangan --}}
                      <div class="col-md-6">
                        <h6 class="font-weight-bold text-warning small text-uppercase mb-2">
                          <i class="fas fa-user-tie mr-1"></i> Pejabat Penandatangan
                        </h6>
                        <table class="table table-sm table-bordered mb-3" style="font-size: 12px;">
                          <thead class="bg-light">
                            <tr>
                              <th style="width:45%">Variabel</th>
                              <th>Nilai Saat Ini</th>
                            </tr>
                          </thead>
                          <tbody>
                            <tr>
                              <td><code>[PIMPINAN_NAMA]</code></td>
                              <td>{{ $dinas->pimpinan_nama ?: '-' }}</td>
                            </tr>
                            <tr>
                              <td><code>[PIMPINAN_JABATAN]</code></td>
                              <td>{{ $dinas->pimpinan_jabatan ?: '-' }}</td>
                            </tr>
                            <tr>
                              <td><code>[PIMPINAN_PANGKAT]</code></td>
                              <td>{{ $dinas->pimpinan_pangkat ?: '-' }}</td>
                            </tr>
                            <tr>
                              <td><code>[PIMPINAN_NIP]</code></td>
                              <td>{{ $dinas->pimpinan_nip ?: '-' }}</td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                    </div>

                    <div class="row">
                      {{-- Identitas Izin --}}
                      <div class="col-md-6">
                        <h6 class="font-weight-bold text-success small text-uppercase mb-2">
                          <i class="fas fa-file-alt mr-1"></i> Identitas Izin (Otomatis per Perizinan)
                        </h6>
                        <table class="table table-sm table-bordered mb-3" style="font-size: 12px;">
                          <thead class="bg-light">
                            <tr>
                              <th style="width:45%">Variabel</th>
                              <th>Keterangan</th>
                            </tr>
                          </thead>
                          <tbody>
                            <tr>
                              <td><code>[NOMOR_SURAT]</code></td>
                              <td class="text-muted">Dari nomor surat perizinan</td>
                            </tr>
                            <tr>
                              <td><code>[TANGGAL_TERBIT]</code></td>
                              <td class="text-muted">Format: 24 Februari 2026</td>
                            </tr>
                            <tr>
                              <td><code>[JENIS_IZIN]</code></td>
                              <td class="text-muted">Nama jenis perizinan</td>
                            </tr>
                            <tr>
                              <td><code>[MASA_BERLAKU]</code></td>
                              <td class="text-muted">Contoh: 2 Tahun</td>
                            </tr>
                          </tbody>
                        </table>
                      </div>

                      {{-- Identitas Lembaga --}}
                      <div class="col-md-6">
                        <h6 class="font-weight-bold text-info small text-uppercase mb-2">
                          <i class="fas fa-school mr-1"></i> Identitas Lembaga (Otomatis per Perizinan)
                        </h6>
                        <table class="table table-sm table-bordered mb-3" style="font-size: 12px;">
                          <thead class="bg-light">
                            <tr>
                              <th style="width:45%">Variabel</th>
                              <th>Keterangan</th>
                            </tr>
                          </thead>
                          <tbody>
                            <tr>
                              <td><code>[NAMA_LEMBAGA]</code></td>
                              <td class="text-muted">Data lembaga pemohon</td>
                            </tr>
                            <tr>
                              <td><code>[NPSN]</code></td>
                              <td class="text-muted">NPSN lembaga</td>
                            </tr>
                            <tr>
                              <td><code>[ALAMAT_LEMBAGA]</code></td>
                              <td class="text-muted">Alamat lembaga</td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                    </div>

                    <div class="row">
                      {{-- Aset Visual --}}
                      <div class="col-md-6">
                        <h6 class="font-weight-bold text-danger small text-uppercase mb-2">
                          <i class="fas fa-image mr-1"></i> Aset Visual
                        </h6>
                        <table class="table table-sm table-bordered mb-0" style="font-size: 12px;">
                          <thead class="bg-light">
                            <tr>
                              <th style="width:45%">Variabel</th>
                              <th>Status</th>
                            </tr>
                          </thead>
                          <tbody>
                            <tr>
                              <td><code>[LOGO_DINAS]</code></td>
                              <td>{{ $dinas->logo ? '✅ Ada' : '❌ Kosong' }}</td>
                            </tr>
                            <tr>
                              <td><code>[WATERMARK_LOGO]</code></td>
                              <td>{{ $dinas->watermark_img ? '✅ Ada' : ($dinas->logo ? '⚡ Pakai logo' : '❌ Kosong') }}
                              </td>
                            </tr>
                            <tr>
                              <td><code>[STEMPEL_DINAS]</code></td>
                              <td>{{ $dinas->stempel_img ? '✅ Ada' : '❌ Kosong' }}</td>
                            </tr>
                          </tbody>
                        </table>
                      </div>

                      {{-- Field Custom --}}
                      <div class="col-md-6">
                        <h6 class="font-weight-bold text-secondary small text-uppercase mb-2">
                          <i class="fas fa-puzzle-piece mr-1"></i> Field Custom (dari Form Config)
                        </h6>
                        <div class="bg-white border rounded p-2" style="font-size: 12px;">
                          <p class="text-muted mb-1">Field yang ditambahkan di Form Config Jenis Perizinan otomatis bisa
                            dipakai:</p>
                          <code>[DATA:NAMA_FIELD]</code> atau <code>[NAMA_FIELD]</code>
                          <p class="text-muted mb-0 mt-1">Contoh: <code>[DATA:JABATAN]</code>,
                            <code>[DATA:UNIT_KERJA]</code>
                          </p>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="tab-pane fade" id="tab-security" role="tabpanel">
                <div class="mb-4">
                  <h4 class="font-weight-bold text-dark mb-1">Ubah Password</h4>
                  <p class="text-muted small">Pastikan password Anda kuat dan unik untuk keamanan akun.</p>
                </div>

                <form action="{{ route('super_admin.settings.security.update') }}" method="POST">
                  @csrf
                  <div class="row">
                    <div class="col-md-5">
                      <div class="form-group">
                        <label class="small font-weight-bold text-muted text-uppercase">Password Saat Ini</label>
                        <input type="password" name="current_password" class="form-control bg-light"
                          placeholder="••••••••" required>
                      </div>
                      <hr class="my-4">
                      <div class="form-group">
                        <label class="small font-weight-bold text-muted text-uppercase">Password Baru</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                      </div>
                      <div class="form-group">
                        <label class="small font-weight-bold text-muted text-uppercase">Konfirmasi Password</label>
                        <input type="password" name="password_confirmation" class="form-control" placeholder="••••••••"
                          required>
                      </div>
                      <div class="mt-4">
                        <button type="submit" class="btn btn-warning px-4 font-weight-bold">
                          <i class="fas fa-lock mr-2"></i> Ubah Password
                        </button>
                      </div>
                    </div>
                    <div class="col-md-6 offset-md-1 d-none d-md-block pt-4">
                      <div class="p-4 bg-light rounded text-center">
                        <i class="fas fa-user-shield text-muted fa-5x mb-3"></i>
                        <p class="text-muted small font-italic mx-5">Gunakan kombinasi huruf, angka, dan karakter khusus
                          untuk perlindungan maksimal.</p>
                      </div>
                    </div>
                  </div>
                </form>
              </div>

              <div class="tab-pane fade" id="tab-smtp" role="tabpanel">
                <div class="mb-4">
                  <h4 class="font-weight-bold text-dark mb-1">Pengaturan Email & SMTP</h4>
                  <p class="text-muted small">Konfigurasi server email untuk pengiriman OTP dan notifikasi sistem.</p>
                </div>

                <form action="{{ route('super_admin.settings.smtp.update') }}" method="POST">
                  @csrf
                  <div class="row">
                    <div class="col-md-6 border-right">
                      <div class="form-group">
                        <label class="small font-weight-bold text-muted text-uppercase">SMTP Host</label>
                        <input type="text" name="mail_host" value="{{ old('mail_host', $dinas->mail_host) }}"
                          class="form-control" placeholder="smtp.gmail.com atau mailtrap.io" required>
                      </div>
                      <div class="row">
                        <div class="col-md-6">
                          <div class="form-group">
                            <label class="small font-weight-bold text-muted text-uppercase">SMTP Port</label>
                            <input type="text" name="mail_port" value="{{ old('mail_port', $dinas->mail_port) }}"
                              class="form-control" placeholder="465, 587, atau 25" required>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-group">
                            <label class="small font-weight-bold text-muted text-uppercase">Encryption</label>
                            <select name="mail_encryption" class="form-control">
                              <option value="tls" {{ old('mail_encryption', $dinas->mail_encryption) == 'tls' ? 'selected' : '' }}>TLS</option>
                              <option value="ssl" {{ old('mail_encryption', $dinas->mail_encryption) == 'ssl' ? 'selected' : '' }}>SSL</option>
                              <option value="" {{ old('mail_encryption', $dinas->mail_encryption) == '' ? 'selected' : '' }}>None</option>
                            </select>
                          </div>
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="small font-weight-bold text-muted text-uppercase">SMTP Username</label>
                        <input type="text" name="mail_username" value="{{ old('mail_username', $dinas->mail_username) }}"
                          class="form-control" placeholder="Email atau username SMTP" required>
                      </div>
                      <div class="form-group">
                        <label class="small font-weight-bold text-muted text-uppercase">SMTP Password</label>
                        <div class="input-group">
                          <input type="password" name="mail_password"
                            value="{{ old('mail_password', $dinas->mail_password) }}" class="form-control"
                            placeholder="Password aplikasi/SMTP" required id="smtpPassword">
                          <div class="input-group-append">
                            <button class="btn btn-outline-secondary" type="button"
                              onclick="togglePassword('smtpPassword')">
                              <i class="fas fa-eye"></i>
                            </button>
                          </div>
                        </div>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-group">
                        <label class="small font-weight-bold text-muted text-uppercase">Email Pengirim (From
                          Address)</label>
                        <input type="email" name="mail_from_address"
                          value="{{ old('mail_from_address', $dinas->mail_from_address) }}" class="form-control"
                          placeholder="noreply@domain.com" required>
                      </div>
                      <div class="form-group">
                        <label class="small font-weight-bold text-muted text-uppercase">Nama Pengirim (From Name)</label>
                        <input type="text" name="mail_from_name"
                          value="{{ old('mail_from_name', $dinas->mail_from_name) }}" class="form-control"
                          placeholder="Nama Dinas atau Aplikasi" required>
                      </div>

                      <div class="bg-light p-3 rounded border mt-4">
                        <h6 class="font-weight-bold small text-uppercase mb-2"><i class="fas fa-vial text-info mr-2"></i>
                          Uji Koneksi SMTP</h6>
                        <p class="x-small text-muted mb-3">Kirim email percobaan ke alamat Anda untuk memastikan
                          konfigurasi sudah benar.</p>
                        <div class="input-group input-group-sm">
                          <input type="email" id="testEmailAddress" class="form-control"
                            placeholder="Email tujuan tes...">
                          <div class="input-group-append">
                            <button type="button" onclick="testSmtpConnection()" class="btn btn-info font-weight-bold">
                              Kirim Tes
                            </button>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="text-right mt-4">
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold">
                      <i class="fas fa-save mr-1"></i> Simpan Konfigurasi
                    </button>
                  </div>
                </form>
              </div>

              <div class="tab-pane fade" id="tab-maintenance" role="tabpanel">
                <div class="mb-4">
                  <h4 class="font-weight-bold text-dark mb-1">Pemeliharaan & Database</h4>
                  <p class="text-muted small">Alat untuk memastikan sistem berjalan optimal dan manajemen data.</p>
                </div>

                <div class="row">
                  <div class="col-md-6">
                    <div class="card card-outline card-secondary shadow-sm mb-3">
                      <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                          <div class="bg-gray-light p-2 rounded-circle mr-3"
                            style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-broom text-secondary"></i>
                          </div>
                          <h6 class="font-weight-bold mb-0 text-dark">Bersihkan Cache</h6>
                        </div>
                        <p class="small text-muted mb-4">Hapus file cache sistem untuk menyegarkan tampilan atau
                          konfigurasi terbaru.</p>
                        <form action="{{ route('super_admin.settings.cache.clear') }}" method="POST">
                          @csrf
                          <button type="submit" class="btn btn-block btn-outline-secondary btn-sm font-weight-bold">
                            Jalankan Clear Cache
                          </button>
                        </form>
                      </div>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="card card-outline card-success shadow-sm mb-3">
                      <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                          <div class="bg-success-soft p-2 rounded-circle mr-3"
                            style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; background-color: rgba(40,167,69,0.1);">
                            <i class="fas fa-database text-success"></i>
                          </div>
                          <h6 class="font-weight-bold mb-0 text-dark">Database Backup</h6>
                        </div>
                        <p class="small text-muted mb-4">Unduh salinan cadangan basis data (.sql) Anda untuk keperluan
                          keamanan data.</p>
                        <form action="{{ route('super_admin.settings.backup') }}" method="POST">
                          @csrf
                          <button type="submit" class="btn btn-block btn-success shadow-sm btn-sm font-weight-bold">
                            <i class="fas fa-download mr-1"></i> Download Backup (.sql)
                          </button>
                        </form>
                      </div>
                    </div>
                  </div>
                  <div class="col-md-12">
                    <div class="card card-outline card-primary shadow-sm border-dashed">
                      <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                          <div class="bg-primary-soft p-2 rounded-circle mr-3"
                            style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; background-color: rgba(0,123,255,0.1);">
                            <i class="fas fa-upload text-primary"></i>
                          </div>
                          <h6 class="font-weight-bold mb-0 text-dark">Restore Database</h6>
                        </div>
                        <p class="small text-muted mb-4">Pulihkan data dari file .sql yang pernah Anda unduh. <span
                            class="text-danger font-weight-bold"><i class="fas fa-exclamation-triangle"></i> Peringatan:
                            Data saat ini akan ditimpa!</span></p>
                        <form action="{{ route('super_admin.settings.restore') }}" method="POST"
                          enctype="multipart/form-data">
                          @csrf
                          <div class="row align-items-center">
                            <div class="col-md-9 form-group mb-md-0">
                              <div class="custom-file">
                                <input type="file" name="db_file" class="custom-file-input" id="dbFile" accept=".sql"
                                  required>
                                <label class="custom-file-label" for="dbFile">Pilih file backup .sql</label>
                              </div>
                            </div>
                            <div class="col-md-3 text-right text-md-center">
                              <button type="submit"
                                onclick="return confirm('Apakah Anda yakin ingin memulihkan database? Seluruh data saat ini akan hilang.')"
                                class="btn btn-dark btn-block font-weight-bold shadow-sm px-4">
                                Restore Sekarang
                              </button>
                            </div>
                          </div>
                        </form>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Hidden form for image deletion to avoid nested forms --}}
  <form id="delete-image-form" action="{{ route('super_admin.settings.delete_image') }}" method="POST"
    style="display: none;">
    @csrf
    <input type="hidden" name="field" id="delete-field">
  </form>


  @push('scripts')
    <script>
      // Image Preview Logic
      function setupImagePreview(inputName, previewId, cardId = null) {
        const input = document.querySelector(`input[name="${inputName}"]`);
        const preview = document.getElementById(previewId);

        if (input && preview) {
          input.addEventListener('change', function () {
            const file = this.files[0];
            if (file) {
              const reader = new FileReader();
              reader.onload = function (e) {
                let img = preview.querySelector('img');
                if (!img) {
                  preview.innerHTML = '';
                  img = document.createElement('img');
                  preview.appendChild(img);
                }
                img.src = e.target.result;
                if (previewId.includes('logo') || previewId.includes('stempel') || previewId.includes('watermark')) {
                  img.style.maxWidth = '100%';
                  img.style.maxHeight = '100%';
                  img.style.objectFit = 'contain';
                } else {
                  img.style.width = '100%';
                  img.style.height = '100%';
                  img.style.objectFit = 'cover';
                }

                if (cardId) {
                  const cardPreview = document.getElementById(cardId);
                  if (cardPreview) {
                    let cardImg = cardPreview.querySelector('img');
                    if (!cardImg) {
                      cardPreview.innerHTML = '';
                      cardImg = document.createElement('img');
                      cardPreview.appendChild(cardImg);
                    }
                    cardImg.src = e.target.result;
                    cardImg.className = 'h-100 w-100 object-cover';
                  }
                }
              }
              reader.readAsDataURL(file);
            }
          });
        }
      }

      $(document).ready(function () {
        setupImagePreview('photo', 'profile-preview-container', 'profile-preview-card');
        setupImagePreview('logo', 'logo-preview-container');
        setupImagePreview('stempel_img', 'stempel-preview-container');
        setupImagePreview('watermark_img', 'watermark-preview-container');
        setupImagePreview('watermark_border_img', 'watermark-border-preview-container');
        // Script tambahan untuk trigger preview BINGKAI PAUD
        setupImagePreview('watermark_border_paud_img', 'watermark-border-paud-preview-container');

        // BS Custom File Input (for restore database)
        if (typeof bsCustomFileInput !== 'undefined') {
          bsCustomFileInput.init();
        }

        // Live preview & local-host warning untuk URL Verifikasi QR Code
        const qrInput = document.getElementById('qr_verify_base_url');
        const qrPreview = document.getElementById('qr-url-live-preview');
        const qrLocalWarn = document.getElementById('qr-url-local-warning');
        const qrInvalidWarn = document.getElementById('qr-url-invalid-warning');
        const defaultQrBase = @json(rtrim(url('/'), '/'));
        const sampleQrToken = @json($sampleQrToken ?? 'contoh-token-verifikasi');

        function isLocalHost(host) {
          const h = (host || '').toLowerCase();
          if (!h || h === 'localhost' || h === '127.0.0.1' || h === '::1') return true;
          if (/\.(test|local|localhost|invalid)$/i.test(h)) return true;
          if (/^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[0-1])\.)/.test(h)) return true;
          return false;
        }

        function updateQrUrlPreview() {
          if (!qrInput || !qrPreview) return;
          const raw = qrInput.value.trim();

          if (raw === '') {
            qrPreview.textContent = defaultQrBase + '/verify/' + encodeURIComponent(sampleQrToken);
            if (qrInvalidWarn) qrInvalidWarn.classList.add('d-none');
            try {
              const u = new URL(defaultQrBase);
              if (qrLocalWarn) qrLocalWarn.classList.toggle('d-none', !isLocalHost(u.hostname));
            } catch (e) {}
            return;
          }

          try {
            const u = new URL(raw);
            if (u.protocol !== 'http:' && u.protocol !== 'https:') {
              throw new Error('Invalid scheme');
            }
            const cleanPath = u.pathname.replace(/\/verify(?:\/.*)?$/i, '').replace(/\/+$/, '');
            const normalized = u.origin + cleanPath;
            qrPreview.textContent = normalized + '/verify/' + encodeURIComponent(sampleQrToken);
            if (qrInvalidWarn) qrInvalidWarn.classList.add('d-none');
            if (qrLocalWarn) qrLocalWarn.classList.toggle('d-none', !isLocalHost(u.hostname));
          } catch (e) {
            if (qrInvalidWarn) qrInvalidWarn.classList.remove('d-none');
            if (qrLocalWarn) qrLocalWarn.classList.add('d-none');
          }
        }

        if (qrInput) {
          qrInput.addEventListener('input', updateQrUrlPreview);
          updateQrUrlPreview();
        }
      });

      // Auto-switch to tab if error exists or session specific
      @if($errors->hasAny(['current_password', 'password']))
        $('#tab-security-link').tab('show');
      @elseif($errors->hasAny(['app_name', 'kode_surat', 'pimpinan_nama', 'pimpinan_jabatan', 'watermark_size', 'qr_verify_base_url']))
        $('#tab-instansi-link').tab('show');
      @endif

        // Delete Image Logic via Hidden Form
        function confirmDeleteImage(field, label) {
          if (confirm(`Apakah Anda yakin ingin menghapus ${label}?`)) {
            document.getElementById('delete-field').value = field;
            document.getElementById('delete-image-form').submit();
          }
        }

      function togglePassword(id) {
        const input = document.getElementById(id);
        const icon = event.currentTarget.querySelector('i');
        if (input.type === 'password') {
          input.type = 'text';
          icon.classList.remove('fa-eye');
          icon.classList.add('fa-eye-slash');
        } else {
          input.type = 'password';
          icon.classList.remove('fa-eye-slash');
          icon.classList.add('fa-eye');
        }
      }

      function testSmtpConnection() {
        const email = $('#testEmailAddress').val();
        if (!email) {
          Swal.fire('Error', 'Harap masukkan email tujuan tes.', 'error');
          return;
        }

        // Ambil semua data dari form SMTP agar bisa ditest sebelum simpan
        const smtpData = {
          _token: '{{ csrf_token() }}',
          email: email,
          mail_host: $('input[name="mail_host"]').val(),
          mail_port: $('input[name="mail_port"]').val(),
          mail_username: $('input[name="mail_username"]').val(),
          mail_password: $('input[name="mail_password"]').val(),
          mail_encryption: $('select[name="mail_encryption"]').val(),
          mail_from_address: $('input[name="mail_from_address"]').val(),
          mail_from_name: $('input[name="mail_from_name"]').val()
        };

        Swal.fire({
          title: 'Mengirim Email Tes...',
          text: 'Mohon tunggu sebentar',
          allowOutsideClick: false,
          didOpen: () => {
            Swal.showLoading();
          }
        });

        $.post('{{ route("super_admin.settings.smtp.test") }}', smtpData, function (response) {
          if (response.success) {
            Swal.fire('Berhasil', response.message, 'success');
          } else {
            Swal.fire('Gagal', response.message, 'error');
          }
        }).fail(function (xhr) {
          let errorMsg = 'Terjadi kesalahan sistem.';
          if (xhr.responseJSON && xhr.responseJSON.message) {
            errorMsg = xhr.responseJSON.message;
          }
          Swal.fire('Error', errorMsg, 'error');
        });
      }
    </script>
  @endpush
@endsection