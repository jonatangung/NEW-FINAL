<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_id', 'urut', 'descriptor', 'sample_code'])]
#[Hidden(['descriptor', 'sample_code'])]
class StudentFaceSample extends Model
{
    protected $table = 'student_face_samples';

    protected static function booted(): void
    {
        static::creating(function (self $sample): void {
            if (! $sample->sample_code) {
                $sample->sample_code = bin2hex(random_bytes(32));
            }
        });
    }

    protected function casts(): array
    {
        return [
            'descriptor' => 'encrypted:array',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
