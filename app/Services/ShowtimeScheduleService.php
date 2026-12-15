<?php

namespace App\Services;

use App\Models\JadwalTayang;
use App\Models\Movie;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class ShowtimeScheduleService
{
    public const SLOT_GAP_MINUTES = 120;

    public function create(array $data): JadwalTayang
    {
        $movie = Movie::findOrFail((int) $data['id_movie']);
        $studio = trim((string) $data['studio']);
        $startsAt = Carbon::parse($data['jam_tayang']);

        $this->assertNoOverlap($studio, $startsAt);

        return JadwalTayang::create([
            'id_movie' => $movie->id_movie,
            'studio' => $studio,
            'jam_tayang' => $startsAt,
            'harga_tiket' => (int) $data['harga_tiket'],
            'stok_kursi' => (int) $data['stok_kursi'],
        ]);
    }

    public function update(JadwalTayang $jadwal, array $data): JadwalTayang
    {
        $movie = Movie::findOrFail((int) ($data['id_movie'] ?? $jadwal->id_movie));
        $studio = trim((string) ($data['studio'] ?? $jadwal->studio));
        $startsAt = Carbon::parse($data['jam_tayang'] ?? $jadwal->jam_tayang);

        $this->assertNoOverlap($studio, $startsAt, $jadwal->id_jadwal);

        $jadwal->update([
            'id_movie' => $movie->id_movie,
            'studio' => $studio,
            'jam_tayang' => $startsAt,
            'harga_tiket' => (int) ($data['harga_tiket'] ?? $jadwal->harga_tiket),
            'stok_kursi' => (int) ($data['stok_kursi'] ?? $jadwal->stok_kursi),
        ]);

        return $jadwal->fresh();
    }

    public function assertNoOverlap(string $studio, Carbon $startsAt, ?int $ignoreJadwalId = null): void
    {
        $windowStart = $startsAt->copy()->subMinutes(self::SLOT_GAP_MINUTES);
        $windowEnd = $startsAt->copy()->addMinutes(self::SLOT_GAP_MINUTES);

        $conflict = JadwalTayang::query()
            ->where('studio', $studio)
            ->when($ignoreJadwalId !== null, fn ($q) => $q->where('id_jadwal', '!=', $ignoreJadwalId))
            ->whereBetween('jam_tayang', [$windowStart, $windowEnd])
            ->with('movie')
            ->first();

        if ($conflict) {
            $movieTitle = $conflict->movie?->judul ?? 'Film lain';
            throw ValidationException::withMessages([
                'jam_tayang' => "Bentrok jadwal di {$studio} dengan '{$movieTitle}' ({$conflict->jam_tayang->format('d/m H:i')}, jarak minimal 2 jam).",
            ]);
        }
    }
}
