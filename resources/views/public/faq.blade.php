@extends('layouts.public')

@section('title', 'Pertanyaan yang Sering Diajukan (FAQ)')
@section('meta_description', 'Pusat bantuan dan jawaban atas pertanyaan yang sering diajukan seputar pengajuan, syarat dokumen, verifikasi, dan penerbitan perizinan di ' . ($dinas->nama ?? 'Dinas Pendidikan') . '.')
@section('meta_keywords', 'faq perizinan, pusat bantuan, cara pengajuan izin, syarat izin operasional, ' . ($dinas->nama ?? 'Dinas Pendidikan'))

@section('content')
  @php
    $faqSchema = ($searchQuery === '' && $faqs->isNotEmpty())
      ? [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $faqs->map(fn ($item) => [
          '@type' => 'Question',
          'name' => $item['question'],
          'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => $item['answer'],
          ],
        ])->values()->all(),
      ]
      : null;

    $rawPhone = trim((string) ($setting->contact_phone ?? ''));
    $isDummyPhone = strtoupper($rawPhone) === '1-800-PKBM-LICENSE';
    $hasUsablePhone = !$whatsappNumber && $rawPhone !== '' && !$isDummyPhone && strlen(preg_replace('/[^0-9]/', '', $rawPhone) ?? '') >= 6;
    $waText = rawurlencode('Halo ' . ($dinas->nama ?? 'Admin Perizinan') . ', saya ingin bertanya terkait layanan perizinan.');
  @endphp

  @if($faqSchema)
    <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
  @endif

  {{-- Header Section --}}
  <section class="px-6 md:px-20 pt-10 pb-14 bg-slate-50 dark:bg-slate-900/50 border-b border-slate-100 dark:border-slate-800">
    <div class="max-w-4xl mx-auto text-center">
      {{-- Breadcrumb --}}
      <nav aria-label="Breadcrumb" class="flex items-center justify-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-6">
        <a href="{{ route('landing') }}" class="hover:text-primary transition-colors">Beranda</a>
        <span class="material-symbols-outlined text-sm">chevron_right</span>
        <span class="text-slate-900 dark:text-white" aria-current="page">FAQ</span>
      </nav>

      <p class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-primary/10 text-primary font-bold text-xs uppercase tracking-widest mb-4">
        <span class="size-1.5 rounded-full bg-primary"></span>
        {{ $setting->faq_title ?? 'PUSAT PENGETAHUAN' }}
      </p>
      <h1 class="text-3xl sm:text-4xl md:text-5xl font-black text-slate-900 dark:text-white mb-5 tracking-tight">
        {{ $setting->faq_subtitle ?? 'Pertanyaan yang Sering Diajukan' }}
      </h1>
      <p class="text-slate-600 dark:text-slate-400 text-base md:text-lg max-w-2xl mx-auto leading-relaxed mb-8">
        Temukan jawaban cepat seputar prosedur pengajuan, persyaratan berkas, verifikasi, hingga penerbitan izin operasional.
      </p>

      @if($totalFaqCount > 0)
        {{-- Search Box --}}
        <form method="GET" action="{{ route('landing.faq') }}" id="faqSearchForm" class="max-w-xl mx-auto">
          <div class="relative">
            <span class="material-symbols-outlined text-slate-400 text-xl absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none">search</span>
            <input type="search" name="q" id="faqSearchInput" value="{{ $searchQuery }}"
              placeholder="Cari pertanyaan atau kata kunci (mis. syarat, masa berlaku, revisi)..."
              aria-label="Cari pertanyaan FAQ"
              class="w-full pl-12 pr-12 py-3.5 text-sm md:text-base rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 placeholder:text-slate-400 shadow-sm focus:border-primary focus:ring-2 focus:ring-primary/20 transition">
            @if($searchQuery !== '')
              <a href="{{ route('landing.faq') }}" title="Hapus pencarian"
                class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 dark:hover:text-white">
                <span class="material-symbols-outlined text-xl">close</span>
              </a>
            @endif
          </div>
        </form>
      @endif
    </div>
  </section>

  {{-- FAQ Accordion Section --}}
  <section class="max-w-4xl mx-auto px-6 py-14 md:py-16" id="faq" aria-label="Daftar Pertanyaan Umum">
    @if($totalFaqCount === 0)
      <div class="text-center py-16 px-6 bg-slate-50 dark:bg-slate-800/70 rounded-3xl border border-slate-100 dark:border-slate-800">
        <span class="material-symbols-outlined text-6xl text-slate-300 dark:text-slate-600 mb-4 block">help_outline</span>
        <h2 class="text-xl font-bold text-slate-800 dark:text-white mb-2">Belum Ada Pertanyaan yang Ditambahkan</h2>
        <p class="text-slate-500 dark:text-slate-400 text-sm max-w-md mx-auto">
          Informasi pusat bantuan sedang disiapkan. Anda tetap dapat memeriksa daftar layanan atau menghubungi dinas secara langsung.
        </p>
      </div>
    @else
      {{-- Toolbar Counter & Buka/Tutup Semua --}}
      <div class="flex flex-wrap items-center justify-between gap-3 mb-6 pb-4 border-b border-slate-100 dark:border-slate-800">
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400" id="faqResultCounter">
          Menampilkan <strong class="text-slate-900 dark:text-white">{{ $faqs->count() }}</strong> dari <strong class="text-slate-900 dark:text-white">{{ $totalFaqCount }}</strong> pertanyaan
          @if($searchQuery !== '')
            untuk "<strong class="text-slate-900 dark:text-white">{{ $searchQuery }}</strong>"
          @endif
        </p>

        <div class="flex items-center gap-3">
          @if($searchQuery !== '')
            <a href="{{ route('landing.faq') }}" class="text-xs font-bold text-primary hover:underline inline-flex items-center gap-1">
              <span class="material-symbols-outlined text-sm">restart_alt</span> Reset
            </a>
          @endif
          @if($faqs->isNotEmpty())
            <button type="button" id="toggleAllFaqBtn"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-primary/10 hover:text-primary transition-colors">
              <span class="material-symbols-outlined text-base">unfold_more</span>
              <span class="btn-label">Buka Semua</span>
            </button>
          @endif
        </div>
      </div>

      {{-- Empty State untuk Pencarian --}}
      <div id="faqEmptyState" class="{{ $faqs->isEmpty() ? '' : 'hidden' }} text-center py-14 px-6 bg-slate-50 dark:bg-slate-800/70 rounded-3xl border border-slate-100 dark:border-slate-800">
        <span class="material-symbols-outlined text-5xl text-slate-300 dark:text-slate-600 mb-3 block">search_off</span>
        <h2 class="text-lg font-bold text-slate-800 dark:text-white mb-2">Pertanyaan Tidak Ditemukan</h2>
        <p class="text-slate-500 dark:text-slate-400 text-sm mb-6 max-w-md mx-auto">
          Tidak ada FAQ yang cocok dengan kata kunci pencarian Anda. Coba kata kunci lain atau hubungi tim kami di bawah.
        </p>
        <a href="{{ route('landing.faq') }}"
          class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-primary text-white text-sm font-bold hover:bg-primary/90 transition">
          <span class="material-symbols-outlined text-base">restart_alt</span> Tampilkan Semua FAQ
        </a>
      </div>

      {{-- Daftar Accordion --}}
      @if($faqs->isNotEmpty())
        <div class="space-y-4" id="faqAccordionList">
          @foreach($faqs as $idx => $item)
            @php
              $isOpenByDefault = ($searchQuery !== '') || ($idx === 0);
              $searchBlob = mb_strtolower($item['question'] . ' ' . $item['answer']);
            @endphp
            <article id="{{ $item['id'] }}"
              data-faq-card
              data-search="{{ $searchBlob }}"
              class="scroll-mt-28 bg-white dark:bg-slate-800/90 rounded-2xl border border-slate-200 dark:border-slate-700 overflow-hidden shadow-sm hover:border-primary/40 transition-colors">
              <h2 class="m-0">
                <button type="button"
                  id="{{ $item['id'] }}-trigger"
                  aria-expanded="{{ $isOpenByDefault ? 'true' : 'false' }}"
                  aria-controls="{{ $item['id'] }}-panel"
                  class="faq-trigger w-full text-left px-5 sm:px-7 py-5 flex items-start sm:items-center justify-between gap-4 group focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary">
                  <span class="flex items-start gap-3.5 min-w-0">
                    <span class="inline-flex items-center justify-center size-7 rounded-lg bg-primary/10 text-primary text-xs font-black shrink-0 mt-0.5">
                      {{ $item['number'] }}
                    </span>
                    <span class="text-base sm:text-lg font-bold text-slate-900 dark:text-white group-hover:text-primary transition-colors leading-snug">
                      {{ $item['question'] }}
                    </span>
                  </span>
                  <span class="size-9 rounded-full bg-slate-100 dark:bg-slate-700 flex items-center justify-center shrink-0 group-hover:bg-primary/10 transition-colors">
                    <span class="material-symbols-outlined text-slate-500 dark:text-slate-300 group-hover:text-primary faq-chevron transition-transform duration-200 {{ $isOpenByDefault ? 'rotate-180' : '' }}">expand_more</span>
                  </span>
                </button>
              </h2>

              <div id="{{ $item['id'] }}-panel"
                role="region"
                aria-labelledby="{{ $item['id'] }}-trigger"
                class="faq-panel {{ $isOpenByDefault ? '' : 'hidden' }} border-t border-slate-100 dark:border-slate-700/80">
                <div class="px-5 sm:px-7 py-5 sm:pl-[4.25rem] text-slate-600 dark:text-slate-300 text-sm sm:text-base leading-relaxed">
                  <div>{!! nl2br(e($item['answer'])) !!}</div>

                  <div class="mt-4 pt-3 border-t border-slate-100 dark:border-slate-700/60 flex items-center justify-end">
                    <button type="button"
                      data-copy-link="{{ route('landing.faq') }}#{{ $item['id'] }}"
                      class="copy-faq-link inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-primary transition-colors">
                      <span class="material-symbols-outlined text-sm">link</span>
                      <span class="copy-label">Salin tautan</span>
                    </button>
                  </div>
                </div>
              </div>
            </article>
          @endforeach
        </div>
      @endif
    @endif

    {{-- Pintasan Halaman Terkait --}}
    <div class="mt-12 grid grid-cols-1 sm:grid-cols-3 gap-4">
      <a href="{{ route('perizinan.jenis') }}"
        class="group p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/70 dark:border-slate-700 hover:border-primary/50 transition-all flex items-start gap-3.5">
        <span class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-xl">verified</span>
        </span>
        <div class="min-w-0">
          <h3 class="text-sm font-black text-slate-900 dark:text-white group-hover:text-primary transition-colors">Jenis Perizinan</h3>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
            Cek syarat &amp; formulir ({{ $totalJenisCount }} layanan)
          </p>
        </div>
      </a>

      <a href="{{ route('landing.unduhan') }}"
        class="group p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/70 dark:border-slate-700 hover:border-primary/50 transition-all flex items-start gap-3.5">
        <span class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-xl">download</span>
        </span>
        <div class="min-w-0">
          <h3 class="text-sm font-black text-slate-900 dark:text-white group-hover:text-primary transition-colors">Pusat Unduhan</h3>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
            Template &amp; panduan resmi ({{ $totalDownloadsCount }} berkas)
          </p>
        </div>
      </a>

      <a href="{{ route('landing.track') }}"
        class="group p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/70 dark:border-slate-700 hover:border-primary/50 transition-all flex items-start gap-3.5">
        <span class="size-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-xl">manage_search</span>
        </span>
        <div class="min-w-0">
          <h3 class="text-sm font-black text-slate-900 dark:text-white group-hover:text-primary transition-colors">Lacak Pengajuan</h3>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
            Pantau progres izin lembaga Anda
          </p>
        </div>
      </a>
    </div>
  </section>

  {{-- Help / Contact Section --}}
  <section class="max-w-7xl mx-auto px-6 mb-20">
    <div class="bg-primary rounded-[2.5rem] p-10 md:p-16 text-center relative overflow-hidden shadow-2xl shadow-primary/20">
      <div class="absolute -top-40 -left-40 size-80 bg-white/10 rounded-full blur-3xl pointer-events-none"></div>
      <div class="absolute -bottom-40 -right-40 size-80 bg-white/10 rounded-full blur-3xl pointer-events-none"></div>

      <h2 class="text-2xl sm:text-3xl md:text-4xl font-black text-white mb-4 relative z-10">Masih Butuh Bantuan?</h2>
      <p class="text-white/85 text-base md:text-lg mb-8 max-w-2xl mx-auto relative z-10">
        Jika jawaban yang Anda cari belum tercantum di atas, silakan hubungi layanan bantuan {{ $dinas->nama ?? 'kami' }}.
      </p>

      <div class="flex flex-col sm:flex-row flex-wrap gap-3 justify-center relative z-10">
        @if($whatsappNumber)
          <a href="https://wa.me/{{ $whatsappNumber }}?text={{ $waText }}"
            target="_blank" rel="noopener noreferrer"
            class="px-8 py-4 bg-white text-primary font-black rounded-2xl hover:bg-slate-100 transition-all text-sm md:text-base inline-flex items-center justify-center gap-2.5 shadow-lg">
            <span class="material-symbols-outlined text-xl">chat</span> Chat via WhatsApp
          </a>
        @elseif($hasUsablePhone)
          <a href="tel:{{ preg_replace('/[^0-9+]/', '', $rawPhone) }}"
            class="px-8 py-4 bg-white text-primary font-black rounded-2xl hover:bg-slate-100 transition-all text-sm md:text-base inline-flex items-center justify-center gap-2.5 shadow-lg">
            <span class="material-symbols-outlined text-xl">call</span> Hubungi {{ $rawPhone }}
          </a>
        @endif

        @if($validContactEmail)
          <a href="mailto:{{ $validContactEmail }}"
            class="px-8 py-4 border-2 border-white/30 text-white font-black rounded-2xl hover:bg-white/10 transition-all text-sm md:text-base inline-flex items-center justify-center gap-2.5">
            <span class="material-symbols-outlined text-xl">mail</span> Kirim Email
          </a>
        @endif

        @if(!$whatsappNumber && !$hasUsablePhone && !$validContactEmail)
          <a href="{{ route('perizinan.jenis') }}"
            class="px-8 py-4 bg-white text-primary font-black rounded-2xl hover:bg-slate-100 transition-all text-sm md:text-base inline-flex items-center justify-center gap-2.5 shadow-lg">
            <span class="material-symbols-outlined text-xl">verified</span> Lihat Jenis Perizinan
          </a>
        @endif
      </div>

      @if(!empty($setting->contact_address))
        <p class="mt-8 text-xs sm:text-sm text-white/75 relative z-10 inline-flex items-center justify-center gap-1.5">
          <span class="material-symbols-outlined text-base">location_on</span>
          <span>{{ $setting->contact_address }}</span>
        </p>
      @endif
    </div>
  </section>
