@extends('layouts.public')

@if(!empty($setting->hero_title))
    @section('title', strip_tags($setting->hero_title))
@endif
@if(!empty($setting->meta_description))
    @section('meta_description', $setting->meta_description)
@elseif(!empty($setting->hero_subtitle))
    @section('meta_description', \Illuminate\Support\Str::limit(strip_tags($setting->hero_subtitle), 155))
@endif
@if(!empty($setting->meta_keywords))
    @section('meta_keywords', $setting->meta_keywords)
@endif

@php
    $authUser = auth()->user();
    $isAdminLembaga = $authUser && $authUser->hasRole('admin_lembaga');
    $isStaffDinas = $authUser && $authUser->hasAnyRole(['super_admin', 'bidang_dikmas', 'bidang_paud']);

    $socialLinks = array_values(array_filter([
        $setting->social_facebook ?? null,
        $setting->social_instagram ?? null,
        $setting->social_twitter ?? null,
        $setting->social_youtube ?? null,
    ]));

    $orgSchema = array_filter([
        '@type' => 'GovernmentOrganization',
        'name' => $dinas->nama ?? 'Dinas Pendidikan',
        'url' => url('/'),
        'logo' => !empty($dinas->logo) ? asset('storage/' . $dinas->logo) : null,
        'email' => (!empty($setting->contact_email) && filter_var($setting->contact_email, FILTER_VALIDATE_EMAIL)) ? $setting->contact_email : null,
        'telephone' => !empty($setting->contact_phone) && strtoupper((string) $setting->contact_phone) !== '1-800-PKBM-LICENSE' ? $setting->contact_phone : null,
        'address' => !empty($setting->contact_address) ? [
            '@type' => 'PostalAddress',
            'streetAddress' => $setting->contact_address,
            'addressLocality' => $dinas->kabupaten ?? null,
            'addressCountry' => 'ID',
        ] : null,
        'sameAs' => !empty($socialLinks) ? $socialLinks : null,
    ]);

    $webSiteSchema = [
        '@type' => 'WebSite',
        'name' => $dinas->app_name ?? $dinas->nama ?? 'Portal Perizinan',
        'url' => url('/'),
        'inLanguage' => 'id-ID',
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => route('landing.track') . '?q={search_term_string}',
            'query-input' => 'required name=search_term_string',
        ],
    ];

    $graph = [$orgSchema, $webSiteSchema];

    if ($featuredFaqs->isNotEmpty()) {
        $graph[] = [
            '@type' => 'FAQPage',
            'mainEntity' => $featuredFaqs->map(fn ($f) => [
                '@type' => 'Question',
                'name' => $f['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $f['answer'],
                ],
            ])->values()->all(),
        ];
    }

    $structuredData = [
        '@context' => 'https://schema.org',
        '@graph' => $graph,
    ];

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
@endphp

