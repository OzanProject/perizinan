<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Dinas extends Model
{
  use HasFactory;

  protected $fillable = [
    'nama',
    'app_name',
    'logo',
    'stempel_img',
    'kode_surat',
    'alamat',
    'telepon',
    'email',
    'website',
    'qr_verify_base_url',
    'provinsi',
    'kota',
    'pimpinan_nama',
    'pimpinan_jabatan',
    'pimpinan_pangkat',
    'pimpinan_nip',
    'kabupaten',
    'footer_text',
    'watermark_img',
    'watermark_border_img',
    'watermark_enabled',
    'watermark_opacity',
    'watermark_border_opacity',
    'watermark_size',
    'watermark_border_paud_img',
    'tinymce_api_key',
    'mail_host',
    'mail_port',
    'mail_username',
    'mail_password',
    'mail_encryption',
    'mail_from_address',
    'mail_from_name',
  ];

  protected $casts = [
    'watermark_enabled' => 'boolean',
    'watermark_opacity' => 'float',
    'watermark_border_opacity' => 'float',
    'watermark_size' => 'integer',
  ];

  public function lembagas()
  {
    return $this->hasMany(Lembaga::class);
  }

  public function users()
  {
    return $this->hasMany(User::class);
  }

  public function jenisPerizinans()
  {
    return $this->hasMany(JenisPerizinan::class);
  }

  public function landingPageSetting()
  {
    return $this->hasOne(LandingPageSetting::class);
  }

  /**
   * Normalisasi URL dasar verifikasi QR Code agar tidak rusak / dobel path /verify.
   * Mengembalikan null jika kosong atau tidak valid.
   */
  public static function normalizeQrVerifyBaseUrl(?string $raw): ?string
  {
    $value = trim((string) $raw);
    if ($value === '') {
      return null;
    }

    $parts = parse_url($value);
    if (!is_array($parts)) {
      return null;
    }

    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host = strtolower((string) ($parts['host'] ?? ''));

    if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
      return null;
    }

    // Tolak host dengan karakter ilegal / spasi
    if (!preg_match('/^[a-z0-9.-]+$/', $host)) {
      return null;
    }

    $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
    $path = (string) ($parts['path'] ?? '');

    // Jika admin tidak sengaja menempel link lengkap ".../verify/..." atau ".../verify", potong bagian /verify*
    $path = preg_replace('#/verify(?:/.*)?$#i', '', $path) ?? '';
    $path = rtrim($path, '/');

    return $scheme . '://' . $host . $port . $path;
  }

  /**
   * URL dasar efektif yang dipakai untuk QR Code (custom setting dinas, atau fallback domain aktif).
   */
  public function getEffectiveQrBaseUrl(): string
  {
    $custom = self::normalizeQrVerifyBaseUrl($this->qr_verify_base_url);
    if ($custom !== null) {
      return $custom;
    }

    return rtrim(url('/'), '/');
  }

  /**
   * Deteksi apakah URL dasar QR masih menunjuk ke domain/IP lokal (tidak dapat di-scan dari HP publik).
   */
  public function isQrBaseUrlLocal(?string $url = null): bool
  {
    $target = $url ?? $this->getEffectiveQrBaseUrl();
    $host = strtolower((string) (parse_url($target, PHP_URL_HOST) ?? ''));

    if ($host === '' || in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
      return true;
    }

    if (preg_match('/\.(test|local|localhost|invalid)$/i', $host)) {
      return true;
    }

    if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
      return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }

    return false;
  }
}
