<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['nama', 'kode', 'level_akses', 'aktif'])]
class JabatanGuru extends Model
{
    protected $table = 'jabatan_guru';

    public const LEVEL_SEMUA_KELAS = 'semua_kelas_readonly';

    public const LEVEL_KELAS_SENDIRI = 'kelas_sendiri_readonly';

    public const LEVEL_ABSENSI = 'absensi_readonly';

    public const LEVEL_AKSES = [
        self::LEVEL_SEMUA_KELAS,
        self::LEVEL_KELAS_SENDIRI,
        self::LEVEL_ABSENSI,
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(Teacher::class, 'guru_jabatan', 'jabatan_id', 'guru_id');
    }
}
