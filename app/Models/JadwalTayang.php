<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalTayang extends Model
{
    protected $table = 'jadwal_tayang';
    protected $primaryKey = 'id_jadwal';
    public $timestamps = false;

    protected $fillable = [
        'id_movie',
        'studio',
        'jam_tayang',
        'harga_tiket',
        'stok_kursi',
    ];

    protected function casts(): array
    {
        return [
            'jam_tayang' => 'datetime',
            'harga_tiket' => 'integer',
            'stok_kursi' => 'integer',
        ];
    }

    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class, 'id_movie', 'id_movie');
    }

    public function tiket(): HasMany
    {
        return $this->hasMany(Tiket::class, 'id_jadwal', 'id_jadwal');
    }
}
