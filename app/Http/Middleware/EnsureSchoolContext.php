<?php

namespace App\Http\Middleware;

use App\Models\School;
use Closure;
use Illuminate\Http\Request;

class EnsureSchoolContext
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        // superadmin var pārslēgt skolu: ?school=ID (vai ?school=all)
        if ($user?->isSuperadmin() && $request->has('school')) {
            $request->query('school') === 'all'
                ? session()->forget('school_id')
                : session(['school_id' => School::findOrFail($request->query('school'))->id]);
        }

        abort_if($user && ! $user->isSuperadmin() && ! $user->school_id, 403, 'Lietotājam nav piešķirta skola.');

        return $next($request);
    }
}
