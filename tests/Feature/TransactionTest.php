<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_transactions_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/transactions');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('transactions/TransactionsPage'));
    }

    public function test_user_can_create_transaction(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create([
            'user_id' => null,
            'type' => 'expense',
        ]);

        $response = $this->actingAs($user)->post('/transactions', [
            'type' => 'expense',
            'amount' => 1500.50,
            'category_id' => $category->id,
            'description' => 'Lunch with friends',
            'transaction_date' => now()->toDateString(),
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'type' => 'expense',
            'amount' => 1500.50,
            'category_id' => $category->id,
            'description' => 'Lunch with friends',
        ]);
    }

    public function test_user_can_update_transaction(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['user_id' => null, 'type' => 'expense']);
        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'type' => 'expense',
            'amount' => 1000,
        ]);

        $response = $this->actingAs($user)->put("/transactions/{$transaction->id}", [
            'type' => 'expense',
            'amount' => 2000,
            'category_id' => $category->id,
            'description' => 'Updated description',
            'transaction_date' => now()->toDateString(),
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'amount' => 2000,
            'description' => 'Updated description',
        ]);
    }

    public function test_user_can_delete_transaction(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['user_id' => null, 'type' => 'expense']);
        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
        ]);

        $response = $this->actingAs($user)->delete("/transactions/{$transaction->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('transactions', ['id' => $transaction->id]);
    }

    public function test_user_cannot_update_another_users_transaction(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $category = Category::factory()->create(['user_id' => null, 'type' => 'expense']);
        $transaction = Transaction::factory()->create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
        ]);

        $response = $this->actingAs($other)->put("/transactions/{$transaction->id}", [
            'type' => 'expense',
            'amount' => 500,
            'category_id' => $category->id,
            'description' => 'Hacked',
            'transaction_date' => now()->toDateString(),
        ]);

        $response->assertForbidden();
    }

    public function test_user_cannot_delete_another_users_transaction(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $category = Category::factory()->create(['user_id' => null, 'type' => 'expense']);
        $transaction = Transaction::factory()->create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
        ]);

        $response = $this->actingAs($other)->delete("/transactions/{$transaction->id}");

        $response->assertForbidden();
        $this->assertDatabaseHas('transactions', ['id' => $transaction->id]);
    }
}
