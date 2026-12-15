<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tiket extends Model
{
    protected $table = 'tiket';
    protected $primaryKey = 'id_tiket';
    public $timestamps = false;

    protected $fillable = ['id_jadwal', 'id_pesanan', 'kursi'];

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalTayang::class, 'id_jadwal', 'id_jadwal');
    }

    public function getTicketCodeAttribute(): string
    {
        return 'TKT-' . str_pad((string) $this->id_tiket, 5, '0', STR_PAD_LEFT) . '-' . strtoupper($this->kursi);
    }
}
