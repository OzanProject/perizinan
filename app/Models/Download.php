<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Download extends Model
{
    use HasFactory;

    protected $fillable = [
        'dinas_id',
        'judul',
        'file_path',
        'keterangan',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function dinas()
    {
        return $this->belongsTo(Dinas::class);
    }

    /**
     * Temukan disk & path aktual file unduhan (mendukung penyimpanan baru di disk 'public'
     * maupun file lama yang sempat tersimpan di disk 'local' dengan prefix 'public/').
     *
     * @return array{disk: string, path: string}|null
     */
    public function resolveStorageLocation(): ?array
    {
        $rawPath = ltrim((string) $this->file_path, '/');
        if ($rawPath === '') {
            return null;
        }

        $publicRelative = preg_replace('#^public/#', '', $rawPath) ?? $rawPath;

        if (Storage::disk('public')->exists($publicRelative)) {
            return ['disk' => 'public', 'path' => $publicRelative];
        }

        if (Storage::disk('public')->exists($rawPath)) {
            return ['disk' => 'public', 'path' => $rawPath];
        }

        if (Storage::disk('local')->exists($rawPath)) {
            return ['disk' => 'local', 'path' => $rawPath];
        }

        if (Storage::disk('local')->exists('public/' . $publicRelative)) {
            return ['disk' => 'local', 'path' => 'public/' . $publicRelative];
        }

        return null;
    }

    /**
     * Hapus file fisik dari disk yang menyimpannya secara aman.
     */
    public function deleteStoredFile(): void
    {
        $loc = $this->resolveStorageLocation();
        if ($loc) {
            Storage::disk($loc['disk'])->delete($loc['path']);
        }
    }

    /**
     * Ukuran file dalam format mudah dibaca (mis. "245 KB", "1.4 MB").
     */
    public function getHumanFileSizeAttribute(): ?string
    {
        $loc = $this->resolveStorageLocation();
        if (!$loc) {
            return null;
        }

        try {
            $bytes = Storage::disk($loc['disk'])->size($loc['path']);
            if ($bytes >= 1048576) {
                return number_format($bytes / 1048576, 2) . ' MB';
            }
            if ($bytes >= 1024) {
                return number_format($bytes / 1024, 1) . ' KB';
            }
            return $bytes . ' B';
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Nama file aman saat diunduh.
     */
    public function getDownloadFilename(): string
    {
        $ext = strtolower(pathinfo((string) $this->file_path, PATHINFO_EXTENSION));
        $base = Str::slug($this->judul ?: 'unduhan') ?: 'unduhan';
        return $ext ? "{$base}.{$ext}" : $base;
    }
}