@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const triggers = Array.from(document.querySelectorAll('.faq-trigger'));
      const cards = Array.from(document.querySelectorAll('[data-faq-card]'));
      const searchInput = document.getElementById('faqSearchInput');
      const emptyState = document.getElementById('faqEmptyState');
      const counterEl = document.getElementById('faqResultCounter');
      const toggleAllBtn = document.getElementById('toggleAllFaqBtn');
      const totalCount = {{ (int) $totalFaqCount }};

      function setPanelState(trigger, open) {
        const panelId = trigger.getAttribute('aria-controls');
        const panel = panelId ? document.getElementById(panelId) : null;
        const chevron = trigger.querySelector('.faq-chevron');
        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (panel) panel.classList.toggle('hidden', !open);
        if (chevron) chevron.classList.toggle('rotate-180', open);
      }

      function syncToggleAllLabel() {
        if (!toggleAllBtn) return;
        const visibleTriggers = triggers.filter(function (t) {
          const card = t.closest('[data-faq-card]');
          return card && !card.classList.contains('hidden');
        });
        const allOpen = visibleTriggers.length > 0 && visibleTriggers.every(function (t) {
          return t.getAttribute('aria-expanded') === 'true';
        });
        const icon = toggleAllBtn.querySelector('.material-symbols-outlined');
        const label = toggleAllBtn.querySelector('.btn-label');
        if (icon) icon.textContent = allOpen ? 'unfold_less' : 'unfold_more';
        if (label) label.textContent = allOpen ? 'Tutup Semua' : 'Buka Semua';
      }

      triggers.forEach(function (trigger) {
        trigger.addEventListener('click', function () {
          const isOpen = trigger.getAttribute('aria-expanded') === 'true';
          setPanelState(trigger, !isOpen);
          syncToggleAllLabel();
        });
      });

      if (toggleAllBtn) {
        toggleAllBtn.addEventListener('click', function () {
          const visibleTriggers = triggers.filter(function (t) {
            const card = t.closest('[data-faq-card]');
            return card && !card.classList.contains('hidden');
          });
          const allOpen = visibleTriggers.every(function (t) {
            return t.getAttribute('aria-expanded') === 'true';
          });
          visibleTriggers.forEach(function (t) {
            setPanelState(t, !allOpen);
          });
          syncToggleAllLabel();
        });
      }

      // Auto-buka & fokus jika URL mengandung hash #faq-X
      if (window.location.hash && window.location.hash.startsWith('#faq-')) {
        const targetCard = document.querySelector(window.location.hash);
        if (targetCard) {
          const targetTrigger = targetCard.querySelector('.faq-trigger');
          if (targetTrigger) {
            setPanelState(targetTrigger, true);
            targetCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
          }
        }
      }

      // Salin tautan per pertanyaan
      document.querySelectorAll('.copy-faq-link').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const url = btn.dataset.copyLink || window.location.href;
          const label = btn.querySelector('.copy-label');
          const finish = function () {
            if (!label) return;
            const prev = label.textContent;
            label.textContent = 'Tautan tersalin!';
            setTimeout(function () { label.textContent = prev; }, 1800);
          };

          if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(finish).catch(finish);
          } else {
            finish();
          }
        });
      });

      // Pencarian instan client-side
      if (searchInput && cards.length > 0) {
        searchInput.addEventListener('input', function () {
          const q = (searchInput.value || '').trim().toLowerCase();
          let visible = 0;

          cards.forEach(function (card) {
            const blob = card.dataset.search || '';
            const match = q === '' || blob.includes(q);
            card.classList.toggle('hidden', !match);
            if (match) {
              visible++;
              if (q !== '') {
                const t = card.querySelector('.faq-trigger');
                if (t) setPanelState(t, true);
              }
            }
          });

          if (emptyState) emptyState.classList.toggle('hidden', visible > 0);
          if (counterEl) {
            counterEl.innerHTML =
              'Menampilkan <strong class="text-slate-900 dark:text-white">' + visible + '</strong> dari ' +
              '<strong class="text-slate-900 dark:text-white">' + totalCount + '</strong> pertanyaan';
          }
          syncToggleAllLabel();
        });
      }

      syncToggleAllLabel();
    });
  </script>
@endpush
