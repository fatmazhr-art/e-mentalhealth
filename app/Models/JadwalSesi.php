<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalSesi extends Model
{
    protected $table = 'jadwal_sesi';
    protected $primaryKey = 'id_jadwal';
    public $timestamps = false;

    protected $fillable = ['tanggal', 'jam_mulai', 'jam_selesai', 'kuota_maksimal'];

    public function sesi()
    {
        return $this->hasMany(SesiKonsultasi::class, 'id_jadwal', 'id_jadwal');
    }
}
