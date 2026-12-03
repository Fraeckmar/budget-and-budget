<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PeriodService
{
    public const VIEW_YEARLY = 'yearly';

    public const VIEW_MONTHLY = 'monthly';

    public const VIEW_WEEKLY = 'weekly';

    /**
     * The session key that stores the period selection.
     */
    public const SESSION_KEY = 'period_filter';

    /**
     * The session key that stores the sync preference.
     */
    public const SYNC_KEY = 'period_sync';

    /**
     * Pages that expose their own period filter.
     *
     * @var array<int, string>
     */
    public const PAGES = ['dashboard', 'budgets', 'forecast', 'advice'];

    /**
     * Get the current period selection from the request/session.
     *
     * @return array{view: string, year: int, month: int, week_start: string}
     */
    public function selection(Request $request): array
    {
        $now = now();

        $default = [
            'view' => self::VIEW_MONTHLY,
            'year' => (int) $now->year,
            'month' => (int) $now->month,
            'week_start' => $now->copy()->startOfWeek()->toDateString(),
        ];

        if (! $request->hasSession()) {
            return $default;
        }

        if ($this->syncEnabled($request)) {
            return array_merge($default, (array) $request->session()->get(self::SESSION_KEY, []));
        }

        $pageSelection = (array) $request->session()->get(self::SESSION_KEY.'.'.$this->pageKey($request), []);

        if (empty($pageSelection)) {
            $pageSelection = (array) $request->session()->get(self::SESSION_KEY, []);
        }

        return array_merge($default, $pageSelection);
    }

    /**
     * Persist the period selection to the session.
     *
     * @param  array{view: string, year: int, month: int, week_start: string}  $selection
     */
    public function store(Request $request, array $selection, ?string $page = null): void
    {
        if ($this->syncEnabled($request) || $page === null) {
            $request->session()->put(self::SESSION_KEY, $selection);

            return;
        }

        $request->session()->put(self::SESSION_KEY.'.'.$page, $selection);
    }

    /**
     * Whether the period selection is synced across all pages.
     */
    public function syncEnabled(Request $request): bool
    {
        if (! $request->hasSession()) {
            return true;
        }

        return (bool) $request->session()->get(self::SYNC_KEY, true);
    }

    /**
     * Persist the sync preference.
     */
    public function setSync(Request $request, bool $enabled): void
    {
        $request->session()->put(self::SYNC_KEY, $enabled);
    }

    /**
     * Derive the current page key from the request path.
     */
    public function pageKey(Request $request): string
    {
        $page = explode('/', trim($request->path(), '/'))[0] ?? 'dashboard';

        return in_array($page, self::PAGES, true) ? $page : 'dashboard';
    }

    /**
     * Resolve the full period range based on the current selection.
     *
     * @return array{start: Carbon, end: Carbon, label: string, view: string, year: int, month: int, week_start: string, previous: array{start: Carbon, end: Carbon, label: string}}
     */
    public function resolve(Request $request): array
    {
        $selection = $this->selection($request);
        $view = $selection['view'];
        $year = (int) $selection['year'];
        $month = (int) $selection['month'];

        [$start, $end, $label] = match ($view) {
            self::VIEW_YEARLY => [
                Carbon::createFromDate($year, 1, 1)->startOfYear(),
                Carbon::createFromDate($year, 12, 31)->endOfYear(),
                (string) $year,
            ],
            self::VIEW_MONTHLY => [
                Carbon::createFromDate($year, $month, 1)->startOfMonth(),
                Carbon::createFromDate($year, $month, 1)->endOfMonth(),
                Carbon::createFromDate($year, $month, 1)->format('F Y'),
            ],
            self::VIEW_WEEKLY => [
                Carbon::parse($selection['week_start'])->startOfWeek(),
                Carbon::parse($selection['week_start'])->endOfWeek(),
                Carbon::parse($selection['week_start'])->format('M d, Y').' – '.Carbon::parse($selection['week_start'])->endOfWeek()->format('M d, Y'),
            ],
            default => $this->monthRange($year, $month),
        };

        $previous = match ($view) {
            self::VIEW_YEARLY => $this->yearRange($year - 1),
            self::VIEW_MONTHLY => $this->monthRange($month === 1 ? $year - 1 : $year, $month === 1 ? 12 : $month - 1),
            self::VIEW_WEEKLY => $this->weekRange(Carbon::parse($selection['week_start'])->subWeek()),
            default => $this->monthRange($year, $month),
        };

        return [
            'start' => $start,
            'end' => $end,
            'label' => $label,
            'view' => $view,
            'year' => $year,
            'month' => $month,
            'week_start' => $selection['week_start'],
            'previous' => $previous,
        ];
    }

    /**
     * Build the range for a specific year/month.
     *
     * @return array{start: Carbon, end: Carbon, label: string}
     */
    protected function monthRange(int $year, int $month): array
    {
        return [
            'start' => Carbon::createFromDate($year, $month, 1)->startOfMonth(),
            'end' => Carbon::createFromDate($year, $month, 1)->endOfMonth(),
            'label' => Carbon::createFromDate($year, $month, 1)->format('F Y'),
        ];
    }

    /**
     * Build the range for a specific year.
     *
     * @return array{start: Carbon, end: Carbon, label: string}
     */
    protected function yearRange(int $year): array
    {
        return [
            'start' => Carbon::createFromDate($year, 1, 1)->startOfYear(),
            'end' => Carbon::createFromDate($year, 12, 31)->endOfYear(),
            'label' => (string) $year,
        ];
    }

    /**
     * Build the range for a specific week start date.
     *
     * @return array{start: Carbon, end: Carbon, label: string}
     */
    protected function weekRange(Carbon $weekStart): array
    {
        return [
            'start' => $weekStart->copy()->startOfWeek(),
            'end' => $weekStart->copy()->endOfWeek(),
            'label' => $weekStart->format('M d, Y').' – '.$weekStart->copy()->endOfWeek()->format('M d, Y'),
        ];
    }

    /**
     * Get the list of valid view types.
     *
     * @return array<int, string>
     */
    public static function views(): array
    {
        return [
            self::VIEW_YEARLY,
            self::VIEW_MONTHLY,
            self::VIEW_WEEKLY,
        ];
    }
}
