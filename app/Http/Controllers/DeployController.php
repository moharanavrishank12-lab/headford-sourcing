<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Called by the GitHub "Deploy" workflow right after it uploads new files, so the server
 * needs no terminal: applies database changes (first time: installs) and clears caches.
 * The secret is derived from APP_KEY, which only the server and the private GitHub secret know.
 */
class DeployController extends Controller
{
    public static function token(): string
    {
        $key = (string) config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7));
        }

        return hash_hmac('sha256', 'headford-deploy-finish', $key);
    }

    public function finish(Request $request)
    {
        abort_unless(hash_equals(self::token(), (string) $request->header('X-Deploy-Token')), 404);

        try {
            return $this->run($request);
        } catch (\Throwable $e) {
            // Only GitHub (with the secret) sees this, so it may say what went wrong. Passwords are hidden.
            $msg = preg_replace('/(password|pwd)[^,;)]*/i', '$1=***', $e->getMessage());

            return response()->json(['ok' => false, 'error' => get_class($e) . ': ' . $msg, 'where' => basename($e->getFile()) . ':' . $e->getLine(),
                'checks' => ['storage_writable' => is_writable(storage_path()), 'logs_writable' => is_writable(storage_path('logs')), 'cache_writable' => is_writable(base_path('bootstrap/cache')), 'db' => config('database.default'), 'php' => PHP_VERSION]], 500);
        }
    }

    private function run(Request $request)
    {
        $lock = storage_path('app/installed.lock');
        Artisan::call('migrate', ['--force' => true]);
        $out = trim(Artisan::output());
        // First install only on an empty database, so demo data is never added twice.
        $first = ! is_file($lock) && \App\Models\User::count() === 0;
        if ($first) {
            Artisan::call('db:seed', ['--force' => true]);
            file_put_contents($lock, now()->toDateTimeString());
        }
        foreach (['config:clear', 'route:clear', 'view:clear', 'cache:clear'] as $c) {
            Artisan::call($c);
        }
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
        Log::info('Deploy finished' . ($first ? ' (first install)' : ''));
        if (! $first) {
            ActivityLog::record('site_updated', 'New version from GitHub ' . substr((string) $request->input('version'), 0, 12));
        }

        return response()->json(['ok' => true, 'first_install' => $first, 'migrate' => $out]);
    }
}
