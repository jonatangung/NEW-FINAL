<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable(['user_id', 'nis', 'name', 'class_id', 'status', 'is_online', 'tanggal_masuk'])]
class Student extends Model
{
    public const STATUS_AKTIF = 'aktif';

    public const STATUS_NONAKTIF = 'nonaktif';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return [
            'is_online' => 'boolean',
            'tanggal_masuk' => 'datetime',
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'class_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function faceSamples(): HasMany
    {
        return $this->hasMany(StudentFaceSample::class)->orderBy('urut');
    }

    /**
     * Tanggal pendaftaran wajah diturunkan dari sampel terbaru,
     * tidak disimpan sebagai kolom di tabel students.
     */
    protected function faceEnrolledAt(): Attribute
    {
        return Attribute::get(function () {
            if (array_key_exists('face_samples_max_created_at', $this->attributes)) {
                $latestEnrollment = $this->attributes['face_samples_max_created_at'];

                return $latestEnrollment === null ? null : Carbon::parse($latestEnrollment);
            }

            $max = $this->faceSamples()->max('created_at');

            return $max === null ? null : Carbon::parse($max);
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_AKTIF);
    }

    /**
     * Batasi hasil query sesuai hak akses role:
     * admin/kepsek semua data, guru hanya kelas binaannya, siswa hanya datanya sendiri.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->hasRole('admin', 'kepsek', 'petugas') => $query,
            $user->hasRole('guru') => $query->whereHas(
                'kelas',
                fn (Builder $q) => $q->where('homeroom_teacher_id', $user->teacher?->id)
            ),
            $user->hasRole('siswa') => $query->where('user_id', $user->id),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
