<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin', 'kepsek', 'guru', 'siswa');
    }

    public function view(User $user, Attendance $attendance): bool
    {
        return match (true) {
            $user->hasRole('admin', 'kepsek') => true,
            $user->hasRole('guru') => $this->isHomeroomOf($user, $attendance),
            $user->hasRole('siswa') => $attendance->student?->user_id === $user->id,
            default => false,
        };
    }

    public function create(User $user): bool
    {
        // Scan station (petugas) serta input manual admin/guru.
        return $user->hasRole('admin', 'guru', 'petugas');
    }

    public function update(User $user, Attendance $attendance): bool
    {
        // Koreksi manual: admin semua data, guru hanya kelas binaannya.
        return match (true) {
            $user->hasRole('admin') => true,
            $user->hasRole('guru') => $this->isHomeroomOf($user, $attendance),
            default => false,
        };
    }

    public function delete(User $user, Attendance $attendance): bool
    {
        return $user->hasRole('admin');
    }

    private function isHomeroomOf(User $user, Attendance $attendance): bool
    {
        $student = $attendance->student;

        return $user->teacher !== null
            && $student?->class_id !== null
            && $user->teacher->homeroomClasses()->whereKey($student->class_id)->exists();
    }
}
