<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardService
{
    /**
     * Build the full dashboard dataset for a user within a period.
     *
     * @return array<string, mixed>
     */
    public function build(User $user, Request $request): array
    {
        $period = app(PeriodService::class)->resolve($request);
        $granularity = $request->input('granularity', 'auto');
        $start = $period['start'];
        $end = $period['end'];

        $periodTransactions = $user->transactions()
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->with('category')
            ->get();

        $periodIncome = $periodTransactions->where('type', Transaction::TYPE_INCOME)->sum('amount');
        $periodExpense = $periodTransactions->where('type', Transaction::TYPE_EXPENSE)->sum('amount');

        $allTransactions = $user->transactions()
            ->with('category')
            ->orderBy('transaction_date')
            ->get();

        $totalIncome = $allTransactions->where('type', Transaction::TYPE_INCOME)->sum('amount');
        $totalExpense = $allTransactions->where('type', Transaction::TYPE_EXPENSE)->sum('amount');

        return [
            'summary' => [
                'period_label' => $period['label'],
                'period_income' => round((float) $periodIncome, 2),
                'period_expense' => round((float) $periodExpense, 2),
                'period_net' => round((float) $periodIncome - (float) $periodExpense, 2),
                'total_income' => round((float) $totalIncome, 2),
                'total_expense' => round((float) $totalExpense, 2),
                'total_net' => round((float) $totalIncome - (float) $totalExpense, 2),
            ],
            'granularity' => $granularity,
            'spending_by_category' => $this->spendingByCategory($periodTransactions),
            'daily_trend' => $this->trend($user, $start, $end, $granularity, $period['view']),
            'budget_status' => $this->budgetStatus($user, $start, $end, $period['view']),
            'recent_transactions' => $user->transactions()
                ->with('category')
                ->orderByDesc('transaction_date')
                ->limit(8)
                ->get()
                ->map(fn (Transaction $t) => [
                    'id' => $t->id,
                    'type' => $t->type,
                    'amount' => $t->amount,
                    'description' => $t->description,
                    'transaction_date' => $t->transaction_date->toDateString(),
                    'category' => $t->category ? [
                        'name' => $t->category->name,
                        'color' => $t->category->color,
                    ] : null,
                ]),
        ];
    }

    /**
     * Aggregate spending by category for the given transactions.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function spendingByCategory(Collection $transactions): array
    {
        return $transactions
            ->where('type', Transaction::TYPE_EXPENSE)
            ->groupBy('category_id')
            ->map(function (Collection $items) {
                $first = $items->first();

                return [
                    'category' => $first->category?->name ?? 'Uncategorized',
                    'color' => $first->category?->color ?? '#78909c',
                    'amount' => round((float) $items->sum('amount'), 2),
                ];
            })
            ->values()
            ->sortByDesc('amount')
            ->values()
            ->all();
    }

    /**
     * Build an income/expense trend over the period.
     *
     * Buckets adapt to the selected granularity:
     * daily for months/weeks, weekly or monthly for a year.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function trend(User $user, CarbonInterface $start, CarbonInterface $end, string $granularity, string $view): array
    {
        $rows = $user->transactions()
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('transaction_date, type, SUM(amount) as total')
            ->groupBy('transaction_date', 'type')
            ->get();

        $totals = [];
        foreach ($rows as $row) {
            $date = now()->parse($row->transaction_date);
            $totals[$date->toDateString()][$row->type] = (float) $row->total;
        }

        $step = match (true) {
            $granularity === 'monthly' => 'monthly',
            $granularity === 'weekly' => 'weekly',
            $granularity === 'daily' => 'daily',
            $view === PeriodService::VIEW_YEARLY => 'monthly',
            default => 'daily',
        };

        $trend = [];
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            $key = match ($step) {
                'monthly' => $cursor->copy()->startOfMonth()->toDateString(),
                'weekly' => $cursor->copy()->startOfWeek()->toDateString(),
                default => $cursor->toDateString(),
            };

            $label = match ($step) {
                'monthly' => $cursor->format('M Y'),
                'weekly' => $cursor->copy()->startOfWeek()->format('M d'),
                default => $cursor->format('M d'),
            };

            $income = 0.0;
            $expense = 0.0;

            if (! isset($trend[$key])) {
                // Aggregate over the bucket range.
                foreach ($totals as $date => $byType) {
                    $bucketStart = match ($step) {
                        'monthly' => now()->parse($date)->copy()->startOfMonth()->toDateString(),
                        'weekly' => now()->parse($date)->copy()->startOfWeek()->toDateString(),
                        default => $date,
                    };

                    if ($bucketStart === $key) {
                        $income += $byType[Transaction::TYPE_INCOME] ?? 0;
                        $expense += $byType[Transaction::TYPE_EXPENSE] ?? 0;
                    }
                }

                $trend[$key] = [
                    'date' => $label === $key ? $cursor->toDateString() : $key,
                    'label' => $label,
                    'income' => round($income, 2),
                    'expense' => round($expense, 2),
                ];
            }

            $cursor = match ($step) {
                'monthly' => $cursor->copy()->addMonth()->startOfMonth(),
                'weekly' => $cursor->copy()->addWeek()->startOfWeek(),
                default => $cursor->copy()->addDay(),
            };
        }

        return array_values($trend);
    }

    /**
     * Build budget status within the period, applying yearly→monthly/weekly allocation.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function budgetStatus(User $user, CarbonInterface $start, CarbonInterface $end, string $view): array
    {
        return $user->budgets()
            ->where('is_active', true)
            ->get()
            ->map(function (Budget $budget) use ($start, $end, $view) {
                $allocated = $budget->allocatedFor($view, $start->toDateString());
                $spent = $budget->spentInRange($start->toDateString(), $end->toDateString());

                return [
                    'id' => $budget->id,
                    'name' => $budget->name,
                    'period_type' => $budget->period_type,
                    'amount' => $budget->amount,
                    'allocated' => $allocated,
                    'spent' => $spent,
                    'usage_percentage' => $budget->usageInRange($start->toDateString(), $end->toDateString(), $allocated),
                    'alert_threshold_percentage' => $budget->alert_threshold_percentage,
                    'period_start' => $start->toDateString(),
                    'period_end' => $end->toDateString(),
                ];
            })
            ->all();
    }
}
