<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JadwalTayang;
use App\Services\SeatLockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SeatMapController extends Controller
{
    public function __construct(private readonly SeatLockService $seatLockService)
    {
    }

    public function show(Request $request, JadwalTayang $jadwal): JsonResponse
    {
        $user = $request->user();
        abort_if((int) $jadwal->tenant_id !== (int) $user->tenant_id, 403, 'Tenant tidak sesuai.');

        return response()->json(
            $this->seatLockService->getSeatMap($jadwal, (int) $user->id)
        );
    }

    public function lock(Request $request, JadwalTayang $jadwal, int $seatId): JsonResponse
    {
        $user = $request->user();
        abort_if((int) $jadwal->tenant_id !== (int) $user->tenant_id, 403, 'Tenant tidak sesuai.');

        $lock = $this->seatLockService->acquireLock($jadwal, $seatId, $user);

        return response()->json([
            'message' => 'Kursi dikunci sementara selama 5 menit.',
            'lock' => [
                'studio_seat_id' => $lock->studio_seat_id,
                'expires_at' => $lock->expires_at->toIso8601String(),
                'seconds_remaining' => max(0, now()->diffInSeconds($lock->expires_at, false)),
            ],
        ]);
    }

    public function release(Request $request, JadwalTayang $jadwal, int $seatId): JsonResponse
    {
        $user = $request->user();
        abort_if((int) $jadwal->tenant_id !== (int) $user->tenant_id, 403, 'Tenant tidak sesuai.');

        $this->seatLockService->releaseLock($jadwal, $seatId, $user);

        return response()->json([
            'message' => 'Kunci kursi dilepaskan.',
        ]);
    }
}
