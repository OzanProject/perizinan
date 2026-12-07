<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LandingPageSetting extends Model
{
  use HasFactory;

  protected $table = 'landing_page_settings';

  protected $fillable = [
    'dinas_id',
    'hero_title',
    'hero_subtitle',
    'hero_image',
    'support_text',
    'support_agents_count',
    'track_placeholder',
    'stats_izin_aktif',
    'stats_proses_bulan_ini',
    'stats_rata_hari',
    'license_title',
    'license_subtitle',
    'license_description',
    'license_types',
    'faq_title',
    'faq_subtitle',
    'faq',
    'contact_phone',
    'contact_email',
    'contact_address',
    'footer_description',
    'show_login_button',
    'meta_description',
    'meta_keywords',
    'cta_primary_text',
    'cta_primary_url',
    'cta_secondary_text',
    'cta_secondary_url',
    'google_maps_embed',
    'social_facebook',
    'social_instagram',
    'social_twitter',
    'social_youtube',
  ];

  protected $casts = [
    'license_types' => 'array',
    'faq' => 'array',
    'show_login_button' => 'boolean',
    'support_agents_count' => 'integer',
    'stats_izin_aktif' => 'integer',
    'stats_proses_bulan_ini' => 'integer',
    'stats_rata_hari' => 'integer',
  ];

  public function dinas()
  {
    return $this->belongsTo(Dinas::class);
  }

  /**
   * Sanitasi Judul Hero: hanya mengizinkan tag format teks aman (<span>, <br>, <strong>, <b>, <em>, <i>)
   * tanpa event handler JS / script berbahaya.
   */
  public static function sanitizeHeroTitle(?string $raw): string
  {
    $value = trim((string) $raw);
    if ($value === '') {
      return '';
    }

    // Hapus blok <script> dan <style> beserta isinya terlebih dahulu
    $value = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $value) ?? '';

    // Sisakan hanya tag format teks yang aman
    $value = strip_tags($value, '<span><br><strong><b><em><i>');

    // Bersihkan seluruh atribut pada tag yang tersisa; khusus <span> hanya izinkan class aman
    $value = preg_replace_callback('/<(span|br|strong|b|em|i)\b([^>]*)>/i', function ($matches) {
      $tag = strtolower($matches[1]);
      $attrs = $matches[2] ?? '';

      if ($tag === 'span' && preg_match('/\bclass=["\']([a-zA-Z0-9_\-\s\/:]+)["\']/i', $attrs, $classMatch)) {
        $safeClass = trim(preg_replace('/\s+/', ' ', $classMatch[1]) ?? '');
        return '<span class="' . e($safeClass) . '">';
      }

      return '<' . $tag . '>';
    }, $value) ?? '';

    return trim($value);
  }

  /**
   * Validasi & bangun ulang kode embed Google Maps menjadi <iframe> aman.
   * Mengembalikan null jika kosong atau bukan URL embed Google Maps yang valid.
   */
  public static function sanitizeGoogleMapsEmbed(?string $raw): ?string
  {
    $value = trim((string) $raw);
    if ($value === '') {
      return null;
    }

    $src = $value;
    if (preg_match('/<iframe\b[^>]*\bsrc=["\']([^"\']+)["\'][^>]*>/i', $value, $match)) {
      $src = html_entity_decode(trim($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    $parts = parse_url($src);
    if (!is_array($parts)) {
      return null;
    }

    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host = strtolower((string) ($parts['host'] ?? ''));
    $path = (string) ($parts['path'] ?? '');
    $query = (string) ($parts['query'] ?? '');

    if ($scheme !== 'https') {
      return null;
    }

    $allowedHosts = ['www.google.com', 'maps.google.com', 'google.com'];
    if (!in_array($host, $allowedHosts, true)) {
      return null;
    }

    $isValidEmbedPath = str_starts_with($path, '/maps/embed')
      || (str_starts_with($path, '/maps') && str_contains($query, 'output=embed'));

    if (!$isValidEmbedPath) {
      return null;
    }

    return '<iframe src="' . e($src) . '" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
  }
}
