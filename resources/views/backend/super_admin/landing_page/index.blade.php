@extends('layouts.backend')

@section('title', 'Manajemen Landing Page')

@section('content')
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0">Manajemen Landing Page</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('super_admin.dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item active">Landing Page</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
          <h6 class="font-weight-bold mb-1"><i class="fas fa-exclamation-triangle mr-1"></i> Periksa kembali isian formulir:</h6>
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

      <form action="{{ route('super_admin.landing_page.update') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="card card-primary card-outline card-outline-tabs">
          <div class="card-header p-0 border-bottom-0">
            <ul class="nav nav-tabs" id="landing-page-tabs" role="tablist">
              <li class="nav-item">
                <a class="nav-link active" id="tabs-hero-tab" data-toggle="pill" href="#tabs-hero" role="tab"
                  aria-controls="tabs-hero" aria-selected="true">
                  <i class="fas fa-rocket mr-1"></i> Hero &amp; Utama
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link" id="tabs-license-tab" data-toggle="pill" href="#tabs-license" role="tab"
                  aria-controls="tabs-license" aria-selected="false">
                  <i class="fas fa-id-card mr-1"></i> Layanan (Izin)
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link" id="tabs-faq-tab" data-toggle="pill" href="#tabs-faq" role="tab"
                  aria-controls="tabs-faq" aria-selected="false">
                  <i class="fas fa-question-circle mr-1"></i> FAQ
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link" id="tabs-contact-tab" data-toggle="pill" href="#tabs-contact" role="tab"
                  aria-controls="tabs-contact" aria-selected="false">
                  <i class="fas fa-address-book mr-1"></i> Kontak &amp; SEO
                </a>
              </li>
            </ul>
          </div>
          <div class="card-body">
            <div class="tab-content" id="landing-page-tabsContent">
              <!-- Tab 1: Hero & Utama -->
              <div class="tab-pane fade show active" id="tabs-hero" role="tabpanel" aria-labelledby="tabs-hero-tab">
                <div class="row">
                  <div class="col-md-8">
                    <div class="form-group">
                      <label>Judul Hero <span class="text-danger">*</span></label>
                      <input type="text" name="hero_title"
                        class="form-control form-control-lg @error('hero_title') is-invalid @enderror"
                        value="{{ old('hero_title', $setting->hero_title) }}" required>
                      @error('hero_title')
                        <span class="invalid-feedback">{{ $message }}</span>
                      @enderror
                      <small class="text-muted">Mendukung tag format teks aman seperti <code>&lt;span class="text-primary"&gt;teks&lt;/span&gt;</code> untuk aksen warna.</small>
                    </div>
                    <div class="form-group">
                      <label>Sub-judul Hero</label>
                      <textarea name="hero_subtitle"
                        class="form-control @error('hero_subtitle') is-invalid @enderror"
                        rows="3">{{ old('hero_subtitle', $setting->hero_subtitle) }}</textarea>
                      @error('hero_subtitle')
                        <span class="invalid-feedback">{{ $message }}</span>
                      @enderror
                    </div>
                    <div class="row">
                      <div class="col-md-6">
                        <div class="form-group">
                          <label>Teks Support (Bawah Hero)</label>
                          <input type="text" name="support_text"
                            class="form-control @error('support_text') is-invalid @enderror"
                            value="{{ old('support_text', $setting->support_text) }}">
                          @error('support_text')
                            <span class="invalid-feedback">{{ $message }}</span>
                          @enderror
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label>Jumlah Agen/Institusi</label>
                          <input type="number" name="support_agents_count" min="0"
                            class="form-control @error('support_agents_count') is-invalid @enderror"
                            value="{{ old('support_agents_count', $setting->support_agents_count ?? 0) }}">
                          @error('support_agents_count')
                            <span class="invalid-feedback">{{ $message }}</span>
                          @enderror
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="col-md-4">
                    <div class="form-group">
                      <label>Gambar Hero</label>
                      <div class="mb-3" id="hero-image-preview-wrapper">
                        @if($setting->hero_image)
                          <img src="{{ asset('storage/' . $setting->hero_image) }}" id="hero-image-preview"
                            class="img-fluid rounded shadow-sm border"
                            style="max-height: 200px; width: 100%; object-fit: cover;">
                        @else
                          <div id="hero-image-placeholder"
                            class="bg-light d-flex align-items-center justify-content-center rounded border"
                            style="height: 200px;">
                            <span class="text-muted"><i class="fas fa-image mr-1"></i> Tidak ada gambar</span>
                          </div>
                        @endif
                      </div>
                      <div class="custom-file">
                        <input type="file" name="hero_image" accept="image/jpeg,image/png,image/webp"
                          class="custom-file-input @error('hero_image') is-invalid @enderror" id="hero_image">
                        <label class="custom-file-label" for="hero_image">Pilih gambar baru...</label>
                      </div>
                      @error('hero_image')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                      @enderror
                      <small class="text-muted d-block mt-1">Format: JPG, PNG, WebP. Maks 2MB.</small>

                      @if($setting->hero_image)
                        <div class="custom-control custom-checkbox mt-2">
                          <input type="checkbox" name="remove_hero_image" value="1" class="custom-control-input" id="remove_hero_image">
                          <label class="custom-control-label small text-danger" for="remove_hero_image">
                            Hapus gambar hero saat disimpan
                          </label>
                        </div>
                      @endif
                    </div>

                    <div class="card card-outline card-success mt-4">
                      <div class="card-header">
                        <h3 class="card-title text-sm"><i class="fas fa-chart-line mr-1"></i> Quick Stats</h3>
                      </div>
                      <div class="card-body p-3">
                        <div class="form-group mb-2">
                          <label class="text-xs">Izin Aktif</label>
                          <input type="number" name="stats_izin_aktif" min="0" required
                            class="form-control form-control-sm @error('stats_izin_aktif') is-invalid @enderror"
                            value="{{ old('stats_izin_aktif', $setting->stats_izin_aktif ?? 0) }}">
                          @error('stats_izin_aktif')
                            <span class="invalid-feedback">{{ $message }}</span>
                          @enderror
                        </div>
                        <div class="form-group mb-2">
                          <label class="text-xs">Proses (MTD)</label>
                          <input type="number" name="stats_proses_bulan_ini" min="0" required
                            class="form-control form-control-sm @error('stats_proses_bulan_ini') is-invalid @enderror"
                            value="{{ old('stats_proses_bulan_ini', $setting->stats_proses_bulan_ini ?? 0) }}">
                          @error('stats_proses_bulan_ini')
                            <span class="invalid-feedback">{{ $message }}</span>
                          @enderror
                        </div>
                        <div class="form-group mb-0">
                          <label class="text-xs">Rata-rata Hari Proses</label>
                          <input type="number" name="stats_rata_hari" min="0" required
                            class="form-control form-control-sm @error('stats_rata_hari') is-invalid @enderror"
                            value="{{ old('stats_rata_hari', $setting->stats_rata_hari ?? 0) }}">
                          @error('stats_rata_hari')
                            <span class="invalid-feedback">{{ $message }}</span>
                          @enderror
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Tab 2: Layanan (Izin) -->
              <div class="tab-pane fade" id="tabs-license" role="tabpanel" aria-labelledby="tabs-license-tab">
                <div class="row">
                  <div class="col-md-4">
                    <div class="callout callout-info">
                      <h5><i class="fas fa-info-circle"></i> Info Section</h5>
                      <div class="form-group">
                        <label>Judul Section</label>
                        <input type="text" name="license_title"
                          class="form-control @error('license_title') is-invalid @enderror"
                          value="{{ old('license_title', $setting->license_title) }}">
                        @error('license_title')
                          <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                      </div>
                      <div class="form-group">
                        <label>Sub-judul</label>
                        <input type="text" name="license_subtitle"
                          class="form-control @error('license_subtitle') is-invalid @enderror"
                          value="{{ old('license_subtitle', $setting->license_subtitle) }}">
                        @error('license_subtitle')
                          <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                      </div>
                      <div class="form-group">
                        <label>Deskripsi Pengantar</label>
                        <textarea name="license_description"
                          class="form-control @error('license_description') is-invalid @enderror"
                          rows="4">{{ old('license_description', $setting->license_description) }}</textarea>
                        @error('license_description')
                          <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                      </div>
                    </div>
                  </div>
                  <div class="col-md-8">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                      <h5 class="mb-0">Daftar Jenis Izin</h5>
                      <button type="button" class="btn btn-primary btn-sm" id="add-license">
                        <i class="fas fa-plus mr-1"></i> Tambah Item
                      </button>
                    </div>
                    @php
                      $licenseItems = old('license_types', $setting->license_types ?? []);
                      if (!is_array($licenseItems)) {
                        $licenseItems = [];
                      }
                    @endphp
                    <div id="license-container">
                      @foreach($licenseItems as $index => $license)
                        <div class="license-row card card-light border mb-3">
                          <div class="card-body p-3 position-relative">
                            <button type="button" class="btn btn-xs btn-danger position-absolute remove-license"
                              style="top: 10px; right: 10px;" title="Hapus item">
                              <i class="fas fa-times"></i>
                            </button>
                            <div class="row">
                              <div class="col-md-8">
                                <div class="form-group mb-2">
                                  <label class="text-xs">Nama Izin</label>
                                  <input type="text" name="license_types[{{ $index }}][title]" class="form-control"
                                    value="{{ $license['title'] ?? '' }}">
                                </div>
                              </div>
                              <div class="col-md-4">
                                <div class="form-group mb-2">
                                  <label class="text-xs">Ikon (Material)</label>
                                  <input type="text" name="license_types[{{ $index }}][icon]" class="form-control"
                                    value="{{ $license['icon'] ?? 'add_card' }}">
                                </div>
                              </div>
                              <div class="col-12">
                                <div class="form-group mb-0">
                                  <label class="text-xs">Deskripsi Singkat</label>
                                  <textarea name="license_types[{{ $index }}][description]" class="form-control"
                                    rows="2">{{ $license['description'] ?? '' }}</textarea>
                                </div>
                              </div>
                            </div>
                          </div>
                        </div>
                      @endforeach
                    </div>
                  </div>
                </div>
              </div>

              <!-- Tab 3: FAQ -->
              <div class="tab-pane fade" id="tabs-faq" role="tabpanel" aria-labelledby="tabs-faq-tab">
                <div class="row">
                  <div class="col-md-4">
                    <div class="form-group">
                      <label>Judul Section FAQ</label>
                      <input type="text" name="faq_title"
                        class="form-control @error('faq_title') is-invalid @enderror"
                        value="{{ old('faq_title', $setting->faq_title) }}">
                      @error('faq_title')
                        <span class="invalid-feedback">{{ $message }}</span>
                      @enderror
                    </div>
                    <div class="form-group">
                      <label>Sub-judul</label>
                      <input type="text" name="faq_subtitle"
                        class="form-control @error('faq_subtitle') is-invalid @enderror"
                        value="{{ old('faq_subtitle', $setting->faq_subtitle) }}">
                      @error('faq_subtitle')
                        <span class="invalid-feedback">{{ $message }}</span>
                      @enderror
                    </div>
                    <div class="alert alert-info py-2 shadow-sm border-0 mt-4">
                      <i class="fas fa-lightbulb mr-1"></i> Tips: Masukkan pertanyaan yang paling sering diajukan oleh
                      lembaga untuk mengurangi beban support. Baris kosong akan otomatis diabaikan saat disimpan.
                    </div>
                  </div>
                  <div class="col-md-8">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                      <h5 class="mb-0">Daftar Tanya Jawab</h5>
                      <button type="button" class="btn btn-primary btn-sm" id="add-faq">
                        <i class="fas fa-plus mr-1"></i> Tambah FAQ
                      </button>
                    </div>
                    @php
                      $faqItems = old('faq', $setting->faq ?? []);
                      if (!is_array($faqItems)) {
                        $faqItems = [];
                      }
                    @endphp
                    <div id="faq-container">
                      @foreach($faqItems as $index => $faq)
                        <div class="faq-row card border-left-info mb-3 shadow-sm">
                          <div class="card-body p-3 position-relative">
                            <button type="button" class="btn btn-xs btn-danger position-absolute remove-faq"
                              style="top: 10px; right: 10px;" title="Hapus FAQ">
                              <i class="fas fa-times"></i>
                            </button>
                            <div class="form-group mb-2">
                              <label class="text-xs font-bold uppercase tracking-wider text-primary">Pertanyaan</label>
                              <input type="text" name="faq[{{ $index }}][question]" class="form-control"
                                value="{{ $faq['question'] ?? '' }}">
                            </div>
                            <div class="form-group mb-0">
                              <label class="text-xs font-bold uppercase tracking-wider text-muted">Jawaban</label>
                              <textarea name="faq[{{ $index }}][answer]" class="form-control"
                                rows="2">{{ $faq['answer'] ?? '' }}</textarea>
                            </div>
                          </div>
                        </div>
                      @endforeach
                    </div>
                  </div>
                </div>
              </div>

              <!-- Tab 4: Kontak & SEO -->
              <div class="tab-pane fade" id="tabs-contact" role="tabpanel" aria-labelledby="tabs-contact-tab">
                <div class="row">
                  <div class="col-md-6">
                    <h5 class="border-bottom pb-2 mb-3"><i class="fas fa-headset mr-2"></i>Informasi Kontak</h5>
                    <div class="row">
                      <div class="col-md-6">
                        <div class="form-group">
                          <label>Nomor Telepon</label>
                          <input type="text" name="contact_phone"
                            class="form-control @error('contact_phone') is-invalid @enderror"
                            value="{{ old('contact_phone', $setting->contact_phone) }}">
                          @error('contact_phone')
                            <span class="invalid-feedback">{{ $message }}</span>
                          @enderror
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label>Email Support</label>
                          <input type="email" name="contact_email"
                            class="form-control @error('contact_email') is-invalid @enderror"
                            value="{{ old('contact_email', $setting->contact_email) }}">
                          @error('contact_email')
                            <span class="invalid-feedback">{{ $message }}</span>
                          @enderror
                        </div>
                      </div>
                    </div>
                    <div class="form-group">
                      <label>Alamat Kantor</label>
                      <textarea name="contact_address"
                        class="form-control @error('contact_address') is-invalid @enderror"
                        rows="2">{{ old('contact_address', $setting->contact_address) }}</textarea>
                      @error('contact_address')
                        <span class="invalid-feedback">{{ $message }}</span>
                      @enderror
                    </div>
                    <div class="form-group">
                      <label>Deskripsi Footer</label>
                      <textarea name="footer_description"
                        class="form-control @error('footer_description') is-invalid @enderror"
                        rows="3">{{ old('footer_description', $setting->footer_description) }}</textarea>
                      @error('footer_description')
                        <span class="invalid-feedback">{{ $message }}</span>
                      @enderror
                    </div>

                    <h5 class="border-bottom pb-2 mt-4 mb-3"><i class="fas fa-share-alt mr-2"></i>Media Sosial</h5>
                    <div class="row">
                      <div class="col-6">
                        <div class="form-group">
                          <label><i class="fab fa-facebook-f mr-1 text-primary"></i> Facebook</label>
                          <input type="url" name="social_facebook"
                            class="form-control @error('social_facebook') is-invalid @enderror"
                            value="{{ old('social_facebook', $setting->social_facebook) }}" placeholder="https://...">
                          @error('social_facebook')
                            <span class="invalid-feedback">{{ $message }}</span>
                          @enderror
                        </div>
                      </div>
                      <div class="col-6">
                        <div class="form-group">
                          <label><i class="fab fa-instagram mr-1 text-danger"></i> Instagram</label>
                          <input type="url" name="social_instagram"
                            class="form-control @error('social_instagram') is-invalid @enderror"
                            value="{{ old('social_instagram', $setting->social_instagram) }}" placeholder="https://...">
                          @error('social_instagram')
                            <span class="invalid-feedback">{{ $message }}</span>
                          @enderror
                        </div>
                      </div>
                      <div class="col-6">
                        <div class="form-group">
                          <label><i class="fab fa-twitter mr-1 text-info"></i> Twitter / X</label>
                          <input type="url" name="social_twitter"
                            class="form-control @error('social_twitter') is-invalid @enderror"
                            value="{{ old('social_twitter', $setting->social_twitter) }}" placeholder="https://...">
                          @error('social_twitter')
                            <span class="invalid-feedback">{{ $message }}</span>
                          @enderror
                        </div>
                      </div>
                      <div class="col-6">
                        <div class="form-group">
                          <label><i class="fab fa-youtube mr-1 text-danger"></i> YouTube</label>
                          <input type="url" name="social_youtube"
                            class="form-control @error('social_youtube') is-invalid @enderror"
                            value="{{ old('social_youtube', $setting->social_youtube) }}" placeholder="https://...">
                          @error('social_youtube')
                            <span class="invalid-feedback">{{ $message }}</span>
                          @enderror
                        </div>
                      </div>
                    </div>
                  </div>

                  <div class="col-md-6">
                    <h5 class="border-bottom pb-2 mb-3"><i class="fas fa-search mr-2"></i>SEO &amp; Integrasi</h5>
                    <div class="form-group">
                      <label>Meta Description</label>
                      <textarea name="meta_description"
                        class="form-control @error('meta_description') is-invalid @enderror"
                        rows="2">{{ old('meta_description', $setting->meta_description) }}</textarea>
                      @error('meta_description')
                        <span class="invalid-feedback">{{ $message }}</span>
                      @enderror
                      <small class="text-muted">Deskripsi ini muncul di hasil pencarian Google.</small>
                    </div>
                    <div class="form-group">
                      <label>Meta Keywords</label>
                      <input type="text" name="meta_keywords"
                        class="form-control @error('meta_keywords') is-invalid @enderror"
                        value="{{ old('meta_keywords', $setting->meta_keywords) }}"
                        placeholder="perizinan, pkbm, dinas">
                      @error('meta_keywords')
                        <span class="invalid-feedback">{{ $message }}</span>
                      @enderror
                    </div>
                    <div class="form-group">
                      <label>Google Maps Embed Code</label>
                      <textarea name="google_maps_embed"
                        class="form-control @error('google_maps_embed') is-invalid @enderror"
                        rows="4"
                        placeholder='<iframe src="https://www.google.com/maps/embed?..." ...></iframe>'>{{ old('google_maps_embed', $setting->google_maps_embed) }}</textarea>
                      @error('google_maps_embed')
                        <span class="invalid-feedback">{{ $message }}</span>
                      @enderror
                      <small class="text-muted">Tempel kode <code>&lt;iframe&gt;</code> resmi dari fitur Bagikan &rarr; Sematkan Peta di Google Maps (hanya domain <code>google.com/maps</code> yang diterima demi keamanan).</small>
                    </div>

                    <div class="card bg-light border mt-4">
                      <div class="card-body p-3">
                        <input type="hidden" name="show_login_button" value="0">
                        <div class="custom-control custom-switch">
                          <input type="checkbox" name="show_login_button" class="custom-control-input"
                            id="show_login_button_tab" value="1"
                            {{ old('show_login_button', $setting->show_login_button ? '1' : '0') == '1' ? 'checked' : '' }}>
                          <label class="custom-control-label" for="show_login_button_tab">Tampilkan Tombol Login di
                            Landing Page</label>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="card-footer bg-white text-right py-3 border-top">
            <a href="{{ route('landing') }}" target="_blank" class="btn btn-outline-secondary btn-lg mr-2">
              <i class="fas fa-eye mr-1"></i> Preview
            </a>
            <button type="submit" class="btn btn-primary btn-lg px-5 shadow">
              <i class="fas fa-save mr-1"></i> SIMPAN PERUBAHAN
            </button>
          </div>
        </div>
      </form>
    </div>
  </section>
