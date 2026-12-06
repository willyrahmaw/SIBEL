<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'schedule_id',
    'exception_date',
    'action',
    'new_date',
    'new_start_time',
    'new_end_time',
    'reason',
])]
class ScheduleException extends Model
{
    protected function casts(): array
    {
        return [
            'exception_date' => 'date',
            'new_date' => 'date',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }
}
