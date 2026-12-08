<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Dinas;
use App\Models\LandingPageSetting;
use App\Models\Lembaga;
use Illuminate\Http\Request;

class LandingPageController extends Controller
{
  public function index()
  {
    $data = $this->getCommonData();
    if (is_string($data))
      return $data;

    $dinas = $data['dinas'];
    $setting = $data['setting'];

    $jenisQuery = \App\Models\JenisPerizinan::where('dinas_id', $dinas->id)
      ->where('is_active', true);

    $totalJenisCount = (clone $jenisQuery)->count();
    $featuredJenisPerizinan = $jenisQuery
      ->withCount('syarats')
      ->orderBy('kode')
      ->orderBy('nama')
      ->limit(6)
      ->get();

    $sanitizedFaqs = collect(is_array($setting->faq) ? $setting->faq : [])
      ->filter(fn ($item) => is_array($item) && trim((string) ($item['question'] ?? '')) !== '' && trim((string) ($item['answer'] ?? '')) !== '')
      ->values()
      ->map(fn ($item, $index) => [
        'id' => 'home-faq-' . ($index + 1),
        'number' => $index + 1,
        'question' => trim((string) $item['question']),
        'answer' => trim((string) $item['answer']),
      ]);

    $totalFaqCount = $sanitizedFaqs->count();
    $featuredFaqs = $sanitizedFaqs->take(5);

    $totalDownloadsCount = \App\Models\Download::where('dinas_id', $dinas->id)
      ->where('is_active', true)
      ->count();

    return view('public.landing', array_merge($data, compact(
      'featuredJenisPerizinan',
      'totalJenisCount',
      'featuredFaqs',
      'totalFaqCount',
      'totalDownloadsCount'
    )));
  }

  public function jenisPerizinan(Request $request)
  {
    $data = $this->getCommonData();
    if (is_string($data))
      return $data;

    $dinas = $data['dinas'];

    // Load seluruh jenis perizinan aktif beserta syarat-syaratnya dari DB (urut kategori lalu nama)
    $allJenisPerizinan = \App\Models\JenisPerizinan::where('dinas_id', $dinas->id)
      ->where('is_active', true)
      ->with([
        'syarats' => function ($q) {
          $q->orderByDesc('is_required')->orderBy('id');
        },
      ])
      ->orderBy('kode')
      ->orderBy('nama')
      ->get();

    $kategoriCounts = $allJenisPerizinan
      ->groupBy(fn ($jp) => strtoupper(trim((string) ($jp->kode ?: 'LAINNYA'))))
      ->map(fn ($items) => $items->count())
      ->sortKeys();

    $activeKategori = strtoupper(trim((string) $request->query('kategori', '')));
    if ($activeKategori !== '' && !$kategoriCounts->has($activeKategori)) {
      $activeKategori = '';
    }

    $searchQuery = trim((string) $request->query('q', ''));

    $jenisPerizinanList = $allJenisPerizinan->filter(function ($jp) use ($activeKategori, $searchQuery) {
      $kode = strtoupper(trim((string) ($jp->kode ?: 'LAINNYA')));
      if ($activeKategori !== '' && $kode !== $activeKategori) {
        return false;
      }

      if ($searchQuery !== '') {
        $needle = mb_strtolower($searchQuery);
        $haystack = mb_strtolower(
          ($jp->nama ?? '') . ' ' .
          ($jp->kode ?? '') . ' ' .
          ($jp->deskripsi ?? '') . ' ' .
          $jp->syarats->pluck('nama_dokumen')->implode(' ')
        );
        return str_contains($haystack, $needle);
      }

      return true;
    })->values();

    $totalJenisCount = $allJenisPerizinan->count();
    $totalDownloadsCount = \App\Models\Download::where('dinas_id', $dinas->id)
      ->where('is_active', true)
      ->count();

    return view('public.jenis_perizinan', array_merge($data, compact(
      'jenisPerizinanList',
      'totalJenisCount',
      'kategoriCounts',
      'activeKategori',
      'searchQuery',
      'totalDownloadsCount'
    )));
  }

  public function faq(Request $request)
  {
    $data = $this->getCommonData();
    if (is_string($data))
      return $data;

    $dinas = $data['dinas'];
    $setting = $data['setting'];

    // Bersihkan & normalisasi item FAQ agar aman dari entry kosong/rusak
    $allFaqs = collect(is_array($setting->faq) ? $setting->faq : [])
      ->filter(fn ($item) => is_array($item) && trim((string) ($item['question'] ?? '')) !== '' && trim((string) ($item['answer'] ?? '')) !== '')
      ->values()
      ->map(function ($item, $index) {
        return [
          'id' => 'faq-' . ($index + 1),
          'number' => $index + 1,
          'question' => trim((string) $item['question']),
          'answer' => trim((string) $item['answer']),
        ];
      });

    $searchQuery = trim((string) $request->query('q', ''));
    $faqs = $searchQuery === ''
      ? $allFaqs
      : $allFaqs->filter(function ($item) use ($searchQuery) {
        $needle = mb_strtolower($searchQuery);
        return str_contains(mb_strtolower($item['question'] . ' ' . $item['answer']), $needle);
      })->values();

    // Normalisasi nomor WhatsApp Indonesia (08... -> 628...) dan validasi kontak
    $rawPhone = trim((string) ($setting->contact_phone ?? ''));
    $digitsPhone = preg_replace('/[^0-9]/', '', $rawPhone) ?? '';
    $whatsappNumber = null;
    if (preg_match('/^08[0-9]{8,13}$/', $digitsPhone)) {
      $whatsappNumber = '62' . substr($digitsPhone, 1);
    } elseif (preg_match('/^628[0-9]{8,13}$/', $digitsPhone)) {
      $whatsappNumber = $digitsPhone;
    }

    $contactEmail = trim((string) ($setting->contact_email ?? ''));
    $validContactEmail = filter_var($contactEmail, FILTER_VALIDATE_EMAIL) ? $contactEmail : null;

    $totalFaqCount = $allFaqs->count();
    $totalJenisCount = \App\Models\JenisPerizinan::where('dinas_id', $dinas->id)->where('is_active', true)->count();
    $totalDownloadsCount = \App\Models\Download::where('dinas_id', $dinas->id)->where('is_active', true)->count();

    return view('public.faq', array_merge($data, compact(
      'faqs',
      'allFaqs',
      'totalFaqCount',
      'searchQuery',
      'whatsappNumber',
      'validContactEmail',
      'totalJenisCount',
      'totalDownloadsCount'
    )));
  }

