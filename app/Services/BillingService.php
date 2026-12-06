<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentConfirmationStatus;
use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\PaymentConfirmation;
use App\Models\Receipt;
use App\Models\Student;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillingService
{
    public function __construct(
        private readonly AuditLogService $auditLog,
    ) {}
    /**
     * @param  array{
     *   issue_date?: ?string,
     *   due_date: string,
     *   discount_amount?: int,
     *   student_package_id?: ?int,
     *   notes?: ?string,
     *   issue_now?: bool
     * }  $data
     * @param  list<array{description: string, quantity: int, unit_price: int}>  $items
     */
    public function createInvoice(User $tutor, Student $student, array $data, array $items): Invoice
    {
        if (! $tutor->isTutor() || ! $tutor->isActive()) {
            throw new AuthorizationException('Hanya tutor aktif yang dapat membuat tagihan.');
        }

        $hasRelation = $student->tutorRelations()
            ->where('tutor_id', $tutor->id)
            ->exists();

        if (! $hasRelation) {
            throw new AuthorizationException('Anda tidak memiliki relasi dengan siswa ini.');
        }

        $parent = $student->parents()->orderByDesc('parent_student.is_primary')->first();

        if (! $parent) {
            throw ValidationException::withMessages([
                'student_id' => 'Siswa belum terhubung dengan akun wali murid.',
            ]);
        }

        if (count($items) === 0) {
            throw ValidationException::withMessages([
                'items' => 'Minimal satu rincian item tagihan wajib diisi.',
            ]);
        }

        $subtotal = 0;
        $preparedItems = [];

        foreach ($items as $item) {
            $qty = max(1, (int) $item['quantity']);
            $unitPrice = max(0, (int) $item['unit_price']);
            $lineTotal = $qty * $unitPrice;
            $subtotal += $lineTotal;

            $preparedItems[] = [
                'description' => trim($item['description']),
                'quantity' => $qty,
                'unit_price_snapshot' => $unitPrice,
                'line_total' => $lineTotal,
            ];
        }

        $discount = max(0, (int) ($data['discount_amount'] ?? 0));
        if ($discount > $subtotal) {
            throw ValidationException::withMessages([
                'discount_amount' => 'Diskon tidak boleh melebihi subtotal tagihan.',
            ]);
        }

        $totalAmount = $subtotal - $discount;
        if ($totalAmount <= 0) {
            throw ValidationException::withMessages([
                'items' => 'Total tagihan harus lebih besar dari Rp0.',
            ]);
        }

        $issueDate = isset($data['issue_date']) && $data['issue_date'] !== ''
            ? Carbon::parse($data['issue_date'])->startOfDay()
            : today();
        $dueDate = Carbon::parse($data['due_date'])->startOfDay();
        $issueNow = (bool) ($data['issue_now'] ?? true);

        return DB::transaction(function () use ($tutor, $student, $parent, $data, $preparedItems, $subtotal, $discount, $totalAmount, $issueDate, $dueDate, $issueNow): Invoice {
            $status = $issueNow
                ? ($dueDate->lt(today()) ? InvoiceStatus::Overdue : InvoiceStatus::Unpaid)
                : InvoiceStatus::Draft;

            $invoice = Invoice::create([
                'tutor_id' => $tutor->id,
                'student_id' => $student->id,
                'parent_id' => $parent->id,
                'student_package_id' => ($data['student_package_id'] ?? null) ?: null,
                'learning_session_id' => ($data['learning_session_id'] ?? null) ?: null,
                'invoice_number' => $this->generateNumber('INV'),
                'issue_date' => $issueDate,
                'due_date' => $dueDate,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'total_amount' => $totalAmount,
                'paid_amount' => 0,
                'remaining_amount' => $totalAmount,
                'status' => $status,
                'notes' => ($data['notes'] ?? null) ?: null,
                'issued_at' => $issueNow ? now() : null,
            ]);

            foreach ($preparedItems as $item) {
                InvoiceItem::create($item + [
                    'invoice_id' => $invoice->id,
                    'created_at' => now(),
                ]);
            }

            $this->auditLog->record('invoice.created', $invoice, [
                'invoice_number' => $invoice->invoice_number,
                'total_amount' => $invoice->total_amount,
            ], $tutor);

            return $invoice->fresh(['items', 'student', 'parent']);
        });
    }

    public function issueInvoice(User $tutor, Invoice $invoice): Invoice
    {
        if ($invoice->tutor_id !== $tutor->id) {
            throw new AuthorizationException('Anda tidak memiliki izin menerbitkan tagihan ini.');
        }

        if ($invoice->status !== InvoiceStatus::Draft) {
            throw ValidationException::withMessages([
                'invoice' => 'Hanya tagihan berstatus Draft yang dapat diterbitkan.',
            ]);
        }

        $invoice->forceFill([
            'status' => $invoice->due_date->lt(today()) ? InvoiceStatus::Overdue : InvoiceStatus::Unpaid,
            'issued_at' => now(),
        ])->save();

        return $invoice->fresh();
    }

    /**
     * Record a direct payment (full or partial/installment) against an invoice,
     * deriving invoice status strictly from valid allocations and issuing a receipt.
     *
     * @param  array{amount: int, payment_date?: ?string, method: string, reference_number?: ?string, notes?: ?string}  $data
     */
    public function recordPayment(User $tutor, Invoice $invoice, array $data): Payment
    {
        if (! $tutor->isTutor() || ! $tutor->isActive() || $invoice->tutor_id !== $tutor->id) {
            throw new AuthorizationException('Anda tidak memiliki izin mencatat pembayaran pada tagihan ini.');
        }

        $amount = (int) $data['amount'];
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal pembayaran harus lebih besar dari Rp0.',
            ]);
        }

        return DB::transaction(function () use ($tutor, $invoice, $data, $amount): Payment {
            /** @var Invoice $locked */
            $locked = Invoice::query()
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->status->isPayable()) {
                throw ValidationException::withMessages([
                    'invoice' => 'Tagihan ini tidak dapat menerima pembayaran pada status saat ini.',
                ]);
            }

            if ($amount > $locked->remaining_amount) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pembayaran melebihi sisa tagihan (Rp'.number_format($locked->remaining_amount, 0, ',', '.').').',
                ]);
            }

            $paymentDate = isset($data['payment_date']) && $data['payment_date'] !== ''
                ? Carbon::parse($data['payment_date'])->toDateString()
                : today()->toDateString();

            $payment = Payment::create([
                'tutor_id' => $locked->tutor_id,
                'parent_id' => $locked->parent_id,
                'student_id' => $locked->student_id,
                'payment_number' => $this->generateNumber('PAY'),
                'payment_date' => $paymentDate,
                'amount' => $amount,
                'method' => PaymentMethod::from($data['method']),
                'reference_number' => ($data['reference_number'] ?? null) ?: null,
                'notes' => ($data['notes'] ?? null) ?: null,
                'recorded_by_user_id' => $tutor->id,
            ]);

            PaymentAllocation::create([
                'payment_id' => $payment->id,
                'invoice_id' => $locked->id,
                'amount' => $amount,
                'created_at' => now(),
            ]);

            Receipt::create([
                'payment_id' => $payment->id,
                'invoice_id' => $locked->id,
                'tutor_id' => $locked->tutor_id,
                'parent_id' => $locked->parent_id,
                'receipt_number' => $this->generateNumber('KWT'),
                'issued_at' => now(),
                'amount' => $amount,
                'created_at' => now(),
            ]);

            $this->recalculateInvoiceFromAllocations($locked);

            $this->auditLog->record('payment.recorded', $payment, [
                'payment_number' => $payment->payment_number,
                'invoice_id' => $locked->id,
                'amount' => $amount,
                'method' => $payment->method->value,
            ], $tutor);

            return $payment->fresh(['allocations', 'receipt']);
        });
    }

    /**
     * Parent submits payment proof for tutor verification.
     * Status is ALWAYS pending; parent can never self-approve.
     *
     * @param  array{submitted_amount: int, payment_date: string, method: string, sender_name?: ?string, reference_number?: ?string, proof_path: string, proof_name: string, notes?: ?string}  $data
     */
    public function submitPaymentConfirmation(User $parent, Invoice $invoice, array $data): PaymentConfirmation
    {
        if (! $parent->isParent() || ! $parent->isActive() || $invoice->parent_id !== $parent->id) {
            throw new AuthorizationException('Anda tidak memiliki izin mengirim konfirmasi untuk tagihan ini.');
        }

        if (! $invoice->status->isPayable()) {
            throw ValidationException::withMessages([
                'invoice' => 'Tagihan ini tidak dalam status dapat dibayar.',
            ]);
        }

        $submittedAmount = (int) $data['submitted_amount'];
        if ($submittedAmount <= 0 || $submittedAmount > $invoice->remaining_amount) {
            throw ValidationException::withMessages([
                'submitted_amount' => 'Nominal konfirmasi harus antara Rp1 hingga sisa tagihan (Rp'.number_format($invoice->remaining_amount, 0, ',', '.').').',
            ]);
        }

        return DB::transaction(function () use ($parent, $invoice, $data, $submittedAmount): PaymentConfirmation {
            /** @var Invoice $locked */
            $locked = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            $confirmation = PaymentConfirmation::create([
                'invoice_id' => $locked->id,
                'tutor_id' => $locked->tutor_id,
                'parent_id' => $parent->id,
                'submitted_amount' => $submittedAmount,
                'payment_date' => Carbon::parse($data['payment_date'])->toDateString(),
                'method' => PaymentMethod::from($data['method']),
                'sender_name' => ($data['sender_name'] ?? null) ?: null,
                'reference_number' => ($data['reference_number'] ?? null) ?: null,
                'proof_path' => $data['proof_path'],
                'proof_name' => $data['proof_name'],
                'notes' => ($data['notes'] ?? null) ?: null,
                'status' => PaymentConfirmationStatus::Pending,
            ]);

            if ($locked->remaining_amount > 0) {
                $locked->update(['status' => InvoiceStatus::AwaitingVerification]);
            }

            return $confirmation;
        });
    }

    /**
     * Only the owning tutor can approve a parent's payment confirmation.
     */
    public function approveConfirmation(User $tutor, PaymentConfirmation $confirmation): Payment
    {
        if (! $tutor->isTutor() || ! $tutor->isActive() || $confirmation->tutor_id !== $tutor->id) {
            throw new AuthorizationException('Hanya tutor pemilik tagihan yang dapat menyetujui konfirmasi pembayaran.');
        }

        return DB::transaction(function () use ($tutor, $confirmation): Payment {
            /** @var PaymentConfirmation $lockedConf */
            $lockedConf = PaymentConfirmation::query()
                ->whereKey($confirmation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedConf->status !== PaymentConfirmationStatus::Pending) {
                throw ValidationException::withMessages([
                    'confirmation' => 'Konfirmasi pembayaran ini sudah diproses sebelumnya.',
                ]);
            }

            $payment = $this->recordPayment($tutor, $lockedConf->invoice, [
                'amount' => $lockedConf->submitted_amount,
                'payment_date' => $lockedConf->payment_date->toDateString(),
                'method' => $lockedConf->method->value,
                'reference_number' => $lockedConf->reference_number,
                'notes' => 'Verifikasi konfirmasi wali murid'.($lockedConf->sender_name ? " ({$lockedConf->sender_name})" : ''),
            ]);

            $lockedConf->forceFill([
                'status' => PaymentConfirmationStatus::Approved,
                'reviewed_by_user_id' => $tutor->id,
                'reviewed_at' => now(),
                'payment_id' => $payment->id,
            ])->save();

            return $payment;
        });
    }

    public function rejectConfirmation(User $tutor, PaymentConfirmation $confirmation, string $reason): PaymentConfirmation
    {
        if (! $tutor->isTutor() || ! $tutor->isActive() || $confirmation->tutor_id !== $tutor->id) {
            throw new AuthorizationException('Hanya tutor pemilik tagihan yang dapat menolak konfirmasi pembayaran.');
        }

        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($tutor, $confirmation, $reason): PaymentConfirmation {
            /** @var PaymentConfirmation $lockedConf */
            $lockedConf = PaymentConfirmation::query()
                ->whereKey($confirmation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedConf->status !== PaymentConfirmationStatus::Pending) {
                throw ValidationException::withMessages([
                    'confirmation' => 'Konfirmasi pembayaran ini sudah diproses sebelumnya.',
                ]);
            }

            $lockedConf->forceFill([
                'status' => PaymentConfirmationStatus::Rejected,
                'reviewed_by_user_id' => $tutor->id,
                'reviewed_at' => now(),
                'rejection_reason' => trim($reason),
            ])->save();

            $invoice = Invoice::query()->whereKey($lockedConf->invoice_id)->lockForUpdate()->firstOrFail();
            $this->recalculateInvoiceFromAllocations($invoice);

            return $lockedConf->fresh();
        });
    }

    public function cancelInvoice(User $tutor, Invoice $invoice): Invoice
    {
        if ($invoice->tutor_id !== $tutor->id) {
            throw new AuthorizationException('Anda tidak memiliki izin membatalkan tagihan ini.');
        }

        if ($invoice->paid_amount > 0) {
            throw ValidationException::withMessages([
                'invoice' => 'Tagihan yang sudah memiliki pembayaran tidak dapat dibatalkan.',
            ]);
        }

        $invoice->update(['status' => InvoiceStatus::Cancelled]);

        return $invoice->fresh();
    }

    private function recalculateInvoiceFromAllocations(Invoice $invoice): void
    {
        $paidAmount = (int) PaymentAllocation::query()
            ->where('invoice_id', $invoice->id)
            ->sum('amount');

        $remainingAmount = max(0, $invoice->total_amount - $paidAmount);

        $hasPendingConfirmation = PaymentConfirmation::query()
            ->where('invoice_id', $invoice->id)
            ->where('status', PaymentConfirmationStatus::Pending->value)
            ->exists();

        if ($remainingAmount === 0) {
            $status = InvoiceStatus::Paid;
            $paidAt = $invoice->paid_at ?? now();
        } elseif ($hasPendingConfirmation) {
            $status = InvoiceStatus::AwaitingVerification;
            $paidAt = null;
        } elseif ($paidAmount > 0) {
            $status = InvoiceStatus::PartiallyPaid;
            $paidAt = null;
        } elseif ($invoice->due_date->lt(today())) {
            $status = InvoiceStatus::Overdue;
            $paidAt = null;
        } else {
            $status = InvoiceStatus::Unpaid;
            $paidAt = null;
        }

        $invoice->forceFill([
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'status' => $status,
            'paid_at' => $paidAt,
        ])->save();
    }

    private function generateNumber(string $prefix): string
    {
        return $prefix.'-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
    }
}
