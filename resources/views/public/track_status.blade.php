@extends('layouts.public')

@section('title', 'Lacak Status Pengajuan')
@section('meta_description', 'Lacak progres pengajuan izin operasional lembaga pendidikan di ' . ($dinas->nama ?? 'Dinas Pendidikan') . ' secara real-time menggunakan NPSN, Nama Lembaga, Nomor Pengajuan, atau Nomor Surat.')
@section('meta_keywords', 'lacak status perizinan, tracking izin operasional, cek npsn, status pengajuan, ' . ($dinas->nama ?? 'Dinas Pendidikan'))

@section('content')
  {{-- Header Section --}}
  <section class="relative px-6 md:px-20 pt-10 pb-14 bg-slate-50 dark:bg-slate-900/50 border-b border-slate-100 dark:border-slate-800 overflow-hidden">
    <div class="absolute -top-24 -left-24 size-80 bg-primary/10 rounded-full blur-[100px] pointer-events-none"></div>
    <div class="absolute top-1/2 -right-24 size-64 bg-blue-400/10 rounded-full blur-[80px] pointer-events-none"></div>

    <div class="max-w-4xl mx-auto relative z-10 text-center">
      {{-- Breadcrumb --}}
      <nav aria-label="Breadcrumb" class="flex items-center justify-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-6">
        <a href="{{ route('landing') }}" class="hover:text-primary transition-colors">Beranda</a>
        <span class="material-symbols-outlined text-sm">chevron_right</span>
        <span class="text-slate-900 dark:text-white" aria-current="page">Lacak Pengajuan</span>
      </nav>

      <p class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-primary/10 text-primary text-xs font-bold uppercase tracking-widest mb-4">
        <span class="material-symbols-outlined text-sm">analytics</span> Pelacakan Real-Time
      </p>
      <h1 class="text-3xl sm:text-4xl md:text-5xl font-black text-slate-900 dark:text-white mb-4 tracking-tight leading-tight">
        Pantau Status <span class="text-primary">Pengajuan Izin</span>
      </h1>
      <p class="text-slate-600 dark:text-slate-400 text-base md:text-lg leading-relaxed mb-8 max-w-2xl mx-auto">
        Cek progres pengajuan secara transparan menggunakan <strong class="text-slate-800 dark:text-white">NPSN</strong>,
        <strong class="text-slate-800 dark:text-white">Nama Lembaga</strong>,
        <strong class="text-slate-800 dark:text-white">Nomor Pengajuan (#ID)</strong>, atau
        <strong class="text-slate-800 dark:text-white">Nomor Surat</strong>.
      </p>

      {{-- Tracking Form --}}
      <form id="tracking-form" action="{{ route('landing.track') }}" method="GET" class="max-w-2xl mx-auto" novalidate>
        <label for="tracking-id" class="sr-only">Masukkan NPSN, Nama Lembaga, Nomor Pengajuan, atau Nomor Surat</label>
        <div class="relative flex flex-col sm:flex-row gap-2 bg-white dark:bg-slate-800 p-2.5 rounded-2xl shadow-xl shadow-slate-200/60 dark:shadow-none border border-slate-200 dark:border-slate-700 focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/20 transition">
          <div class="flex-1 flex items-center px-3">
            <span class="material-symbols-outlined text-slate-400 mr-2.5 text-xl shrink-0">search</span>
            <input type="search" id="tracking-id" name="q" value="{{ $initialQuery ?? '' }}" autocomplete="off"
              class="w-full py-2.5 bg-transparent border-0 focus:ring-0 outline-none text-slate-900 dark:text-white text-sm sm:text-base font-semibold placeholder:text-slate-400"
              placeholder="Contoh: P9901234, PKBM Harapan, atau #12">
          </div>
          <div class="flex items-center gap-2">
            <button type="button" id="track-clear-btn"
              class="{{ empty($initialQuery) ? 'hidden' : '' }} px-3 py-3 text-slate-400 hover:text-slate-700 dark:hover:text-white rounded-xl transition"
              title="Bersihkan pencarian" aria-label="Bersihkan pencarian">
              <span class="material-symbols-outlined text-xl">close</span>
            </button>
            <button type="submit" id="track-btn"
              class="w-full sm:w-auto bg-primary text-white px-7 py-3.5 text-sm sm:text-base font-black rounded-xl hover:bg-primary/90 disabled:opacity-60 disabled:cursor-not-allowed transition-all inline-flex items-center justify-center gap-2 shadow-lg shadow-primary/25 shrink-0">
              <span>Lacak</span>
              <span class="material-symbols-outlined text-lg">arrow_forward</span>
            </button>
          </div>
        </div>

        {{-- Inline Validation / Notice Banner --}}
        <div id="tracking-alert" role="alert" class="hidden mt-4 px-4 py-3 rounded-xl text-xs sm:text-sm font-semibold text-left flex items-start gap-2.5"></div>

        <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">
          Tips: Gunakan <span class="font-semibold text-slate-700 dark:text-slate-300">NPSN</span> atau <span class="font-semibold text-slate-700 dark:text-slate-300">#Nomor Pengajuan</span> untuk hasil paling akurat. Minimal 3 karakter.
        </p>
      </form>
    </div>
  </section>

  {{-- Results Section --}}
  <section class="max-w-6xl mx-auto px-6 py-14 md:py-16">
    {{-- Result Summary Toolbar --}}
    <div id="tracking-summary-bar" class="hidden mb-6 pb-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
      <div id="tracking-summary-text" class="text-sm text-slate-600 dark:text-slate-300"></div>
      <button type="button" id="tracking-reset-btn"
        class="inline-flex items-center gap-1.5 text-xs font-bold text-primary hover:underline">
        <span class="material-symbols-outlined text-base">restart_alt</span> Cari Data Lain
      </button>
    </div>

    <div id="tracking-result-container" aria-live="polite" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      {{-- Initial State --}}
      <div id="tracking-initial-msg" class="col-span-full">
        <div class="text-center py-12 px-6 bg-slate-50 dark:bg-slate-800/50 rounded-3xl border border-slate-100 dark:border-slate-800">
          <div class="size-20 bg-white dark:bg-slate-800 rounded-2xl shadow-sm flex items-center justify-center mx-auto mb-5 border border-slate-200/70 dark:border-slate-700">
            <span class="material-symbols-outlined text-4xl text-primary">manage_search</span>
          </div>
          <h2 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white mb-2">Siap Melacak Pengajuan Anda</h2>
          <p class="text-slate-500 dark:text-slate-400 max-w-md mx-auto text-sm sm:text-base leading-relaxed mb-8">
            Masukkan identitas lembaga atau nomor pengajuan di kolom pencarian di atas untuk melihat progres berkas terkini.
          </p>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 max-w-3xl mx-auto text-left">
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900/70 border border-slate-200/70 dark:border-slate-700">
              <div class="flex items-center gap-2 text-primary font-bold text-xs uppercase tracking-wider mb-1">
                <span class="material-symbols-outlined text-base">badge</span> NPSN / Nama
              </div>
              <p class="text-xs text-slate-500 dark:text-slate-400">Ketik NPSN resmi atau minimal 3 huruf nama lembaga Anda.</p>
            </div>
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900/70 border border-slate-200/70 dark:border-slate-700">
              <div class="flex items-center gap-2 text-primary font-bold text-xs uppercase tracking-wider mb-1">
                <span class="material-symbols-outlined text-base">tag</span> Nomor Pengajuan
              </div>
              <p class="text-xs text-slate-500 dark:text-slate-400">Gunakan awalan <code class="font-bold text-slate-700 dark:text-slate-200">#</code> (contoh: <code class="font-bold text-slate-700 dark:text-slate-200">#12</code>) sesuai bukti ajuan.</p>
            </div>
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900/70 border border-slate-200/70 dark:border-slate-700">
              <div class="flex items-center gap-2 text-primary font-bold text-xs uppercase tracking-wider mb-1">
                <span class="material-symbols-outlined text-base">verified_user</span> Privasi Terjaga
              </div>
              <p class="text-xs text-slate-500 dark:text-slate-400">Hanya menampilkan status publik. Detail revisi &amp; diskusi ada di dashboard lembaga.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const trackUrl = @json(route('track.check'));
      const loginUrl = @json(route('login'));
      const initialQuery = @json($initialQuery ?? '');

      const form = document.getElementById('tracking-form');
      const input = document.getElementById('tracking-id');
      const btn = document.getElementById('track-btn');
      const clearBtn = document.getElementById('track-clear-btn');
      const alertBox = document.getElementById('tracking-alert');
      const summaryBar = document.getElementById('tracking-summary-bar');
      const summaryText = document.getElementById('tracking-summary-text');
      const resetBtn = document.getElementById('tracking-reset-btn');
      const container = document.getElementById('tracking-result-container');
      const initialHtml = container.innerHTML;

      let activeController = null;

      function escapeHtml(value) {
        return String(value ?? '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
      }

      const STATUS_STYLES = {
        diajukan: {
          badge: 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-900/30 dark:text-blue-300 dark:border-blue-800',
          dot: 'bg-blue-600 animate-pulse',
          bar: 'bg-primary',
          step: 1,
        },
        perbaikan: {
          badge: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-900/30 dark:text-amber-300 dark:border-amber-800',
          dot: 'bg-amber-500 animate-pulse',
          bar: 'bg-amber-500',
          step: 2,
        },
        disetujui: {
          badge: 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-900/30 dark:text-indigo-300 dark:border-indigo-800',
          dot: 'bg-indigo-600',
          bar: 'bg-primary',
          step: 3,
        },
        siap_diambil: {
          badge: 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-900/30 dark:text-sky-300 dark:border-sky-800',
          dot: 'bg-sky-600 animate-pulse',
          bar: 'bg-emerald-500',
          step: 4,
        },
        selesai: {
          badge: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-300 dark:border-emerald-800',
          dot: 'bg-emerald-600',
          bar: 'bg-emerald-500',
          step: 4,
        },
        ditolak: {
          badge: 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-900/30 dark:text-rose-300 dark:border-rose-800',
          dot: 'bg-rose-600',
          bar: 'bg-rose-500',
          step: 3,
        },
      };

      function showAlert(type, message) {
        const styles = {
          warning: 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-900/30 dark:text-amber-200 dark:border-amber-800',
          error: 'bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-900/30 dark:text-rose-200 dark:border-rose-800',
        };
        const icon = type === 'error' ? 'error' : 'warning';
        alertBox.className = 'mt-4 px-4 py-3 rounded-xl text-xs sm:text-sm font-semibold text-left flex items-start gap-2.5 ' + (styles[type] || styles.warning);
        alertBox.innerHTML = '<span class="material-symbols-outlined text-lg shrink-0">' + icon + '</span><span>' + escapeHtml(message) + '</span>';
      }

      function hideAlert() {
        alertBox.className = 'hidden mt-4 px-4 py-3 rounded-xl text-xs sm:text-sm font-semibold text-left flex items-start gap-2.5';
        alertBox.innerHTML = '';
      }

      function setLoading(loading) {
        btn.disabled = loading;
        btn.innerHTML = loading
          ? '<span class="material-symbols-outlined text-lg animate-spin">sync</span><span>Mencari...</span>'
          : '<span>Lacak</span><span class="material-symbols-outlined text-lg">arrow_forward</span>';
      }

      function updateUrlQuery(q) {
        try {
          const url = new URL(window.location.href);
          if (q) {
            url.searchParams.set('q', q);
          } else {
            url.searchParams.delete('q');
          }
          window.history.replaceState({}, '', url.toString());
        } catch (e) {}
      }

      function resetToInitial() {
        input.value = '';
        clearBtn.classList.add('hidden');
        hideAlert();
        summaryBar.classList.add('hidden');
        container.innerHTML = initialHtml;
        updateUrlQuery('');
        input.focus();
      }

      function renderStepper(statusCode) {
        const meta = STATUS_STYLES[statusCode] || STATUS_STYLES.diajukan;
        const step = meta.step;
        const isRejected = statusCode === 'ditolak';
        const isRevision = statusCode === 'perbaikan';
        const widthMap = { 1: '0%', 2: '33%', 3: '66%', 4: '100%' };
        const steps = [
          { num: 1, icon: 'send', label: 'Diajukan' },
          { num: 2, icon: isRevision ? 'edit_note' : 'fact_check', label: isRevision ? 'Perbaikan' : 'Verifikasi' },
          { num: 3, icon: isRejected ? 'cancel' : 'verified', label: isRejected ? 'Ditolak' : 'Validasi' },
          { num: 4, icon: 'inventory_2', label: statusCode === 'siap_diambil' ? 'Siap Diambil' : 'Selesai' },
        ];

        const stepsHtml = steps.map(function (s) {
          const isReached = step >= s.num;
          let circleClass = 'bg-white dark:bg-slate-800 text-slate-400 border-slate-200 dark:border-slate-600';
          let labelClass = 'text-slate-400 dark:text-slate-500';

          if (isReached) {
            if (isRejected && s.num === 3) {
              circleClass = 'bg-rose-600 text-white border-rose-600 shadow-md shadow-rose-500/30';
              labelClass = 'text-rose-600 dark:text-rose-400 font-bold';
            } else if (isRevision && s.num === 2) {
              circleClass = 'bg-amber-500 text-white border-amber-500 shadow-md shadow-amber-500/30';
              labelClass = 'text-amber-600 dark:text-amber-400 font-bold';
            } else if (step === 4) {
              circleClass = 'bg-emerald-600 text-white border-emerald-600 shadow-md shadow-emerald-500/25';
              labelClass = 'text-emerald-700 dark:text-emerald-400 font-bold';
            } else {
              circleClass = 'bg-primary text-white border-primary shadow-md shadow-primary/25';
              labelClass = 'text-primary font-bold';
            }
          }

          return `
            <div class="flex flex-col items-center relative z-10 w-1/4">
              <div class="size-9 sm:size-10 rounded-full border-2 flex items-center justify-center transition-all ${circleClass}">
                <span class="material-symbols-outlined text-base">${s.icon}</span>
              </div>
              <span class="mt-2 text-[10px] uppercase tracking-wider text-center leading-tight ${labelClass}">${s.label}</span>
            </div>
          `;
        }).join('');

        return `
          <div class="my-6 relative">
            <div class="absolute top-4 sm:top-5 left-[12.5%] right-[12.5%] h-1 bg-slate-200 dark:bg-slate-700 rounded-full overflow-hidden">
              <div class="h-full ${meta.bar} transition-all duration-500" style="width: ${widthMap[step] || '0%'}"></div>
            </div>
            <div class="flex justify-between relative">
              ${stepsHtml}
            </div>
          </div>
        `;
      }

      function renderCard(item) {
        const style = STATUS_STYLES[item.status_code] || STATUS_STYLES.diajukan;
        const needsAction = item.status_code === 'perbaikan' || item.status_code === 'ditolak';

        const metaParts = [];
        if (item.npsn) metaParts.push('NPSN: ' + escapeHtml(item.npsn));
        if (item.kecamatan) metaParts.push('Kec. ' + escapeHtml(item.kecamatan));

        const verifyBtn = item.verify_url
          ? `<a href="${escapeHtml(item.verify_url)}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-sm">
               <span class="material-symbols-outlined text-base">qr_code_scanner</span> Verifikasi Sertifikat
             </a>`
          : '';

        const actionBtn = needsAction
          ? `<a href="${escapeHtml(loginUrl)}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-primary hover:bg-primary/90 text-white text-xs font-bold transition shadow-sm">
               <span class="material-symbols-outlined text-base">login</span> Masuk Dashboard Lembaga
             </a>`
          : '';

        const nomorSuratHtml = item.nomor_surat
          ? `<div class="mt-2 text-xs text-slate-600 dark:text-slate-300">
               <span class="text-slate-400">Nomor Surat:</span>
               <strong class="font-mono text-slate-800 dark:text-white">${escapeHtml(item.nomor_surat)}</strong>
             </div>`
          : '';

        return `
          <article class="bg-white dark:bg-slate-800/90 rounded-3xl p-6 sm:p-7 border border-slate-200 dark:border-slate-700 shadow-sm hover:border-primary/50 hover:shadow-lg transition-all flex flex-col">
            <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
              <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold text-slate-500 dark:text-slate-400 mb-1.5">
                  <span class="font-mono text-primary font-black">${escapeHtml(item.kode_pengajuan || ('#' + item.id))}</span>
                  <span>&bull;</span>
                  <span>Diajukan ${escapeHtml(item.tanggal)}</span>
                </div>
                <h2 class="text-lg sm:text-xl font-black text-slate-900 dark:text-white leading-snug">
                  ${escapeHtml(item.lembaga)}
                </h2>
                ${metaParts.length > 0 ? `<p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">${metaParts.join(' &bull; ')}</p>` : ''}
              </div>

              <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-black uppercase border shrink-0 ${style.badge}">
                <span class="size-2 rounded-full ${style.dot}"></span>
                ${escapeHtml(item.status)}
              </span>
            </div>

            <div class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200 bg-slate-50 dark:bg-slate-900/60 px-3.5 py-2 rounded-xl border border-slate-100 dark:border-slate-700/80 mb-2">
              <span class="material-symbols-outlined text-primary text-lg shrink-0">description</span>
              <span>${escapeHtml(item.jenis)}</span>
            </div>

            ${renderStepper(item.status_code)}

            <div class="p-4 bg-slate-50 dark:bg-slate-900/60 rounded-2xl border border-slate-100 dark:border-slate-700/80 flex-1">
              <div class="flex items-center gap-1.5 text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">
                <span class="material-symbols-outlined text-primary text-base">info</span>
                Keterangan Status
              </div>
              <p class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed">
                ${escapeHtml(item.keterangan)}
              </p>
              ${nomorSuratHtml}
            </div>

            <div class="mt-5 pt-4 border-t border-slate-100 dark:border-slate-700/80 flex flex-wrap items-center justify-between gap-3">
              <span class="text-xs text-slate-400">
                ${item.updated_at ? 'Diperbarui ' + escapeHtml(item.updated_at) : ''}
              </span>
              <div class="flex flex-wrap items-center gap-2">
                ${verifyBtn}
                ${actionBtn}
                ${item.is_ready && !verifyBtn ? `
                  <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 text-xs font-black">
                    <span class="material-symbols-outlined text-base">check_circle</span> Izin Siap / Terbit
                  </span>
                ` : ''}
              </div>
            </div>
          </article>
        `;
      }

      function renderNotFound(message) {
        container.innerHTML = `
          <div class="col-span-full py-14 px-6 text-center bg-slate-50 dark:bg-slate-800/60 rounded-3xl border border-dashed border-slate-200 dark:border-slate-700">
            <div class="size-16 bg-white dark:bg-slate-800 rounded-2xl shadow-sm flex items-center justify-center mx-auto mb-4 border border-slate-200/70 dark:border-slate-700">
              <span class="material-symbols-outlined text-4xl text-slate-400">search_off</span>
            </div>
            <h2 class="text-xl font-black text-slate-900 dark:text-white mb-2">Pengajuan Tidak Ditemukan</h2>
            <p class="text-slate-500 dark:text-slate-400 max-w-md mx-auto text-sm leading-relaxed mb-6">
              ${escapeHtml(message)}
            </p>
            <button type="button" id="retry-search-btn"
              class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-primary text-white text-sm font-bold hover:bg-primary/90 transition">
              <span class="material-symbols-outlined text-base">restart_alt</span> Coba Kata Kunci Lain
            </button>
          </div>
        `;
        const retryBtn = document.getElementById('retry-search-btn');
        if (retryBtn) {
          retryBtn.addEventListener('click', function () {
            input.focus();
            input.select();
          });
        }
      }

      async function performSearch(rawQuery) {
        const query = (rawQuery || '').trim();
        hideAlert();

        if (!query) {
          showAlert('warning', 'Silakan masukkan NPSN, Nama Lembaga, Nomor Pengajuan (#ID), atau Nomor Surat terlebih dahulu.');
          input.focus();
          return;
        }

        const isExplicitId = /^(?:#|REQ-#?)0*[1-9][0-9]*$/i.test(query);
        if (!isExplicitId && query.length < 3) {
          showAlert('warning', 'Masukkan minimal 3 karakter, atau gunakan format #ID pengajuan (contoh: #12).');
          input.focus();
          return;
        }

        if (activeController) {
          activeController.abort();
        }
        activeController = new AbortController();

        clearBtn.classList.remove('hidden');
        updateUrlQuery(query);
        setLoading(true);
        summaryBar.classList.add('hidden');
        container.innerHTML = `
          <div class="col-span-full py-16 text-center">
            <div class="size-14 border-4 border-primary border-t-transparent rounded-full animate-spin mx-auto mb-4"></div>
            <p class="font-bold text-sm text-slate-500 dark:text-slate-400 uppercase tracking-widest">Mencari Data Pengajuan...</p>
          </div>
        `;

        try {
          const url = new URL(trackUrl, window.location.origin);
          url.searchParams.set('id', query);

          const response = await fetch(url.toString(), {
            method: 'GET',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            signal: activeController.signal,
          });

          const payload = await response.json().catch(function () { return {}; });
          setLoading(false);

          if (response.status === 429) {
            showAlert('error', 'Terlalu banyak permintaan pelacakan. Mohon tunggu sebentar lalu coba lagi.');
            container.innerHTML = initialHtml;
            return;
          }

          if (response.status === 422) {
            showAlert('warning', payload.message || 'Kata kunci pencarian tidak valid.');
            container.innerHTML = initialHtml;
            return;
          }

          if (response.status === 404 || !payload.success || !Array.isArray(payload.data) || payload.data.length === 0) {
            renderNotFound(payload.message || 'Data pengajuan tidak ditemukan. Periksa kembali NPSN, nama lembaga, atau nomor pengajuan Anda.');
            return;
          }

          summaryBar.classList.remove('hidden');
          const countLabel = payload.truncated
            ? `Menampilkan <strong class="text-slate-900 dark:text-white">${payload.data.length}</strong> terbaru dari <strong class="text-slate-900 dark:text-white">${payload.total}</strong> pengajuan untuk "<strong class="text-slate-900 dark:text-white">${escapeHtml(query)}</strong>". Persempit dengan NPSN atau #ID.`
            : `Ditemukan <strong class="text-slate-900 dark:text-white">${payload.data.length}</strong> pengajuan untuk "<strong class="text-slate-900 dark:text-white">${escapeHtml(query)}</strong>".`;
          summaryText.innerHTML = countLabel;

          container.innerHTML = payload.data.map(renderCard).join('');
        } catch (err) {
          if (err && err.name === 'AbortError') return;
          setLoading(false);
          showAlert('error', 'Gagal terhubung ke server. Periksa koneksi internet Anda lalu coba lagi.');
          container.innerHTML = initialHtml;
        }
      }

      form.addEventListener('submit', function (e) {
        e.preventDefault();
        performSearch(input.value);
      });

      input.addEventListener('input', function () {
        clearBtn.classList.toggle('hidden', input.value.trim() === '');
      });

      clearBtn.addEventListener('click', resetToInitial);
      resetBtn.addEventListener('click', resetToInitial);

      if (initialQuery) {
        performSearch(initialQuery);
      }
    });
  </script>
@endpush
