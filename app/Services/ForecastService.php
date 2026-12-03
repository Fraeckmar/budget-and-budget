<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;

class ForecastService
{
    /**
     * Build the forecast dataset for a user within a period.
     *
     * @return array<string, mixed>
     */
    public function build(User $user, Request $request): array
    {
        $period = app(PeriodService::class)->resolve($request);
        $now = now();
        $start = $period['start'];
        $end = $period['end'];
        $view = $period['view'];

        $periodTransactions = $user->transactions()
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->get();

        $periodIncome = $periodTransactions->where('type', Transaction::TYPE_INCOME)->sum('amount');
        $periodExpense = $periodTransactions->where('type', Transaction::TYPE_EXPENSE)->sum('amount');

        // Determine how far into the period we are (for proration).
        if ($view === PeriodService::VIEW_YEARLY) {
            $periodElapsedDays = max($now->dayOfYear, 1);
            $periodTotalDays = $now->copy()->endOfYear()->dayOfYear;
        } else {
            $periodTotalDays = (int) $start->diffInDays($end->copy()->startOfDay()) + 1;
            $periodElapsedDays = max(min((int) round($start->diffInDays($now)) + 1, $periodTotalDays), 1);
        }

        $daysRemaining = max($periodTotalDays - $periodElapsedDays, 0);
        $elapsedFraction = $periodTotalDays > 0 ? ($periodElapsedDays / $periodTotalDays) : 1;

        // Prorated end-of-period projection (honest for partial data).
        $projectedIncome = $elapsedFraction > 0 ? round($periodIncome / $elapsedFraction, 2) : $periodIncome;
        $projectedExpense = $elapsedFraction > 0 ? round($periodExpense / $elapsedFraction, 2) : $periodExpense;
        $projectedNet = round($projectedIncome - $projectedExpense, 2);

        // Average daily figures for the selected view.
        $avgDailyIncome = $periodElapsedDays > 0 ? round($periodIncome / $periodElapsedDays, 2) : 0;
        $avgDailyExpense = $periodElapsedDays > 0 ? round($periodExpense / $periodElapsedDays, 2) : 0;

        // Comparison against the previous equivalent period.
        $previous = $period['previous'];
        $prevTransactions = $user->transactions()
            ->whereBetween('transaction_date', [$previous['start']->toDateString(), $previous['end']->toDateString()])
            ->get();

        $prevIncome = $prevTransactions->where('type', Transaction::TYPE_INCOME)->sum('amount');
        $prevExpense = $prevTransactions->where('type', Transaction::TYPE_EXPENSE)->sum('amount');

        // For yearly comparison, compare the same elapsed YTD window (apples-to-apples).
        if ($view === PeriodService::VIEW_YEARLY) {
            $prevYtdTransactions = $user->transactions()
                ->whereBetween('transaction_date', [$previous['start']->toDateString(), $now->toDateString()])
                ->get();

            $prevIncome = $prevYtdTransactions->where('type', Transaction::TYPE_INCOME)->sum('amount');
            $prevExpense = $prevYtdTransactions->where('type', Transaction::TYPE_EXPENSE)->sum('amount');
        }

        $incomeChange = $this->percentageChange((float) $prevIncome, (float) $periodIncome);
        $expenseChange = $this->percentageChange((float) $prevExpense, (float) $periodExpense);

        // Budget projections against allocated amounts for the view.
        $budgetProjections = $user->budgets()
            ->where('is_active', true)
            ->get()
            ->map(function (Budget $budget) use ($period, $view, $start, $avgDailyExpense, $daysRemaining) {
                $allocated = $budget->allocatedFor($view, $start->toDateString());
                $spent = $budget->spentInRange($start->toDateString(), $period['end']->toDateString());
                $projectedSpent = $spent + ($avgDailyExpense * $daysRemaining);
                $projectedPercentage = $allocated > 0 ? round(($projectedSpent / $allocated) * 100, 2) : 0;

                return [
                    'id' => $budget->id,
                    'name' => $budget->name,
                    'period_type' => $budget->period_type,
                    'amount' => $budget->amount,
                    'allocated' => $allocated,
                    'spent' => round($spent, 2),
                    'projected' => round($projectedSpent, 2),
                    'projected_percentage' => $projectedPercentage,
                    'at_risk' => $projectedPercentage >= 100,
                ];
            })
            ->all();

        return [
            'current' => [
                'period_label' => $period['label'],
                'view' => $view,
                'days_elapsed' => $periodElapsedDays,
                'days_in_period' => $periodTotalDays,
                'days_remaining' => $daysRemaining,
                'income' => round((float) $periodIncome, 2),
                'expense' => round((float) $periodExpense, 2),
                'avg_daily_income' => $avgDailyIncome,
                'avg_daily_expense' => $avgDailyExpense,
            ],
            'projection' => [
                'projected_income' => $projectedIncome,
                'projected_expense' => $projectedExpense,
                'projected_net' => $projectedNet,
                'elapsed_fraction' => round($elapsedFraction, 4),
            ],
            'comparison' => [
                'previous_label' => $previous['label'],
                'previous_income' => round((float) $prevIncome, 2),
                'previous_expense' => round((float) $prevExpense, 2),
                'income_change_percentage' => $incomeChange,
                'expense_change_percentage' => $expenseChange,
            ],
            'budget_projections' => $budgetProjections,
            'projection_curve' => $this->projectionCurve($user, $start, $end, $view),
        ];
    }

