<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// UZMANĪBU: User modelim NAV SchoolScope (citādi autentifikācija ieciklotos).
class User extends Authenticatable implements FilamentUser
{
    use HasFactory;
    use Notifiable;

    public const SUPERADMIN = 'superadmin';

    public const ADMIN = 'admin';

    public const TEACHER = 'teacher';

    public const STUDENT = 'student';

    // school_id un role NAV fillable – lai neviens nevar sevi pārcelt uz citu skolu
    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function isSuperadmin(): bool
    {
        return $this->role === self::SUPERADMIN;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ADMIN || $this->isSuperadmin();
    }

    public function isTeacher(): bool
    {
        return $this->role === self::TEACHER;
    }

    public function isStudent(): bool
    {
        return $this->role === self::STUDENT;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin'
            && $this->isAdmin()
            && ($this->isSuperadmin() || $this->school_id !== null);
    }
}
