<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pesanan extends Model
{
    protected $table = 'pesanan';
    protected $primaryKey = 'id_pesanan';
    public $timestamps = false;

    protected $fillable = [
        'id_pelanggan',
        'tanggal_pesan',
        'metode_bayar',
        'status_bayar',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pesan' => 'datetime',
        ];
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan', 'id_pelanggan');
    }

    public function tiket(): HasMany
    {
        return $this->hasMany(Tiket::class, 'id_pesanan', 'id_pesanan');
    }

    public function detailMakanan(): HasMany
    {
        return $this->hasMany(DetailPesananMakanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function getSubtotalTiketAttribute(): int
    {
        return (int) $this->tiket->sum(fn (Tiket $t) => (int) ($t->jadwal?->harga_tiket ?? 0));
    }

    public function getSubtotalMakananAttribute(): int
    {
        return (int) $this->detailMakanan->sum(fn (DetailPesananMakanan $d) => (int) $d->jumlah * (int) ($d->makanan?->harga ?? 0));
    }

    public function getTotalBayarAttribute(): int
    {
        return $this->subtotal_tiket + $this->subtotal_makanan;
    }

    public function getOrderCodeAttribute(): string
    {
        return 'ORD-' . str_pad((string) $this->id_pesanan, 5, '0', STR_PAD_LEFT);
    }
}
