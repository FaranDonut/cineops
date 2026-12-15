<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Movie extends Model
{
    protected $table = 'movie';
    protected $primaryKey = 'id_movie';

    protected $fillable = [
        'tenant_id',
        'judul',
        'genre',
        'duration_minutes',
        'age_rating',
        'poster_url',
        'synopsis',
        'status',
    ];

    public function scopeForTenant(Builder $query, int $tenantId): Builder
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function jadwalTayang(): HasMany
    {
        return $this->hasMany(JadwalTayang::class, 'id_movie', 'id_movie');
    }
}
