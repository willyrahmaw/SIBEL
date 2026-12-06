<?php

namespace App\Models;

use App\Enums\BillingType;
use App\Enums\StudentPackageStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tutor_id',
    'student_id',
    'tutoring_package_id',
    'package_name_snapshot',
    'billing_type',
    'price_snapshot',
    'session_count_snapshot',
    'duration_minutes_snapshot',
    'remaining_sessions',
    'status',
    'starts_at',
    'expires_at',
    'notes',
])]
class StudentPackage extends Model
{
    protected function casts(): array
    {
        return [
            'billing_type' => BillingType::class,
            'status' => StudentPackageStatus::class,
            'price_snapshot' => 'integer',
            'session_count_snapshot' => 'integer',
            'duration_minutes_snapshot' => 'integer',
            'remaining_sessions' => 'integer',
            'starts_at' => 'date',
            'expires_at' => 'date',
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

    public function tutoringPackage(): BelongsTo
    {
        return $this->belongsTo(TutoringPackage::class);
    }

    public function quotaLedger(): HasMany
    {
        return $this->hasMany(SessionQuotaLedger::class)->latest('id');
    }

    public function isQuotaBased(): bool
    {
        return $this->billing_type === BillingType::PackageQuota;
    }
}
