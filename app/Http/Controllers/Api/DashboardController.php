<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard) {}

    /**
     * Return an overview of the authenticated user's projects and tasks.
     */
    public function __invoke(Request $request)
    {
        return response()->json([
            'data' => $this->dashboard->summary($request->user()),
        ]);
    }
}
