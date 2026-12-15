<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalTayang extends Model
{
    protected $table = 'jadwal_tayang';
    protected $primaryKey = 'id_jadwal';

    protected $fillable = [
        'tenant_id',
        'cinema_id',
        'id_movie',
        'studio_id',
        'studio',
        'jam_tayang',
        'ends_at',
        'harga_tiket',
        'stok_kursi',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'jam_tayang' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function scopeForTenant(Builder $query, int $tenantId): Builder
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function cinema(): BelongsTo
    {
        return $this->belongsTo(Cinema::class);
    }

    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class, 'id_movie', 'id_movie');
    }

    public function studioModel(): BelongsTo
    {
        return $this->belongsTo(Studio::class, 'studio_id');
    }

    public function tiket(): HasMany
    {
        return $this->hasMany(Tiket::class, 'id_jadwal', 'id_jadwal');
    }

    public function seatLocks(): HasMany
    {
        return $this->hasMany(SeatLock::class, 'id_jadwal', 'id_jadwal');
    }
}
