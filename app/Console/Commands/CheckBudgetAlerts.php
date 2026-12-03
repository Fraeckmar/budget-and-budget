<?php

namespace App\Console\Commands;

use App\Services\BudgetAlertService;
use Illuminate\Console\Command;

class CheckBudgetAlerts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'budget:check-alerts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check all active budgets and send alert notifications when thresholds are reached or exceeded';

    /**
     * Execute the console command.
     */
    public function handle(BudgetAlertService $service): int
    {
        $this->info('Checking budget alerts...');

        $service->checkAll();

        $this->info('Budget alert check completed.');

        return self::SUCCESS;
    }
}
