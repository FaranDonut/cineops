<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudioSeat extends Model
{
    protected $fillable = [
        'studio_id',
        'row_label',
        'col_number',
        'seat_code',
        'seat_tier_id',
        'is_aisle',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_aisle' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function studio(): BelongsTo
    {
        return $this->belongsTo(Studio::class);
    }

    public function tier(): BelongsTo
    {
        return $this->belongsTo(SeatTier::class, 'seat_tier_id');
    }
}
