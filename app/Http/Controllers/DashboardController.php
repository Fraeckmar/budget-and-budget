<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the dashboard.
     */
    public function index(Request $request, DashboardService $service): Response
    {
        return Inertia::render('dashboard/DashboardPage', $service->build(request()->user(), $request));
    }
}
