<?php

namespace Database\Seeders;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    /**
     * Seed sample transactions and budgets for the demo user.
     */
    public function run(): void
    {
        $user = User::where('email', 'juandelacruz@gmail.com')->first();

        if (! $user) {
            $this->command->warn('Demo user not found. Run UserSeeder first.');

            return;
        }

        $incomeCategories = Category::where('user_id', null)->where('type', 'income')->pluck('id', 'name');
        $expenseCategories = Category::where('user_id', null)->where('type', 'expense')->pluck('id', 'name');

        // Sample income transactions for the current month
        $incomes = [
            ['Salary', 25000, 1],
            ['Freelance', 5000, 5],
            ['Business', 3000, 12],
            ['Allowance', 2000, 18],
            ['Salary', 25000, 28],
        ];

        foreach ($incomes as [$category, $amount, $day]) {
            Transaction::create([
                'user_id' => $user->id,
                'category_id' => $incomeCategories[$category],
                'type' => 'income',
                'amount' => $amount,
                'description' => $category.' payment',
                'transaction_date' => now()->startOfMonth()->addDays($day - 1)->toDateString(),
            ]);
        }

        // Sample expense transactions for the current month
        $expenses = [
            ['Food & Dining', 350, 1, 'Breakfast'],
            ['Transportation', 120, 1, 'Jeepney fare'],
            ['Groceries', 2500, 2, 'Weekly groceries'],
            ['Food & Dining', 450, 3, 'Lunch with friends'],
            ['Utilities', 1800, 4, 'Electric bill'],
            ['Transportation', 150, 5, 'Gas'],
            ['Food & Dining', 300, 6, 'Dinner'],
            ['Shopping', 1200, 8, 'New shoes'],
            ['Groceries', 2200, 9, 'Weekly groceries'],
            ['Entertainment', 500, 10, 'Movie night'],
            ['Food & Dining', 400, 12, 'Restaurant'],
            ['Transportation', 130, 13, 'Grab ride'],
            ['Healthcare', 800, 15, 'Pharmacy'],
            ['Food & Dining', 350, 16, 'Fast food'],
            ['Groceries', 2800, 16, 'Weekly groceries'],
            ['Utilities', 950, 18, 'Water bill'],
            ['Food & Dining', 500, 20, 'Birthday dinner'],
            ['Transportation', 140, 21, 'Gas'],
            ['Shopping', 900, 22, 'Clothes'],
            ['Food & Dining', 320, 24, 'Snacks'],
            ['Groceries', 2000, 25, 'Weekly groceries'],
            ['Entertainment', 350, 26, 'Concert ticket'],
            ['Food & Dining', 450, 27, 'Dinner out'],
            ['Transportation', 110, 28, 'Jeepney fare'],
        ];

        foreach ($expenses as [$category, $amount, $day, $description]) {
            Transaction::create([
                'user_id' => $user->id,
                'category_id' => $expenseCategories[$category],
                'type' => 'expense',
                'amount' => $amount,
                'description' => $description,
                'transaction_date' => now()->startOfMonth()->addDays($day - 1)->toDateString(),
            ]);
        }

        // Sample budgets, each linked to one expense category
        $budgets = [
                    ['Monthly Food Budget', 'Food & Dining', 'monthly', 10000, 75],
                    ['Transportation Budget', 'Transportation', 'monthly', 3000, 80],
                    ['Weekly Groceries', 'Groceries', 'weekly', 2500, 70],
        ];

                foreach ($budgets as [$name, $categoryName, $period, $amount, $threshold]) {
                    $categoryId = $expenseCategories[$categoryName] ?? null;

                    if (! $categoryId) {
                        $this->command->warn("Budget category '{$categoryName}' not found. Skipping budget '{$name}'.");

                        continue;
                    }

            Budget::create([
                'user_id' => $user->id,
                        'category_id' => $categoryId,
                'name' => $name,
                'period_type' => $period,
                'amount' => $amount,
                'alert_threshold_percentage' => $threshold,
                'start_date' => now()->startOfMonth()->toDateString(),
                'end_date' => null,
                'is_active' => true,
            ]);
        }

        $this->command->info('Demo data seeded successfully.');
    }
}
