<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JadwalTayang;
use App\Services\SeatLockService;
use App\Support\PosSession;
use Illuminate\Http\JsonResponse;

class SeatMapController extends Controller
{
    public function __construct(private readonly SeatLockService $seatLockService)
    {
    }

    public function show(JadwalTayang $jadwal): JsonResponse
    {
        return response()->json(
            $this->seatLockService->getSeatMap($jadwal, PosSession::actorKey())
        );
    }

    public function lock(JadwalTayang $jadwal, string $seatCode): JsonResponse
    {
        $lock = $this->seatLockService->acquireLock($jadwal, $seatCode, PosSession::actorKey());

        return response()->json([
            'message' => "Kursi {$lock['seat_code']} dikunci sementara selama 5 menit.",
            'lock' => $lock,
        ]);
    }

    public function release(JadwalTayang $jadwal, string $seatCode): JsonResponse
    {
        $this->seatLockService->releaseLock($jadwal, $seatCode, PosSession::actorKey(), PosSession::isKasir());

        return response()->json([
            'message' => 'Kunci kursi dilepaskan.',
        ]);
    }
}
