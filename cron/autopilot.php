<?php

/*
 * Backup for Autopilot, for a Cloudways cron (Application > Cron Job Management):
 *   type PHP, script path  cron/autopilot.php , every hour.
 * Runs the same due jobs as the hourly GitHub tick; a job never runs twice, so both can stay on.
 * This folder is outside the website's public folder, so nobody can open it from a browser.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

foreach (App\Support\Autopilot::tick() as $job => $status) {
    echo "{$job}: {$status}\n";
}
