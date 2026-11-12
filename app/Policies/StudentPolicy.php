<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin', 'kepsek', 'guru');
    }

    public function view(User $user, Student $student): bool
    {
        return match (true) {
            $user->hasRole('admin', 'kepsek') => true,
            $user->hasRole('guru') => $this->isHomeroomOf($user, $student),
            $user->hasRole('siswa') => $student->user_id === $user->id,
            default => false,
        };
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function update(User $user, Student $student): bool
    {
        return $user->hasRole('admin');
    }

    public function delete(User $user, Student $student): bool
    {
        return $user->hasRole('admin');
    }

    private function isHomeroomOf(User $user, Student $student): bool
    {
        return $user->teacher !== null
            && $student->class_id !== null
            && $user->teacher->homeroomClasses()->whereKey($student->class_id)->exists();
    }
}
