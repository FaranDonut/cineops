<?php

namespace App\Services;

use App\Models\JadwalTayang;
use App\Models\SeatLock;
use App\Models\StudioSeat;
use App\Models\Tiket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SeatLockService
{
    public const DEFAULT_TTL_MINUTES = 5;

    public function purgeExpiredLocks(): int
    {
        return SeatLock::where('expires_at', '<=', now())->delete();
    }

    /**
     * @return array<string, mixed>
     */
    public function getSeatMap(JadwalTayang $jadwal, int $viewerUserId): array
    {
        $this->purgeExpiredLocks();

        $jadwal->loadMissing(['movie', 'studioModel.seats.tier', 'cinema']);
        $studio = $jadwal->studioModel;

        $soldSeatIds = Tiket::query()
            ->where('id_jadwal', $jadwal->id_jadwal)
            ->where('status', '!=', 'cancelled')
            ->pluck('studio_seat_id')
            ->filter()
            ->flip();

        $soldCodes = Tiket::query()
            ->where('id_jadwal', $jadwal->id_jadwal)
            ->where('status', '!=', 'cancelled')
            ->pluck('kursi')
            ->flip();

        $locks = SeatLock::query()
            ->where('id_jadwal', $jadwal->id_jadwal)
            ->where('expires_at', '>', now())
            ->get()
            ->keyBy('studio_seat_id');

        $seats = [];
        foreach ($studio->seats as $seat) {
            $lock = $locks->get($seat->id);
            $isSold = $soldSeatIds->has($seat->id) || $soldCodes->has($seat->seat_code);

            if ($seat->is_aisle) {
                $status = 'aisle';
            } elseif (! $seat->is_active) {
                $status = 'disabled';
            } elseif ($isSold) {
                $status = 'sold';
            } elseif ($lock) {
                $status = ((int) $lock->locked_by_user_id === $viewerUserId) ? 'locked_by_me' : 'locked_by_other';
            } else {
                $status = 'available';
            }

            $tierModifier = (int) ($seat->tier?->price_modifier ?? 0);

            $seats[] = [
                'id' => $seat->id,
                'row_label' => $seat->row_label,
                'col_number' => $seat->col_number,
                'seat_code' => $seat->seat_code,
                'tier_name' => $seat->tier?->name ?? 'Regular',
                'tier_color' => $seat->tier?->color_hex ?? '#1E40AF',
                'price' => max(0, (int) $jadwal->harga_tiket + $tierModifier),
                'status' => $status,
                'expires_at' => $lock?->expires_at?->toIso8601String(),
                'seconds_remaining' => $lock ? max(0, now()->diffInSeconds($lock->expires_at, false)) : 0,
            ];
        }

        return [
            'jadwal' => [
                'id_jadwal' => $jadwal->id_jadwal,
                'judul' => $jadwal->movie?->judul,
                'studio' => $studio->name,
                'cinema' => $jadwal->cinema?->name,
                'rows_count' => $studio->rows_count,
                'cols_count' => $studio->cols_count,
                'jam_tayang' => $jadwal->jam_tayang->format('d M Y, H:i'),
                'harga_tiket' => (int) $jadwal->harga_tiket,
                'stok_kursi' => (int) $jadwal->stok_kursi,
            ],
            'seats' => $seats,
        ];
    }

    public function acquireLock(JadwalTayang $jadwal, int $studioSeatId, User $user, int $ttlMinutes = self::DEFAULT_TTL_MINUTES): SeatLock
    {
        return DB::transaction(function () use ($jadwal, $studioSeatId, $user, $ttlMinutes) {
            $this->purgeExpiredLocks();

            $seat = StudioSeat::where('id', $studioSeatId)
                ->where('studio_id', $jadwal->studio_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($seat->is_aisle || ! $seat->is_active) {
                throw ValidationException::withMessages([
                    'seat' => "Kursi {$seat->seat_code} tidak tersedia untuk dipesan.",
                ]);
            }

            $isSold = Tiket::where('id_jadwal', $jadwal->id_jadwal)
                ->where('status', '!=', 'cancelled')
                ->where(function ($q) use ($seat) {
                    $q->where('studio_seat_id', $seat->id)
                        ->orWhere('kursi', $seat->seat_code);
                })
                ->lockForUpdate()
                ->exists();

            if ($isSold) {
                throw ValidationException::withMessages([
                    'seat' => "Kursi {$seat->seat_code} sudah terjual.",
                ]);
            }

            $existing = SeatLock::where('id_jadwal', $jadwal->id_jadwal)
                ->where('studio_seat_id', $seat->id)
                ->lockForUpdate()
                ->first();

            if ($existing && (int) $existing->locked_by_user_id !== (int) $user->id && $existing->expires_at->isFuture()) {
                throw ValidationException::withMessages([
                    'seat' => "Kursi {$seat->seat_code} sedang dikunci oleh pengguna lain.",
                ]);
            }

            if ($existing) {
                $existing->update([
                    'locked_by_user_id' => $user->id,
                    'expires_at' => now()->addMinutes($ttlMinutes),
                ]);

                return $existing->fresh();
            }

            return SeatLock::create([
                'tenant_id' => $jadwal->tenant_id,
                'id_jadwal' => $jadwal->id_jadwal,
                'studio_seat_id' => $seat->id,
                'locked_by_user_id' => $user->id,
                'lock_token' => Str::random(32),
                'expires_at' => now()->addMinutes($ttlMinutes),
            ]);
        });
    }

    public function releaseLock(JadwalTayang $jadwal, int $studioSeatId, User $user): void
    {
        $query = SeatLock::where('id_jadwal', $jadwal->id_jadwal)
            ->where('studio_seat_id', $studioSeatId);

        if (! $user->isKasir()) {
            $query->where('locked_by_user_id', $user->id);
        }

        $query->delete();
    }
}
