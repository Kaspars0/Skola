<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Auth;

/** Nosaka aktīvo skolu (slinki, no autentificētā lietotāja – nav atkarīgs no middleware secības). */
class CurrentSchool
{
    private static ?int $override = null;

    private static bool $bypass = false;

    public static function id(): ?int
    {
        if (self::$override !== null) {
            return self::$override;
        }
        $user = Auth::user();
        if (! $user) {
            return null;
        }
        if ($user->school_id) {
            return (int) $user->school_id;
        }

        return $user->isSuperadmin() && session()->has('school_id') ? (int) session('school_id') : null;
    }

    public static function bypassing(): bool
    {
        if (self::$bypass) {
            return true;
        }
        $user = Auth::user();

        return $user && $user->isSuperadmin() && ! session()->has('school_id');
    }

    /** Konsolei, seederiem, importam. */
    public static function runAs(int $schoolId, Closure $fn): mixed
    {
        $prev = self::$override;
        self::$override = $schoolId;
        try {
            return $fn();
        } finally {
            self::$override = $prev;
        }
    }

    public static function withoutScope(Closure $fn): mixed
    {
        $prev = self::$bypass;
        self::$bypass = true;
        try {
            return $fn();
        } finally {
            self::$bypass = $prev;
        }
    }
}