    /**
     * Calculate the percentage change between two values.
     */
    protected function percentageChange(float $previous, float $current): ?float
    {
        if ($previous == 0) {
            return $current == 0 ? 0.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 2);
    }

    /**
     * Build a projection curve over the period.
     *
     * For monthly/weekly views we produce daily points.
     * For yearly views we produce monthly points.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function projectionCurve(User $user, CarbonInterface $start, CarbonInterface $end, string $view): array
    {
        $series = [];

        if ($view === PeriodService::VIEW_YEARLY) {
            $cursor = $start->copy()->startOfMonth();
            while ($cursor->lte($end) && $cursor->year === $start->year) {
                $monthStart = $cursor->copy()->startOfMonth();
                $monthEnd = $cursor->copy()->endOfMonth();

                $income = (float) $user->transactions()
                    ->where('type', Transaction::TYPE_INCOME)
                    ->whereBetween('transaction_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                    ->sum('amount');

                $expense = (float) $user->transactions()
                    ->where('type', Transaction::TYPE_EXPENSE)
                    ->whereBetween('transaction_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                    ->sum('amount');

                $series[] = [
                    'date' => $cursor->format('M Y'),
                    'income' => $income,
                    'expense' => $expense,
                ];

                $cursor->addMonth();
            }

            return $series;
        }

        // Daily points for monthly/weekly views.
        $cursor = $start->copy();
        $periodTotalDays = (int) $start->diffInDays($end->copy()->startOfDay()) + 1;
        $daysElapsed = max(min((int) round($start->diffInDays(now())) + 1, $periodTotalDays), 1);
        $periodIncome = (float) $user->transactions()
            ->where('type', Transaction::TYPE_INCOME)
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->sum('amount');
        $periodExpense = (float) $user->transactions()
            ->where('type', Transaction::TYPE_EXPENSE)
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->sum('amount');
        $avgDailyIncome = $periodIncome / $daysElapsed;
        $avgDailyExpense = $periodExpense / $daysElapsed;

        $cumulativeIncome = 0.0;
        $cumulativeExpense = 0.0;
        $today = now();

        while ($cursor->lte($end)) {
            $date = $cursor->toDateString();
            $dayIncome = $cursor->lte($today)
                ? (float) $user->transactions()->where('type', Transaction::TYPE_INCOME)->whereDate('transaction_date', $date)->sum('amount')
                : max($avgDailyIncome, 0);
            $dayExpense = $cursor->lte($today)
                ? (float) $user->transactions()->where('type', Transaction::TYPE_EXPENSE)->whereDate('transaction_date', $date)->sum('amount')
                : max($avgDailyExpense, 0);

            $cumulativeIncome += $dayIncome;
            $cumulativeExpense += $dayExpense;

            $series[] = [
                'date' => $cursor->format('M d'),
                'income' => round($cumulativeIncome, 2),
                'expense' => round($cumulativeExpense, 2),
            ];

            $cursor->addDay();
        }

        return $series;
    }
}
