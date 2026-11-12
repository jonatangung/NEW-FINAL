<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'password', 'role', 'is_active', 'is_online', 'kode_unik'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = ['admin', 'kepsek', 'guru', 'petugas', 'siswa'];

    public const ROLE_LABELS = [
        'admin' => 'Administrator',
        'kepsek' => 'Kepala Sekolah',
        'guru' => 'Guru / Wali Kelas',
        'petugas' => 'Petugas Absensi',
        'siswa' => 'Siswa',
    ];

    // Kode unik otomatis untuk staf; role siswa tidak diberi kode
    protected static function booted()
    {
        static::creating(function ($user) {
            if ($user->role !== 'siswa' && empty($user->kode_unik)) {
                $user->kode_unik = User::kodeUnikBaru($user->role);
            }
        });
    }

    // Membuat kode prefix-xxxxxxxxxx sesuai peran, unik di tabel users
    public static function kodeUnikBaru($role)
    {
        $prefix = match ($role) {
            'guru' => 'GRU',
            'kepsek' => 'KSP',
            'petugas' => 'PTG',
            'admin' => 'ADM',
            default => null,
        };

        if ($prefix === null) {
            return null;
        }

        $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $kode = $prefix.'-';
            for ($i = 0; $i < 10; $i++) {
                $kode .= $huruf[random_int(0, strlen($huruf) - 1)];
            }
        } while (User::where('kode_unik', $kode)->exists());

        return $kode;
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_online' => 'boolean',
        ];
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function recordedAttendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'recorded_by');
    }

    public function reviewedLeaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'reviewed_by');
    }

    public function roleLabel(): string
    {
        return self::ROLE_LABELS[$this->role] ?? $this->role;
    }

    public function dashboardRoute(): string
    {
        return match ($this->role) {
            'admin', 'kepsek' => route('dashboard'),
            'guru' => route('guru.dashboard'),
            'petugas' => route('scan.station'),
            'siswa' => route('siswa.dashboard'),
            default => route('dashboard'),
        };
    }
}
