<?php

namespace App\Console\Commands;

use App\Support\Autopilot;
use Illuminate\Console\Command;

/** For a server cron instead of the GitHub schedule: php artisan autopilot:tick (every 15 minutes). */
class AutopilotTick extends Command
{
    protected $signature = 'autopilot:tick';
    protected $description = 'Run every Autopilot job that is due now';

    public function handle(): int
    {
        foreach (Autopilot::tick() as $job => $status) {
            $this->line("{$job}: {$status}");
        }

        return self::SUCCESS;
    }
}