@push('head')
    <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
    {{-- Hero Section --}}
    <section
        class="px-4 sm:px-6 lg:px-16 pt-6 pb-14 md:py-16 lg:py-20 bg-gradient-to-b from-white via-white to-slate-50 dark:from-slate-900 dark:via-slate-900 dark:to-background-dark relative overflow-hidden">
        <div class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
            {{-- Left Column --}}
            <div class="lg:col-span-7 flex flex-col gap-5 sm:gap-6">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-primary/10 text-primary text-[11px] sm:text-xs font-bold uppercase tracking-wider w-fit"
                    data-aos="fade-down" data-aos-delay="50">
                    <span class="material-symbols-outlined text-sm">verified</span>
                    <span>Portal Resmi {{ $dinas->nama ?? 'Layanan Perizinan' }}</span>
                </div>

                <h1 class="text-slate-900 dark:text-slate-100 text-3xl sm:text-4xl md:text-5xl lg:text-6xl font-black leading-[1.12] tracking-tight"
                    data-aos="fade-up" data-aos-delay="100">
                    {!! \App\Models\LandingPageSetting::sanitizeHeroTitle($setting->hero_title) ?: 'Layanan Perizinan Digital Terpadu' !!}
                </h1>

                <p class="text-slate-600 dark:text-slate-400 text-base sm:text-lg leading-relaxed max-w-2xl"
                    data-aos="fade-up" data-aos-delay="150">
                    {{ $setting->hero_subtitle ?? 'Kelola pengajuan, verifikasi, dan penerbitan izin operasional lembaga pendidikan secara cepat, transparan, dan terintegrasi.' }}
                </p>

                {{-- Primary & Secondary CTA --}}
                <div class="flex flex-col sm:flex-row gap-3 pt-1" data-aos="fade-up" data-aos-delay="200">
                    @if($isAdminLembaga)
                        <a href="{{ route('admin_lembaga.perizinan.create') }}"
                            class="inline-flex items-center justify-center gap-2 px-7 py-3.5 sm:py-4 bg-primary text-white text-sm sm:text-base font-black rounded-2xl shadow-xl shadow-primary/25 hover:bg-primary/90 hover:-translate-y-0.5 transition-all">
                            <span class="material-symbols-outlined text-xl">add_circle</span>
                            Buat Pengajuan Izin
                        </a>
                    @elseif($isStaffDinas)
                        <a href="{{ route('super_admin.dashboard') }}"
                            class="inline-flex items-center justify-center gap-2 px-7 py-3.5 sm:py-4 bg-primary text-white text-sm sm:text-base font-black rounded-2xl shadow-xl shadow-primary/25 hover:bg-primary/90 hover:-translate-y-0.5 transition-all">
                            <span class="material-symbols-outlined text-xl">dashboard</span>
                            Buka Dashboard Dinas
                        </a>
                    @else
                        <a href="{{ route('perizinan.jenis') }}"
                            class="inline-flex items-center justify-center gap-2 px-7 py-3.5 sm:py-4 bg-primary text-white text-sm sm:text-base font-black rounded-2xl shadow-xl shadow-primary/25 hover:bg-primary/90 hover:-translate-y-0.5 transition-all">
                            <span>Mulai Pengajuan</span>
                            <span class="material-symbols-outlined text-xl">arrow_forward</span>
                        </a>
                    @endif

                    <a href="{{ route('landing.track') }}"
                        class="inline-flex items-center justify-center gap-2 px-7 py-3.5 sm:py-4 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm sm:text-base font-bold rounded-2xl border border-slate-200 dark:border-slate-700 hover:border-primary/50 hover:text-primary transition-all">
                        <span class="material-symbols-outlined text-xl">manage_search</span>
                        Lacak Status
                    </a>
                </div>

                {{-- Quick Track Search Bar (GET langsung ke /lacak-status?q=...) --}}
                <form action="{{ route('landing.track') }}" method="GET"
                    class="mt-2 max-w-xl w-full" data-aos="fade-up" data-aos-delay="250" role="search" aria-label="Lacak status pengajuan cepat">
                    <label for="hero-quick-track" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">
                        Cek Progres Pengajuan Cepat
                    </label>
                    <div class="flex flex-col sm:flex-row gap-2 p-2 bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/20 transition">
                        <div class="flex-1 flex items-center px-2.5">
                            <span class="material-symbols-outlined text-slate-400 text-xl mr-2 shrink-0">search</span>
                            <input type="search" id="hero-quick-track" name="q" required minlength="2"
                                placeholder="Masukkan NPSN, Nama Lembaga, atau #ID..."
                                class="w-full py-2 bg-transparent border-0 focus:ring-0 outline-none text-sm font-medium text-slate-900 dark:text-white placeholder:text-slate-400">
                        </div>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-slate-900 dark:bg-primary text-white text-xs sm:text-sm font-bold hover:bg-primary dark:hover:bg-primary/90 transition shrink-0">
                            Cek Status
                        </button>
                    </div>
                </form>

                {{-- Lembaga Terdaftar Marquee (hanya tampil jika ada logo) --}}
                @if($lembagaLogos->isNotEmpty())
                    <div class="flex flex-col gap-3 mt-4" data-aos="fade-up" data-aos-delay="300">
                        <p class="text-[11px] text-slate-400 uppercase font-black tracking-widest">
                            Lembaga Terdaftar ({{ number_format($totalLembaga) }}+)
                        </p>
                        <div class="marquee-container">
                            <div class="marquee-content">
                                @php $combinedLogos = $lembagaLogos->concat($lembagaLogos)->concat($lembagaLogos); @endphp
                                @foreach($combinedLogos as $l)
                                    <div class="flex items-center gap-2.5 bg-white dark:bg-slate-800 px-3.5 py-2 rounded-xl border border-slate-100 dark:border-slate-700 shadow-sm">
                                        <div class="size-7 rounded-full border border-slate-200 dark:border-slate-700 bg-slate-100 flex items-center justify-center overflow-hidden shrink-0">
                                            <img class="w-full h-full object-cover" width="28" height="28" loading="lazy"
                                                src="{{ asset('storage/' . $l->logo) }}"
                                                alt="Logo {{ $l->nama_lembaga }}">
                                        </div>
                                        <span class="text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-300 whitespace-nowrap">{{ $l->nama_lembaga }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Right Column (Hero Visual) --}}
            <div class="lg:col-span-5 w-full relative" data-aos="fade-left" data-aos-duration="900">
                <div class="absolute -top-8 -left-8 size-36 bg-primary/10 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -bottom-8 -right-8 size-36 bg-primary/20 rounded-full blur-3xl pointer-events-none"></div>

                <div class="relative rounded-3xl overflow-hidden shadow-2xl border border-slate-200/70 dark:border-slate-700 aspect-[4/3] sm:aspect-[16/10] lg:aspect-[4/3] bg-slate-100 dark:bg-slate-800">
                    @if(!empty($setting->hero_image))
                        <img class="w-full h-full object-cover" fetchpriority="high"
                            src="{{ asset('storage/' . $setting->hero_image) }}"
                            alt="Layanan Perizinan Digital {{ $dinas->nama ?? 'Dinas Pendidikan' }}">
                    @else
                        <img class="w-full h-full object-cover" fetchpriority="high"
                            src="https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&q=80&w=1000"
                            alt="Portal Layanan Perizinan Digital {{ $dinas->nama ?? 'Dinas Pendidikan' }}">
                    @endif
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-900/50 via-transparent to-transparent"></div>
                    <div class="absolute bottom-4 left-4 right-4 flex items-center justify-between gap-3 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md rounded-2xl p-3.5 shadow-lg border border-white/40 dark:border-slate-700">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="size-10 rounded-xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-2xl">qr_code_2</span>
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-black text-slate-900 dark:text-white truncate">Sertifikat Digital Terverifikasi QR</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Keaslian dokumen dapat dicek publik 24/7</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Stats & Transparency Strip --}}
    <section class="px-4 sm:px-6 lg:px-16 py-8 sm:py-10 bg-slate-50 dark:bg-slate-900/60 border-y border-slate-100 dark:border-slate-800" aria-label="Statistik Layanan">
        <div class="max-w-7xl mx-auto grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
            <div class="bg-white dark:bg-slate-800/80 rounded-2xl p-4 sm:p-5 border border-slate-200/70 dark:border-slate-700/80 shadow-sm">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Izin Aktif</p>
                <p class="text-2xl sm:text-3xl font-black text-primary">{{ number_format((int) ($setting->stats_izin_aktif ?? 0)) }}+</p>
            </div>
            <div class="bg-white dark:bg-slate-800/80 rounded-2xl p-4 sm:p-5 border border-slate-200/70 dark:border-slate-700/80 shadow-sm">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Proses Bulan Ini</p>
                <p class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white">{{ number_format((int) ($setting->stats_proses_bulan_ini ?? 0)) }}</p>
            </div>
            <div class="bg-white dark:bg-slate-800/80 rounded-2xl p-4 sm:p-5 border border-slate-200/70 dark:border-slate-700/80 shadow-sm">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Rata-rata Proses</p>
                <p class="text-2xl sm:text-3xl font-black text-emerald-600 dark:text-emerald-400">{{ (int) ($setting->stats_rata_hari ?? 14) }} <span class="text-sm font-bold text-slate-500 dark:text-slate-400">Hari</span></p>
            </div>
            <div class="bg-white dark:bg-slate-800/80 rounded-2xl p-4 sm:p-5 border border-slate-200/70 dark:border-slate-700/80 shadow-sm">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Lembaga Terdaftar</p>
                <p class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white">{{ number_format((int) $totalLembaga) }}</p>
            </div>
        </div>
    </section>

    {{-- Keunggulan Layanan --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-16 py-14 md:py-20">
        <div class="sr-only">
            <h2>Keunggulan Layanan Perizinan Digital</h2>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8">
            <div class="bg-white dark:bg-slate-800/60 p-6 sm:p-7 rounded-3xl border border-slate-100 dark:border-slate-800 shadow-sm flex flex-col gap-3.5" data-aos="fade-up" data-aos-delay="50">
                <div class="size-13 p-3 rounded-2xl bg-blue-50 dark:bg-blue-900/30 text-primary flex items-center justify-center w-fit">
                    <span class="material-symbols-outlined text-3xl">speed</span>
                </div>
                <h3 class="text-lg sm:text-xl font-black text-slate-900 dark:text-white">Proses Cepat &amp; Terukur</h3>
                <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed">
                    Pengajuan diproses secara terstruktur oleh tim verifikator untuk mempercepat layanan izin operasional lembaga Anda.
                </p>
            </div>

            <div class="bg-white dark:bg-slate-800/60 p-6 sm:p-7 rounded-3xl border border-slate-100 dark:border-slate-800 shadow-sm flex flex-col gap-3.5" data-aos="fade-up" data-aos-delay="120">
                <div class="size-13 p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center w-fit">
                    <span class="material-symbols-outlined text-3xl">security</span>
                </div>
                <h3 class="text-lg sm:text-xl font-black text-slate-900 dark:text-white">Aman &amp; Anti-Pemalsuan</h3>
                <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed">
                    Setiap sertifikat terbit dilengkapi QR Code &amp; hash digital sehingga keasliannya dapat diverifikasi secara instan.
                </p>
            </div>

            <div class="bg-white dark:bg-slate-800/60 p-6 sm:p-7 rounded-3xl border border-slate-100 dark:border-slate-800 shadow-sm flex flex-col gap-3.5 sm:col-span-2 lg:col-span-1" data-aos="fade-up" data-aos-delay="190">
                <div class="size-13 p-3 rounded-2xl bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center w-fit">
                    <span class="material-symbols-outlined text-3xl">visibility</span>
                </div>
                <h3 class="text-lg sm:text-xl font-black text-slate-900 dark:text-white">Transparansi Penuh</h3>
                <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed">
                    Pantau status pengajuan berkas dari tahap pengajuan, verifikasi, hingga izin siap diambil secara real-time.
                </p>
            </div>
        </div>
    </section>

    {{-- License Types Section (Live dari DB dengan fallback JSON) --}}
    <section class="px-4 sm:px-6 lg:px-16 py-14 md:py-20 bg-white dark:bg-slate-900 border-t border-slate-100 dark:border-slate-800" id="licenses">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-10 md:mb-14" data-aos="fade-up">
                <p class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-primary/10 text-primary text-xs font-bold uppercase tracking-widest mb-4">
                    <span class="size-1.5 rounded-full bg-primary"></span>
                    {{ $setting->license_title ?? 'JENIS IZIN TERSEDIA' }}
                </p>
                <h2 class="text-2xl sm:text-3xl md:text-4xl lg:text-5xl font-black text-slate-900 dark:text-white mb-4 tracking-tight">
                    {{ $setting->license_subtitle ?? 'Pilih Jenis Perizinan Anda' }}
                </h2>
                <p class="text-slate-500 dark:text-slate-400 max-w-2xl mx-auto text-sm sm:text-base md:text-lg leading-relaxed">
                    {{ $setting->license_description ?? 'Sistem kami mendukung berbagai kategori perizinan sesuai kebutuhan operasional lembaga pendidikan Anda.' }}
                </p>
            </div>

            @if($featuredJenisPerizinan->isNotEmpty())
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($featuredJenisPerizinan as $index => $jenis)
                        @php
                            $icon = 'description';
                            $haystack = strtoupper(($jenis->kode ?? '') . ' ' . ($jenis->nama ?? ''));
                            foreach ($iconMap as $kw => $ic) {
                                if (str_contains($haystack, $kw)) {
                                    $icon = $ic;
                                    break;
                                }
                            }
                            $masa = $jenis->masa_berlaku_nilai
                                ? trim($jenis->masa_berlaku_nilai . ' ' . ($jenis->masa_berlaku_unit ?? ''))
                                : null;
                            $kodeKat = strtoupper(trim((string) ($jenis->kode ?: 'UMUM')));
                        @endphp
                        <article class="group bg-slate-50 dark:bg-slate-800/60 rounded-3xl p-6 sm:p-7 border border-slate-200/70 dark:border-slate-700 hover:border-primary/50 hover:shadow-xl hover:shadow-primary/5 transition-all flex flex-col"
                            data-aos="fade-up" data-aos-delay="{{ min(250, 60 * ($index + 1)) }}">
                            <div class="flex items-start justify-between gap-3 mb-5">
                                <div class="size-13 p-3 rounded-2xl bg-white dark:bg-slate-700 text-primary shadow-sm flex items-center justify-center group-hover:bg-primary group-hover:text-white transition-colors shrink-0">
                                    <span class="material-symbols-outlined text-2xl">{{ $icon }}</span>
                                </div>
                                <div class="flex flex-wrap justify-end gap-1.5">
                                    <span class="px-2.5 py-1 rounded-full bg-primary/10 text-primary text-[10px] font-black uppercase tracking-wider">
                                        {{ $kodeKat }}
                                    </span>
                                    @if($masa)
                                        <span class="px-2.5 py-1 rounded-full bg-white dark:bg-slate-900/70 text-slate-600 dark:text-slate-300 border border-slate-200/70 dark:border-slate-700 text-[10px] font-bold">
                                            {{ $masa }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <h3 class="text-lg font-black text-slate-900 dark:text-white mb-2.5 group-hover:text-primary transition-colors leading-snug">
                                {{ $jenis->nama }}
                            </h3>

                            <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed mb-6 line-clamp-3 flex-1">
                                {{ $jenis->deskripsi ?: 'Layanan pengajuan dan penerbitan izin operasional resmi melalui portal perizinan dinas.' }}
                            </p>

                            <div class="pt-4 border-t border-slate-200/70 dark:border-slate-700/70 flex items-center justify-between gap-3">
                                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                    {{ $jenis->syarats_count > 0 ? $jenis->syarats_count . ' syarat berkas' : 'Formulir online' }}
                                </span>
                                <a href="{{ route('perizinan.jenis', ['kategori' => $kodeKat]) }}"
                                    class="inline-flex items-center gap-1 text-primary font-black text-xs uppercase tracking-wider group/link">
                                    Detail
                                    <span class="material-symbols-outlined text-base group-hover/link:translate-x-1 transition-transform">arrow_forward</span>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="text-center mt-10">
                    <a href="{{ route('perizinan.jenis') }}"
                        class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-2xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-sm font-black hover:bg-primary hover:text-white dark:hover:bg-primary dark:hover:text-white transition-all shadow-md">
                        <span>Lihat Semua Jenis Perizinan ({{ $totalJenisCount }})</span>
                        <span class="material-symbols-outlined text-lg">arrow_forward</span>
                    </a>
                </div>
            @elseif(!empty($setting->license_types))
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($setting->license_types as $index => $license)
                        <article class="group bg-slate-50 dark:bg-slate-800/60 rounded-3xl p-6 sm:p-7 border border-slate-200/70 dark:border-slate-700 hover:border-primary/50 transition-all flex flex-col">
                            <div class="flex justify-between items-start mb-5">
                                <div class="size-13 p-3 rounded-2xl bg-white dark:bg-slate-700 text-primary shadow-sm flex items-center justify-center group-hover:bg-primary group-hover:text-white transition-colors">
                                    <span class="material-symbols-outlined text-2xl">{{ $license['icon'] ?? 'add_card' }}</span>
                                </div>
                                @if(!empty($license['badge']))
                                    <span class="px-2.5 py-1 rounded-full bg-primary/10 text-primary text-[10px] font-black uppercase tracking-wider">
                                        {{ $license['badge'] }}
                                    </span>
                                @endif
                            </div>
                            <h3 class="text-lg font-black text-slate-900 dark:text-white mb-2.5">{{ $license['title'] ?? '' }}</h3>
                            <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed mb-6 line-clamp-3 flex-1">{{ $license['description'] ?? '' }}</p>
                            <a href="{{ route('perizinan.jenis') }}" class="inline-flex items-center gap-1.5 text-primary font-black text-xs uppercase tracking-wider">
                                Detail Layanan <span class="material-symbols-outlined text-base">arrow_forward</span>
                            </a>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Alur Pengajuan (5 Langkah) --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-16 py-16 md:py-24 relative overflow-hidden" id="guide">
        <div class="text-center mb-12 md:mb-16" data-aos="fade-up">
            <p class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-primary/10 text-primary text-xs font-bold uppercase tracking-widest mb-4">
                <span class="size-1.5 rounded-full bg-primary"></span> Alur Pengajuan
            </p>
            <h2 class="text-2xl sm:text-3xl md:text-4xl lg:text-5xl font-black text-slate-900 dark:text-white mb-4 tracking-tight">
                Proses Perizinan <span class="text-primary">Lebih Mudah &amp; Jelas</span>
            </h2>
            <p class="text-slate-500 dark:text-slate-400 max-w-2xl mx-auto text-sm sm:text-base md:text-lg leading-relaxed">
                Ikuti 5 langkah sederhana mulai dari pendaftaran akun lembaga hingga penerbitan sertifikat izin resmi.
            </p>
        </div>

        @php
            $guideSteps = [
                ['num' => 1, 'icon' => 'person_add', 'title' => 'Masuk / Daftar Akun', 'desc' => 'Gunakan akun resmi lembaga terdaftar berdasarkan NPSN Anda.', 'tone' => 'bg-primary text-white'],
                ['num' => 2, 'icon' => 'upload_file', 'title' => 'Lengkapi Berkas', 'desc' => 'Pilih jenis izin, isi formulir digital, dan unggah syarat dokumen.', 'tone' => 'bg-blue-600 text-white'],
                ['num' => 3, 'icon' => 'fact_check', 'title' => 'Verifikasi Dinas', 'desc' => 'Tim verifikator memeriksa kelengkapan dan keabsahan dokumen.', 'tone' => 'bg-indigo-600 text-white'],
                ['num' => 4, 'icon' => 'track_changes', 'title' => 'Pantau Real-Time', 'desc' => 'Lacak status pengajuan kapan saja dari dashboard atau halaman Lacak.', 'tone' => 'bg-violet-600 text-white'],
                ['num' => 5, 'icon' => 'workspace_premium', 'title' => 'Izin Terbit', 'desc' => 'Sertifikat resmi terbit ber-QR Code dan siap diambil/diverifikasi.', 'tone' => 'bg-emerald-600 text-white'],
            ];
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6 relative z-10">
            @foreach($guideSteps as $s)
                <div class="bg-white dark:bg-slate-800/80 rounded-3xl p-6 border border-slate-200/70 dark:border-slate-700 shadow-sm flex flex-col items-center text-center"
                    data-aos="fade-up" data-aos-delay="{{ 60 * $s['num'] }}">
                    <div class="relative mb-5">
                        <div class="size-16 rounded-2xl bg-slate-50 dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700 flex items-center justify-center text-primary">
                            <span class="material-symbols-outlined text-3xl">{{ $s['icon'] }}</span>
                        </div>
                        <span class="absolute -top-2 -right-2 size-7 rounded-full {{ $s['tone'] }} text-xs font-black flex items-center justify-center shadow ring-4 ring-white dark:ring-slate-800">
                            {{ $s['num'] }}
                        </span>
                    </div>
                    <h3 class="text-base font-black text-slate-900 dark:text-white mb-2">{{ $s['title'] }}</h3>
                    <p class="text-slate-500 dark:text-slate-400 text-xs sm:text-sm leading-relaxed">{{ $s['desc'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- CTA Banner --}}
        <div class="mt-14 md:mt-20 p-8 sm:p-12 lg:p-16 bg-[#0A256E] dark:bg-slate-800 rounded-[2rem] sm:rounded-[2.5rem] text-white flex flex-col lg:flex-row items-center justify-between gap-8 shadow-2xl overflow-hidden relative"
            data-aos="fade-up">
            <div class="absolute -top-24 -right-24 size-72 bg-primary/30 rounded-full blur-3xl pointer-events-none"></div>
            <div class="relative z-10 flex-1 text-center lg:text-left">
                <p class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/15 text-white/90 text-[11px] font-bold uppercase tracking-widest mb-4">
                    <span class="material-symbols-outlined text-sm">bolt</span> Akses Daring 24/7
                </p>
                <h2 class="text-2xl sm:text-3xl md:text-4xl font-black mb-3 tracking-tight">
                    Siap Mengajukan Perizinan Lembaga Anda?
                </h2>
                <p class="text-white/80 max-w-xl mx-auto lg:mx-0 text-sm sm:text-base leading-relaxed">
                    Siapkan dokumen persyaratan, unduh template resmi bila diperlukan, dan ajukan langsung melalui portal.
                </p>
            </div>
            <div class="relative z-10 flex flex-col sm:flex-row flex-wrap gap-3 w-full lg:w-auto justify-center">
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}"
                    class="px-7 py-4 bg-white text-[#0A256E] font-black rounded-2xl hover:bg-slate-100 transition-all text-center inline-flex items-center justify-center gap-2 text-sm sm:text-base shadow-lg">
                    <span>{{ auth()->check() ? 'Buka Dashboard' : 'Masuk ke Portal' }}</span>
                    <span class="material-symbols-outlined text-xl">arrow_forward</span>
                </a>
                @if($totalDownloadsCount > 0)
                    <a href="{{ route('landing.unduhan') }}"
                        class="px-7 py-4 border-2 border-white/25 text-white font-bold rounded-2xl hover:bg-white/10 transition-all text-center inline-flex items-center justify-center gap-2 text-sm sm:text-base">
                        <span class="material-symbols-outlined text-xl">download</span>
                        Pusat Unduhan
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- FAQ Preview Section --}}
    @if($featuredFaqs->isNotEmpty())
        <section class="max-w-4xl mx-auto px-4 sm:px-6 pb-20" id="faq">
            <div class="text-center mb-10 md:mb-12" data-aos="fade-up">
                <p class="text-primary font-bold uppercase tracking-widest text-xs mb-3">
                    {{ $setting->faq_title ?? 'PUSAT PENGETAHUAN' }}
                </p>
                <h2 class="text-2xl sm:text-3xl md:text-4xl font-black text-slate-900 dark:text-white tracking-tight">
                    {{ $setting->faq_subtitle ?? 'Pertanyaan yang Sering Diajukan' }}
                </h2>
            </div>

            <div class="space-y-3.5">
                @foreach($featuredFaqs as $idx => $item)
                    @php $openFirst = ($idx === 0); @endphp
                    <article class="bg-white dark:bg-slate-800/90 rounded-2xl border border-slate-200 dark:border-slate-700 overflow-hidden shadow-sm">
                        <h3 class="m-0">
                            <button type="button"
                                id="{{ $item['id'] }}-trigger"
                                aria-expanded="{{ $openFirst ? 'true' : 'false' }}"
                                aria-controls="{{ $item['id'] }}-panel"
                                class="home-faq-trigger w-full text-left px-5 sm:px-6 py-4 sm:py-5 flex items-center justify-between gap-4 group focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary">
                                <span class="font-bold text-sm sm:text-base text-slate-900 dark:text-white group-hover:text-primary transition-colors leading-snug">
                                    {{ $item['question'] }}
                                </span>
                                <span class="material-symbols-outlined text-slate-400 group-hover:text-primary home-faq-chevron transition-transform duration-200 shrink-0 {{ $openFirst ? 'rotate-180' : '' }}">expand_more</span>
                            </button>
                        </h3>
                        <div id="{{ $item['id'] }}-panel"
                            role="region"
                            aria-labelledby="{{ $item['id'] }}-trigger"
                            class="{{ $openFirst ? '' : 'hidden' }} px-5 sm:px-6 pb-5 pt-1 text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed border-t border-slate-100 dark:border-slate-700/80">
                            {!! nl2br(e($item['answer'])) !!}
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="text-center mt-8">
                <a href="{{ route('landing.faq') }}"
                    class="inline-flex items-center gap-2 text-primary font-black text-sm hover:underline">
                    <span>Lihat Semua Pertanyaan{{ $totalFaqCount > 0 ? ' (' . $totalFaqCount . ')' : '' }}</span>
                    <span class="material-symbols-outlined text-lg">arrow_forward</span>
                </a>
            </div>
        </section>
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.home-faq-trigger').forEach(function (trigger) {
                trigger.addEventListener('click', function () {
                    const panelId = trigger.getAttribute('aria-controls');
                    const panel = panelId ? document.getElementById(panelId) : null;
                    const chevron = trigger.querySelector('.home-faq-chevron');
                    const isOpen = trigger.getAttribute('aria-expanded') === 'true';

                    trigger.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
                    if (panel) panel.classList.toggle('hidden', isOpen);
                    if (chevron) chevron.classList.toggle('rotate-180', !isOpen);
                });
            });
        });
    </script>
@endpush
