<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $issue_date
 * @property Carbon|null $due_date
 * @property Carbon|null $issued_at
 * @property Carbon|null $paid_at
 */
#[Fillable([
    'tutor_id',
    'student_id',
    'parent_id',
    'student_package_id',
    'learning_session_id',
    'invoice_number',
    'issue_date',
    'due_date',
    'subtotal',
    'discount_amount',
    'total_amount',
    'paid_amount',
    'remaining_amount',
    'status',
    'notes',
    'issued_at',
    'paid_at',
])]
class Invoice extends Model
{
    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'issue_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'integer',
            'discount_amount' => 'integer',
            'total_amount' => 'integer',
            'paid_amount' => 'integer',
            'remaining_amount' => 'integer',
            'issued_at' => 'datetime',
            'paid_at' => 'datetime',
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

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function studentPackage(): BelongsTo
    {
        return $this->belongsTo(StudentPackage::class);
    }

    public function learningSession(): BelongsTo
    {
        return $this->belongsTo(LearningSession::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function confirmations(): HasMany
    {
        return $this->hasMany(PaymentConfirmation::class)->latest();
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class)->latest('issued_at');
    }

    public function gatewayTransactions(): HasMany
    {
        return $this->hasMany(GatewayTransaction::class)->latest();
    }
}
