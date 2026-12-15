<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeatLock extends Model
{
    protected $fillable = [
        'tenant_id',
        'id_jadwal',
        'studio_seat_id',
        'locked_by_user_id',
        'lock_token',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalTayang::class, 'id_jadwal', 'id_jadwal');
    }

    public function seat(): BelongsTo
    {
        return $this->belongsTo(StudioSeat::class, 'studio_seat_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by_user_id');
    }
}
