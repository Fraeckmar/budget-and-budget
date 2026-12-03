<?php

namespace App\Http\Controllers;

use App\Services\PeriodService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PeriodController extends Controller
{
    /**
     * Update the period selection (optionally per-page, optionally toggling sync).
     */
    public function update(Request $request, PeriodService $service): RedirectResponse
    {
        $validated = $request->validate([
            'view' => ['required', Rule::in(PeriodService::views())],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'between:1,12'],
            'week_start' => ['nullable', 'date'],
            'page' => ['nullable', Rule::in(PeriodService::PAGES)],
            'sync' => ['nullable', 'boolean'],
        ]);

        if (array_key_exists('sync', $validated)) {
            $service->setSync($request, (bool) $validated['sync']);
        }

        $service->store($request, [
            'view' => $validated['view'],
            'year' => (int) $validated['year'],
            'month' => (int) $validated['month'],
            'week_start' => $validated['week_start'] ?? now()->startOfWeek()->toDateString(),
        ], $validated['page'] ?? null);

        return back();
    }
}