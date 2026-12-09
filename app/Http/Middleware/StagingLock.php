<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Test copy of the site: when STAGING_PASSWORD is set in .env, every page asks for
 * user "headford" + that password, and Google is told never to index anything.
 * The live site leaves STAGING_PASSWORD empty, so this does nothing there.
 */
class StagingLock
{
    public function handle(Request $request, Closure $next)
    {
        $pass = (string) config('importsetu.staging_password');
        if ($pass === '') {
            return $next($request);
        }
        // Token-locked machine doors (they check their own secret).
        if ($request->is('up') || $request->is('api/teams/*') || $request->is('autopilot/tick') || $request->is('deploy/finish') || $request->is('team-report')) {
            return $next($request);
        }
        if (! (hash_equals('headford', (string) $request->getUser()) && hash_equals($pass, (string) $request->getPassword()))) {
            return response('Test site: login needed.', 401, ['WWW-Authenticate' => 'Basic realm="HeadFord Sourcing test site", charset="UTF-8"', 'X-Robots-Tag' => 'noindex, nofollow']);
        }
        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
