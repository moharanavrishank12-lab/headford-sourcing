<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

/**
 * One-time web installer for hosting without SSH.
 * Visit /install?key=YOUR_INSTALL_KEY once, then clear INSTALL_KEY in .env.
 */
class InstallController extends Controller
{
    public function __invoke(Request $request)
    {
        $key = (string) env('INSTALL_KEY', '');
        abort_if($key === '' || ! hash_equals($key, (string) $request->query('key')), 404);
        // After the first successful install the installer switches itself off.
        $lock = storage_path('app/installed.lock');
        abort_if(is_file($lock), 404);

        try {
            $already = Schema::hasTable('users');
            Artisan::call('migrate', ['--force' => true]);
            $out = Artisan::output();
            if (! $already) {
                Artisan::call('db:seed', ['--force' => true]);
                $out .= Artisan::output();
            }
            Artisan::call('cache:clear');
            file_put_contents($lock, now()->toDateTimeString());
        } catch (\Throwable $e) {
            return response('<h1>Install failed</h1><p>Check the database name, user and password in your .env file.</p><pre>' . e($e->getMessage()) . '</pre>', 500);
        }

        $msg = $already
            ? '<p>Database was already installed. Any new updates were applied.</p>'
            : '<p>Database created. Log in at <a href="/login">/login</a> with <b>admin@headfordsourcing.local</b> / <b>ChangeMe@123</b> You will be asked to set a new password and turn on 2-step login (keep your phone ready with Google Authenticator or Microsoft Authenticator).</p>';

        return response('<!doctype html><meta charset="utf-8"><title>Installed</title><body style="font-family:system-ui;max-width:640px;margin:40px auto;line-height:1.6"><h1>Done</h1>' . $msg . '<p>The installer has now switched itself off. Also open your .env file and make INSTALL_KEY empty.</p><pre style="background:#f4f4f4;padding:12px;white-space:pre-wrap">' . e($out) . '</pre></body>');
    }
}
