<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SesiKonsultasi extends Model
{
    protected $table = 'sesi_konsultasi';
    protected $primaryKey = 'id_sesi_konsultasi';
    public $timestamps = false;

    protected $fillable = [
        'id_jadwal',
        'tanggal',
        'id_template_sesi',
        'id_konselor',
        'id_user',
        'catatan',
        'status',
    ];

    public function jadwal()
    {
        return $this->belongsTo(JadwalSesi::class, 'id_jadwal', 'id_jadwal');
    }

    public function templateSesi()
    {
        return $this->belongsTo(TemplateSesi::class, 'id_template_sesi', 'id_template_sesi');
    }

    public function konselor()
    {
        return $this->belongsTo(Pengguna::class, 'id_konselor', 'id_user');
    }

    public function user()
    {
        return $this->belongsTo(Pengguna::class, 'id_user', 'id_user');
    }
}
