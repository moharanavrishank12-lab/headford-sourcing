<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class VerifiedIfRequired
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (config('importsetu.require_email_verification') && $user && ! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
