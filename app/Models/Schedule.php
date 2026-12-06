<?php

namespace App\Models;

use App\Enums\LearningMode;
use App\Enums\ScheduleStatus;
use App\Enums\ScheduleType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tutor_id',
    'student_id',
    'subject_id',
    'student_package_id',
    'title',
    'schedule_type',
    'learning_mode',
    'location_or_link',
    'day_of_week',
    'scheduled_date',
    'effective_from',
    'effective_until',
    'start_time',
    'end_time',
    'status',
    'notes',
])]
class Schedule extends Model
{
    public const DAY_LABELS = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    protected function casts(): array
    {
        return [
            'schedule_type' => ScheduleType::class,
            'learning_mode' => LearningMode::class,
            'status' => ScheduleStatus::class,
            'day_of_week' => 'integer',
            'scheduled_date' => 'date',
            'effective_from' => 'date',
            'effective_until' => 'date',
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

    public function studentPackage(): BelongsTo
    {
        return $this->belongsTo(StudentPackage::class);
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ScheduleException::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(LearningSession::class);
    }

    public function dayLabel(): string
    {
        return self::DAY_LABELS[$this->day_of_week] ?? '-';
    }

    public function formattedTimeRange(): string
    {
        return substr($this->start_time, 0, 5).' - '.substr($this->end_time, 0, 5);
    }
}
