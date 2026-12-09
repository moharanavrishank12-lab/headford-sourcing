<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Sends each logged-in person to their own dashboard if they open someone else's area.
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role)
    {
        $user = $request->user();
        if ($user && $user->role !== $role) {
            return redirect($user->homeRoute());
        }

        return $next($request);
    }
}
