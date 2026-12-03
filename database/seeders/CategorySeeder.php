<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed the system categories.
     */
    public function run(): void
    {
        $categories = [
            // Income categories
            ['name' => 'Salary', 'type' => 'income', 'color' => '#43a047'],
            ['name' => 'Business', 'type' => 'income', 'color' => '#1e88e5'],
            ['name' => 'Freelance', 'type' => 'income', 'color' => '#7c4dff'],
            ['name' => 'Investment', 'type' => 'income', 'color' => '#26a69a'],
            ['name' => 'Allowance', 'type' => 'income', 'color' => '#fb8c00'],
            ['name' => 'Other Income', 'type' => 'income', 'color' => '#78909c'],

            // Expense categories
            ['name' => 'Food & Dining', 'type' => 'expense', 'color' => '#e53935'],
            ['name' => 'Transportation', 'type' => 'expense', 'color' => '#1e88e5'],
            ['name' => 'Housing & Rent', 'type' => 'expense', 'color' => '#8d6e63'],
            ['name' => 'Utilities', 'type' => 'expense', 'color' => '#fb8c00'],
            ['name' => 'Groceries', 'type' => 'expense', 'color' => '#43a047'],
            ['name' => 'Healthcare', 'type' => 'expense', 'color' => '#e91e63'],
            ['name' => 'Education', 'type' => 'expense', 'color' => '#7c4dff'],
            ['name' => 'Entertainment', 'type' => 'expense', 'color' => '#26a69a'],
            ['name' => 'Shopping', 'type' => 'expense', 'color' => '#5c6bc0'],
            ['name' => 'Savings & Investments', 'type' => 'expense', 'color' => '#00897b'],
            ['name' => 'Other Expense', 'type' => 'expense', 'color' => '#78909c'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['name' => $category['name'], 'type' => $category['type'], 'user_id' => null],
                ['color' => $category['color']],
            );
        }
    }
}
