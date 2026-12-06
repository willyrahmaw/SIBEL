<?php

namespace App\Services;

use App\Enums\LearningMode;
use App\Enums\RelationStatus;
use App\Enums\ScheduleStatus;
use App\Enums\ScheduleType;
use App\Models\Schedule;
use App\Models\ScheduleException;
use App\Models\Student;
use App\Models\StudentPackage;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleService
{
    /**
     * @param  array{
     *   title: string,
     *   schedule_type: string,
     *   learning_mode: string,
     *   location_or_link?: ?string,
     *   subject_id?: ?int,
     *   student_package_id?: ?int,
     *   day_of_week?: ?int,
     *   scheduled_date?: ?string,
     *   effective_from?: ?string,
     *   effective_until?: ?string,
     *   start_time: string,
     *   end_time: string,
     *   notes?: ?string
     * }  $data
     */
    public function createSchedule(User $tutor, Student $student, array $data): Schedule
    {
        if (! $tutor->isTutor() || ! $tutor->isActive()) {
            throw new AuthorizationException('Hanya tutor aktif yang dapat membuat jadwal.');
        }

        $hasActiveRelation = $student->tutorRelations()
            ->where('tutor_id', $tutor->id)
            ->where('status', RelationStatus::Active->value)
            ->exists();

        if (! $hasActiveRelation) {
            throw new AuthorizationException('Jadwal hanya dapat dibuat untuk siswa dengan relasi mengajar aktif.');
        }

        $startTime = $this->normalizeTime($data['start_time']);
        $endTime = $this->normalizeTime($data['end_time']);

        if ($endTime <= $startTime) {
            throw ValidationException::withMessages([
                'end_time' => 'Waktu selesai harus lebih akhir dari waktu mulai.',
            ]);
        }

        $type = ScheduleType::from($data['schedule_type']);

        if ($type === ScheduleType::OneTime) {
            if (empty($data['scheduled_date'])) {
                throw ValidationException::withMessages([
                    'scheduled_date' => 'Tanggal jadwal wajib diisi untuk jadwal satu kali.',
                ]);
            }

            $date = Carbon::parse($data['scheduled_date'])->startOfDay();
            $dayOfWeek = $date->dayOfWeekIso;
            $effectiveFrom = $date->copy();
            $effectiveUntil = $date->copy();
            $scheduledDate = $date->copy();
        } else {
            if (empty($data['effective_from']) || empty($data['effective_until'])) {
                throw ValidationException::withMessages([
                    'effective_until' => 'Jadwal berulang wajib memiliki tanggal mulai dan tanggal berakhir.',
                ]);
            }

            $effectiveFrom = Carbon::parse($data['effective_from'])->startOfDay();
            $effectiveUntil = Carbon::parse($data['effective_until'])->startOfDay();

            if ($effectiveUntil->lt($effectiveFrom)) {
                throw ValidationException::withMessages([
                    'effective_until' => 'Tanggal berakhir harus sama atau setelah tanggal mulai.',
                ]);
            }

            $dayOfWeek = (int) ($data['day_of_week'] ?? $effectiveFrom->dayOfWeekIso);
            if ($dayOfWeek < 1 || $dayOfWeek > 7) {
                throw ValidationException::withMessages([
                    'day_of_week' => 'Hari jadwal tidak valid.',
                ]);
            }
            $scheduledDate = null;
        }

        $studentPackageId = ($data['student_package_id'] ?? null) ?: null;
        if ($studentPackageId !== null) {
            $validPkg = StudentPackage::query()
                ->where('id', $studentPackageId)
                ->where('tutor_id', $tutor->id)
                ->where('student_id', $student->id)
                ->exists();

            if (! $validPkg) {
                throw new AuthorizationException('Paket siswa yang dipilih tidak valid untuk siswa ini.');
            }
        }

        $this->assertNoConflict(
            tutor: $tutor,
            student: $student,
            dayOfWeek: $dayOfWeek,
            effectiveFrom: $effectiveFrom,
            effectiveUntil: $effectiveUntil,
            startTime: $startTime,
            endTime: $endTime,
        );

        return Schedule::create([
            'tutor_id' => $tutor->id,
            'student_id' => $student->id,
            'subject_id' => ($data['subject_id'] ?? null) ?: null,
            'student_package_id' => $studentPackageId,
            'title' => trim($data['title']),
            'schedule_type' => $type,
            'learning_mode' => LearningMode::from($data['learning_mode']),
            'location_or_link' => ($data['location_or_link'] ?? null) ?: null,
            'day_of_week' => $dayOfWeek,
            'scheduled_date' => $scheduledDate,
            'effective_from' => $effectiveFrom,
            'effective_until' => $effectiveUntil,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'status' => ScheduleStatus::Active,
            'notes' => ($data['notes'] ?? null) ?: null,
        ]);
    }

    /**
     * Create recurring schedules across multiple days of the week atomically.
     * If any selected day conflicts, no partial schedules are persisted.
     *
     * @param  list<int|string>  $daysOfWeek
     * @param  array<string, mixed>  $data
     * @return Collection<int, Schedule>
     */
    public function createRecurringSchedulesForDays(User $tutor, Student $student, array $daysOfWeek, array $data): Collection
    {
        $uniqueDays = collect($daysOfWeek)
            ->map(fn ($d) => (int) $d)
            ->filter(fn (int $d) => $d >= 1 && $d <= 7)
            ->unique()
            ->sort()
            ->values();

        if ($uniqueDays->isEmpty()) {
            throw ValidationException::withMessages([
                'daysOfWeek' => 'Pilih minimal satu hari untuk jadwal berulang.',
            ]);
        }

        return DB::transaction(function () use ($tutor, $student, $uniqueDays, $data): Collection {
            $created = collect();

            foreach ($uniqueDays as $day) {
                $created->push($this->createSchedule($tutor, $student, array_merge($data, [
                    'schedule_type' => ScheduleType::Recurring->value,
                    'day_of_week' => $day,
                ])));
            }

            return $created;
        });
    }

    public function assertNoConflict(
        User $tutor,
        Student $student,
        int $dayOfWeek,
        Carbon $effectiveFrom,
        Carbon $effectiveUntil,
        string $startTime,
        string $endTime,
        ?int $ignoreScheduleId = null,
    ): void {
        $fromStr = $effectiveFrom->toDateString();
        $untilStr = $effectiveUntil->toDateString();

        $tutorConflict = Schedule::query()
            ->where('tutor_id', $tutor->id)
            ->where('status', ScheduleStatus::Active->value)
            ->where('day_of_week', $dayOfWeek)
            ->whereDate('effective_from', '<=', $untilStr)
            ->whereDate('effective_until', '>=', $fromStr)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->when($ignoreScheduleId, fn ($q) => $q->where('id', '!=', $ignoreScheduleId))
            ->with('student:id,name')
            ->first();

        if ($tutorConflict) {
            throw ValidationException::withMessages([
                'start_time' => "Bentrok dengan jadwal Anda bersama {$tutorConflict->student->name} ({$tutorConflict->dayLabel()}, {$tutorConflict->formattedTimeRange()}).",
            ]);
        }

        $studentConflict = Schedule::query()
            ->where('student_id', $student->id)
            ->where('status', ScheduleStatus::Active->value)
            ->where('day_of_week', $dayOfWeek)
            ->whereDate('effective_from', '<=', $untilStr)
            ->whereDate('effective_until', '>=', $fromStr)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->when($ignoreScheduleId, fn ($q) => $q->where('id', '!=', $ignoreScheduleId))
            ->with('tutor:id,name')
            ->first();

        if ($studentConflict) {
            throw ValidationException::withMessages([
                'start_time' => "Siswa {$student->name} sudah memiliki jadwal lain pada {$studentConflict->dayLabel()} pukul {$studentConflict->formattedTimeRange()}.",
            ]);
        }
    }

    public function cancelOccurrence(User $tutor, Schedule $schedule, string $exceptionDate, ?string $reason = null): ScheduleException
    {
        if ($schedule->tutor_id !== $tutor->id) {
            throw new AuthorizationException('Anda tidak memiliki izin mengubah jadwal ini.');
        }

        return ScheduleException::updateOrCreate(
            [
                'schedule_id' => $schedule->id,
                'exception_date' => Carbon::parse($exceptionDate)->toDateString(),
            ],
            [
                'action' => 'cancelled',
                'reason' => $reason ?: 'Dibatalkan pada tanggal ini',
            ]
        );
    }

    public function updateStatus(User $tutor, Schedule $schedule, ScheduleStatus $status): Schedule
    {
        if ($schedule->tutor_id !== $tutor->id) {
            throw new AuthorizationException('Anda tidak memiliki izin mengubah status jadwal ini.');
        }

        $schedule->update(['status' => $status]);

        return $schedule->fresh();
    }

    /**
     * Expand active schedules into dated occurrences within [from, to], honoring exceptions.
     *
     * @param  Collection<int, Schedule>  $schedules
     * @return Collection<int, array{date: Carbon, schedule: Schedule, start_time: string, end_time: string}>
     */
    public function occurrencesInRange(Collection $schedules, Carbon $from, Carbon $to): Collection
    {
        $occurrences = collect();

        foreach ($schedules as $schedule) {
            if ($schedule->status !== ScheduleStatus::Active) {
                continue;
            }

            $cancelledDates = $schedule->exceptions
                ->where('action', 'cancelled')
                ->map(fn (ScheduleException $ex) => $ex->exception_date->toDateString())
                ->flip();

            $cursor = $from->copy()->startOfDay();
            $end = $to->copy()->startOfDay();

            while ($cursor->lte($end)) {
                if (
                    $cursor->dayOfWeekIso === $schedule->day_of_week
                    && $cursor->gte($schedule->effective_from)
                    && $cursor->lte($schedule->effective_until)
                    && ! $cancelledDates->has($cursor->toDateString())
                ) {
                    $occurrences->push([
                        'date' => $cursor->copy(),
                        'schedule' => $schedule,
                        'start_time' => $schedule->start_time,
                        'end_time' => $schedule->end_time,
                    ]);
                }

                $cursor->addDay();
            }
        }

        return $occurrences->sortBy(fn (array $item) => $item['date']->toDateString().' '.$item['start_time'])->values();
    }

    private function normalizeTime(string $time): string
    {
        $clean = trim($time);

        return strlen($clean) === 5 ? $clean.':00' : $clean;
    }
}
