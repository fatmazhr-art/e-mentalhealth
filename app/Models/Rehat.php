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
}
