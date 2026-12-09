<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * One address for the whole site: www.headfordsourcing.com and any other host name
 * pointing here are sent (301) to the address in APP_URL, so Google never sees duplicates.
 * Only in production, and only for GET/HEAD so forms are never broken.
 */
class CanonicalHost
{
    public function handle(Request $request, Closure $next)
    {
        $want = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (app()->environment('production') && $want && $request->isMethodSafe() && strcasecmp($request->getHost(), $want) !== 0 && ! $request->is('up')) {
            return redirect()->to(rtrim((string) config('app.url'), '/') . $request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
