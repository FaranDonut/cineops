<?php

use App\Services\SeatLockService;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function (SeatLockService $seatLockService) {
    $seatLockService->purgeExpiredLocks();
})->everyMinute()->name('purge-expired-seat-locks');
