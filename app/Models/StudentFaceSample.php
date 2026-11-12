<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_id', 'urut', 'descriptor'])]
class StudentFaceSample extends Model
{
    protected $table = 'student_face_samples';

    protected function casts(): array
    {
        return [
            'descriptor' => 'array',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
