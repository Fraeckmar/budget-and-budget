<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_budgets_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/budgets');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('budgets/BudgetsPage'));
    }

    public function test_user_can_create_budget(): void
    {
        $user = User::factory()->create();
            $category = Category::factory()->create(['user_id' => null, 'type' => 'expense']);

        $response = $this->actingAs($user)->post('/budgets', [
            'name' => 'Monthly Food Budget',
                'category_id' => $category->id,
            'period_type' => 'monthly',
            'amount' => 10000,
            'alert_threshold_percentage' => 75,
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => null,
            'is_active' => true,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('budgets', [
            'user_id' => $user->id,
            'name' => 'Monthly Food Budget',
                'category_id' => $category->id,
            'period_type' => 'monthly',
            'amount' => 10000,
        ]);
    }

    public function test_user_can_update_budget(): void
    {
        $user = User::factory()->create();
        $budget = Budget::factory()->create([
            'user_id' => $user->id,
            'amount' => 5000,
        ]);
            $category = Category::factory()->create(['user_id' => null, 'type' => 'expense']);

        $response = $this->actingAs($user)->put("/budgets/{$budget->id}", [
            'name' => 'Updated Budget',
                'category_id' => $category->id,
            'period_type' => 'weekly',
            'amount' => 8000,
            'alert_threshold_percentage' => 80,
            'start_date' => now()->startOfWeek()->toDateString(),
            'end_date' => null,
            'is_active' => true,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('budgets', [
            'id' => $budget->id,
            'name' => 'Updated Budget',
                'category_id' => $category->id,
            'period_type' => 'weekly',
            'amount' => 8000,
        ]);
    }

    public function test_user_can_delete_budget(): void
    {
        $user = User::factory()->create();
        $budget = Budget::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->delete("/budgets/{$budget->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('budgets', ['id' => $budget->id]);
    }

    public function test_user_cannot_update_another_users_budget(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
            $category = Category::factory()->create(['user_id' => null, 'type' => 'expense']);
        $budget = Budget::factory()->create(['user_id' => $owner->id]);

        $response = $this->actingAs($other)->put("/budgets/{$budget->id}", [
            'name' => 'Hacked',
                'category_id' => $category->id,
            'period_type' => 'monthly',
            'amount' => 100,
            'alert_threshold_percentage' => 75,
            'start_date' => now()->toDateString(),
            'end_date' => null,
            'is_active' => true,
        ]);

        $response->assertForbidden();
    }

    public function test_budget_usage_percentage_is_calculated_correctly(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['user_id' => null, 'type' => 'expense']);

        $budget = Budget::factory()->create([
            'user_id' => $user->id,
                'category_id' => $category->id,
            'period_type' => 'monthly',
            'amount' => 10000,
        ]);

        Transaction::factory()->expense()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => 2500,
            'transaction_date' => now()->toDateString(),
        ]);

        $this->assertEquals(25.0, $budget->fresh()->usagePercentage());
    }

        public function test_budget_usage_only_counts_transactions_in_its_category(): void
        {
            $user = User::factory()->create();
            $foodCategory = Category::factory()->create(['user_id' => null, 'type' => 'expense']);
            $transportCategory = Category::factory()->create(['user_id' => null, 'type' => 'expense']);

            $budget = Budget::factory()->create([
                'user_id' => $user->id,
                'category_id' => $foodCategory->id,
                'period_type' => 'monthly',
                'amount' => 10000,
            ]);

            Transaction::factory()->expense()->create([
                'user_id' => $user->id,
                'category_id' => $foodCategory->id,
                'amount' => 2500,
                'transaction_date' => now()->toDateString(),
            ]);

            // A Transportation expense must not count against the Food budget.
            Transaction::factory()->expense()->create([
                'user_id' => $user->id,
                'category_id' => $transportCategory->id,
                'amount' => 9000,
                'transaction_date' => now()->toDateString(),
            ]);

            $this->assertEquals(25.0, $budget->fresh()->usagePercentage());
        }
}
