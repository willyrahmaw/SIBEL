<?php

namespace App\Models;

use App\Enums\LearningMode;
use App\Enums\RelationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'tutor_id',
    'status',
    'learning_mode',
    'subject_summary',
    'notes',
    'started_at',
    'ended_at',
])]
class StudentTutor extends Model
{
    protected $table = 'student_tutor';

    protected function casts(): array
    {
        return [
            'status' => RelationStatus::class,
            'learning_mode' => LearningMode::class,
            'started_at' => 'date',
            'ended_at' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function isActive(): bool
    {
        return $this->status === RelationStatus::Active;
    }
}
