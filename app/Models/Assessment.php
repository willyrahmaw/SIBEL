<?php

namespace App\Models;

use App\Enums\AssessmentCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tutor_id',
    'student_id',
    'subject_id',
    'title',
    'category',
    'assessed_at',
    'score',
    'max_score',
    'notes',
])]
class Assessment extends Model
{
    protected function casts(): array
    {
        return [
            'category' => AssessmentCategory::class,
            'assessed_at' => 'date',
            'score' => 'float',
            'max_score' => 'float',
        ];
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function percentage(): float
    {
        if ($this->max_score <= 0) {
            return 0.0;
        }

        return round(($this->score / $this->max_score) * 100, 1);
    }
}
