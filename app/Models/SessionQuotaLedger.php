<?php

namespace App\Models;

use App\Enums\QuotaLedgerEntryType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_package_id',
    'tutor_id',
    'student_id',
    'entry_type',
    'delta',
    'balance_after',
    'reference_type',
    'reference_id',
    'idempotency_key',
    'reason',
    'created_by_user_id',
    'created_at',
])]
class SessionQuotaLedger extends Model
{
    protected $table = 'session_quota_ledger';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'entry_type' => QuotaLedgerEntryType::class,
            'delta' => 'integer',
            'balance_after' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function studentPackage(): BelongsTo
    {
        return $this->belongsTo(StudentPackage::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
