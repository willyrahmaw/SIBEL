<?php

namespace App\Models;

use App\Enums\PaymentConfirmationStatus;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'invoice_id',
    'tutor_id',
    'parent_id',
    'submitted_amount',
    'payment_date',
    'method',
    'sender_name',
    'reference_number',
    'proof_path',
    'proof_name',
    'notes',
    'status',
    'reviewed_by_user_id',
    'reviewed_at',
    'rejection_reason',
    'payment_id',
])]
class PaymentConfirmation extends Model
{
    protected function casts(): array
    {
        return [
            'submitted_amount' => 'integer',
            'payment_date' => 'date',
            'method' => PaymentMethod::class,
            'status' => PaymentConfirmationStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
