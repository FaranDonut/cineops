<?php

namespace App\Services;

use App\Models\SeatTier;
use App\Models\Studio;
use App\Models\StudioSeat;
use Illuminate\Support\Facades\DB;

class StudioSeatBuilderService
{
    public function generateGrid(Studio $studio, int $rows, int $cols, ?int $defaultTierId = null): void
    {
        DB::transaction(function () use ($studio, $rows, $cols, $defaultTierId) {
            $tierId = $defaultTierId ?? SeatTier::forTenant($studio->tenant_id)->value('id');
            if (! $tierId) {
                $tier = SeatTier::create([
                    'tenant_id' => $studio->tenant_id,
                    'name' => 'Regular',
                    'price_modifier' => 0,
                    'color_hex' => '#1E40AF',
                ]);
                $tierId = $tier->id;
            }

            $studio->seats()->delete();
            $studio->update(['rows_count' => $rows, 'cols_count' => $cols]);

            $payload = [];
            $now = now();
            for ($r = 0; $r < $rows; $r++) {
                $rowLabel = chr(65 + $r);
                for ($c = 1; $c <= $cols; $c++) {
                    $payload[] = [
                        'studio_id' => $studio->id,
                        'row_label' => $rowLabel,
                        'col_number' => $c,
                        'seat_code' => "{$rowLabel}{$c}",
                        'seat_tier_id' => $tierId,
                        'is_aisle' => false,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            StudioSeat::insert($payload);
        });
    }
}
