<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BudgetController extends Controller
{
    /**
     * Display a listing of the budgets.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $period = app(\App\Services\PeriodService::class)->resolve($request);
        $view = $period['view'];
        $start = $period['start'];
        $end = $period['end'];

        $budgets = $user->budgets()
                    ->with('category')
            ->withCount('alerts')
            ->orderBy('is_active', 'desc')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function (Budget $budget) use ($view, $start, $end) {
                $allocated = $budget->allocatedFor($view, $start->toDateString());
                $spent = $budget->spentInRange($start->toDateString(), $end->toDateString());
                $usage = $budget->usageInRange($start->toDateString(), $end->toDateString(), $allocated);

                return [
                    'id' => $budget->id,
                    'name' => $budget->name,
                    'period_type' => $budget->period_type,
                            'category_id' => $budget->category_id,
                            'category' => $budget->category ? [
                                'id' => $budget->category->id,
                                'name' => $budget->category->name,
                                'color' => $budget->category->color,
                            ] : null,
                    'amount' => $budget->amount,
                    'allocated' => $allocated,
                    'alert_threshold_percentage' => $budget->alert_threshold_percentage,
                    'start_date' => $budget->start_date->toDateString(),
                    'end_date' => $budget->end_date?->toDateString(),
                    'is_active' => $budget->is_active,
                    'spent' => $spent,
                    'usage_percentage' => $usage,
                    'period_start' => $start->toDateString(),
                    'period_end' => $end->toDateString(),
                ];
            });

                $expenseCategories = Category::availableFor($user->id)
                    ->where('type', 'expense')
                    ->orderBy('name')
                    ->get();

                return Inertia::render('budgets/BudgetsPage', [
                    'budgets' => $budgets,
                    'expense_categories' => $expenseCategories,
                    'view' => $view,
                ]);

        return Inertia::render('budgets/BudgetsPage', [
            'budgets' => $budgets,
            'view' => $view,
        ]);
    }

    /**
     * Store a newly created budget.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
                    'category_id' => ['required', 'exists:categories,id'],
            'period_type' => ['required', Rule::in(Budget::periodTypes())],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'alert_threshold_percentage' => ['required', 'integer', 'min:1', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_active' => ['boolean'],
        ]);

                $category = $this->expenseCategory($request, $validated['category_id']);

        $request->user()->budgets()->create([
            'name' => $validated['name'],
                    'category_id' => $category->id,
            'period_type' => $validated['period_type'],
            'amount' => $validated['amount'],
            'alert_threshold_percentage' => $validated['alert_threshold_percentage'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return back()->with('success', 'Budget created successfully.');
    }

    /**
     * Update the specified budget.
     */
    public function update(Request $request, Budget $budget): RedirectResponse
    {
        $this->authorize('update', $budget);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
                    'category_id' => ['required', 'exists:categories,id'],
            'period_type' => ['required', Rule::in(Budget::periodTypes())],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'alert_threshold_percentage' => ['required', 'integer', 'min:1', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_active' => ['boolean'],
        ]);

                $category = $this->expenseCategory($request, $validated['category_id']);

        $budget->update([
            'name' => $validated['name'],
                    'category_id' => $category->id,
            'period_type' => $validated['period_type'],
            'amount' => $validated['amount'],
            'alert_threshold_percentage' => $validated['alert_threshold_percentage'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return back()->with('success', 'Budget updated successfully.');
    }

    /**
     * Remove the specified budget.
     */
    public function destroy(Budget $budget): RedirectResponse
    {
        $this->authorize('delete', $budget);

        $budget->delete();

        return back()->with('success', 'Budget deleted successfully.');
    }

            /**
             * Resolve an expense category that belongs to the user or is a system category.
             */
            protected function expenseCategory(Request $request, int $categoryId): Category
            {
                return Category::availableFor($request->user()->id)
                    ->where('type', 'expense')
                    ->findOrFail($categoryId);
            }
}
