<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tiket extends Model
{
    protected $table = 'tiket';
    protected $primaryKey = 'id_tiket';
    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'id_pesanan',
        'id_jadwal',
        'studio_seat_id',
        'kursi',
        'harga_kursi',
        'ticket_code',
        'status',
    ];

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalTayang::class, 'id_jadwal', 'id_jadwal');
    }

    public function seat(): BelongsTo
    {
        return $this->belongsTo(StudioSeat::class, 'studio_seat_id');
    }
}
