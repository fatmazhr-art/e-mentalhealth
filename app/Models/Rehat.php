<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Rehat extends Model
{
    protected $table = 'rehat';
    protected $primaryKey = 'id_rehat';
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'durasi_detik'   => 'integer',
            'jumlah_dilihat' => 'integer',
            'dibuat_pada'    => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_user', 'id_user');
    }

    public function kategoris(): BelongsToMany
    {
        return $this->belongsToMany(
            KategoriRehat::class,
            'rehat_kategori',
            'id_rehat',
            'id_kategori'
        );
    }

    /**
     * Ubah path relatif (storage/public/URL eksternal) menjadi URL penuh yang valid.
     */
    public static function resolveUrl(?string $path, ?string $publicFallbackDir = null): ?string
    {
        $path = $path !== null ? trim($path) : '';
        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $clean = ltrim($path, '/');

        if (str_starts_with($clean, 'storage/')) {
            return asset($clean);
        }

        if (file_exists(public_path('storage/' . $clean))) {
            return asset('storage/' . $clean);
        }

        if ($publicFallbackDir !== null && file_exists(public_path(trim($publicFallbackDir, '/') . '/' . $clean))) {
            return asset(trim($publicFallbackDir, '/') . '/' . $clean);
        }

        if (file_exists(public_path($clean))) {
            return asset($clean);
        }

        return asset('storage/' . $clean);
    }

    /**
     * Ekstrak ID video YouTube dari berbagai format URL (youtu.be, watch, shorts, embed, live).
     */
    public static function extractYoutubeId(?string $url): ?string
    {
        $url = $url !== null ? trim($url) : '';
        if ($url === '') {
            return null;
        }

        $parsed = parse_url($url);
        if (! is_array($parsed) || empty($parsed['host'])) {
            return null;
        }

        $host = strtolower(preg_replace('/^www\./i', '', $parsed['host']));
        $path = trim($parsed['path'] ?? '', '/');

        if ($host === 'youtu.be') {
            $id = explode('/', $path)[0] ?? '';

            return preg_match('/^[A-Za-z0-9_-]{6,20}$/', $id) ? $id : null;
        }

        if ($host === 'youtube.com' || str_ends_with($host, '.youtube.com')) {
            if (! empty($parsed['query'])) {
                parse_str($parsed['query'], $query);
                if (! empty($query['v']) && preg_match('/^[A-Za-z0-9_-]{6,20}$/', (string) $query['v'])) {
                    return (string) $query['v'];
                }
            }

            $parts = $path !== '' ? explode('/', $path) : [];
            if (count($parts) >= 2 && in_array($parts[0], ['shorts', 'embed', 'live'], true)) {
                return preg_match('/^[A-Za-z0-9_-]{6,20}$/', $parts[1]) ? $parts[1] : null;
            }
        }

        return null;
    }

    public static function youtubeThumbnailUrl(?string $url): ?string
    {
        $id = static::extractYoutubeId($url);

        return $id ? "https://img.youtube.com/vi/{$id}/hqdefault.jpg" : null;
    }

    public static function youtubeEmbedUrl(?string $url): ?string
    {
        $id = static::extractYoutubeId($url);

        return $id ? "https://www.youtube.com/embed/{$id}" : null;
    }
}
