<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MakananMinuman extends Model
{
    protected $table = 'makanan_minuman';
    protected $primaryKey = 'id_makanan';

    protected $fillable = [
        'tenant_id',
        'nama',
        'kategori',
        'harga',
        'stok',
        'min_stock_alert',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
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
}
