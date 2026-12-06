<?php

namespace App\Services;

use App\Enums\GatewayTransactionStatus;
use App\Enums\PaymentMethod;
use App\Models\GatewayTransaction;
use App\Models\Invoice;
use App\Models\User;
use Composer\CaBundle\CaBundle;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DoitPaymentService
{
    public function __construct(
        private readonly BillingService $billingService,
        private readonly AuditLogService $auditLog,
    ) {}

    public function isConfigured(): bool
    {
        return filled(config('services.doit.api_key'));
    }

    public function isEnabledForTutor(?User $tutor = null): bool
    {
        if (! (bool) config('services.doit.enabled', true)) {
            return false;
        }

        if ($tutor) {
            $profile = $tutor->tutorProfile;
            if ($profile && ! $profile->doit_enabled) {
                return false;
            }
        }

        return true;
    }

    /**
     * Create (or reuse active pending) Doit.id payment for a payable invoice.
     * Official API: POST https://pay.doit.id/v1/payments with Bearer token & Idempotency-Key.
     */
    public function createPayment(
        User $actor,
        Invoice $invoice,
        string $rail = 'qris',
        ?int $amount = null,
    ): GatewayTransaction {
        $isOwnerParent = $actor->isParent() && $actor->isActive() && $invoice->parent_id === $actor->id;
        $isOwnerTutor = $actor->isTutor() && $actor->isActive() && $invoice->tutor_id === $actor->id;

        if (! $isOwnerParent && ! $isOwnerTutor) {
            throw new AuthorizationException('Anda tidak memiliki izin membuat pembayaran online untuk tagihan ini.');
        }

        if (! $invoice->status->isPayable()) {
            throw ValidationException::withMessages([
                'invoice' => 'Tagihan ini tidak dalam status dapat dibayar.',
            ]);
        }

        if (! array_key_exists($rail, GatewayTransaction::RAIL_LABELS)) {
            throw ValidationException::withMessages([
                'rail' => 'Metode pembayaran Doit.id tidak valid.',
            ]);
        }

        $payAmount = $amount ?? $invoice->remaining_amount;
        if ($payAmount <= 0 || $payAmount > $invoice->remaining_amount) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal pembayaran harus antara Rp1 hingga sisa tagihan.',
            ]);
        }

        if (! $this->isEnabledForTutor($invoice->tutor)) {
            throw ValidationException::withMessages([
                'gateway' => 'Pembayaran online Doit.id sedang dinonaktifkan oleh tutor. Silakan gunakan konfirmasi transfer manual.',
            ]);
        }

        $apiKey = (string) config('services.doit.api_key');
        if ($apiKey === '') {
            throw ValidationException::withMessages([
                'gateway' => 'Payment gateway Doit.id belum dikonfigurasi. Hubungi tutor Anda atau gunakan konfirmasi transfer manual.',
            ]);
        }

        // Reuse active unexpired pending transaction for same invoice + rail + amount
        $existingPending = GatewayTransaction::query()
            ->where('invoice_id', $invoice->id)
            ->where('provider', 'doit')
            ->where('rail', $rail)
            ->where('amount', $payAmount)
            ->where('status', GatewayTransactionStatus::Pending->value)
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->latest()
            ->first();

        if ($existingPending) {
            return $existingPending;
        }

        $reference = $invoice->invoice_number.'-'.strtoupper(Str::random(4));
        $idempotencyKey = 'doit-inv-'.$invoice->id.'-'.Str::uuid()->toString();
        $baseUrl = $this->resolveSafeBaseUrl();

        $invoice->loadMissing(['parent:id,name,email,phone', 'student:id,name']);

        $verifyOption = config('services.doit.verify_ssl', true)
            ? CaBundle::getSystemCaRootBundlePath()
            : false;

        try {
            $response = Http::withToken($apiKey)
                ->withHeaders([
                    'Idempotency-Key' => $idempotencyKey,
                    'Accept' => 'application/json',
                ])
                ->withOptions([
                    'verify' => $verifyOption,
                ])
                ->timeout(15)
                ->post("{$baseUrl}/v1/payments", [
                    'amount' => $payAmount,
                    'rail' => $rail,
                    'reference' => $reference,
                    'description' => "Tagihan {$invoice->invoice_number} — {$invoice->student->name}",
                    'customer' => [
                        'name' => $invoice->parent->name,
                        'email' => $invoice->parent->email,
                        'phone' => $invoice->parent->phone,
                    ],
                    'return_url' => route('parent.invoices'),
                ]);
        } catch (ConnectionException $e) {
            throw ValidationException::withMessages([
                'gateway' => 'Tidak dapat terhubung ke server Doit.id saat ini. Silakan coba lagi beberapa saat atau gunakan konfirmasi transfer manual.',
            ]);
        }

        if (! $response->successful()) {
            $errorPayload = $response->json('error');
            $errorMsg = $response->json('error.message')
                ?? $response->json('message')
                ?? (is_string($errorPayload) ? $errorPayload : null)
                ?? (is_array($errorPayload) ? json_encode($errorPayload, JSON_UNESCAPED_UNICODE) : null)
                ?? 'Gagal terhubung ke payment gateway Doit.id (HTTP '.$response->status().').';

            throw ValidationException::withMessages([
                'gateway' => "Pembayaran Doit.id gagal dibuat: {$errorMsg}",
            ]);
        }

        $data = $response->json('data') ?? $response->json();
        $expiresAt = isset($data['expires_at']) && $data['expires_at']
            ? Carbon::parse($data['expires_at'])->timezone(config('app.timezone'))
            : now()->addHours(24);

        $transaction = GatewayTransaction::create([
            'provider' => 'doit',
            'invoice_id' => $invoice->id,
            'tutor_id' => $invoice->tutor_id,
            'parent_id' => $invoice->parent_id,
            'external_id' => $data['id'] ?? null,
            'reference' => $data['reference'] ?? $reference,
            'idempotency_key' => $idempotencyKey,
            'rail' => $rail,
            'amount' => $payAmount,
            'status' => GatewayTransactionStatus::Pending,
            'hosted_url' => $data['hosted_url'] ?? $data['checkout_url'] ?? null,
            'va_number' => $data['va_number'] ?? $data['account_number'] ?? null,
            'qr_content' => $data['qr_content'] ?? $data['qr_string'] ?? null,
            'expires_at' => $expiresAt,
            'raw_response' => is_array($data) ? $data : null,
        ]);

        $this->auditLog->record('gateway.payment_created', $transaction, [
            'provider' => 'doit',
            'invoice_id' => $invoice->id,
            'rail' => $rail,
            'amount' => $payAmount,
            'reference' => $transaction->reference,
        ], $actor);

        return $transaction;
    }

    /**
     * Verify PayBridge-Signature header: "t=<unix_ts>,v1=<hmac_sha256_hex>"
     * Signed payload: "{t}.{rawBody}" with 5-minute timestamp tolerance.
     */
    public function verifyWebhookSignature(?string $signatureHeader, string $rawBody, ?string $secret = null): bool
    {
        $signingSecret = $secret ?? (string) config('services.doit.webhook_secret');

        if (! $signatureHeader || $signingSecret === '') {
            return false;
        }

        $timestamp = null;
        $receivedSignature = null;

        foreach (explode(',', $signatureHeader) as $part) {
            $part = trim($part);
            if (str_starts_with($part, 't=')) {
                $timestamp = substr($part, 2);
            } elseif (str_starts_with($part, 'v1=')) {
                $receivedSignature = substr($part, 3);
            }
        }

        if (! $timestamp || ! ctype_digit($timestamp) || ! $receivedSignature) {
            return false;
        }

        $tolerance = (int) config('services.doit.webhook_tolerance', 300);
        if (abs(now()->timestamp - (int) $timestamp) > $tolerance) {
            return false;
        }

        $signedPayload = "{$timestamp}.{$rawBody}";
        $computedSignature = hash_hmac('sha256', $signedPayload, $signingSecret);

        return hash_equals($computedSignature, $receivedSignature);
    }

    /**
     * Process verified Doit.id webhook event idempotently.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleWebhook(array $payload): ?GatewayTransaction
    {
        $event = (string) ($payload['event'] ?? $payload['type'] ?? '');
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;

        $externalId = $data['id'] ?? $payload['id'] ?? null;
        $reference = $data['reference'] ?? $payload['reference'] ?? null;

        if (! $externalId && ! $reference) {
            return null;
        }

        return DB::transaction(function () use ($event, $externalId, $reference, $payload): ?GatewayTransaction {
            $transaction = GatewayTransaction::query()
                ->where('provider', 'doit')
                ->where(function ($q) use ($externalId, $reference): void {
                    if ($externalId) {
                        $q->where('external_id', $externalId);
                    }
                    if ($reference) {
                        $externalId
                            ? $q->orWhere('reference', $reference)
                            : $q->where('reference', $reference);
                    }
                })
                ->lockForUpdate()
                ->first();

            if (! $transaction) {
                return null;
            }

            $transaction->forceFill(['last_webhook_payload' => $payload])->save();

            if ($event === 'payment.paid') {
                // Strictly idempotent: do not record payment twice
                if ($transaction->status === GatewayTransactionStatus::Paid || $transaction->payment_id !== null) {
                    return $transaction;
                }

                $invoice = $transaction->invoice()->lockForUpdate()->first();
                $tutor = $transaction->tutor;

                if (! $invoice || ! $tutor || ! $invoice->status->isPayable()) {
                    return $transaction;
                }

                $payableAmount = min($transaction->amount, $invoice->remaining_amount);

                if ($payableAmount > 0) {
                    $payment = $this->billingService->recordPayment($tutor, $invoice, [
                        'amount' => $payableAmount,
                        'payment_date' => today()->toDateString(),
                        'method' => PaymentMethod::DoitGateway->value,
                        'reference_number' => $transaction->external_id ?? $transaction->reference,
                        'notes' => "Pembayaran otomatis via Doit.id ({$transaction->railLabel()})",
                    ]);

                    $transaction->forceFill([
                        'status' => GatewayTransactionStatus::Paid,
                        'paid_at' => now(),
                        'payment_id' => $payment->id,
                    ])->save();
                }

                return $transaction->fresh();
            }

            if ($event === 'payment.expired' && $transaction->status === GatewayTransactionStatus::Pending) {
                $transaction->forceFill(['status' => GatewayTransactionStatus::Expired])->save();
            } elseif ($event === 'payment.failed' && $transaction->status === GatewayTransactionStatus::Pending) {
                $transaction->forceFill(['status' => GatewayTransactionStatus::Failed])->save();
            }

            return $transaction->fresh();
        });
    }

    /**
     * Actively query Doit.id GET /v1/payments/{id} to synchronize status (useful both for
     * local development without webhook tunnel and as a fallback to webhooks).
     */
    public function syncPaymentStatus(GatewayTransaction $transaction): GatewayTransaction
    {
        if ($transaction->status === GatewayTransactionStatus::Paid || ! $transaction->external_id) {
            return $transaction;
        }

        if (! $this->isEnabledForTutor($transaction->tutor)) {
            return $transaction;
        }

        $apiKey = (string) config('services.doit.api_key');
        if ($apiKey === '') {
            return $transaction;
        }

        $baseUrl = $this->resolveSafeBaseUrl();
        $verifyOption = config('services.doit.verify_ssl', true)
            ? CaBundle::getSystemCaRootBundlePath()
            : false;

        try {
            $response = Http::withToken($apiKey)
                ->withHeaders(['Accept' => 'application/json'])
                ->withOptions(['verify' => $verifyOption])
                ->timeout(15)
                ->get("{$baseUrl}/v1/payments/{$transaction->external_id}");
        } catch (ConnectionException) {
            return $transaction;
        }

        if (! $response->successful()) {
            return $transaction;
        }

        $data = $response->json('data') ?? $response->json();
        $remoteStatus = mb_strtolower((string) ($data['status'] ?? ''));

        $event = match ($remoteStatus) {
            'paid', 'settled', 'completed' => 'payment.paid',
            'expired' => 'payment.expired',
            'failed', 'cancelled' => 'payment.failed',
            default => '',
        };

        if ($event === '') {
            return $transaction;
        }

        return $this->handleWebhook([
            'event' => $event,
            'data' => array_merge(is_array($data) ? $data : [], [
                'id' => $transaction->external_id,
                'reference' => $transaction->reference,
            ]),
        ]) ?? $transaction;
    }

    /**
     * OWASP A10 (SSRF Guard): Ensures the configured Doit.id endpoint uses HTTPS
     * and never targets loopback, link-local, or private network addresses.
     */
    private function resolveSafeBaseUrl(): string
    {
        $baseUrl = rtrim((string) config('services.doit.base_url', 'https://pay.doit.id'), '/');
        $parsed = parse_url($baseUrl);
        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower((string) ($parsed['host'] ?? ''));

        if ($scheme !== 'https' || $host === '') {
            throw ValidationException::withMessages([
                'gateway' => 'Konfigurasi endpoint payment gateway tidak valid (wajib HTTPS).',
            ]);
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0', 'metadata.google.internal'], true)) {
            throw ValidationException::withMessages([
                'gateway' => 'Endpoint payment gateway tidak diizinkan mengarah ke alamat internal.',
            ]);
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            $isPublicIp = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
            if (! $isPublicIp) {
                throw ValidationException::withMessages([
                    'gateway' => 'Endpoint payment gateway tidak diizinkan mengarah ke IP privat/internal.',
                ]);
            }
        }

        return $baseUrl;
    }
}
