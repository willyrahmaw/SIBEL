<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\BillingType;
use App\Enums\LearningMode;
use App\Enums\RelationStatus;
use App\Enums\SessionStatus;
use App\Enums\StudentPackageStatus;
use App\Models\Attendance;
use App\Models\Invoice;
use App\Models\LearningSession;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentPackage;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LearningSessionService
{
    public function __construct(
        private readonly PackageQuotaService $quotaService,
        private readonly BillingService $billingService,
    ) {}

    /**
     * @param  array{
     *   session_date: string,
     *   started_at: string,
     *   ended_at: string,
     *   learning_mode: string,
     *   location_or_link?: ?string,
     *   schedule_id?: ?int,
     *   subject_id?: ?int,
     *   student_package_id?: ?int,
     *   topic?: ?string
     * }  $data
     */
    public function createSession(User $tutor, Student $student, array $data): LearningSession
    {
        if (! $tutor->isTutor() || ! $tutor->isActive()) {
            throw new AuthorizationException('Hanya tutor aktif yang dapat membuat sesi belajar.');
        }

        $hasActiveRelation = $student->tutorRelations()
            ->where('tutor_id', $tutor->id)
            ->where('status', RelationStatus::Active->value)
            ->exists();

        if (! $hasActiveRelation) {
            throw new AuthorizationException('Sesi belajar hanya dapat dibuat untuk siswa dengan relasi mengajar aktif.');
        }

        $startTime = $this->normalizeTime($data['started_at']);
        $endTime = $this->normalizeTime($data['ended_at']);

        if ($endTime <= $startTime) {
            throw ValidationException::withMessages([
                'ended_at' => 'Waktu selesai harus lebih akhir dari waktu mulai.',
            ]);
        }

        $dateStr = Carbon::parse($data['session_date'])->toDateString();

        $tutorConflict = LearningSession::query()
            ->where('tutor_id', $tutor->id)
            ->whereDate('session_date', $dateStr)
            ->whereNotIn('status', [SessionStatus::Cancelled->value])
            ->where('started_at', '<', $endTime)
            ->where('ended_at', '>', $startTime)
            ->exists();

        if ($tutorConflict) {
            throw ValidationException::withMessages([
                'started_at' => 'Anda sudah memiliki sesi belajar lain pada waktu yang bentrok di tanggal tersebut.',
            ]);
        }

        $studentConflict = LearningSession::query()
            ->where('student_id', $student->id)
            ->whereDate('session_date', $dateStr)
            ->whereNotIn('status', [SessionStatus::Cancelled->value])
            ->where('started_at', '<', $endTime)
            ->where('ended_at', '>', $startTime)
            ->exists();

        if ($studentConflict) {
            throw ValidationException::withMessages([
                'started_at' => "Siswa {$student->name} sudah memiliki sesi belajar lain pada waktu tersebut.",
            ]);
        }

        $studentPackageId = ($data['student_package_id'] ?? null) ?: null;
        if ($studentPackageId !== null) {
            $validPkg = StudentPackage::query()
                ->where('id', $studentPackageId)
                ->where('tutor_id', $tutor->id)
                ->where('student_id', $student->id)
                ->exists();

            if (! $validPkg) {
                throw new AuthorizationException('Paket siswa tidak valid untuk sesi ini.');
            }
        }

        $scheduleId = ($data['schedule_id'] ?? null) ?: null;
        if ($scheduleId !== null) {
            $validSchedule = Schedule::query()
                ->where('id', $scheduleId)
                ->where('tutor_id', $tutor->id)
                ->where('student_id', $student->id)
                ->exists();

            if (! $validSchedule) {
                throw new AuthorizationException('Jadwal tidak valid untuk sesi ini.');
            }
        }

        $durationMinutes = (int) Carbon::createFromFormat('H:i:s', $startTime)
            ->diffInMinutes(Carbon::createFromFormat('H:i:s', $endTime));

        return LearningSession::create([
            'tutor_id' => $tutor->id,
            'student_id' => $student->id,
            'schedule_id' => $scheduleId,
            'subject_id' => ($data['subject_id'] ?? null) ?: null,
            'student_package_id' => $studentPackageId,
            'session_date' => $dateStr,
            'started_at' => $startTime,
            'ended_at' => $endTime,
            'duration_minutes' => $durationMinutes,
            'learning_mode' => LearningMode::from($data['learning_mode']),
            'location_or_link' => ($data['location_or_link'] ?? null) ?: null,
            'status' => SessionStatus::Scheduled,
            'topic' => ($data['topic'] ?? null) ?: null,
        ]);
    }

    /**
     * Complete a learning session, record attendance & notes, and deduct package quota idempotently (at most once).
     *
     * @param  array{
     *   attendance_status: string,
     *   attendance_notes?: ?string,
     *   topic: string,
     *   summary?: ?string,
     *   homework_notes?: ?string
     * }  $data
     */
    public function completeSession(User $tutor, LearningSession $session, array $data): LearningSession
    {
        if (! $tutor->isTutor() || ! $tutor->isActive() || $session->tutor_id !== $tutor->id) {
            throw new AuthorizationException('Anda tidak memiliki izin menyelesaikan sesi belajar ini.');
        }

        if ($session->status === SessionStatus::Cancelled) {
            throw ValidationException::withMessages([
                'session' => 'Sesi yang sudah dibatalkan tidak dapat diselesaikan.',
            ]);
        }

        $attendanceStatus = AttendanceStatus::from($data['attendance_status']);

        return DB::transaction(function () use ($tutor, $session, $data, $attendanceStatus): LearningSession {
            /** @var LearningSession $locked */
            $locked = LearningSession::query()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked->forceFill([
                'status' => SessionStatus::Completed,
                'topic' => trim($data['topic']),
                'summary' => ($data['summary'] ?? null) ?: null,
                'homework_notes' => ($data['homework_notes'] ?? null) ?: null,
                'completed_at' => $locked->completed_at ?? now(),
            ])->save();

            Attendance::updateOrCreate(
                ['learning_session_id' => $locked->id],
                [
                    'student_id' => $locked->student_id,
                    'status' => $attendanceStatus,
                    'notes' => ($data['attendance_notes'] ?? null) ?: null,
                    'recorded_by_user_id' => $tutor->id,
                    'recorded_at' => now(),
                ]
            );

            if ($locked->student_package_id && $attendanceStatus->deductsQuota()) {
                $package = StudentPackage::query()->find($locked->student_package_id);

                if ($package && $package->isQuotaBased() && ($package->status === StudentPackageStatus::Active || $locked->quota_deducted_at !== null)) {
                    $this->quotaService->deductSessionQuota(
                        studentPackage: $package,
                        idempotencyKey: "session-deduction:{$locked->id}",
                        referenceType: 'learning_session',
                        referenceId: $locked->id,
                        reason: "Sesi selesai ({$locked->session_date->format('d/m/Y')}): {$locked->topic}",
                        actor: $tutor,
                    );

                    if ($locked->quota_deducted_at === null) {
                        $locked->forceFill(['quota_deducted_at' => now()])->save();
                    }
                } elseif (
                    $package
                    && $package->billing_type === BillingType::PerSession
                    && $package->price_snapshot > 0
                    && ! Invoice::query()->where('learning_session_id', $locked->id)->exists()
                ) {
                    $this->billingService->createInvoice(
                        tutor: $tutor,
                        student: $locked->student,
                        data: [
                            'due_date' => today()->addDays(7)->toDateString(),
                            'student_package_id' => $package->id,
                            'learning_session_id' => $locked->id,
                            'issue_now' => true,
                            'notes' => "Tagihan otomatis sesi {$locked->session_date->translatedFormat('j M Y')}",
                        ],
                        items: [[
                            'description' => "{$package->package_name_snapshot} — {$locked->topic} ({$locked->session_date->translatedFormat('j M Y')})",
                            'quantity' => 1,
                            'unit_price' => $package->price_snapshot,
                        ]],
                    );
                }
            }

            return $locked->fresh(['attendance', 'student', 'subject', 'studentPackage']);
        });
    }

    public function cancelSession(User $tutor, LearningSession $session): LearningSession
    {
        if ($session->tutor_id !== $tutor->id) {
            throw new AuthorizationException('Anda tidak memiliki izin membatalkan sesi ini.');
        }

        if ($session->status === SessionStatus::Completed) {
            throw ValidationException::withMessages([
                'session' => 'Sesi yang sudah selesai tidak dapat dibatalkan.',
            ]);
        }

        $session->update(['status' => SessionStatus::Cancelled]);

        return $session->fresh();
    }

    private function normalizeTime(string $time): string
    {
        $clean = trim($time);

        return strlen($clean) === 5 ? $clean.':00' : $clean;
    }
}
