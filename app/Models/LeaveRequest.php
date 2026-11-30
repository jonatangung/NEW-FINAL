<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_id', 'date_from', 'date_to', 'type', 'reason', 'attachment', 'status', 'review_note', 'reviewed_by', 'reviewed_at'])]
class LeaveRequest extends Model
{
    public $timestamps = false;

    public const TYPE = ['izin', 'sakit'];

    public const STATUS = ['pending', 'approved', 'rejected'];

    protected function casts(): array
    {
        return [
            'date_from' => 'date',
            'date_to' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Batasi hasil query sesuai hak akses role peminta.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->hasRole('admin', 'kepsek') => $query,
            $user->hasRole('guru') => $query->whereHas(
                'student.kelas',
                fn (Builder $q) => $q->where('homeroom_teacher_id', $user->teacher?->id)
            ),
            $user->hasRole('siswa') => $query->whereHas(
                'student',
                fn (Builder $q) => $q->where('user_id', $user->id)
            ),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
