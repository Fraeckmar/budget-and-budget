<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForecastTest extends TestCase
{
    use RefreshDatabase;

    public function test_forecast_page_reports_correct_elapsed_days_for_monthly_view(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/period', [
            'view' => 'monthly',
            'year' => now()->year,
            'month' => now()->month,
            'week_start' => now()->startOfWeek()->toDateString(),
            'page' => 'forecast',
        ]);

        $response = $this->get('/forecast');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('current.days_elapsed', now()->day)
            ->where('current.days_in_period', now()->daysInMonth));
    }

    public function test_forecast_page_reports_correct_elapsed_days_for_weekly_view(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/period', [
            'view' => 'weekly',
            'year' => now()->year,
            'month' => now()->month,
            'week_start' => now()->startOfWeek()->toDateString(),
            'page' => 'forecast',
        ]);

        $response = $this->get('/forecast');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('current.days_elapsed', now()->dayOfWeekIso)
            ->where('current.days_in_period', 7));
    }

    public function test_forecast_page_reports_correct_elapsed_days_for_yearly_view(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/period', [
            'view' => 'yearly',
            'year' => now()->year,
            'month' => now()->month,
            'week_start' => now()->startOfWeek()->toDateString(),
            'page' => 'forecast',
        ]);

        $response = $this->get('/forecast');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('current.days_elapsed', now()->dayOfYear)
            ->where('current.days_in_period', now()->daysInYear));
    }
}
