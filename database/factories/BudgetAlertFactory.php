<?php

namespace Database\Factories;

use App\Models\Budget;
use App\Models\BudgetAlert;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BudgetAlert>
 */
class BudgetAlertFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'budget_id' => Budget::factory(),
            'alert_type' => fake()->randomElement([
                BudgetAlert::TYPE_THRESHOLD_REACHED,
                BudgetAlert::TYPE_EXCEEDED,
                BudgetAlert::TYPE_DAILY_REMINDER,
            ]),
            'percentage' => fake()->randomFloat(2, 50, 150),
            'sent_at' => now()->toDateString(),
        ];
    }
}
