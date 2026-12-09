<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\School;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Validation\ValidationException;

class ManageUsers extends ManageRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->using(function (array $data): User {
                $actor = auth()->user();
                $role = $data['role'] ?? '';
                $allowedRoles = $actor->isSuperadmin()
                    ? [User::ADMIN, User::TEACHER, User::STUDENT]
                    : [User::TEACHER, User::STUDENT];

                abort_unless(in_array($role, $allowedRoles, true), 403);

                $schoolId = $actor->isSuperadmin() ? (int) ($data['school_id'] ?? 0) : (int) $actor->school_id;
                if (! $schoolId || ! School::query()->whereKey($schoolId)->exists()) {
                    throw ValidationException::withMessages([
                        'school_id' => 'Izvēlieties derīgu skolu.',
                    ]);
                }

                $user = new User;
                $user->fill([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                ]);
                $user->role = $role;
                $user->school_id = $schoolId;
                $user->save();

                return $user;
            }),
        ];
    }
}
