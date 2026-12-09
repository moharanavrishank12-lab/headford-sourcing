<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Admins must (1) replace the default password and (2) turn on 2-step login
 * before they can use the rest of the admin panel.
 */
class AdminSecurity
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user->must_change_password && ! $request->routeIs('admin.account', 'admin.account.save')) {
            return redirect()->route('admin.account')->with('warn', 'For security, set a new password before using the admin panel.');
        }
        if (! $user->must_change_password && ! $user->hasTwoFactor()
            && ! $request->routeIs('admin.account', 'admin.account.save', 'admin.2fa.*')) {
            return redirect()->route('admin.2fa.setup')->with('warn', 'Turn on 2-step login to protect the admin panel.');
        }

        return $next($request);
    }
}
