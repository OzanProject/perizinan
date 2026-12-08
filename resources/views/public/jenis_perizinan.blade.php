@extends('layouts.public')

@section('title', 'Jenis Perizinan Tersedia')
@section('meta_description', 'Daftar lengkap layanan dan persyaratan perizinan operasional lembaga pendidikan resmi ' . ($dinas->nama ?? 'Dinas Pendidikan') . '. Cek syarat berkas, masa berlaku, dan ajukan secara online.')
@section('meta_keywords', 'jenis perizinan, syarat izin operasional, ' . ($kategoriCounts->keys()->implode(', ') ?: 'PKBM, PAUD, LKP') . ', ' . ($dinas->nama ?? 'Dinas Pendidikan'))

@section('content')
  @php
    $authUser = auth()->user();
    $isAdminLembaga = $authUser && $authUser->hasRole('admin_lembaga');
    $isSuperAdmin = $authUser && $authUser->hasRole('super_admin');
    $isStaffDinas = $authUser && $authUser->hasAnyRole(['super_admin', 'bidang_dikmas', 'bidang_paud']);
  @endphp

  {{-- Header Section --}}
  <section class="px-6 md:px-20 pt-10 pb-14 bg-slate-50 dark:bg-slate-900/50 border-b border-slate-100 dark:border-slate-800">
    <div class="max-w-7xl mx-auto">
      {{-- Breadcrumb --}}
      <nav aria-label="Breadcrumb" class="flex items-center justify-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-6">
        <a href="{{ route('landing') }}" class="hover:text-primary transition-colors">Beranda</a>
        <span class="material-symbols-outlined text-sm">chevron_right</span>
        <span class="text-slate-900 dark:text-white" aria-current="page">Jenis Perizinan</span>
      </nav>

      <div class="text-center max-w-3xl mx-auto">
        <p class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-primary/10 text-primary font-bold text-xs uppercase tracking-widest mb-4">
          <span class="size-1.5 rounded-full bg-primary"></span>
          {{ $setting->license_title ?? 'JENIS IZIN TERSEDIA' }}
        </p>
        <h1 class="text-3xl sm:text-4xl md:text-5xl font-black text-slate-900 dark:text-white mb-5 tracking-tight">
          {{ $setting->license_subtitle ?? 'Pilih Jenis Perizinan Anda' }}
        </h1>
        <p class="text-slate-600 dark:text-slate-400 text-base md:text-lg leading-relaxed mb-8">
          {{ $setting->license_description ?? 'Kami memfasilitasi berbagai tingkatan sertifikasi institusional tergantung pada tahap operasional lembaga Anda.' }}
        </p>

        {{-- Ringkasan & Pintasan Cepat --}}
        <div class="flex flex-wrap items-center justify-center gap-3 text-xs font-bold">
          <span class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 shadow-sm">
            <span class="material-symbols-outlined text-base text-primary">verified</span>
            {{ $totalJenisCount }} Layanan Aktif
          </span>
          @if($kategoriCounts->count() > 0)
            <span class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 shadow-sm">
              <span class="material-symbols-outlined text-base text-primary">category</span>
              {{ $kategoriCounts->count() }} Kategori Lembaga
            </span>
          @endif
          @if($totalDownloadsCount > 0)
            <a href="{{ route('landing.unduhan') }}"
              class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-primary/10 hover:bg-primary text-primary hover:text-white border border-primary/20 transition-colors shadow-sm">
              <span class="material-symbols-outlined text-base">download</span>
              Pusat Unduhan Template ({{ $totalDownloadsCount }})
            </a>
          @endif
        </div>
      </div>
    </div>
  </section>

  {{-- Dynamic License Types from Database --}}
  <section class="px-6 md:px-20 py-14 md:py-16 bg-white dark:bg-slate-900">
    <div class="max-w-7xl mx-auto">

      @if($totalJenisCount === 0)
        <div class="text-center py-20 px-6 bg-slate-50 dark:bg-slate-800/60 rounded-3xl border border-slate-100 dark:border-slate-800">
          <span class="material-symbols-outlined text-6xl text-slate-300 dark:text-slate-600 mb-4 block">folder_off</span>
          <h2 class="text-xl font-bold text-slate-800 dark:text-white mb-2">Belum Ada Jenis Perizinan Tersedia</h2>
          <p class="text-slate-500 dark:text-slate-400 text-sm max-w-md mx-auto">
            Daftar layanan perizinan belum dipublikasikan oleh dinas terkait. Silakan cek kembali beberapa saat lagi.
          </p>
        </div>
      @else
        {{-- Filter & Search Toolbar --}}
        <form method="GET" action="{{ route('perizinan.jenis') }}" id="jenisFilterForm"
          class="bg-slate-50 dark:bg-slate-800/70 border border-slate-200/80 dark:border-slate-700 rounded-2xl p-4 md:p-5 mb-8">
          <input type="hidden" name="kategori" id="kategoriInput" value="{{ $activeKategori }}">

          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            {{-- Filter Kategori --}}
            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter kategori perizinan">
              <button type="button" data-kategori=""
                class="kategori-pill px-3.5 py-2 rounded-xl text-xs font-bold transition-all border {{ $activeKategori === '' ? 'bg-primary text-white border-primary shadow-md shadow-primary/20' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-primary/40 hover:text-primary' }}">
                Semua <span class="ml-1 opacity-80">({{ $totalJenisCount }})</span>
              </button>

              @foreach($kategoriCounts as $kodeKat => $jumlahKat)
                <button type="button" data-kategori="{{ $kodeKat }}"
                  class="kategori-pill px-3.5 py-2 rounded-xl text-xs font-bold transition-all border {{ $activeKategori === $kodeKat ? 'bg-primary text-white border-primary shadow-md shadow-primary/20' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-primary/40 hover:text-primary' }}">
                  {{ $kodeKat }} <span class="ml-1 opacity-80">({{ $jumlahKat }})</span>
                </button>
              @endforeach
            </div>

            {{-- Pencarian --}}
            <div class="relative w-full lg:w-80">
              <span class="material-symbols-outlined text-slate-400 text-xl absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none">search</span>
              <input type="search" name="q" id="jenisSearchInput" value="{{ $searchQuery }}"
                placeholder="Cari layanan atau syarat berkas..."
                aria-label="Cari layanan perizinan"
                class="w-full pl-11 pr-10 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-primary focus:ring-2 focus:ring-primary/20 transition">
              @if($searchQuery !== '' || $activeKategori !== '')
                <a href="{{ route('perizinan.jenis') }}" id="resetFilterLink" title="Reset filter"
                  class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 dark:hover:text-white">
                  <span class="material-symbols-outlined text-lg">close</span>
                </a>
              @endif
            </div>
          </div>

          <div class="mt-3 pt-3 border-t border-slate-200/70 dark:border-slate-700/70 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
            <span id="jenisResultCounter">
              Menampilkan <strong class="text-slate-800 dark:text-white">{{ $jenisPerizinanList->count() }}</strong> dari <strong class="text-slate-800 dark:text-white">{{ $totalJenisCount }}</strong> layanan perizinan
              @if($activeKategori !== '')
                pada kategori <strong class="text-primary">{{ $activeKategori }}</strong>
              @endif
              @if($searchQuery !== '')
                untuk kata kunci "<strong class="text-slate-800 dark:text-white">{{ $searchQuery }}</strong>"
              @endif
            </span>

            @if($activeKategori !== '' || $searchQuery !== '')
              <a href="{{ route('perizinan.jenis') }}" class="text-primary font-bold hover:underline inline-flex items-center gap-1">
                <span class="material-symbols-outlined text-sm">restart_alt</span> Reset Filter
              </a>
            @endif
          </div>
        </form>

        {{-- Empty State untuk Filter/Search --}}
        <div id="jenisEmptyFilter" class="{{ $jenisPerizinanList->isEmpty() ? '' : 'hidden' }} text-center py-16 px-6 bg-slate-50 dark:bg-slate-800/60 rounded-3xl border border-slate-100 dark:border-slate-800">
          <span class="material-symbols-outlined text-5xl text-slate-300 dark:text-slate-600 mb-3 block">search_off</span>
          <h2 class="text-lg font-bold text-slate-800 dark:text-white mb-2">Layanan Tidak Ditemukan</h2>
          <p class="text-slate-500 dark:text-slate-400 text-sm mb-6 max-w-md mx-auto">
            Tidak ada jenis perizinan yang cocok dengan filter atau kata kunci pencarian Anda.
          </p>
          <a href="{{ route('perizinan.jenis') }}"
            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-primary text-white text-sm font-bold hover:bg-primary/90 transition">
            <span class="material-symbols-outlined text-base">restart_alt</span> Tampilkan Semua Layanan
          </a>
        </div>

        {{-- Grid Kartu Layanan --}}
        @if($jenisPerizinanList->isNotEmpty())
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8" id="jenisCardsGrid">
            @foreach($jenisPerizinanList as $jenis)
              @php
                $iconMap = [
                  'PKBM' => 'school',
                  'PAUD' => 'child_care',
                  'TK' => 'child_care',
                  'KB' => 'child_care',
                  'TPA' => 'child_friendly',
                  'SPS' => 'diversity_3',
                  'LKP' => 'workspace_premium',
                  'SKB' => 'account_balance',
                  'RA' => 'menu_book',
                ];
                $icon = 'description';
                $haystackIcon = strtoupper(($jenis->kode ?? '') . ' ' . ($jenis->nama ?? ''));
                foreach ($iconMap as $keyword => $ic) {
                  if (str_contains($haystackIcon, $keyword)) {
                    $icon = $ic;
                    break;
                  }
                }

                $kodeLabel = strtoupper(trim((string) ($jenis->kode ?: 'LAINNYA')));
                $masaBerlaku = $jenis->masa_berlaku_nilai
                  ? trim($jenis->masa_berlaku_nilai . ' ' . ($jenis->masa_berlaku_unit ?? ''))
                  : null;

                $syarats = $jenis->syarats;
                $syaratCount = $syarats->count();
                $wajibCount = $syarats->where('is_required', true)->count();
                $opsiCount = $syarats->where('is_required', false)->count();
                $previewLimit = 4;

                $formFields = is_array($jenis->form_config)
                  ? collect($jenis->form_config)->filter(fn ($f) => is_array($f) && !empty($f['label'] ?? $f['name'] ?? null))->values()
                  : collect();
                $formFieldCount = $formFields->count();

                $searchBlob = mb_strtolower(
                  ($jenis->nama ?? '') . ' ' .
                  $kodeLabel . ' ' .
                  ($jenis->deskripsi ?? '') . ' ' .
                  $syarats->pluck('nama_dokumen')->implode(' ')
                );
              @endphp

              <article
                class="jenis-card group relative bg-slate-50 dark:bg-slate-800/80 rounded-3xl p-6 md:p-8 border border-slate-200/70 dark:border-slate-700 hover:border-primary/60 hover:shadow-xl hover:shadow-primary/5 transition-all duration-300 flex flex-col"
                data-kategori="{{ $kodeLabel }}"
                data-search="{{ $searchBlob }}">

                {{-- Top Bar: Ikon + Kategori & Masa Berlaku --}}
                <div class="flex items-start justify-between gap-4 mb-5">
                  <div class="size-14 rounded-2xl bg-primary text-white flex items-center justify-center shadow-lg shadow-primary/25 shrink-0">
                    <span class="material-symbols-outlined text-3xl">{{ $icon }}</span>
                  </div>

                  <div class="flex flex-wrap justify-end gap-2">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider bg-slate-200/80 dark:bg-slate-700 text-slate-700 dark:text-slate-200">
                      {{ $kodeLabel }}
                    </span>
                    @if($masaBerlaku)
                      <span class="inline-flex items-center gap-1 bg-primary/10 text-primary text-[11px] font-bold px-3 py-1 rounded-full border border-primary/20"
                        title="Masa berlaku izin setelah diterbitkan">
                        <span class="material-symbols-outlined text-sm">event_available</span>
                        Masa Berlaku: {{ $masaBerlaku }}
                      </span>
                    @endif
                  </div>
                </div>

                {{-- Judul & Deskripsi --}}
                <h2 class="text-xl md:text-2xl font-black text-slate-900 dark:text-white leading-snug mb-2.5 group-hover:text-primary transition-colors">
                  {{ $jenis->nama }}
                </h2>
                <p class="text-slate-600 dark:text-slate-400 text-sm leading-relaxed mb-5">
                  {{ $jenis->deskripsi ?: 'Layanan pengajuan dan penerbitan surat izin operasional resmi melalui portal perizinan dinas.' }}
                </p>

                {{-- Ringkasan Metrik Singkat --}}
                <div class="grid grid-cols-2 gap-3 mb-5">
                  <div class="bg-white dark:bg-slate-900/70 rounded-xl px-3.5 py-2.5 border border-slate-200/70 dark:border-slate-700/80 flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-primary text-xl">attach_file</span>
                    <div class="min-w-0">
                      <div class="text-[11px] text-slate-500 dark:text-slate-400 font-medium">Berkas Unggahan</div>
                      <div class="text-xs font-extrabold text-slate-800 dark:text-white truncate">
                        @if($syaratCount > 0)
                          {{ $syaratCount }} Dokumen
                          @if($wajibCount > 0)
                            <span class="text-primary font-bold">({{ $wajibCount }} wajib)</span>
                          @endif
                        @else
                          Tanpa berkas khusus
                        @endif
                      </div>
                    </div>
                  </div>
                  <div class="bg-white dark:bg-slate-900/70 rounded-xl px-3.5 py-2.5 border border-slate-200/70 dark:border-slate-700/80 flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-primary text-xl">edit_note</span>
                    <div class="min-w-0">
                      <div class="text-[11px] text-slate-500 dark:text-slate-400 font-medium">Formulir Digital</div>
                      <div class="text-xs font-extrabold text-slate-800 dark:text-white truncate">
                        {{ $formFieldCount > 0 ? $formFieldCount . ' Kolom Isian' : 'Data Profil Lembaga' }}
                      </div>
                    </div>
                  </div>
                </div>

                {{-- Daftar Persyaratan / Isian Formulir --}}
                <div class="mb-6 flex-1">
                  @if($syaratCount > 0)
                    <h3 class="text-xs font-black text-slate-900 dark:text-white uppercase tracking-wider mb-3 flex items-center gap-2">
                      <span class="size-2 bg-primary rounded-full"></span>
                      Persyaratan Berkas ({{ $syaratCount }})
                    </h3>
                    <ul class="space-y-2.5 text-slate-700 dark:text-slate-300" id="syarat-list-{{ $jenis->id }}">
                      @foreach($syarats as $sIndex => $syarat)
                        <li class="flex items-start gap-2.5 {{ $sIndex >= $previewLimit ? 'hidden extra-syarat-' . $jenis->id : '' }}">
                          <span class="material-symbols-outlined text-lg mt-0.5 shrink-0 {{ $syarat->is_required ? 'text-primary' : 'text-slate-400' }}">
                            {{ $syarat->is_required ? 'check_circle' : 'radio_button_unchecked' }}
                          </span>
                          <div class="min-w-0 flex-1">
                            <span class="font-semibold text-sm text-slate-800 dark:text-slate-100">{{ $syarat->nama_dokumen }}</span>
                            @if($syarat->deskripsi)
                              <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 leading-relaxed">{{ $syarat->deskripsi }}</p>
                            @endif
                            @if($syarat->tipe_file)
                              <span class="inline-block mt-1 text-[10px] font-bold uppercase bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300 px-2 py-0.5 rounded">
                                {{ $syarat->tipe_file }}
                              </span>
                            @endif
                          </div>
                          <span class="text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0 self-start {{ $syarat->is_required ? 'bg-primary/10 text-primary' : 'text-slate-400 border border-slate-200 dark:border-slate-600' }}">
                            {{ $syarat->is_required ? 'Wajib' : 'Opsional' }}
                          </span>
                        </li>
                      @endforeach
                    </ul>

                    @if($syaratCount > $previewLimit)
                      <button type="button"
                        class="mt-3 inline-flex items-center gap-1 text-xs font-bold text-primary hover:underline toggle-syarat-btn"
                        data-target="{{ $jenis->id }}"
                        data-more="{{ $syaratCount - $previewLimit }}"
                        aria-expanded="false">
                        <span class="material-symbols-outlined text-base">expand_more</span>
                        <span class="btn-label">Lihat {{ $syaratCount - $previewLimit }} syarat lainnya</span>
                      </button>
                    @endif
                  @elseif($formFieldCount > 0)
                    <h3 class="text-xs font-black text-slate-900 dark:text-white uppercase tracking-wider mb-3 flex items-center gap-2">
                      <span class="size-2 bg-primary rounded-full"></span>
                      Data yang Perlu Diisi ({{ $formFieldCount }} kolom)
                    </h3>
                    <div class="bg-white dark:bg-slate-900/60 rounded-2xl p-4 border border-slate-200/70 dark:border-slate-700/80">
                      <ul class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                        @foreach($formFields->take(4) as $field)
                          <li class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm text-primary shrink-0">check</span>
                            <span class="truncate">{{ $field['label'] ?? $field['name'] }}</span>
                            @if(!empty($field['required']))
                              <span class="text-[10px] font-bold text-primary shrink-0">*</span>
                            @endif
                          </li>
                        @endforeach
                      </ul>
                      @if($formFieldCount > 4)
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                          + {{ $formFieldCount - 4 }} kolom data lainnya pada formulir pengajuan online.
                        </p>
                      @endif
                    </div>
                  @else
                    <div class="bg-white dark:bg-slate-900/60 rounded-2xl p-4 border border-dashed border-slate-200 dark:border-slate-700 text-xs text-slate-500 dark:text-slate-400 flex items-start gap-2.5 leading-relaxed">
                      <span class="material-symbols-outlined text-lg text-primary shrink-0">info</span>
                      <span>Pengajuan dilakukan langsung melalui portal lembaga menggunakan data profil lembaga terdaftar.</span>
                    </div>
                  @endif
                </div>

                {{-- CTA Kontekstual Sesuai Status Login --}}
                <div class="mt-auto pt-4 border-t border-slate-200/70 dark:border-slate-700/70 flex flex-col sm:flex-row gap-2.5">
                  @if($isAdminLembaga)
                    <a href="{{ route('admin_lembaga.perizinan.create', ['jenis_perizinan_id' => $jenis->id]) }}"
                      class="flex-1 inline-flex items-center justify-center gap-2 py-3.5 px-5 bg-primary text-white text-sm font-black rounded-2xl shadow-lg shadow-primary/20 hover:bg-primary/90 hover:-translate-y-0.5 transition-all">
                      <span class="material-symbols-outlined text-lg">add_circle</span>
                      Ajukan Layanan Ini
                    </a>
                  @elseif($isSuperAdmin)
                    <a href="{{ route('super_admin.jenis_perizinan.index') }}"
                      class="flex-1 inline-flex items-center justify-center gap-2 py-3.5 px-5 bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 text-sm font-black rounded-2xl hover:bg-primary hover:text-white dark:hover:bg-primary dark:hover:text-white transition-all">
                      <span class="material-symbols-outlined text-lg">settings</span>
                      Kelola Jenis Perizinan
                    </a>
                  @elseif($isStaffDinas)
                    <a href="{{ route('super_admin.dashboard') }}"
                      class="flex-1 inline-flex items-center justify-center gap-2 py-3.5 px-5 bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 text-sm font-black rounded-2xl hover:bg-primary hover:text-white dark:hover:bg-primary dark:hover:text-white transition-all">
                      <span class="material-symbols-outlined text-lg">dashboard</span>
                      Buka Dashboard Dinas
                    </a>
                  @else
                    <a href="{{ route('login') }}"
                      class="flex-1 inline-flex items-center justify-center gap-2 py-3.5 px-5 bg-primary text-white text-sm font-black rounded-2xl shadow-lg shadow-primary/20 hover:bg-primary/90 hover:-translate-y-0.5 transition-all">
                      <span class="material-symbols-outlined text-lg">login</span>
                      Masuk &amp; Ajukan Izin
                    </a>
                  @endif

                  @if($totalDownloadsCount > 0)
                    <a href="{{ route('landing.unduhan') }}" title="Unduh template & panduan berkas"
                      class="inline-flex items-center justify-center gap-1.5 py-3.5 px-4 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 hover:border-primary hover:text-primary text-xs font-bold rounded-2xl transition-colors">
                      <span class="material-symbols-outlined text-lg">download</span>
                      <span class="sm:hidden">Unduh Template</span>
                    </a>
                  @endif
                </div>
              </article>
            @endforeach
          </div>
        @endif
      @endif

    </div>
  </section>

  {{-- Call to Action --}}
  <section class="max-w-7xl mx-auto px-6 mb-20">
    <div class="bg-slate-900 dark:bg-slate-800 rounded-[2.5rem] p-10 md:p-16 text-center relative overflow-hidden shadow-2xl">
      <div class="absolute -top-40 -left-40 size-80 bg-primary/20 rounded-full blur-3xl pointer-events-none"></div>
      <div class="absolute -bottom-40 -right-40 size-80 bg-primary/10 rounded-full blur-3xl pointer-events-none"></div>
      <h2 class="text-2xl sm:text-3xl md:text-4xl font-black text-white mb-4 relative z-10">
        Punya Pertanyaan Mengenai Persyaratan Izin?
      </h2>
      <p class="text-slate-400 text-base md:text-lg mb-8 max-w-2xl mx-auto relative z-10">
        Cek pertanyaan umum, unduh panduan resmi, atau lacak status pengajuan lembaga Anda secara langsung.
      </p>
      <div class="flex flex-col sm:flex-row flex-wrap gap-3 justify-center relative z-10">
        <a href="{{ route('landing.faq') }}"
          class="inline-flex items-center justify-center gap-2 px-7 py-4 bg-white text-slate-900 font-black rounded-2xl hover:bg-slate-100 transition-all text-sm md:text-base">
          <span class="material-symbols-outlined text-xl">help_outline</span>
          Lihat FAQ
        </a>
        @if($totalDownloadsCount > 0)
          <a href="{{ route('landing.unduhan') }}"
            class="inline-flex items-center justify-center gap-2 px-7 py-4 bg-primary text-white font-black rounded-2xl hover:bg-primary/90 transition-all text-sm md:text-base">
            <span class="material-symbols-outlined text-xl">download</span>
            Pusat Unduhan
          </a>
        @endif
        @if(!empty($setting->contact_email) && filter_var($setting->contact_email, FILTER_VALIDATE_EMAIL))
          <a href="mailto:{{ $setting->contact_email }}"
            class="inline-flex items-center justify-center gap-2 px-7 py-4 border-2 border-white/20 text-white font-black rounded-2xl hover:bg-white/10 transition-all text-sm md:text-base">
            <span class="material-symbols-outlined text-xl">mail</span>
            Hubungi Kami
          </a>
        @endif
      </div>
    </div>
  </section>
