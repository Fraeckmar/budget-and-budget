<?php

namespace Database\Factories;

use App\Models\Budget;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Budget>
 */
class BudgetFactory extends Factory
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
                    'category_id' => \App\Models\Category::factory()->create(['user_id' => null, 'type' => 'expense'])->id,
            'name' => fake()->words(2, true),
            'period_type' => fake()->randomElement(Budget::periodTypes()),
            'amount' => fake()->randomFloat(2, 1000, 100000),
            'alert_threshold_percentage' => 75,
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => null,
            'is_active' => true,
        ];
    }
}
