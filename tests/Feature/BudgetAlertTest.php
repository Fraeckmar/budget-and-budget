<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\BudgetAlert;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\BudgetAlertNotification;
use App\Services\BudgetAlertService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BudgetAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_threshold_reached_alert_is_sent(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $category = Category::factory()->create(['user_id' => null, 'type' => 'expense']);

        $budget = Budget::factory()->create([
            'user_id' => $user->id,
                    'category_id' => $category->id,
            'period_type' => 'monthly',
            'amount' => 10000,
            'alert_threshold_percentage' => 75,
        ]);

        // Spend 80% of the budget
        Transaction::factory()->expense()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => 8000,
            'transaction_date' => now()->toDateString(),
        ]);

        app(BudgetAlertService::class)->checkBudget($budget);

        Notification::assertSentTo(
            $user,
            BudgetAlertNotification::class,
            fn ($notification) => $notification->alertType === BudgetAlert::TYPE_THRESHOLD_REACHED
        );

        $this->assertDatabaseHas('budget_alerts', [
            'budget_id' => $budget->id,
            'alert_type' => BudgetAlert::TYPE_THRESHOLD_REACHED,
        ]);
    }

    public function test_exceeded_alert_is_sent(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $category = Category::factory()->create(['user_id' => null, 'type' => 'expense']);

        $budget = Budget::factory()->create([
            'user_id' => $user->id,
                    'category_id' => $category->id,
            'period_type' => 'monthly',
            'amount' => 10000,
            'alert_threshold_percentage' => 75,
        ]);

        // Spend 120% of the budget
        Transaction::factory()->expense()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => 12000,
            'transaction_date' => now()->toDateString(),
        ]);

        app(BudgetAlertService::class)->checkBudget($budget);

        Notification::assertSentTo(
            $user,
            BudgetAlertNotification::class,
            fn ($notification) => $notification->alertType === BudgetAlert::TYPE_EXCEEDED
        );

        $this->assertDatabaseHas('budget_alerts', [
            'budget_id' => $budget->id,
            'alert_type' => BudgetAlert::TYPE_EXCEEDED,
        ]);
    }

    public function test_daily_reminder_is_sent_when_over_threshold(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $category = Category::factory()->create(['user_id' => null, 'type' => 'expense']);

        $budget = Budget::factory()->create([
            'user_id' => $user->id,
                    'category_id' => $category->id,
            'period_type' => 'monthly',
            'amount' => 10000,
            'alert_threshold_percentage' => 75,
        ]);

        // Spend 80% of the budget (over threshold but not exceeded)
        Transaction::factory()->expense()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => 8000,
            'transaction_date' => now()->toDateString(),
        ]);

        app(BudgetAlertService::class)->checkBudget($budget);

        Notification::assertSentTo(
            $user,
            BudgetAlertNotification::class,
            fn ($notification) => $notification->alertType === BudgetAlert::TYPE_DAILY_REMINDER
        );
    }

    public function test_threshold_alert_is_not_sent_twice_in_same_period(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $category = Category::factory()->create(['user_id' => null, 'type' => 'expense']);

        $budget = Budget::factory()->create([
            'user_id' => $user->id,
                    'category_id' => $category->id,
            'period_type' => 'monthly',
            'amount' => 10000,
            'alert_threshold_percentage' => 75,
        ]);

        Transaction::factory()->expense()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => 8000,
            'transaction_date' => now()->toDateString(),
        ]);

        $service = app(BudgetAlertService::class);

        $service->checkBudget($budget);
        $service->checkBudget($budget);

        Notification::assertSentToTimes($user, BudgetAlertNotification::class, 2); // threshold + daily reminder
        $this->assertDatabaseCount('budget_alerts', 2);
    }

    public function test_no_alert_when_below_threshold(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $category = Category::factory()->create(['user_id' => null, 'type' => 'expense']);

        $budget = Budget::factory()->create([
            'user_id' => $user->id,
                    'category_id' => $category->id,
            'period_type' => 'monthly',
            'amount' => 10000,
            'alert_threshold_percentage' => 75,
        ]);

        // Spend only 50% of the budget
        Transaction::factory()->expense()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => 5000,
            'transaction_date' => now()->toDateString(),
        ]);

        app(BudgetAlertService::class)->checkBudget($budget);

        Notification::assertNothingSent();
        $this->assertDatabaseCount('budget_alerts', 0);
    }

    public function test_check_all_checks_all_users(): void
    {
        Notification::fake();

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $category = Category::factory()->create(['user_id' => null, 'type' => 'expense']);

        $budget1 = Budget::factory()->create([
            'user_id' => $user1->id,
                    'category_id' => $category->id,
            'period_type' => 'monthly',
            'amount' => 10000,
            'alert_threshold_percentage' => 75,
        ]);

        $budget2 = Budget::factory()->create([
            'user_id' => $user2->id,
                    'category_id' => $category->id,
            'period_type' => 'monthly',
            'amount' => 10000,
            'alert_threshold_percentage' => 75,
        ]);

        Transaction::factory()->expense()->create([
            'user_id' => $user1->id,
            'category_id' => $category->id,
            'amount' => 8000,
            'transaction_date' => now()->toDateString(),
        ]);

        Transaction::factory()->expense()->create([
            'user_id' => $user2->id,
            'category_id' => $category->id,
            'amount' => 12000,
            'transaction_date' => now()->toDateString(),
        ]);

        app(BudgetAlertService::class)->checkAll();

        Notification::assertSentTo($user1, BudgetAlertNotification::class);
        Notification::assertSentTo($user2, BudgetAlertNotification::class);
    }
}
