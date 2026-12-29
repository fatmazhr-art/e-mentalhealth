<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HasilAssesmen extends Model
{
    protected $table = 'hasil_assesmen';
    protected $primaryKey = 'id_sesi';
    public $timestamps = false;

    protected $guarded = [];

    // token_hash tidak boleh ikut keluar ketika model diubah menjadi JSON
    protected $hidden = ['token_hash'];

    protected $casts = [
        'tanggal'           => 'datetime',
        'token_kadaluarsa'  => 'datetime',
        'penyebab_diisi_at' => 'datetime',
        'anonim'            => 'boolean',
    ];
}
