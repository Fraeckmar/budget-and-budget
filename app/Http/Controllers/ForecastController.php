<?php

namespace App\Http\Controllers;

use App\Services\ForecastService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ForecastController extends Controller
{
    /**
     * Show the forecast page.
     */
    public function index(Request $request, ForecastService $service): Response
    {
        return Inertia::render('forecast/ForecastPage', $service->build(request()->user(), $request));
    }
}
