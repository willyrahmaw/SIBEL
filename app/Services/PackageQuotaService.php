<?php

namespace App\Services;

use App\Enums\BillingType;
use App\Enums\QuotaLedgerEntryType;
use App\Enums\RelationStatus;
use App\Enums\StudentPackageStatus;
use App\Models\SessionQuotaLedger;
use App\Models\Student;
use App\Models\StudentPackage;
use App\Models\TutoringPackage;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PackageQuotaService
{
    /**
     * Assign a tutoring package to an active student of the tutor, snapshotting package terms
     * and recording the initial quota grant in the immutable ledger.
     *
     * @param  array{starts_at?: ?string, notes?: ?string}  $options
     */
    public function assignPackageToStudent(
        User $tutor,
        Student $student,
        TutoringPackage $package,
        array $options = [],
    ): StudentPackage {
        if (! $tutor->isTutor() || ! $tutor->isActive() || $package->tutor_id !== $tutor->id) {
            throw new AuthorizationException('Anda tidak memiliki izin menggunakan paket belajar ini.');
        }

        if (! $package->is_active) {
            throw ValidationException::withMessages([
                'package_id' => 'Paket belajar yang dipilih sedang nonaktif.',
            ]);
        }

        $hasActiveRelation = $student->tutorRelations()
            ->where('tutor_id', $tutor->id)
            ->where('status', RelationStatus::Active->value)
            ->exists();

        if (! $hasActiveRelation) {
            throw new AuthorizationException('Paket hanya dapat diberikan kepada siswa dengan relasi mengajar aktif.');
        }

        $startsAt = isset($options['starts_at']) && $options['starts_at'] !== ''
            ? Carbon::parse($options['starts_at'])->startOfDay()
            : today();

        $expiresAt = $package->validity_days
            ? $startsAt->copy()->addDays($package->validity_days)
            : null;

        $initialQuota = $package->billing_type === BillingType::PackageQuota
            ? (int) ($package->session_count ?? 0)
            : 0;

        return DB::transaction(function () use ($tutor, $student, $package, $startsAt, $expiresAt, $initialQuota, $options): StudentPackage {
            $studentPackage = StudentPackage::create([
                'tutor_id' => $tutor->id,
                'student_id' => $student->id,
                'tutoring_package_id' => $package->id,
                'package_name_snapshot' => $package->name,
                'billing_type' => $package->billing_type,
                'price_snapshot' => $package->price,
                'session_count_snapshot' => $initialQuota,
                'duration_minutes_snapshot' => $package->duration_minutes,
                'remaining_sessions' => $initialQuota,
                'status' => StudentPackageStatus::Active,
                'starts_at' => $startsAt,
                'expires_at' => $expiresAt,
                'notes' => ($options['notes'] ?? null) ?: null,
            ]);

            if ($initialQuota > 0) {
                SessionQuotaLedger::create([
                    'student_package_id' => $studentPackage->id,
                    'tutor_id' => $tutor->id,
                    'student_id' => $student->id,
                    'entry_type' => QuotaLedgerEntryType::InitialGrant,
                    'delta' => $initialQuota,
                    'balance_after' => $initialQuota,
                    'reference_type' => 'student_package',
                    'reference_id' => $studentPackage->id,
                    'idempotency_key' => "initial-grant:{$studentPackage->id}",
                    'reason' => "Kuota awal paket {$package->name}",
                    'created_by_user_id' => $tutor->id,
                    'created_at' => now(),
                ]);
            }

            return $studentPackage->fresh();
        });
    }

    /**
     * Deduct 1 session from a quota-based student package idempotently.
     * Calling this repeatedly with the same idempotency_key will NOT deduct twice.
     */
    public function deductSessionQuota(
        StudentPackage $studentPackage,
        string $idempotencyKey,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $reason = null,
        ?User $actor = null,
    ): SessionQuotaLedger {
        return DB::transaction(function () use ($studentPackage, $idempotencyKey, $referenceType, $referenceId, $reason, $actor): SessionQuotaLedger {
            $existing = SessionQuotaLedger::query()
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                return $existing;
            }

            /** @var StudentPackage $locked */
            $locked = StudentPackage::query()
                ->whereKey($studentPackage->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isQuotaBased()) {
                throw ValidationException::withMessages([
                    'student_package' => 'Paket ini bukan paket berbasis kuota sesi.',
                ]);
            }

            if ($locked->status !== StudentPackageStatus::Active) {
                throw ValidationException::withMessages([
                    'student_package' => 'Paket siswa tidak dalam status aktif.',
                ]);
            }

            if ($locked->remaining_sessions < 1) {
                throw ValidationException::withMessages([
                    'student_package' => 'Sisa kuota sesi pada paket ini sudah habis.',
                ]);
            }

            $newBalance = $locked->remaining_sessions - 1;
            $newStatus = $newBalance === 0
                ? StudentPackageStatus::Exhausted
                : StudentPackageStatus::Active;

            $locked->forceFill([
                'remaining_sessions' => $newBalance,
                'status' => $newStatus,
            ])->save();

            return SessionQuotaLedger::create([
                'student_package_id' => $locked->id,
                'tutor_id' => $locked->tutor_id,
                'student_id' => $locked->student_id,
                'entry_type' => QuotaLedgerEntryType::SessionDeduction,
                'delta' => -1,
                'balance_after' => $newBalance,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'idempotency_key' => $idempotencyKey,
                'reason' => $reason ?? 'Pemakaian 1 sesi belajar',
                'created_by_user_id' => $actor?->id,
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Perform a documented manual quota adjustment (+ or -) recorded in the ledger.
     */
    public function adjustQuota(
        User $tutor,
        StudentPackage $studentPackage,
        int $delta,
        string $reason,
    ): SessionQuotaLedger {
        if (! $tutor->isTutor() || ! $tutor->isActive() || $studentPackage->tutor_id !== $tutor->id) {
            throw new AuthorizationException('Anda tidak memiliki izin menyesuaikan kuota paket ini.');
        }

        if ($delta === 0) {
            throw ValidationException::withMessages([
                'delta' => 'Perubahan kuota tidak boleh 0.',
            ]);
        }

        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan penyesuaian kuota wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($tutor, $studentPackage, $delta, $reason): SessionQuotaLedger {
            /** @var StudentPackage $locked */
            $locked = StudentPackage::query()
                ->whereKey($studentPackage->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isQuotaBased()) {
                throw ValidationException::withMessages([
                    'student_package' => 'Penyesuaian kuota hanya berlaku untuk paket berbasis kuota sesi.',
                ]);
            }

            $newBalance = $locked->remaining_sessions + $delta;

            if ($newBalance < 0) {
                throw ValidationException::withMessages([
                    'delta' => 'Sisa kuota tidak boleh menjadi negatif.',
                ]);
            }

            $newStatus = $locked->status;
            if ($locked->status !== StudentPackageStatus::Cancelled && $locked->status !== StudentPackageStatus::Expired) {
                $newStatus = $newBalance === 0
                    ? StudentPackageStatus::Exhausted
                    : StudentPackageStatus::Active;
            }

            $locked->forceFill([
                'remaining_sessions' => $newBalance,
                'status' => $newStatus,
            ])->save();

            return SessionQuotaLedger::create([
                'student_package_id' => $locked->id,
                'tutor_id' => $locked->tutor_id,
                'student_id' => $locked->student_id,
                'entry_type' => QuotaLedgerEntryType::ManualAdjustment,
                'delta' => $delta,
                'balance_after' => $newBalance,
                'reference_type' => 'manual_adjustment',
                'reference_id' => null,
                'idempotency_key' => null,
                'reason' => trim($reason),
                'created_by_user_id' => $tutor->id,
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Quick-renew an existing student package (copies the underlying tutoring package
     * and optionally generates an issued invoice).
     *
     * @return array{student_package: StudentPackage, invoice: ?\App\Models\Invoice}
     */
    public function renewStudentPackage(
        User $tutor,
        StudentPackage $oldPackage,
        bool $createInvoice = true,
    ): array {
        if (! $tutor->isTutor() || ! $tutor->isActive() || $oldPackage->tutor_id !== $tutor->id) {
            throw new AuthorizationException('Anda tidak memiliki izin memperpanjang paket siswa ini.');
        }

        $tutoringPackage = $oldPackage->tutoringPackage;
        if (! $tutoringPackage || ! $tutoringPackage->is_active) {
            throw ValidationException::withMessages([
                'package' => 'Paket belajar sumber sudah tidak aktif atau dihapus. Silakan tetapkan paket baru secara manual.',
            ]);
        }

        $student = $oldPackage->student()->firstOrFail();

        $newStudentPackage = $this->assignPackageToStudent($tutor, $student, $tutoringPackage, [
            'starts_at' => today()->toDateString(),
            'notes' => "Perpanjangan otomatis dari paket #{$oldPackage->id} ({$oldPackage->package_name_snapshot})",
        ]);

        $invoice = null;
        if ($createInvoice && $newStudentPackage->isQuotaBased() && $newStudentPackage->price_snapshot > 0) {
            $invoice = app(BillingService::class)->createInvoice(
                tutor: $tutor,
                student: $student,
                data: [
                    'student_package_id' => $newStudentPackage->id,
                    'issue_date' => today()->toDateString(),
                    'due_date' => today()->addDays(7)->toDateString(),
                    'notes' => "Tagihan perpanjangan paket {$newStudentPackage->package_name_snapshot}",
                    'issue_now' => true,
                ],
                items: [[
                    'description' => "{$newStudentPackage->package_name_snapshot} ({$newStudentPackage->session_count_snapshot} sesi)",
                    'quantity' => 1,
                    'unit_price' => $newStudentPackage->price_snapshot,
                ]],
            );
        }

        return [
            'student_package' => $newStudentPackage,
            'invoice' => $invoice,
        ];
    }
}