@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const form = document.getElementById('jenisFilterForm');
      const kategoriInput = document.getElementById('kategoriInput');
      const searchInput = document.getElementById('jenisSearchInput');
      const pills = document.querySelectorAll('.kategori-pill');
      const cards = document.querySelectorAll('.jenis-card');
      const emptyBox = document.getElementById('jenisEmptyFilter');
      const counterEl = document.getElementById('jenisResultCounter');
      const totalCount = {{ (int) $totalJenisCount }};

      // Toggle expand/collapse untuk syarat lebih dari 4 item
      document.querySelectorAll('.toggle-syarat-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const targetId = btn.dataset.target;
          const moreCount = btn.dataset.more;
          const extras = document.querySelectorAll('.extra-syarat-' + targetId);
          const expanded = btn.getAttribute('aria-expanded') === 'true';

          extras.forEach(function (el) {
            el.classList.toggle('hidden', expanded);
          });

          btn.setAttribute('aria-expanded', expanded ? 'false' : 'true');
          const icon = btn.querySelector('.material-symbols-outlined');
          const label = btn.querySelector('.btn-label');
          if (icon) icon.textContent = expanded ? 'expand_more' : 'expand_less';
          if (label) label.textContent = expanded ? ('Lihat ' + moreCount + ' syarat lainnya') : 'Tampilkan lebih sedikit';
        });
      });

      // Klik filter kategori -> submit agar URL tetap shareable & konsisten dengan server filter
      pills.forEach(function (pill) {
        pill.addEventListener('click', function () {
          if (!kategoriInput || !form) return;
          kategoriInput.value = pill.dataset.kategori || '';
          form.submit();
        });
      });

      // Pencarian instan client-side pada kartu yang sudah dirender (submit Enter tetap filter server-side)
      if (searchInput && cards.length > 0) {
        searchInput.addEventListener('input', function () {
          const q = (searchInput.value || '').trim().toLowerCase();
          let visible = 0;

          cards.forEach(function (card) {
            const blob = card.dataset.search || '';
            const match = q === '' || blob.includes(q);
            card.classList.toggle('hidden', !match);
            if (match) visible++;
          });

          if (emptyBox) {
            emptyBox.classList.toggle('hidden', visible > 0);
          }

          if (counterEl) {
            counterEl.innerHTML =
              'Menampilkan <strong class="text-slate-800 dark:text-white">' + visible + '</strong> dari ' +
              '<strong class="text-slate-800 dark:text-white">' + totalCount + '</strong> layanan perizinan';
          }
        });
      }
    });
  </script>
@endpush
