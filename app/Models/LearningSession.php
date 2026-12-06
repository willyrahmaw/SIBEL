<?php

namespace App\Models;

use App\Enums\LearningMode;
use App\Enums\SessionStatus;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property Carbon|null $session_date
 * @property Carbon|null $completed_at
 * @property Carbon|null $quota_deducted_at
 */
#[Fillable([
    'tutor_id',
    'student_id',
    'schedule_id',
    'subject_id',
    'student_package_id',
    'session_date',
    'started_at',
    'ended_at',
    'duration_minutes',
    'learning_mode',
    'location_or_link',
    'status',
    'topic',
    'summary',
    'homework_notes',
    'completed_at',
    'quota_deducted_at',
])]
class LearningSession extends Model
{
    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'duration_minutes' => 'integer',
            'learning_mode' => LearningMode::class,
            'status' => SessionStatus::class,
            'completed_at' => 'datetime',
            'quota_deducted_at' => 'datetime',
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

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function studentPackage(): BelongsTo
    {
        return $this->belongsTo(StudentPackage::class);
    }

    public function attendance(): HasOne
    {
        return $this->hasOne(Attendance::class);
    }

    public function rescheduleRequests(): HasMany
    {
        return $this->hasMany(SessionRescheduleRequest::class);
    }

    public function formattedTimeRange(): string
    {
        return substr($this->started_at, 0, 5).' - '.substr($this->ended_at, 0, 5);
    }
}
