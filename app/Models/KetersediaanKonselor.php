<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KetersediaanKonselor extends Model
{
    protected $table = 'ketersediaan_konselor';
    protected $primaryKey = 'id_ketersediaan';
    public $timestamps = false;

    protected $fillable = ['id_jadwal', 'id_konselor', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    public function konselor()
    {
        return $this->belongsTo(Pengguna::class, 'id_konselor', 'id_user');
    }
}
