<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * After new code arrives from GitHub, one button applies database changes and clears caches,
 * so nobody has to open a terminal.
 */
class MaintenanceController extends Controller
{
    public function show()
    {
        return view('admin.maintenance', ['pending' => $this->pending(), 'php' => PHP_VERSION, 'laravel' => app()->version(), 'db' => DB::connection()->getDriverName()]);
    }

    public function update()
    {
        $before = $this->pending();
        Artisan::call('migrate', ['--force' => true]);
        foreach (['cache:clear', 'view:clear', 'config:clear', 'route:clear'] as $c) {
            Artisan::call($c);
        }
        ActivityLog::record('site_updated', count($before) . ' database change(s) applied, caches cleared');

        return back()->with('ok', count($before) ? count($before) . ' database change(s) applied. Caches cleared.' : 'Everything was already up to date. Caches cleared.');
    }

    private function pending(): array
    {
        $ran = DB::table('migrations')->pluck('migration')->all();

        return collect(glob(database_path('migrations/*.php')))->map(fn ($f) => basename($f, '.php'))->reject(fn ($m) => in_array($m, $ran, true))->values()->all();
    }
}
