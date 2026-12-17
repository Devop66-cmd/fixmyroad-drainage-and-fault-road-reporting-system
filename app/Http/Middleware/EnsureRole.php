<?php

namespace App\Http\Middleware;

use App\Support\Portal;
use Closure;
use Illuminate\Http\Request;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        if (!$user || !in_array($user->role, $roles, true)) {
            $target = $user ? Portal::home($user->role) : '/login';
            return redirect($target)->with('error', 'Access denied: your account role cannot access that area.');
        }
        return $next($request);
    }
}
