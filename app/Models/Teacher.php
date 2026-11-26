<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'nip', 'is_online'])]
class Teacher extends Model
{
    protected function casts(): array
    {
        return [
            'is_online' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function homeroomClasses(): HasMany
    {
        return $this->hasMany(Kelas::class, 'homeroom_teacher_id');
    }

    public function jabatanGuru(): BelongsToMany
    {
        return $this->belongsToMany(JabatanGuru::class, 'guru_jabatan', 'guru_id', 'jabatan_id');
    }

    /**
     * Nama guru selalu diambil dari akun user terkait (3NF).
     */
    protected function name(): Attribute
    {
        return Attribute::get(fn () => $this->user?->name);
    }
}
