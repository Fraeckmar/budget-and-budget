<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'category_id', 'name', 'period_type', 'amount', 'alert_threshold_percentage', 'start_date', 'end_date', 'is_active'])]
class Budget extends Model
{
    /** @use HasFactory<\Database\Factories\BudgetFactory> */
    use HasFactory;

    public const PERIOD_DAILY = 'daily';

    public const PERIOD_WEEKLY = 'weekly';

    public const PERIOD_MONTHLY = 'monthly';

    public const PERIOD_YEARLY = 'yearly';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'alert_threshold_percentage' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the user that owns the budget.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

        /**
         * Get the category this budget tracks.
         */
        public function category(): BelongsTo
        {
            return $this->belongsTo(Category::class);
        }

    /**
     * Get the alerts for the budget.
     */
    public function alerts(): HasMany
    {
        return $this->hasMany(BudgetAlert::class);
    }

    /**
     * Get the valid period types.
     *
     * @return array<int, string>
     */
    public static function periodTypes(): array
    {
        return [
            self::PERIOD_DAILY,
            self::PERIOD_WEEKLY,
            self::PERIOD_MONTHLY,
            self::PERIOD_YEARLY,
        ];
    }

    /**
     * Determine the current period start and end dates for this budget.
     *
     * @return array{start: \Carbon\CarbonInterface, end: \Carbon\CarbonInterface}
     */
    public function currentPeriod(): array
    {
        $now = now();

        return match ($this->period_type) {
            self::PERIOD_DAILY => [
                'start' => $now->copy()->startOfDay(),
                'end' => $now->copy()->endOfDay(),
            ],
            self::PERIOD_WEEKLY => [
                'start' => $now->copy()->startOfWeek(),
                'end' => $now->copy()->endOfWeek(),
            ],
            self::PERIOD_MONTHLY => [
                'start' => $now->copy()->startOfMonth(),
                'end' => $now->copy()->endOfMonth(),
            ],
            self::PERIOD_YEARLY => [
                'start' => $now->copy()->startOfYear(),
                'end' => $now->copy()->endOfYear(),
            ],
        };
    }

    /**
         * Get the total spent in the current period for the budget's category.
     */
    public function spentInCurrentPeriod(): float
    {
        $period = $this->currentPeriod();

            return $this->spentInRange($period['start']->toDateString(), $period['end']->toDateString());
    }

    /**
     * Get the percentage of the budget used in the current period.
     */
    public function usagePercentage(): float
    {
        $amount = (float) $this->amount;

        if ($amount <= 0) {
            return 0.0;
        }

        return round(($this->spentInCurrentPeriod() / $amount) * 100, 2);
    }

    /**
         * Get the total expense spent within a date range for the budget's category.
     */
    public function spentInRange(string $start, string $end): float
    {
        return (float) $this->user->transactions()
            ->where('type', 'expense')
                ->where('category_id', $this->category_id)
            ->whereBetween('transaction_date', [$start, $end])
            ->sum('amount');
    }

    /**
     * Determine the allocated budget amount for a given view/date.
     *
     * A yearly budget is the primary allocation. When viewing a monthly or
     * weekly slice, the yearly amount is split proportionally.
     *
     * @param  string  $view  yearly|monthly|weekly
     * @param  string  $date  the anchor date (Y-m-d)
     */
    public function allocatedFor(string $view, ?string $date = null): float
    {
        $amount = (float) $this->amount;
        $date = $date ? now()->parse($date) : now();

        // If the budget itself is set to the matching granularity, use it directly.
        if ($view === self::PERIOD_YEARLY || $this->period_type === self::PERIOD_YEARLY) {
            if ($view === self::PERIOD_YEARLY) {
                return $amount;
            }

            // Yearly budget split into monthly or weekly slices.
            if ($view === self::PERIOD_MONTHLY) {
                return round($amount / 12, 2);
            }

            return round($amount / 52, 2);
        }

        // Fall back to the budget's own period amount.
        return $amount;
    }

    /**
     * Get the usage percentage within a given date range, optionally against an allocation.
     */
    public function usageInRange(string $start, string $end, ?float $allocated = null): float
    {
        $budget = $allocated ?? (float) $this->amount;

        if ($budget <= 0) {
            return 0.0;
        }

        return round(($this->spentInRange($start, $end) / $budget) * 100, 2);
    }
}
