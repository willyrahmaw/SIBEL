<?php

namespace App\Models;

use App\Enums\RescheduleRequestStatus;
use App\Enums\RescheduleRequestType;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property Carbon|null $proposed_date
 * @property Carbon|null $responded_at
 */
#[Fillable([
    'learning_session_id',
    'tutor_id',
    'parent_id',
    'student_id',
    'request_type',
    'proposed_date',
    'proposed_start_time',
    'proposed_end_time',
    'reason',
    'status',
    'tutor_response_notes',
    'responded_at',
])]
class SessionRescheduleRequest extends Model
{
    protected function casts(): array
    {
        return [
            'request_type' => RescheduleRequestType::class,
            'status' => RescheduleRequestStatus::class,
            'proposed_date' => 'date',
            'responded_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(LearningSession::class, 'learning_session_id');
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function formattedProposedTime(): ?string
    {
        if (! $this->proposed_start_time || ! $this->proposed_end_time) {
            return null;
        }

        return substr($this->proposed_start_time, 0, 5).' - '.substr($this->proposed_end_time, 0, 5);
    }
}
