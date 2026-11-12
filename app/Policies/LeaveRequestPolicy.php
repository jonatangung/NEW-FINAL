<?php

namespace App\Policies;

use App\Models\LeaveRequest;
use App\Models\User;

class LeaveRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin', 'kepsek', 'guru', 'siswa');
    }

    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        return match (true) {
            $user->hasRole('admin', 'kepsek') => true,
            $user->hasRole('guru') => $this->isHomeroomOf($user, $leaveRequest),
            $user->hasRole('siswa') => $leaveRequest->student?->user_id === $user->id,
            default => false,
        };
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin', 'siswa');
    }

    public function review(User $user, LeaveRequest $leaveRequest): bool
    {
        return match (true) {
            $user->hasRole('admin') => true,
            $user->hasRole('guru') => $this->isHomeroomOf($user, $leaveRequest),
            default => false,
        };
    }

    public function update(User $user, LeaveRequest $leaveRequest): bool
    {
        return $this->review($user, $leaveRequest);
    }

    public function delete(User $user, LeaveRequest $leaveRequest): bool
    {
        return $user->hasRole('admin');
    }

    private function isHomeroomOf(User $user, LeaveRequest $leaveRequest): bool
    {
        $student = $leaveRequest->student;

        return $user->teacher !== null
            && $student?->class_id !== null
            && $user->teacher->homeroomClasses()->whereKey($student->class_id)->exists();
    }
}
