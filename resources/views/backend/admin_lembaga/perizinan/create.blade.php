@extends('layouts.admin_lembaga')

@section('title', 'Buat Pengajuan Izin Baru')

@section('content')
  @php
    $defaultSelected = !empty($preselectedJenisId) ? [(int) $preselectedJenisId] : [];
    $oldSelected = array_map('intval', (array) old('jenis_perizinan_ids', $defaultSelected));
    $quotaFull = ($remainingSlots ?? 3) <= 0;
  @endphp

  <div class="container-fluid py-4">
    <!-- Breadcrumb & Header -->
    <div class="row mb-4 align-items-end">
      <div class="col-md-9">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb bg-transparent p-0 mb-2">
            <li class="breadcrumb-item small">
              <a href="{{ route('admin_lembaga.dashboard') }}"><i class="fas fa-home mr-1"></i> Dashboard</a>
            </li>
            <li class="breadcrumb-item small">
              <a href="{{ route('admin_lembaga.perizinan.index') }}">Pengajuan</a>
            </li>
            <li class="breadcrumb-item active small" aria-current="page">Buat Pengajuan Baru</li>
          </ol>
        </nav>
        <h1 class="h3 font-weight-bold text-dark mb-1">Buat Pengajuan Perizinan Baru</h1>
        <p class="text-muted mb-0">Pilih jenis layanan perizinan yang dibutuhkan lembaga Anda untuk memulai proses pengajuan.</p>
      </div>
      <div class="col-md-3 text-md-right mt-3 mt-md-0">
        <a href="{{ route('admin_lembaga.perizinan.index') }}" class="btn btn-outline-secondary shadow-sm">
          <i class="fas fa-arrow-left mr-2"></i> Kembali ke Daftar
        </a>
      </div>
    </div>

    <!-- Progress Stepper -->
    <div class="card shadow-sm border-0 mb-4">
      <div class="card-body py-3 px-4 position-relative">
        <div class="row text-center px-lg-5 position-relative">
          <div class="col-4">
            <div class="d-flex flex-column align-items-center">
              <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center border border-white shadow-sm mb-2"
                style="width: 36px; height: 36px; z-index: 2;">
                <span class="font-weight-bold small">1</span>
              </div>
              <span class="font-weight-bold text-primary small">Pilih Layanan Izin</span>
            </div>
          </div>
          <div class="col-4">
            <div class="d-flex flex-column align-items-center">
              <div class="rounded-circle bg-light text-muted d-flex align-items-center justify-content-center border mb-2"
                style="width: 36px; height: 36px; z-index: 2;">
                <span class="font-weight-bold small">2</span>
              </div>
              <span class="text-muted small">Lengkapi Data &amp; Berkas</span>
            </div>
          </div>
          <div class="col-4">
            <div class="d-flex flex-column align-items-center">
              <div class="rounded-circle bg-light text-muted d-flex align-items-center justify-content-center border mb-2"
                style="width: 36px; height: 36px; z-index: 2;">
                <span class="font-weight-bold small">3</span>
              </div>
              <span class="text-muted small">Review &amp; Ajukan</span>
            </div>
          </div>
          <div class="position-absolute d-none d-sm-block"
            style="top: 18px; left: 18%; right: 18%; height: 2px; background: #e9ecef; z-index: 1;"></div>
        </div>
      </div>
    </div>

    @if($errors->any())
      <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
        <h6 class="font-weight-bold mb-1"><i class="fas fa-exclamation-triangle mr-1"></i> Tidak dapat melanjutkan pengajuan:</h6>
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

    @if($quotaFull)
      <div class="alert alert-warning border-warning shadow-sm mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between" style="gap: 12px;">
        <div class="d-flex align-items-start">
          <i class="fas fa-ban fa-lg text-warning mt-1 mr-3"></i>
          <div>
            <h6 class="font-weight-bold text-dark mb-1">Kuota Pengajuan Aktif Penuh ({{ $activeCount }}/{{ $maxActive }})</h6>
            <p class="mb-0 small text-dark">
              Lembaga Anda saat ini memiliki <strong>{{ $activeCount }} pengajuan aktif</strong> yang masih berjalan (Draf / Diajukan / Perbaikan / Disetujui / Siap Diambil).
              Selesaikan atau hapus draf yang tidak diperlukan sebelum membuat pengajuan baru.
            </p>
          </div>
        </div>
        <a href="{{ route('admin_lembaga.perizinan.index') }}" class="btn btn-warning font-weight-bold btn-sm text-nowrap">
          <i class="fas fa-list mr-1"></i> Kelola Pengajuan Aktif
        </a>
      </div>
    @endif

    <div class="row">
      <!-- Main Selection Column -->
      <div class="col-lg-8 mb-4">
        <div class="card card-outline card-primary shadow-sm border-0">
          <div class="card-header bg-white py-3">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center" style="gap: 10px;">
              <div>
                <h3 class="card-title font-weight-bold text-dark mb-0">
                  <i class="fas fa-layer-group text-primary mr-2"></i> Katalog Layanan Perizinan
                </h3>
                <div class="small text-muted mt-1">
                  Anda dapat memilih hingga <strong>{{ $remainingSlots }} layanan</strong> sesuai sisa kuota aktif lembaga.
                </div>
              </div>
              <div style="min-width: 220px;">
                <div class="input-group input-group-sm">
                  <div class="input-group-prepend">
                    <span class="input-group-text bg-light border-right-0"><i class="fas fa-search text-muted"></i></span>
                  </div>
                  <input type="text" id="search-jenis" class="form-control border-left-0" placeholder="Cari nama atau kode izin...">
                </div>
              </div>
            </div>
          </div>

          <form action="{{ route('admin_lembaga.perizinan.store') }}" method="POST" id="perizinanForm">
            @csrf

            <div class="card-body p-4">
              <!-- Filter Tabs by Seksi -->
              <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 pb-3 border-bottom" style="gap: 8px;">
                <div class="btn-group btn-group-sm flex-wrap" role="group" aria-label="Filter Seksi">
                  <button type="button" class="btn seksi-tab {{ ($recommendedSeksi ?? 'all') === 'all' ? 'btn-primary font-weight-bold' : 'btn-outline-secondary' }}"
                    data-seksi="all" onclick="filterSeksi('all')">
                    Semua Layanan <span class="badge badge-light ml-1">{{ $seksiCounts['all'] ?? 0 }}</span>
                  </button>
                  @if(($seksiCounts['dikmas'] ?? 0) > 0)
                    <button type="button" class="btn seksi-tab {{ ($recommendedSeksi ?? '') === 'dikmas' ? 'btn-primary font-weight-bold' : 'btn-outline-secondary' }}"
                      data-seksi="dikmas" onclick="filterSeksi('dikmas')">
                      <i class="fas fa-users mr-1"></i> Seksi DIKMAS
                      <span class="badge badge-light ml-1">{{ $seksiCounts['dikmas'] }}</span>
                    </button>
                  @endif
                  @if(($seksiCounts['paud'] ?? 0) > 0)
                    <button type="button" class="btn seksi-tab {{ ($recommendedSeksi ?? '') === 'paud' ? 'btn-primary font-weight-bold' : 'btn-outline-secondary' }}"
                      data-seksi="paud" onclick="filterSeksi('paud')">
                      <i class="fas fa-child mr-1"></i> Seksi PAUD
                      <span class="badge badge-light ml-1">{{ $seksiCounts['paud'] }}</span>
                    </button>
                  @endif
                </div>

                @if($lembaga?->jenjang && ($recommendedSeksi ?? 'all') !== 'all')
                  <span class="badge badge-light border text-muted px-2 py-1 small">
                    <i class="fas fa-magic text-primary mr-1"></i> Disesuaikan dengan jenjang <strong>{{ $lembaga->jenjang }}</strong>
                  </span>
                @endif
              </div>

              <!-- License Cards Grid -->
              <div class="row" id="perizinan-list">
                @forelse($jenisPerizinans as $jp)
                  @php
                    $bidang = $jp->resolved_seksi ?? 'lainnya';
                    $isAlreadyActive = in_array($jp->id, $activeJenisIds ?? [], true);
                    $formFieldCount = is_array($jp->form_config) ? count($jp->form_config) : 0;
                    $syaratCount = (int) ($jp->syarats_count ?? 0);
                    $requiredSyaratCount = (int) ($jp->required_syarats_count ?? 0);
                    $masaBerlaku = $jp->masa_berlaku_nilai
                      ? trim($jp->masa_berlaku_nilai . ' ' . ($jp->masa_berlaku_unit ?? ''))
                      : null;
                    $syaratNames = $jp->syarats->map(fn($s) => [
                      'nama' => $s->nama_dokumen,
                      'required' => (bool) $s->is_required,
                    ])->values()->all();
                    $isChecked = in_array((int) $jp->id, $oldSelected, true);
                  @endphp
                  <div class="col-md-6 mb-3 perizinan-item"
                    data-bidang="{{ $bidang }}"
                    data-search="{{ strtolower(($jp->nama ?? '') . ' ' . ($jp->kode ?? '') . ' ' . ($jp->deskripsi ?? '')) }}">
                    <div class="custom-control custom-checkbox license-card-wrapper h-100 pl-0">
                      <input type="checkbox"
                        id="jp_{{ $jp->id }}"
                        name="jenis_perizinan_ids[]"
                        value="{{ $jp->id }}"
                        class="custom-control-input checkbox-perizinan"
                        data-nama="{{ $jp->nama }}"
                        data-kode="{{ $jp->kode ?? '-' }}"
                        data-syarats='@json($syaratNames)'
                        data-form-count="{{ $formFieldCount }}"
                        {{ $isChecked ? 'checked' : '' }}
                        {{ $quotaFull ? 'disabled' : '' }}>
                      <label for="jp_{{ $jp->id }}"
                        class="license-card d-flex flex-column justify-content-between p-3 border rounded-lg h-100 w-100 mb-0 {{ $quotaFull ? 'disabled-card' : 'cursor-pointer' }}">
                        <div>
                          <div class="d-flex justify-content-between align-items-start mb-2" style="gap: 8px;">
                            <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                              <span class="license-check-indicator d-inline-flex align-items-center justify-content-center rounded border">
                                <i class="fas fa-check"></i>
                              </span>
                              @if($jp->kode)
                                <span class="badge badge-light border text-primary font-weight-bold">{{ strtoupper($jp->kode) }}</span>
                              @endif
                              @if($isAlreadyActive)
                                <span class="badge badge-warning text-dark" title="Jenis izin ini sedang dalam proses pengajuan aktif">
                                  <i class="fas fa-clock mr-1"></i> Sedang Diproses
                                </span>
                              @endif
                            </div>
                            @if($masaBerlaku)
                              <span class="small text-muted text-nowrap" title="Masa berlaku sertifikat">
                                <i class="far fa-calendar-check mr-1 text-success"></i>{{ $masaBerlaku }}
                              </span>
                            @endif
                          </div>

                          <div class="font-weight-bold text-dark mb-1" style="line-height: 1.35;">{{ $jp->nama }}</div>
                          <p class="text-muted small mb-3" style="line-height: 1.45;">
                            {{ $jp->deskripsi ?: 'Layanan pengajuan izin operasional resmi melalui Dinas Pendidikan.' }}
                          </p>
                        </div>

                        <div class="pt-2 border-top d-flex flex-wrap align-items-center justify-content-between small text-muted" style="gap: 6px;">
                          <span>
                            <i class="fas fa-file-alt text-info mr-1"></i>
                            <strong>{{ $syaratCount }}</strong> Berkas
                            @if($requiredSyaratCount > 0)
                              <span class="text-danger">({{ $requiredSyaratCount }} wajib)</span>
                            @endif
                          </span>
                          <span>
                            <i class="fas fa-edit text-primary mr-1"></i>
                            <strong>{{ $formFieldCount }}</strong> Isian Form
                          </span>
                        </div>
                      </label>
                    </div>
                  </div>
                @empty
                  <div class="col-12">
                    <div class="text-center py-5 text-muted">
                      <i class="fas fa-folder-open fa-3x mb-3 opacity-50"></i>
                      <h6 class="font-weight-bold text-dark mb-1">Belum Ada Layanan Perizinan Aktif</h6>
                      <p class="small mb-0">Silakan hubungi Dinas Pendidikan terkait untuk mengaktifkan jenis perizinan.</p>
                    </div>
                  </div>
                @endforelse
              </div>

              <!-- Empty filter alert -->
              <div id="empty-alert" class="alert alert-light border text-center py-4 d-none mb-0">
                <i class="fas fa-search fa-2x text-muted mb-2 d-block"></i>
                <div class="font-weight-bold text-dark">Tidak ada jenis izin yang cocok</div>
                <p class="small text-muted mb-2">Coba ubah kata kunci pencarian atau pilih tab <strong>Semua Layanan</strong>.</p>
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="resetFilters()">
                  <i class="fas fa-undo mr-1"></i> Tampilkan Semua Layanan
                </button>
              </div>
            </div>

            <!-- Action Footer -->
            <div class="card-footer bg-light px-4 py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center" style="gap: 10px;">
              <div class="small text-muted">
                Terpilih: <strong id="selected-count" class="text-primary">0</strong>
                dari sisa kuota <strong>{{ $remainingSlots }}</strong> slot aktif.
              </div>
              <button type="submit" class="btn btn-primary px-4 py-2 font-weight-bold shadow-sm" id="btn-submit" disabled>
                <span id="btn-submit-label">Pilih Layanan Terlebih Dahulu</span>
                <i class="fas fa-arrow-right ml-2" id="btn-submit-icon"></i>
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Right Sidebar: Institution Profile, Quota & Dynamic Checklist -->
      <div class="col-lg-4">
        <div class="sticky-top" style="top: 20px;">
          <!-- Identitas Lembaga & Kuota -->
          <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white border-bottom py-3">
              <h3 class="card-title font-weight-bold text-dark small text-uppercase mb-0">
                <i class="fas fa-school text-primary mr-2"></i> Identitas Pemohon
              </h3>
            </div>
            <div class="card-body p-3">
              <div class="font-weight-bold text-dark mb-1">{{ $lembaga?->nama_lembaga ?? '-' }}</div>
              <div class="small text-muted mb-3">
                NPSN: <strong>{{ $lembaga?->npsn ?? '-' }}</strong>
                @if($lembaga?->jenjang)
                  <span class="mx-1">&bull;</span>
                  <span class="badge badge-secondary">{{ $lembaga->jenjang }}</span>
                @endif
                @if($lembaga?->kecamatan)
                  <div class="mt-1"><i class="fas fa-map-marker-alt text-danger mr-1"></i> Kec. {{ $lembaga->kecamatan }}</div>
                @endif
              </div>

              <div class="p-3 bg-light rounded border">
                <div class="d-flex justify-content-between align-items-center small mb-1">
                  <span class="font-weight-bold text-muted">Kuota Pengajuan Aktif</span>
                  <span class="font-weight-bold {{ $quotaFull ? 'text-danger' : 'text-primary' }}">
                    {{ $activeCount }} / {{ $maxActive }}
                  </span>
                </div>
                @php $quotaPercent = min(100, (int) round(($activeCount / max(1, $maxActive)) * 100)); @endphp
                <div class="progress progress-xs mb-2" style="height: 6px;">
                  <div class="progress-bar {{ $quotaFull ? 'bg-danger' : 'bg-primary' }}" role="progressbar"
                    style="width: {{ $quotaPercent }}%"></div>
                </div>
                <div class="text-muted" style="font-size: 11px;">
                  @if($quotaFull)
                    Kuota penuh. Selesaikan/hapus pengajuan aktif terlebih dahulu.
                  @else
                    Tersisa <strong>{{ $remainingSlots }} slot</strong> untuk pengajuan baru saat ini.
                  @endif
                </div>
              </div>
            </div>
          </div>

          <!-- Ringkasan Pilihan & Berkas yang Perlu Disiapkan -->
          <div class="card shadow-sm border-0 mb-4" id="selection-summary-card">
            <div class="card-header bg-white border-bottom py-3">
              <h3 class="card-title font-weight-bold text-dark small text-uppercase mb-0">
                <i class="fas fa-clipboard-check text-success mr-2"></i> Ringkasan &amp; Persiapan Berkas
              </h3>
            </div>
            <div class="card-body p-3" id="selection-summary-body">
              <div class="text-center py-3 text-muted small">
                <i class="fas fa-hand-pointer fa-lg mb-2 d-block text-primary opacity-50"></i>
                Pilih layanan izin di sebelah kiri untuk melihat daftar berkas persyaratan yang perlu disiapkan.
              </div>
            </div>
          </div>

          <!-- Panduan Singkat -->
          <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom-0 pb-0 pt-3">
              <h3 class="card-title font-weight-bold text-dark small text-uppercase">
                <i class="fas fa-lightbulb text-warning mr-2"></i> Alur Pengajuan
              </h3>
            </div>
            <div class="card-body p-3">
              <div class="d-flex mb-3">
                <div class="bg-primary text-white font-weight-bold rounded d-flex align-items-center justify-content-center mr-3 flex-shrink-0"
                  style="width: 28px; height: 28px; font-size: 12px;">1</div>
                <div>
                  <div class="font-weight-bold text-dark small">Pilih Jenis Layanan</div>
                  <p class="text-muted mb-0" style="font-size: 12px;">Pilih 1 layanan untuk langsung mengisi formulir, atau hingga {{ $maxActive }} layanan sekaligus sebagai draf.</p>
                </div>
              </div>
              <div class="d-flex mb-3">
                <div class="bg-light border text-muted font-weight-bold rounded d-flex align-items-center justify-content-center mr-3 flex-shrink-0"
                  style="width: 28px; height: 28px; font-size: 12px;">2</div>
                <div>
                  <div class="font-weight-bold text-dark small">Isi Data &amp; Unggah Berkas</div>
                  <p class="text-muted mb-0" style="font-size: 12px;">Lengkapi form identitas dan unggah dokumen PDF/JPG sesuai syarat.</p>
                </div>
              </div>
              <div class="d-flex">
                <div class="bg-light border text-muted font-weight-bold rounded d-flex align-items-center justify-content-center mr-3 flex-shrink-0"
                  style="width: 28px; height: 28px; font-size: 12px;">3</div>
                <div>
                  <div class="font-weight-bold text-dark small">Verifikasi &amp; Penerbitan SK</div>
                  <p class="text-muted mb-0" style="font-size: 12px;">Pantau progres verifikasi dinas hingga sertifikat siap diambil.</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <style>
    .license-card-wrapper .custom-control-input {
      position: absolute;
      opacity: 0;
      pointer-events: none;
    }
    .license-card {
      background: #ffffff;
      border-color: #dee2e6 !important;
      transition: all 0.2s ease;
    }
    .license-card:hover:not(.disabled-card) {
      border-color: #007bff !important;
      box-shadow: 0 4px 14px rgba(0, 123, 255, 0.1);
      transform: translateY(-2px);
    }
    .license-card.disabled-card {
      background: #f8f9fa;
      opacity: 0.65;
      cursor: not-allowed;
    }
    .license-check-indicator {
      width: 20px;
      height: 20px;
      font-size: 10px;
      color: transparent;
      background: #ffffff;
      border-color: #ced4da !important;
      transition: all 0.15s ease;
      flex-shrink: 0;
    }
    .license-card-wrapper input:checked + .license-card {
      border-color: #007bff !important;
      background-color: rgba(0, 123, 255, 0.04);
      box-shadow: 0 4px 16px rgba(0, 123, 255, 0.14);
    }
    .license-card-wrapper input:checked + .license-card .license-check-indicator {
      background-color: #007bff;
      border-color: #007bff !important;
      color: #ffffff;
    }
    .cursor-pointer {
      cursor: pointer;
    }
  </style>

  @push('scripts')
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const maxSelectable = {{ (int) ($remainingSlots ?? 3) }};
      let activeSeksi = @json($recommendedSeksi ?? 'all');

      const form = document.getElementById('perizinanForm');
      const searchInput = document.getElementById('search-jenis');
      const checkboxes = Array.from(document.querySelectorAll('.checkbox-perizinan'));
      const items = Array.from(document.querySelectorAll('.perizinan-item'));
      const emptyAlert = document.getElementById('empty-alert');
      const btnSubmit = document.getElementById('btn-submit');
      const btnSubmitLabel = document.getElementById('btn-submit-label');
      const selectedCountEl = document.getElementById('selected-count');
      const summaryBody = document.getElementById('selection-summary-body');

      function escapeHtml(text) {
        return String(text ?? '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
      }

      function applyFilters() {
        const keyword = (searchInput ? searchInput.value : '').trim().toLowerCase();
        let visibleCount = 0;

        items.forEach(item => {
          const itemBidang = item.dataset.bidang || 'lainnya';
          const itemSearch = item.dataset.search || '';

          const matchesSeksi = activeSeksi === 'all' || itemBidang === activeSeksi || itemBidang === 'lainnya';
          const matchesSearch = keyword === '' || itemSearch.includes(keyword);

          if (matchesSeksi && matchesSearch) {
            item.style.display = '';
            visibleCount++;
          } else {
            item.style.display = 'none';
          }
        });

        if (emptyAlert) {
          emptyAlert.classList.toggle('d-none', visibleCount > 0 || items.length === 0);
        }
      }

      window.filterSeksi = function (seksi) {
        activeSeksi = seksi;
        document.querySelectorAll('.seksi-tab').forEach(btn => {
          const isCurrent = btn.dataset.seksi === seksi;
          btn.classList.toggle('btn-primary', isCurrent);
          btn.classList.toggle('font-weight-bold', isCurrent);
          btn.classList.toggle('btn-outline-secondary', !isCurrent);
        });
        applyFilters();
      };

      window.resetFilters = function () {
        if (searchInput) searchInput.value = '';
        window.filterSeksi('all');
      };

      function updateSelectionUI() {
        const checked = checkboxes.filter(cb => cb.checked);
        const count = checked.length;
        if (selectedCountEl) selectedCountEl.textContent = count;

        if (count === 0 || maxSelectable <= 0) {
          btnSubmit.disabled = true;
          btnSubmitLabel.textContent = maxSelectable <= 0 ? 'Kuota Pengajuan Penuh' : 'Pilih Layanan Terlebih Dahulu';
        } else {
          btnSubmit.disabled = false;
          btnSubmitLabel.textContent = count === 1
            ? 'Buat & Lengkapi Data'
            : `Buat ${count} Draf Pengajuan`;
        }

        if (!summaryBody) return;

        if (count === 0) {
          summaryBody.innerHTML = `
            <div class="text-center py-3 text-muted small">
              <i class="fas fa-hand-pointer fa-lg mb-2 d-block text-primary opacity-50"></i>
              Pilih layanan izin di sebelah kiri untuk melihat daftar berkas persyaratan yang perlu disiapkan.
            </div>
          `;
          return;
        }

        let html = '';
        checked.forEach((cb, idx) => {
          const nama = cb.dataset.nama || 'Layanan';
          let syarats = [];
          try {
            syarats = JSON.parse(cb.dataset.syarats || '[]');
          } catch (e) {}

          html += `<div class="${idx > 0 ? 'mt-3 pt-3 border-top' : ''}">`;
          html += `<div class="font-weight-bold text-dark small mb-2"><i class="fas fa-check-circle text-primary mr-1"></i> ${escapeHtml(nama)}</div>`;

          if (syarats.length > 0) {
            html += `<ul class="list-unstyled mb-0 pl-3 small text-muted">`;
            syarats.forEach(s => {
              const reqTag = s.required ? '<span class="text-danger font-weight-bold">*</span>' : '<span class="text-muted">(opsional)</span>';
              html += `<li class="mb-1"><i class="far fa-file-pdf text-danger mr-1"></i> ${escapeHtml(s.nama)} ${reqTag}</li>`;
            });
            html += `</ul>`;
          } else {
            html += `<div class="small text-muted font-italic pl-3">Tidak ada dokumen wajib khusus.</div>`;
          }
          html += `</div>`;
        });

        summaryBody.innerHTML = html;
      }

      checkboxes.forEach(cb => {
        cb.addEventListener('change', function () {
          const checkedCount = checkboxes.filter(c => c.checked).length;
          if (checkedCount > maxSelectable) {
            this.checked = false;
            Swal.fire({
              icon: 'warning',
              title: 'Melebihi Sisa Kuota',
              text: `Anda hanya dapat memilih maksimal ${maxSelectable} layanan sesuai sisa kuota pengajuan aktif (maks 3 pengajuan aktif sekaligus).`,
              confirmButtonText: 'Mengerti'
            });
            return;
          }
          updateSelectionUI();
        });
      });

      if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
      }

      if (form) {
        form.addEventListener('submit', function (e) {
          const checkedCount = checkboxes.filter(c => c.checked).length;
          if (checkedCount === 0 || maxSelectable <= 0) {
            e.preventDefault();
            return;
          }
          btnSubmit.disabled = true;
          btnSubmitLabel.textContent = 'Membuat Pengajuan...';
          const icon = document.getElementById('btn-submit-icon');
          if (icon) {
            icon.className = 'fas fa-spinner fa-spin ml-2';
          }
        });
      }

      // Initial render
      applyFilters();
      updateSelectionUI();
    });
  </script>
  @endpush
@endsection
