<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';
    protected $primaryKey = 'id_notifikasi';
    public $timestamps = false;

    protected $fillable = [
        'id_user', 'id_sesi_konsultasi', 'jenis', 'isi', 'sudah_dibaca', 'waktu_baca',
    ];

    protected $casts = [
        'sudah_dibaca' => 'boolean',
        'waktu_baca'   => 'datetime',
    ];
}
