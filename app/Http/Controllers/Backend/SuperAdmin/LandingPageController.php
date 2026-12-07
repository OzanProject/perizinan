<?php

namespace App\Http\Controllers\Backend\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\LandingPageSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LandingPageController extends Controller
{
  public function index()
  {
    $dinas = Auth::user()->dinas;
    $setting = LandingPageSetting::firstOrCreate(['dinas_id' => $dinas->id]);

    return view('backend.super_admin.landing_page.index', compact('setting'));
  }

  public function update(Request $request)
  {
    $dinas = Auth::user()->dinas;
    $setting = LandingPageSetting::firstOrCreate(['dinas_id' => $dinas->id]);

    $validated = $request->validate([
      'hero_title' => 'required|string|max:255',
      'hero_subtitle' => 'nullable|string|max:1000',
      'support_text' => 'nullable|string|max:255',
      'support_agents_count' => 'nullable|integer|min:0|max:1000000',
      'track_placeholder' => 'nullable|string|max:255',
      'license_title' => 'nullable|string|max:255',
      'license_subtitle' => 'nullable|string|max:255',
      'license_description' => 'nullable|string|max:2000',
      'faq_title' => 'nullable|string|max:255',
      'faq_subtitle' => 'nullable|string|max:255',
      'hero_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
      'remove_hero_image' => 'nullable|boolean',
      'stats_izin_aktif' => 'required|integer|min:0|max:1000000',
      'stats_proses_bulan_ini' => 'required|integer|min:0|max:1000000',
      'stats_rata_hari' => 'required|integer|min:0|max:3650',
      'contact_phone' => 'nullable|string|max:100',
      'contact_email' => 'nullable|email|max:255',
      'contact_address' => 'nullable|string|max:1000',
      'footer_description' => 'nullable|string|max:1000',
      'meta_description' => 'nullable|string|max:500',
      'meta_keywords' => 'nullable|string|max:500',
      'google_maps_embed' => [
        'nullable',
        'string',
        'max:2000',
        function ($attribute, $value, $fail) {
          if (trim((string) $value) !== '' && LandingPageSetting::sanitizeGoogleMapsEmbed($value) === null) {
            $fail('Kode embed Google Maps tidak valid. Tempel kode <iframe> resmi atau URL embed dari https://www.google.com/maps/embed.');
          }
        },
      ],
      'social_facebook' => 'nullable|url:http,https|max:255',
      'social_instagram' => 'nullable|url:http,https|max:255',
      'social_twitter' => 'nullable|url:http,https|max:255',
      'social_youtube' => 'nullable|url:http,https|max:255',
      'license_types' => 'nullable|array',
      'license_types.*.title' => 'nullable|string|max:255',
      'license_types.*.icon' => 'nullable|string|max:100',
      'license_types.*.description' => 'nullable|string|max:1000',
      'license_types.*.badge' => 'nullable|string|max:100',
      'faq' => 'nullable|array',
      'faq.*.question' => 'nullable|string|max:500',
      'faq.*.answer' => 'nullable|string|max:2000',
    ]);

    unset($validated['hero_image'], $validated['remove_hero_image'], $validated['faq'], $validated['license_types']);

    $data = $validated;
    $data['hero_title'] = LandingPageSetting::sanitizeHeroTitle($validated['hero_title']);
    $data['google_maps_embed'] = LandingPageSetting::sanitizeGoogleMapsEmbed($validated['google_maps_embed'] ?? null);
    $data['show_login_button'] = $request->boolean('show_login_button');

    // Hapus atau ganti gambar Hero secara aman
    if ($request->boolean('remove_hero_image') && !$request->hasFile('hero_image')) {
      if ($setting->hero_image) {
        Storage::disk('public')->delete($setting->hero_image);
      }
      $data['hero_image'] = null;
    }

    if ($request->hasFile('hero_image')) {
      if ($setting->hero_image) {
        Storage::disk('public')->delete($setting->hero_image);
      }
      $data['hero_image'] = $request->file('hero_image')->store('landing_page', 'public');
    }

    // Bersihkan baris kosong pada daftar FAQ & Jenis Izin agar tampilan publik tetap rapi
    $rawFaqs = is_array($request->input('faq')) ? $request->input('faq') : [];
    $data['faq'] = collect($rawFaqs)
      ->map(function ($item) {
        return [
          'question' => trim((string) ($item['question'] ?? '')),
          'answer' => trim((string) ($item['answer'] ?? '')),
        ];
      })
      ->filter(fn($item) => $item['question'] !== '' || $item['answer'] !== '')
      ->values()
      ->all();

    $rawLicenses = is_array($request->input('license_types')) ? $request->input('license_types') : [];
    $data['license_types'] = collect($rawLicenses)
      ->map(function ($item) {
        $icon = preg_replace('/[^a-z0-9_]/i', '', (string) ($item['icon'] ?? 'add_card')) ?: 'add_card';
        $entry = [
          'title' => trim((string) ($item['title'] ?? '')),
          'icon' => $icon,
          'description' => trim((string) ($item['description'] ?? '')),
        ];
        if (!empty(trim((string) ($item['badge'] ?? '')))) {
          $entry['badge'] = trim((string) $item['badge']);
        }
        return $entry;
      })
      ->filter(fn($item) => $item['title'] !== '' || $item['description'] !== '')
      ->values()
      ->all();

    $setting->update($data);

    return back()->with('success', 'Pengaturan landing page berhasil diperbarui.');
  }
}
