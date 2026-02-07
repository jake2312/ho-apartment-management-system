<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $dashboardService)
    {
        $days = $request->integer('days', 7);

        if (! in_array($days, [7, 15, 30], true)) {
            $days = 7;
        }

        return $this->success($dashboardService->getSummary($days));
    }
}
