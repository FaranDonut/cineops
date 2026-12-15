<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MilestoneService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MilestoneTestController extends Controller
{
    public function runBenchmark(Request $request, MilestoneService $service): JsonResponse
    {
        $iterations = (int) $request->input('iterations', 150);
        $target = $request->input('target');

        $result = $service->runIndexBenchmark(
            DB::connection(),
            (int) $request->user()->tenant_id,
            is_string($target) ? $target : null,
            $iterations,
            true
        );

        return response()->json($result);
    }

    public function runDeadlock(MilestoneService $service): JsonResponse
    {
        return response()->json($service->simulateDeadlock());
    }

    public function runEvent(Request $request, MilestoneService $service): JsonResponse
    {
        $action = $request->input('action') === 'arsip' ? 'arsip' : 'rekap';

        return response()->json(
            $service->runEventAction($action, (int) $request->user()->tenant_id)
        );
    }
}
