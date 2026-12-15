<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Movie extends Model
{
    protected $table = 'movie';
    protected $primaryKey = 'id_movie';
    public $timestamps = false;

    protected $fillable = ['judul', 'genre'];

    public function jadwalTayang(): HasMany
    {
        return $this->hasMany(JadwalTayang::class, 'id_movie', 'id_movie');
    }
}
