<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_id', 'barcode_input', 'result', 'face_score', 'device_info', 'created_at'])]
class AttendanceLog extends Model
{
    public const UPDATED_AT = null;

    public const RESULT = ['success', 'not_found', 'face_mismatch', 'duplicate', 'out_of_time', 'error'];

    public const RESULT_LABELS = [
        'success' => 'Berhasil',
        'not_found' => 'Barcode tidak ditemukan',
        'face_mismatch' => 'Wajah tidak cocok',
        'duplicate' => 'Sudah scan hari ini',
        'out_of_time' => 'Di luar jam scan',
        'error' => 'Terjadi kesalahan',
    ];

    public function resultLabel(): string
    {
        return self::RESULT_LABELS[$this->result] ?? $this->result;
    }

    protected function casts(): array
    {
        return [
            'face_score' => 'decimal:4',
            'created_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
