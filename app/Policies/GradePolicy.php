<?php

namespace App\Policies;

use App\Models\Grade;
use App\Models\Teaching;
use App\Models\User;

class GradePolicy
{
    /** Skolotājs drīkst vērtēt tikai savus (klase+priekšmets) uzdevumus; admins – visu savā skolā. */
    public function create(User $user, ?Teaching $teaching = null): bool
    {
        if ($teaching === null) {
            return $user->isAdmin();
        }

        return $user->isAdmin() || ($user->isTeacher() && $teaching->teacher_id === $user->id);
    }

    public function view(User $user, Grade $grade): bool
    {
        return $user->isAdmin()
            || ($user->isTeacher() && $grade->teaching->teacher_id === $user->id)
            || ($user->isStudent() && $grade->student->user_id === $user->id);
    }

    public function update(User $user, Grade $grade): bool
    {
        return $this->create($user, $grade->teaching);
    }

    public function delete(User $user, Grade $grade): bool
    {
        return $this->update($user, $grade);
    }
}
