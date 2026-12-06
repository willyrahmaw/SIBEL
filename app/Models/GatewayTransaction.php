<?php

namespace App\Models;

use App\Enums\GatewayTransactionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'provider',
    'invoice_id',
    'tutor_id',
    'parent_id',
    'payment_id',
    'external_id',
    'reference',
    'idempotency_key',
    'rail',
    'amount',
    'status',
    'hosted_url',
    'va_number',
    'qr_content',
    'expires_at',
    'paid_at',
    'raw_response',
    'last_webhook_payload',
])]
class GatewayTransaction extends Model
{
    public const RAIL_LABELS = [
        'qris' => 'QRIS (Semua E-Wallet & Mobile Banking)',
        'va_bca' => 'Virtual Account BCA',
        'va_bni' => 'Virtual Account BNI',
        'va_bri' => 'Virtual Account BRI',
        'va_mandiri' => 'Virtual Account Mandiri',
        'va_permata' => 'Virtual Account Permata',
    ];

    protected function casts(): array
    {
        return [
            'status' => GatewayTransactionStatus::class,
            'amount' => 'integer',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'raw_response' => 'array',
            'last_webhook_payload' => 'array',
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

    public function railLabel(): string
    {
        return self::RAIL_LABELS[$this->rail] ?? strtoupper($this->rail);
    }
}
