<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pesanan extends Model
{
    protected $table = 'pesanan';
    protected $primaryKey = 'id_pesanan';

    protected $fillable = [
        'tenant_id',
        'cinema_id',
        'order_code',
        'id_pelanggan',
        'cashier_user_id',
        'tanggal_pesan',
        'metode_bayar',
        'status_bayar',
        'subtotal_tiket',
        'subtotal_makanan',
        'diskon',
        'pajak',
        'total_bayar',
        'uang_dibayar',
        'kembalian',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pesan' => 'datetime',
            'paid_at' => 'datetime',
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

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan', 'id_pelanggan');
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_user_id');
    }

    public function tiket(): HasMany
    {
        return $this->hasMany(Tiket::class, 'id_pesanan', 'id_pesanan');
    }

    public function detailMakanan(): HasMany
    {
        return $this->hasMany(DetailPesananMakanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'id_pesanan', 'id_pesanan');
    }
}
