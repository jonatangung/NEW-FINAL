<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_id', 'date', 'check_in_at', 'check_out_at', 'status', 'method', 'face_score', 'note', 'recorded_by', 'sesi_absensi_id'])]
class Attendance extends Model
{
    public const STATUS = ['hadir', 'terlambat', 'izin', 'sakit', 'alpha'];

    public const METHOD = ['nis_face', 'qr_face', 'manual', 'system'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'face_score' => 'decimal:4',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function sesiAbsensi(): BelongsTo
    {
        return $this->belongsTo(SesiAbsensi::class, 'sesi_absensi_id');
    }

    /**
     * Batasi hasil query sesuai hak akses role peminta.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->hasRole('admin', 'kepsek', 'petugas') => $query,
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
