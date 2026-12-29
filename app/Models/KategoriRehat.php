<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class KategoriRehat extends Model
{
    protected $table = 'kategori_rehat';
    protected $primaryKey = 'id_kategori';
    public $timestamps = false;

    protected $guarded = [];

    public function rehats(): BelongsToMany
    {
        return $this->belongsToMany(
            Rehat::class,
            'rehat_kategori',
            'id_kategori',
            'id_rehat'
        );
    }
}
