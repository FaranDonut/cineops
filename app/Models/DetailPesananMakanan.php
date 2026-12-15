<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPesananMakanan extends Model
{
    protected $table = 'detail_pesanan_makanan';
    protected $primaryKey = 'id_detail';
    public $timestamps = false;

    protected $fillable = ['id_pesanan', 'id_makanan', 'jumlah'];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function makanan(): BelongsTo
    {
        return $this->belongsTo(MakananMinuman::class, 'id_makanan', 'id_makanan');
    }

    public function getSubtotalAttribute(): int
    {
        return (int) $this->jumlah * (int) ($this->makanan?->harga ?? 0);
    }
}
