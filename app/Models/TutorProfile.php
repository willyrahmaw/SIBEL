<?php

namespace App\Models;

use App\Enums\LearningMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'bio',
    'photo_path',
    'address',
    'city',
    'learning_mode',
    'education_levels',
    'default_hourly_rate',
    'bank_name',
    'bank_account_number',
    'bank_account_holder',
    'ewallet_info',
    'qris_image_path',
    'payment_instructions',
    'doit_enabled',
])]
class TutorProfile extends Model
{
    protected function casts(): array
    {
        return [
            'learning_mode' => LearningMode::class,
            'education_levels' => 'array',
            'default_hourly_rate' => 'integer',
            'doit_enabled' => 'boolean',
        ];
    }

    public function hasManualPaymentInfo(): bool
    {
        return filled($this->bank_account_number)
            || filled($this->ewallet_info)
            || filled($this->qris_image_path);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
