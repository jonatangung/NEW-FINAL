<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kelas_id', 'petugas_id', 'token', 'tanggal', 'expired_at', 'status'])]
class SesiAbsensi extends Model
{
    protected $table = 'sesi_absensi';

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'expired_at' => 'datetime',
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'sesi_absensi_id');
    }
}
