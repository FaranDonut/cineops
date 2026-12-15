<?php

namespace App\Services;

use App\Models\JadwalTayang;
use App\Models\Tiket;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class SeatLockService
{
    public const DEFAULT_TTL_SECONDS = 300; // 5 menit

    private function cacheKey(int $jadwalId): string
    {
        return "cineops:seat_locks:jadwal:{$jadwalId}";
    }

    /**
     * @return array<string, array{actor: string, expires_at: int}>
     */
    private function getActiveLocks(int $jadwalId): array
    {
        $raw = Cache::get($this->cacheKey($jadwalId), []);
        if (! is_array($raw)) {
            return [];
        }

        $now = now()->timestamp;
        $active = [];
        foreach ($raw as $seatCode => $meta) {
            if (is_array($meta) && isset($meta['expires_at']) && (int) $meta['expires_at'] > $now) {
                $active[strtoupper((string) $seatCode)] = [
                    'actor' => (string) ($meta['actor'] ?? ''),
                    'expires_at' => (int) $meta['expires_at'],
                ];
            }
        }

        if (count($active) !== count($raw)) {
            Cache::put($this->cacheKey($jadwalId), $active, self::DEFAULT_TTL_SECONDS * 2);
        }

        return $active;
    }

    /**
     * @return array{rows: int, cols: int, codes: list<string>}
     */
    public function computeGridDimensions(JadwalTayang $jadwal): array
    {
        $soldCount = Tiket::where('id_jadwal', $jadwal->id_jadwal)->count();
        $totalSeats = max(16, min(120, (int) $jadwal->stok_kursi + $soldCount));

        $cols = $totalSeats >= 60 ? 10 : 8;
        $rows = (int) ceil($totalSeats / $cols);

        $codes = [];
        $count = 0;
        for ($r = 0; $r < $rows; $r++) {
            $rowLabel = chr(65 + $r);
            for ($c = 1; $c <= $cols; $c++) {
                if ($count >= $totalSeats) {
                    break;
                }
                $codes[] = "{$rowLabel}{$c}";
                $count++;
            }
        }

        return ['rows' => $rows, 'cols' => $cols, 'codes' => $codes];
    }

    /**
     * @return array<string, mixed>
     */
    public function getSeatMap(JadwalTayang $jadwal, string $viewerActor): array
    {
        $jadwal->loadMissing('movie');
        $grid = $this->computeGridDimensions($jadwal);

        $soldCodes = Tiket::where('id_jadwal', $jadwal->id_jadwal)
            ->pluck('kursi')
            ->map(fn ($c) => strtoupper((string) $c))
            ->flip();

        $locks = $this->getActiveLocks($jadwal->id_jadwal);
        $now = now()->timestamp;

        $seats = [];
        foreach ($grid['codes'] as $code) {
            $rowLabel = substr($code, 0, 1);
            $colNumber = (int) substr($code, 1);
            $lock = $locks[$code] ?? null;

            if ($soldCodes->has($code)) {
                $status = 'sold';
            } elseif ($lock) {
                $status = ($lock['actor'] === $viewerActor) ? 'locked_by_me' : 'locked_by_other';
            } else {
                $status = 'available';
            }

            $seats[] = [
                'seat_code' => $code,
                'row_label' => $rowLabel,
                'col_number' => $colNumber,
                'price' => (int) $jadwal->harga_tiket,
                'status' => $status,
                'seconds_remaining' => $lock ? max(0, $lock['expires_at'] - $now) : 0,
            ];
        }

        return [
            'jadwal' => [
                'id_jadwal' => $jadwal->id_jadwal,
                'judul' => $jadwal->movie?->judul,
                'studio' => $jadwal->studio,
                'rows_count' => $grid['rows'],
                'cols_count' => $grid['cols'],
                'jam_tayang' => $jadwal->jam_tayang->format('d M Y, H:i'),
                'harga_tiket' => (int) $jadwal->harga_tiket,
                'stok_kursi' => (int) $jadwal->stok_kursi,
            ],
            'seats' => $seats,
        ];
    }

    /**
     * @return array{seat_code: string, expires_at: int, seconds_remaining: int}
     */
    public function acquireLock(JadwalTayang $jadwal, string $seatCode, string $actor, int $ttlSeconds = self::DEFAULT_TTL_SECONDS): array
    {
        $code = strtoupper(trim($seatCode));
        $grid = $this->computeGridDimensions($jadwal);
        if (! in_array($code, $grid['codes'], true)) {
            throw ValidationException::withMessages(['seat' => "Kursi {$code} tidak valid untuk jadwal ini."]);
        }

        return Cache::lock("cineops:mutex:jadwal:{$jadwal->id_jadwal}", 5)->block(3, function () use ($jadwal, $code, $actor, $ttlSeconds) {
            $isSold = Tiket::where('id_jadwal', $jadwal->id_jadwal)
                ->where('kursi', $code)
                ->exists();

            if ($isSold) {
                throw ValidationException::withMessages(['seat' => "Kursi {$code} sudah terjual."]);
            }

            $locks = $this->getActiveLocks($jadwal->id_jadwal);
            if (isset($locks[$code]) && $locks[$code]['actor'] !== $actor) {
                throw ValidationException::withMessages(['seat' => "Kursi {$code} sedang dikunci pengguna lain."]);
            }

            $expiresAt = now()->timestamp + $ttlSeconds;
            $locks[$code] = ['actor' => $actor, 'expires_at' => $expiresAt];
            Cache::put($this->cacheKey($jadwal->id_jadwal), $locks, self::DEFAULT_TTL_SECONDS * 2);

            return [
                'seat_code' => $code,
                'expires_at' => $expiresAt,
                'seconds_remaining' => $ttlSeconds,
            ];
        });
    }

    public function releaseLock(JadwalTayang $jadwal, string $seatCode, string $actor, bool $force = false): void
    {
        $code = strtoupper(trim($seatCode));
        Cache::lock("cineops:mutex:jadwal:{$jadwal->id_jadwal}", 5)->block(3, function () use ($jadwal, $code, $actor, $force) {
            $locks = $this->getActiveLocks($jadwal->id_jadwal);
            if (isset($locks[$code]) && ($force || $locks[$code]['actor'] === $actor)) {
                unset($locks[$code]);
                Cache::put($this->cacheKey($jadwal->id_jadwal), $locks, self::DEFAULT_TTL_SECONDS * 2);
            }
        });
    }

    /**
     * @param  list<string>  $seatCodes
     */
    public function assertNotLockedByOther(int $jadwalId, array $seatCodes, string $actor): void
    {
        $locks = $this->getActiveLocks($jadwalId);
        foreach ($seatCodes as $raw) {
            $code = strtoupper(trim($raw));
            if (isset($locks[$code]) && $locks[$code]['actor'] !== $actor) {
                throw ValidationException::withMessages([
                    'seat_codes' => "Kursi {$code} sedang dikunci oleh pengguna lain.",
                ]);
            }
        }
    }

    /**
     * @param  list<string>  $seatCodes
     */
    public function releaseMany(int $jadwalId, array $seatCodes): void
    {
        $locks = $this->getActiveLocks($jadwalId);
        foreach ($seatCodes as $raw) {
            unset($locks[strtoupper(trim($raw))]);
        }
        Cache::put($this->cacheKey($jadwalId), $locks, self::DEFAULT_TTL_SECONDS * 2);
    }
}
