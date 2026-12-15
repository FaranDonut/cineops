<?php

namespace App\Services;

use App\Models\JadwalTayang;
use App\Models\Movie;
use App\Models\Studio;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class ShowtimeScheduleService
{
    public const CLEANING_BUFFER_MINUTES = 15;

    public function create(int $tenantId, array $data): JadwalTayang
    {
        $movie = Movie::forTenant($tenantId)->findOrFail($data['id_movie']);
        $studio = Studio::forTenant($tenantId)->findOrFail($data['studio_id']);

        $startsAt = Carbon::parse($data['jam_tayang']);
        $endsAt = $startsAt->copy()->addMinutes((int) $movie->duration_minutes);

        $this->assertNoOverlap($studio->id, $startsAt, $endsAt);

        $activeSeatsCount = $studio->seats()
            ->where('is_active', true)
            ->where('is_aisle', false)
            ->count();

        $stokKursi = $activeSeatsCount > 0 ? $activeSeatsCount : ($studio->rows_count * $studio->cols_count);

        return JadwalTayang::create([
            'tenant_id' => $tenantId,
            'cinema_id' => $studio->cinema_id,
            'id_movie' => $movie->id_movie,
            'studio_id' => $studio->id,
            'studio' => $studio->name,
            'jam_tayang' => $startsAt,
            'ends_at' => $endsAt,
            'harga_tiket' => (int) $data['harga_tiket'],
            'stok_kursi' => $stokKursi,
            'status' => $data['status'] ?? 'scheduled',
        ]);
    }

    public function update(JadwalTayang $jadwal, array $data): JadwalTayang
    {
        $movie = Movie::forTenant($jadwal->tenant_id)->findOrFail($data['id_movie'] ?? $jadwal->id_movie);
        $studio = Studio::forTenant($jadwal->tenant_id)->findOrFail($data['studio_id'] ?? $jadwal->studio_id);

        $startsAt = Carbon::parse($data['jam_tayang'] ?? $jadwal->jam_tayang);
        $endsAt = $startsAt->copy()->addMinutes((int) $movie->duration_minutes);

        $this->assertNoOverlap($studio->id, $startsAt, $endsAt, $jadwal->id_jadwal);

        $jadwal->update([
            'cinema_id' => $studio->cinema_id,
            'id_movie' => $movie->id_movie,
            'studio_id' => $studio->id,
            'studio' => $studio->name,
            'jam_tayang' => $startsAt,
            'ends_at' => $endsAt,
            'harga_tiket' => (int) ($data['harga_tiket'] ?? $jadwal->harga_tiket),
            'status' => $data['status'] ?? $jadwal->status,
        ]);

        return $jadwal->fresh();
    }

    public function assertNoOverlap(int $studioId, Carbon $startsAt, Carbon $endsAt, ?int $ignoreJadwalId = null): void
    {
        $bufferedEnd = $endsAt->copy()->addMinutes(self::CLEANING_BUFFER_MINUTES);
        $bufferedStart = $startsAt->copy()->subMinutes(self::CLEANING_BUFFER_MINUTES);

        $conflict = JadwalTayang::query()
            ->where('studio_id', $studioId)
            ->where('status', '!=', 'cancelled')
            ->when($ignoreJadwalId !== null, fn ($q) => $q->where('id_jadwal', '!=', $ignoreJadwalId))
            ->where('jam_tayang', '<', $bufferedEnd)
            ->where('ends_at', '>', $bufferedStart)
            ->with('movie')
            ->first();

        if ($conflict) {
            $movieTitle = $conflict->movie?->judul ?? 'Film lain';
            throw ValidationException::withMessages([
                'jam_tayang' => "Bentrok jadwal di studio ini dengan '{$movieTitle}' ({$conflict->jam_tayang->format('d/m H:i')} - {$conflict->ends_at->format('H:i')} + buffer 15 menit).",
            ]);
        }
    }
}