  public function lacakStatus(Request $request)
  {
    $data = $this->getCommonData();
    if (is_string($data))
      return $data;

    $initialQuery = trim((string) ($request->query('q') ?? $request->query('id') ?? ''));

    return view('public.track_status', array_merge($data, compact('initialQuery')));
  }

  public function unduhan()
  {
    $data = $this->getCommonData();
    if (is_string($data))
      return $data;

    $query = \App\Models\Download::where('dinas_id', $data['dinas']->id)
      ->where('is_active', true);

    if (request()->has('search')) {
      $search = request('search');
      $query->where(function ($q) use ($search) {
        $q->where('judul', 'like', '%' . $search . '%')
          ->orWhere('keterangan', 'like', '%' . $search . '%');
      });
    }

    $limit = request('limit', 10);
    $downloads = $query->latest()->paginate($limit)->withQueryString();

    return view('public.downloads', array_merge($data, compact('downloads')));
  }

  public function downloadFile($id)
  {
      $download = \App\Models\Download::findOrFail($id);

      // Pastikan file tersebut aktif
      if (!$download->is_active) {
          abort(404);
      }

      $location = $download->resolveStorageLocation();
      if (!$location) {
          abort(404, 'File tidak ditemukan.');
      }

      /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
      $disk = \Illuminate\Support\Facades\Storage::disk($location['disk']);

      return $disk->download(
          $location['path'],
          $download->getDownloadFilename()
      );
  }

  private function getCommonData()
  {
    $dinas = Dinas::first();

    if (!$dinas) {
      return "Sistem belum siap. Silakan hubungi administrator.";
    }

    $setting = LandingPageSetting::firstOrCreate(
      ['dinas_id' => $dinas->id],
      [
        'hero_title' => 'Layanan Perizinan Digital Terpadu',
        'hero_subtitle' => 'Kelola izin operasional lembaga Anda dengan mudah, cepat, dan transparan melalui portal resmi kami.',
        'support_text' => 'Lembaga yang telah terdaftar dan mempercayakan layanannya kepada kami.',
        'license_title' => 'JENIS IZIN TERSEDIA',
        'license_subtitle' => 'Pilih Jenis Perizinan Anda',
        'license_description' => 'Kami memfasilitasi berbagai tingkatan sertifikasi institusional tergantung pada tahap operasional lembaga Anda.',
        'stats_izin_aktif' => 1240,
        'stats_proses_bulan_ini' => 350,
        'stats_rata_hari' => 14,
        'license_types' => [
          [
            'icon' => 'add_card',
            'title' => 'Izin Operasional Baru',
            'badge' => 'New Applicants',
            'description' => 'Izin standar untuk lembaga PKBM yang baru didirikan.',
            'syarat' => ['NIB', 'AD/ART Lembaga', 'Sertifikat Kelayakan Gedung']
          ],
          [
            'icon' => 'update',
            'title' => 'Perpanjangan Izin',
            'badge' => 'Renewal',
            'description' => 'Layanan perpanjangan untuk izin yang akan segera habis masa berlakunya.',
            'syarat' => ['Salinan Izin Lama', 'Laporan Akademik Tahunan', 'Data Tutor Terbaru']
          ]
        ],
        'faq_title' => 'PUSAT PENGETAHUAN',
        'faq_subtitle' => 'Pertanyaan yang Sering Diajukan',
        'faq' => [
          [
            'question' => 'Berapa lama waktu proses perizinan baru?',
            'answer' => 'Waktu proses standar adalah 14 hingga 21 hari kerja setelah dokumen dinyatakan lengkap.'
          ],
          [
            'question' => 'Apakah penggunaan portal ini dipungut biaya?',
            'answer' => 'Penggunaan portal ini gratis. Biaya administrasi resmi ditentukan oleh regulasi pemerintah.'
          ]
        ],
        'contact_phone' => '1-800-PKBM-LICENSE',
        'contact_email' => 'support@perizinan.go.id',
        'contact_address' => 'Gedung Dinas Pendidikan, Lt. 2, Jl. Jenderal Sudirman No. 1',
        'footer_description' => 'Portal Informasi Perizinan PKBM Terpadu. Memastikan keunggulan pendidikan melalui layanan perizinan yang transparan dan mudah diakses.',
      ]
    );

    $totalLembaga = Lembaga::count();
    $lembagaLogos = Lembaga::whereNotNull('logo')->latest()->take(3)->get();

    return compact('dinas', 'setting', 'totalLembaga', 'lembagaLogos');
  }
}
