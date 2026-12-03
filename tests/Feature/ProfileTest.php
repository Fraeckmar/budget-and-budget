<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_their_color_theme(): void
    {
        $user = User::factory()->create(['color_theme' => '#1e88e5']);

        $response = $this->actingAs($user)->put('/profile/theme', [
            'color_theme' => '#2e7d32',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Color theme updated successfully.');
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'color_theme' => '#2e7d32',
        ]);
    }

    public function test_user_cannot_save_an_invalid_color_theme(): void
    {
        $user = User::factory()->create(['color_theme' => '#1e88e5']);

        $response = $this->actingAs($user)->put('/profile/theme', [
            'color_theme' => 'not-a-color',
        ]);

        $response->assertSessionHasErrors('color_theme');
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'color_theme' => '#1e88e5',
        ]);
    }

    public function test_period_filter_is_not_shared_on_profile_and_categories(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/profile')
            ->assertInertia(fn ($page) => $page
                ->where('period_page', 'profile')
                ->where('period', null)
                ->where('auth.user.color_theme', '#1e88e5'));

        $this->get('/categories')
            ->assertInertia(fn ($page) => $page
                ->where('period_page', 'categories')
                ->where('period', null));
    }
}