@endsection

@push('scripts')
  <script>
    $(document).ready(function () {
      // Live preview gambar hero saat memilih file baru
      $('#hero_image').on('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;

        $(this).next('.custom-file-label').addClass('selected').text(file.name);
        $('#remove_hero_image').prop('checked', false);

        const wrapper = $('#hero-image-preview-wrapper');
        const url = URL.createObjectURL(file);
        wrapper.html(`<img src="${url}" id="hero-image-preview" class="img-fluid rounded shadow-sm border" style="max-height: 200px; width: 100%; object-fit: cover;">`);
      });

      let faqIndex = $('#faq-container .faq-row').length;
      $('#add-faq').click(function () {
        let html = `
          <div class="faq-row card border-left-info mb-3 shadow-sm">
            <div class="card-body p-3 position-relative">
              <button type="button" class="btn btn-xs btn-danger position-absolute remove-faq" style="top:10px; right:10px;" title="Hapus FAQ"><i class="fas fa-times"></i></button>
              <div class="form-group mb-2">
                <label class="text-xs font-bold uppercase tracking-wider text-primary">Pertanyaan</label>
                <input type="text" name="faq[${faqIndex}][question]" class="form-control">
              </div>
              <div class="form-group mb-0">
                <label class="text-xs font-bold uppercase tracking-wider text-muted">Jawaban</label>
                <textarea name="faq[${faqIndex}][answer]" class="form-control" rows="2"></textarea>
              </div>
            </div>
          </div>
        `;
        $('#faq-container').append(html);
        faqIndex++;
      });

      let licenseIndex = $('#license-container .license-row').length;
      $('#add-license').click(function () {
        let html = `
          <div class="license-row card card-light border mb-3">
            <div class="card-body p-3 position-relative">
              <button type="button" class="btn btn-xs btn-danger position-absolute remove-license" style="top:10px; right:10px;" title="Hapus item"><i class="fas fa-times"></i></button>
              <div class="row">
                <div class="col-md-8">
                  <div class="form-group mb-2">
                    <label class="text-xs">Nama Izin</label>
                    <input type="text" name="license_types[${licenseIndex}][title]" class="form-control">
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group mb-2">
                    <label class="text-xs">Ikon (Material)</label>
                    <input type="text" name="license_types[${licenseIndex}][icon]" class="form-control" value="add_card">
                  </div>
                </div>
                <div class="col-12">
                  <div class="form-group mb-0">
                    <label class="text-xs">Deskripsi Singkat</label>
                    <textarea name="license_types[${licenseIndex}][description]" class="form-control" rows="2"></textarea>
                  </div>
                </div>
              </div>
            </div>
          </div>
        `;
        $('#license-container').append(html);
        licenseIndex++;
      });

      $(document).on('click', '.remove-license', function () {
        $(this).closest('.license-row').remove();
      });

      $(document).on('click', '.remove-faq', function () {
        $(this).closest('.faq-row').remove();
      });

      // Otomatis buka tab yang memiliki error validasi
      @if($errors->hasAny(['contact_phone', 'contact_email', 'contact_address', 'footer_description', 'social_facebook', 'social_instagram', 'social_twitter', 'social_youtube', 'meta_description', 'meta_keywords', 'google_maps_embed']))
        $('#tabs-contact-tab').tab('show');
      @elseif($errors->hasAny(['faq_title', 'faq_subtitle', 'faq']))
        $('#tabs-faq-tab').tab('show');
      @elseif($errors->hasAny(['license_title', 'license_subtitle', 'license_description', 'license_types']))
        $('#tabs-license-tab').tab('show');
      @endif
    });
  </script>
@endpush
