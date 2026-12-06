<?php

namespace App\Models;

use App\Enums\BillingType;
use App\Enums\EducationLevel;
use App\Enums\LearningMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tutor_id',
    'subject_id',
    'name',
    'education_level',
    'learning_mode',
    'billing_type',
    'session_count',
    'duration_minutes',
    'price',
    'validity_days',
    'description',
    'is_active',
])]
class TutoringPackage extends Model
{
    protected function casts(): array
    {
        return [
            'education_level' => EducationLevel::class,
            'learning_mode' => LearningMode::class,
            'billing_type' => BillingType::class,
            'session_count' => 'integer',
            'duration_minutes' => 'integer',
            'price' => 'integer',
            'validity_days' => 'integer',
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

    public function studentPackages(): HasMany
    {
        return $this->hasMany(StudentPackage::class);
    }
}
