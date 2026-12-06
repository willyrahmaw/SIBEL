<?php

namespace App\Models;

use App\Enums\AssignmentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tutor_id',
    'student_id',
    'subject_id',
    'learning_session_id',
    'title',
    'instructions',
    'due_date',
    'status',
    'file_path',
    'file_name',
    'submission_file_path',
    'submission_file_name',
    'submission_notes',
    'submitted_at',
    'submitted_by_user_id',
    'score',
    'feedback',
])]
class Assignment extends Model
{
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'status' => AssignmentStatus::class,
            'score' => 'float',
            'submitted_at' => 'datetime',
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

    public function session(): BelongsTo
    {
        return $this->belongsTo(LearningSession::class, 'learning_session_id');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id');
    }
}
