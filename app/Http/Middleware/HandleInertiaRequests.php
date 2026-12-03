<?php

namespace App\Http\Middleware;

use App\Services\PeriodService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $period = null;
        $periodPage = null;

        if ($request->user()) {
            $service = app(PeriodService::class);
            $periodPage = explode('/', trim($request->path(), '/'))[0] ?? 'dashboard';

            if (in_array($periodPage, PeriodService::PAGES, true)) {
                $resolved = $service->resolve($request);

                $period = [
                    'view' => $resolved['view'],
                    'start' => $resolved['start']->toDateString(),
                    'end' => $resolved['end']->toDateString(),
                    'label' => $resolved['label'],
                    'year' => $resolved['year'],
                    'month' => $resolved['month'],
                    'week_start' => $resolved['week_start'],
                    'views' => PeriodService::views(),
                    'previous' => [
                        'start' => $resolved['previous']['start']->toDateString(),
                        'end' => $resolved['previous']['end']->toDateString(),
                        'label' => $resolved['previous']['label'],
                    ],
                ];
            }
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->full_name,
                    'email' => $request->user()->email,
                    'first_name' => $request->user()->first_name,
                    'middle_name' => $request->user()->middle_name,
                    'last_name' => $request->user()->last_name,
                    'age' => $request->user()->age,
                    'sex' => $request->user()->sex,
                    'occupation' => $request->user()->occupation,
                    'color_theme' => $request->user()->color_theme,
                ] : null,
            ],
            'period' => $period,
            'period_sync' => $request->user() ? app(PeriodService::class)->syncEnabled($request) : true,
            'period_page' => $periodPage,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
