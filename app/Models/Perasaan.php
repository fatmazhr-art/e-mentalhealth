<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Perasaan extends Model
{
    protected $table = 'perasaan';
    protected $primaryKey = 'id_perasaan';
    public $timestamps = false;

    protected $guarded = [];

    public function moodTrackers(): HasMany
    {
        return $this->hasMany(MoodTracker::class, 'id_perasaan', 'id_perasaan');
    }
}
