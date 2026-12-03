<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\BudgetAlert;
use App\Models\User;
use App\Notifications\BudgetAlertNotification;
use Illuminate\Support\Facades\Log;

class BudgetAlertService
{
    /**
     * Check all active budgets for alert conditions and send notifications.
     */
    public function checkAll(): void
    {
        $users = User::whereHas('budgets', fn ($q) => $q->where('is_active', true))->get();

        foreach ($users as $user) {
            $this->checkUser($user);
        }
    }

    /**
     * Check a single user's active budgets.
     */
    public function checkUser(User $user): void
    {
        $budgets = $user->budgets()->where('is_active', true)->get();

        foreach ($budgets as $budget) {
            $this->checkBudget($budget);
        }
    }

    /**
     * Check a single budget for alert conditions.
     */
    public function checkBudget(Budget $budget): void
    {
        $spent = $budget->spentInCurrentPeriod();
        $amount = (float) $budget->amount;

        if ($amount <= 0) {
            return;
        }

        $percentage = round(($spent / $amount) * 100, 2);
        $threshold = $budget->alert_threshold_percentage;
        $today = now()->toDateString();
        $period = $budget->currentPeriod();
        $periodStart = $period['start']->toDateString();

        // 1. Threshold reached alert (sent once per budget period)
        if ($percentage >= $threshold && $percentage < 100) {
            $alreadySent = $budget->alerts()
                ->where('alert_type', BudgetAlert::TYPE_THRESHOLD_REACHED)
                ->whereDate('sent_at', '>=', $periodStart)
                ->exists();

            if (! $alreadySent) {
                $this->sendAlert($budget, BudgetAlert::TYPE_THRESHOLD_REACHED, $percentage, $spent);
            }
        }

        // 2. Exceeded alert (sent once per budget period)
        if ($percentage >= 100) {
            $alreadySent = $budget->alerts()
                ->where('alert_type', BudgetAlert::TYPE_EXCEEDED)
                ->whereDate('sent_at', '>=', $periodStart)
                ->exists();

            if (! $alreadySent) {
                $this->sendAlert($budget, BudgetAlert::TYPE_EXCEEDED, $percentage, $spent);
            }
        }

        // 3. Daily reminder while over threshold (once per day per budget)
        if ($percentage >= $threshold) {
            $alreadyReminded = $budget->alerts()
                ->where('alert_type', BudgetAlert::TYPE_DAILY_REMINDER)
                ->whereDate('sent_at', $today)
                ->exists();

            if (! $alreadyReminded) {
                $this->sendAlert($budget, BudgetAlert::TYPE_DAILY_REMINDER, $percentage, $spent);
            }
        }
    }

    /**
     * Send the alert notification and log it.
     */
    protected function sendAlert(Budget $budget, string $alertType, float $percentage, float $spent): void
    {
        try {
            $budget->user->notify(new BudgetAlertNotification($budget, $alertType, $percentage, $spent));

            $budget->alerts()->create([
                'user_id' => $budget->user_id,
                'alert_type' => $alertType,
                'percentage' => $percentage,
                'sent_at' => now()->toDateString(),
            ]);

            Log::info('Budget alert sent', [
                'budget_id' => $budget->id,
                'user_id' => $budget->user_id,
                'alert_type' => $alertType,
                'percentage' => $percentage,
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to send budget alert', [
                'budget_id' => $budget->id,
                'user_id' => $budget->user_id,
                'alert_type' => $alertType,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
