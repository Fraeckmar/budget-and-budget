<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class BudgetAdviceService
{
    /**
     * Build the advice dataset for a user within a period.
     *
     * @return array<string, mixed>
     */
    public function build(User $user, Request $request): array
    {
        $period = app(PeriodService::class)->resolve($request);
        $start = $period['start'];
        $end = $period['end'];
        $view = $period['view'];
        $focus = $request->input('focus', 'all'); // all | needs | wants | category:{id}

        $periodTransactions = $user->transactions()
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->with('category')
            ->get();

        // Apply category focus filter (only affects reporting, not advice generation).
        $focusedTransactions = $this->applyFocus($periodTransactions, $focus);

        $periodIncome = (float) $focusedTransactions->where('type', Transaction::TYPE_INCOME)->sum('amount');
        $periodExpense = (float) $focusedTransactions->where('type', Transaction::TYPE_EXPENSE)->sum('amount');
        $periodNet = $periodIncome - $periodExpense;

        $savingsRate = $periodIncome > 0 ? round(($periodNet / $periodIncome) * 100, 2) : 0;

        // 50/30/20 rule: 50% needs, 30% wants, 20% savings
        $needsCategories = ['Housing & Rent', 'Utilities', 'Groceries', 'Healthcare', 'Transportation', 'Education'];
        $wantsCategories = ['Food & Dining', 'Entertainment', 'Shopping'];

        $needsSpend = $periodTransactions
            ->where('type', Transaction::TYPE_EXPENSE)
            ->filter(fn ($t) => in_array($t->category?->name, $needsCategories))
            ->sum('amount');

        $wantsSpend = $periodTransactions
            ->where('type', Transaction::TYPE_EXPENSE)
            ->filter(fn ($t) => in_array($t->category?->name, $wantsCategories))
            ->sum('amount');

        $needsTarget = $periodIncome * 0.50;
        $wantsTarget = $periodIncome * 0.30;
        $savingsTarget = $periodIncome * 0.20;

        $needsPercentage = $periodIncome > 0 ? round(($needsSpend / $periodIncome) * 100, 2) : 0;
        $wantsPercentage = $periodIncome > 0 ? round(($wantsSpend / $periodIncome) * 100, 2) : 0;

        // Budget adherence within the selected view + allocation.
        $budgetAdherence = $user->budgets()->where('is_active', true)->get()
            ->map(function ($budget) use ($start, $end, $view) {
                $allocated = $budget->allocatedFor($view, $start->toDateString());
                $usage = $budget->usageInRange($start->toDateString(), $end->toDateString(), $allocated);

                return [
                    'name' => $budget->name,
                    'usage_percentage' => $usage,
                    'status' => $usage >= 100 ? 'exceeded' : ($usage >= $budget->alert_threshold_percentage ? 'warning' : 'on_track'),
                ];
            });

        // Top spending categories.
        $topCategories = $periodTransactions
            ->where('type', Transaction::TYPE_EXPENSE)
            ->groupBy('category_id')
            ->map(function ($items) {
                $first = $items->first();

                return [
                    'name' => $first->category?->name ?? 'Uncategorized',
                    'amount' => round((float) $items->sum('amount'), 2),
                ];
            })
            ->sortByDesc('amount')
            ->take(5)
            ->values()
            ->all();

        $advice = $this->generateAdvice(
            $periodIncome,
            $periodExpense,
            $periodNet,
            $savingsRate,
            $needsPercentage,
            $wantsPercentage,
            $budgetAdherence,
        );

        return [
            'focus' => $focus,
            'summary' => [
                'period_label' => $period['label'],
                'income' => round($periodIncome, 2),
                'expense' => round($periodExpense, 2),
                'net' => round($periodNet, 2),
                'savings_rate' => $savingsRate,
            ],
            'rule_502020' => [
                'needs' => [
                    'spent' => round((float) $needsSpend, 2),
                    'target' => round($needsTarget, 2),
                    'percentage' => $needsPercentage,
                ],
                'wants' => [
                    'spent' => round((float) $wantsSpend, 2),
                    'target' => round($wantsTarget, 2),
                    'percentage' => $wantsPercentage,
                ],
                'savings' => [
                    'target' => round($savingsTarget, 2),
                    'actual' => round(max($periodNet, 0), 2),
                ],
            ],
            'budget_adherence' => $budgetAdherence->values()->all(),
            'top_categories' => $topCategories,
            'advice' => $advice,
        ];
    }

    /**
     * Filter transactions according to the selected focus.
     */
    protected function applyFocus(Collection $transactions, string $focus): Collection
    {
        if ($focus === 'all') {
            return $transactions;
        }

        if ($focus === 'needs' || $focus === 'wants') {
            $names = $focus === 'needs'
                ? ['Housing & Rent', 'Utilities', 'Groceries', 'Healthcare', 'Transportation', 'Education']
                : ['Food & Dining', 'Entertainment', 'Shopping'];

            return $transactions->where('type', Transaction::TYPE_EXPENSE)
                ->filter(fn ($t) => in_array($t->category?->name, $names));
        }

        // category:{id}
        if (str_starts_with($focus, 'category:')) {
            $id = (int) substr($focus, 9);

            return $transactions->filter(fn ($t) => $t->category_id === $id);
        }

        return $transactions;
    }
    protected function generateAdvice(
        float $income,
        float $expense,
        float $net,
        float $savingsRate,
        float $needsPercentage,
        float $wantsPercentage,
        $budgetAdherence,
    ): array {
        $advice = [];

        if ($income <= 0) {
            $advice[] = [
                'type' => 'warning',
                'title' => 'No income recorded this month',
                'message' => 'Add your income transactions so we can provide accurate budgeting advice.',
            ];
        }

        if ($net < 0) {
            $advice[] = [
                'type' => 'danger',
                'title' => 'You are spending more than you earn',
                'message' => 'Your expenses exceed your income by '.number_format(abs($net), 2).'. Review your discretionary spending to close the gap.',
            ];
        } elseif ($savingsRate < 20) {
            $advice[] = [
                'type' => 'warning',
                'title' => 'Savings rate below 20%',
                'message' => 'Your current savings rate is '.$savingsRate.'%. Aim for at least 20% of your income to build a healthy emergency fund.',
            ];
        } else {
            $advice[] = [
                'type' => 'success',
                'title' => 'Healthy savings rate',
                'message' => 'You are saving '.$savingsRate.'% of your income. Keep up the great work!',
            ];
        }

        if ($needsPercentage > 50) {
            $advice[] = [
                'type' => 'warning',
                'title' => 'Needs exceed 50% of income',
                'message' => 'Essential expenses take up '.$needsPercentage.'% of your income. Look for ways to reduce fixed costs like rent, utilities, or groceries.',
            ];
        }

        if ($wantsPercentage > 30) {
            $advice[] = [
                'type' => 'warning',
                'title' => 'Wants exceed 30% of income',
                'message' => 'Discretionary spending is '.$wantsPercentage.'% of your income. Consider cutting back on dining out, entertainment, or shopping.',
            ];
        }

        foreach ($budgetAdherence as $budget) {
            if ($budget['status'] === 'exceeded') {
                $advice[] = [
                    'type' => 'danger',
                    'title' => 'Budget exceeded: '.$budget['name'],
                    'message' => 'You have used '.$budget['usage_percentage'].'% of this budget. Pause spending in this category for the rest of the period.',
                ];
            } elseif ($budget['status'] === 'warning') {
                $advice[] = [
                    'type' => 'warning',
                    'title' => 'Budget nearing limit: '.$budget['name'],
                    'message' => 'You have used '.$budget['usage_percentage'].'% of this budget. Slow down to stay within your limit.',
                ];
            }
        }

        if (empty($advice)) {
            $advice[] = [
                'type' => 'success',
                'title' => 'You are on track',
                'message' => 'Your spending aligns well with your budget. Keep monitoring your transactions daily.',
            ];
        }

        return $advice;
    }
}
