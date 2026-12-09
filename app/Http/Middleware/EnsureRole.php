<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Lietošana: ->middleware('role:admin,teacher'). Superadmin vienmēr drīkst. */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        abort_unless($user && ($user->isSuperadmin() || in_array($user->role, $roles, true)), 403);

        return $next($request);
    }
}
