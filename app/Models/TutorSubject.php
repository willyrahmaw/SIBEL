<?php

namespace App\Models;

use App\Enums\EducationLevel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tutor_id',
    'subject_id',
    'education_level',
    'hourly_rate',
    'notes',
    'is_active',
])]
class TutorSubject extends Model
{
    protected $table = 'tutor_subject';

    protected function casts(): array
    {
        return [
            'education_level' => EducationLevel::class,
            'hourly_rate' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
