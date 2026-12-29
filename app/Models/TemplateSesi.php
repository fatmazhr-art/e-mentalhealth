<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TemplateSesi extends Model
{
    protected $table = 'template_sesi';
    protected $primaryKey = 'id_template_sesi';

    protected $fillable = [
        'nama_sesi',
        'jam_mulai',
        'jam_selesai',
        'aktif',
    ];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    public function ketersediaanKonselor()
    {
        return $this->hasMany(
            KetersediaanKonselor::class,
            'id_template_sesi',
            'id_template_sesi'
        );
    }

    public function sesiKonsultasi()
    {
        return $this->hasMany(
            SesiKonsultasi::class,
            'id_template_sesi',
            'id_template_sesi'
        );
    }
}
