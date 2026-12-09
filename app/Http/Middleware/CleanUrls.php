<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Addresses never show file endings: /index.php/how-it-works, /how-it-works.php,
 * /how-it-works.html and /how-it-works/ all move (301) to /how-it-works.
 */
class CleanUrls
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->isMethodSafe()) {
            return $next($request);
        }
        $raw = (string) parse_url($request->server('REQUEST_URI', '/'), PHP_URL_PATH);
        $path = preg_replace('#^/index\.php(?=/|$)#i', '', $raw);
        $path = preg_replace('#\.(php|html?)$#i', '', $path);
        $path = preg_replace('#/index$#i', '/', $path);
        if (strlen($path) > 1) {
            $path = rtrim($path, '/');
        }
        $path = $path === '' ? '/' : $path;
        if ($path !== $raw) {
            $qs = $request->getQueryString();

            return redirect()->to(rtrim((string) config('app.url'), '/') . $path . ($qs ? '?' . $qs : ''), 301);
        }

        return $next($request);
    }
}
