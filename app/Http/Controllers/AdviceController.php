<?php

namespace App\Http\Controllers;

use App\Services\BudgetAdviceService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdviceController extends Controller
{
    /**
     * Show the advice page.
     */
    public function index(Request $request, BudgetAdviceService $service): Response
    {
        return Inertia::render('advice/AdvicePage', $service->build(request()->user(), $request));
    }
}
