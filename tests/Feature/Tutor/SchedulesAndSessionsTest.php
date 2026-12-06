<?php

namespace Tests\Feature\Tutor;

use App\Enums\AccountStatus;
use App\Enums\AttendanceStatus;
use App\Enums\BillingType;
use App\Enums\EducationLevel;
use App\Enums\LearningMode;
use App\Enums\ScheduleType;
use App\Enums\SessionStatus;
use App\Models\Student;
use App\Models\TutoringPackage;
use App\Models\User;
use App\Services\LearningSessionService;
use App\Services\PackageQuotaService;
use App\Services\ParentOnboardingService;
use App\Services\ScheduleService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SchedulesAndSessionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_tutor_cannot_create_schedule_for_unrelated_student(): void
    {
        $tutor = User::factory()->tutor()->create();
        $unrelatedStudent = Student::factory()->create();

        $this->expectException(AuthorizationException::class);

        app(ScheduleService::class)->createSchedule($tutor, $unrelatedStudent, [
            'title' => 'Les Matematika',
            'schedule_type' => ScheduleType::OneTime->value,
            'learning_mode' => LearningMode::Offline->value,
            'scheduled_date' => today()->addDay()->toDateString(),
            'start_time' => '16:00',
            'end_time' => '17:30',
        ]);
    }

    public function test_schedule_conflict_is_rejected_for_same_tutor_and_for_same_student_across_tutors(): void
    {
        Notification::fake();

        $tutorA = User::factory()->tutor()->create(['name' => 'Tutor A']);
        $tutorB = User::factory()->tutor()->create(['name' => 'Tutor B']);
        $onboarding = app(ParentOnboardingService::class);
        $scheduleService = app(ScheduleService::class);

        $res = $onboarding->createOrLinkParentWithStudents(
            tutor: $tutorA,
            parentData: ['name' => 'Ibu Tini', 'email' => 'tini@example.com'],
            studentsData: [
                ['name' => 'Siswa 1', 'education_level' => EducationLevel::Sd->value, 'grade' => 'Kelas 5'],
                ['name' => 'Siswa 2', 'education_level' => EducationLevel::Sd->value, 'grade' => 'Kelas 6'],
            ],
        );

        $student1 = $res['students'][0];
        $student2 = $res['students'][1];
        $onboarding->linkExistingStudentToTutor($tutorB, $student1);

        $nextMonday = now()->next(Carbon::MONDAY);

        // Tutor A schedules Student 1 on Monday 16:00 - 17:30
        $scheduleService->createSchedule($tutorA, $student1, [
            'title' => 'Matematika',
            'schedule_type' => ScheduleType::Recurring->value,
            'learning_mode' => LearningMode::Offline->value,
            'day_of_week' => 1,
            'effective_from' => $nextMonday->toDateString(),
            'effective_until' => $nextMonday->copy()->addWeeks(4)->toDateString(),
            'start_time' => '16:00',
            'end_time' => '17:30',
        ]);

        // 1) Same tutor overlapping time with Student 2 -> rejected
        try {
            $scheduleService->createSchedule($tutorA, $student2, [
                'title' => 'IPA',
                'schedule_type' => ScheduleType::Recurring->value,
                'learning_mode' => LearningMode::Online->value,
                'day_of_week' => 1,
                'effective_from' => $nextMonday->toDateString(),
                'effective_until' => $nextMonday->copy()->addWeeks(4)->toDateString(),
                'start_time' => '17:00',
                'end_time' => '18:30',
            ]);
            $this->fail('Seharusnya menolak bentrok jadwal tutor.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('start_time', $e->errors());
        }

        // 2) Different tutor (Tutor B) overlapping time with Student 1 -> rejected (student conflict!)
        try {
            $scheduleService->createSchedule($tutorB, $student1, [
                'title' => 'Bahasa Inggris',
                'schedule_type' => ScheduleType::Recurring->value,
                'learning_mode' => LearningMode::Online->value,
                'day_of_week' => 1,
                'effective_from' => $nextMonday->toDateString(),
                'effective_until' => $nextMonday->copy()->addWeeks(4)->toDateString(),
                'start_time' => '16:30',
                'end_time' => '18:00',
            ]);
            $this->fail('Seharusnya menolak bentrok jadwal siswa antar tutor.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('start_time', $e->errors());
        }
    }

    public function test_recurring_schedule_expands_occurrences_and_honors_cancelled_exceptions(): void
    {
        Notification::fake();

        $tutor = User::factory()->tutor()->create();
        $res = app(ParentOnboardingService::class)->createOrLinkParentWithStudents(
            tutor: $tutor,
            parentData: ['name' => 'Pak Adi', 'email' => 'adi@example.com'],
            studentsData: [['name' => 'Rani', 'education_level' => EducationLevel::Smp->value, 'grade' => 'Kelas 8']],
        );
        $student = $res['students']->first();

        $scheduleService = app(ScheduleService::class);
        $monday = now()->next(Carbon::MONDAY);
        $thirdMonday = $monday->copy()->addWeeks(2);

        $schedule = $scheduleService->createSchedule($tutor, $student, [
            'title' => 'IPA Rutin',
            'schedule_type' => ScheduleType::Recurring->value,
            'learning_mode' => LearningMode::Online->value,
            'day_of_week' => 1,
            'effective_from' => $monday->toDateString(),
            'effective_until' => $thirdMonday->toDateString(),
            'start_time' => '15:00',
            'end_time' => '16:30',
        ]);

        // Cancel the second Monday
        $secondMonday = $monday->copy()->addWeek();
        $scheduleService->cancelOccurrence($tutor, $schedule, $secondMonday->toDateString(), 'Hari libur');

        $schedule->load('exceptions');
        $occurrences = $scheduleService->occurrencesInRange(collect([$schedule]), $monday, $thirdMonday);

        $this->assertCount(2, $occurrences);
        $dates = $occurrences->map(fn ($o) => $o['date']->toDateString())->all();
        $this->assertSame([$monday->toDateString(), $thirdMonday->toDateString()], $dates);
    }

    public function test_completing_session_records_attendance_and_deducts_quota_only_once(): void
    {
        Notification::fake();

        $tutor = User::factory()->tutor()->create();
        $res = app(ParentOnboardingService::class)->createOrLinkParentWithStudents(
            tutor: $tutor,
            parentData: ['name' => 'Ibu Wati', 'email' => 'wati@example.com'],
            studentsData: [['name' => 'Kevin', 'education_level' => EducationLevel::Sma->value, 'grade' => 'Kelas 11']],
        );

        $parent = $res['parent'];
        $parent->forceFill(['status' => AccountStatus::Active, 'activated_at' => now()])->save();
        $student = $res['students']->first();

        $pkg = TutoringPackage::create([
            'tutor_id' => $tutor->id,
            'name' => 'Paket 4 Sesi SMA',
            'learning_mode' => LearningMode::Offline,
            'billing_type' => BillingType::PackageQuota,
            'session_count' => 4,
            'duration_minutes' => 90,
            'price' => 600000,
            'is_active' => true,
        ]);

        $studentPackage = app(PackageQuotaService::class)->assignPackageToStudent($tutor, $student, $pkg);
        $sessionService = app(LearningSessionService::class);

        $session = $sessionService->createSession($tutor, $student, [
            'session_date' => today()->toDateString(),
            'started_at' => '16:00',
            'ended_at' => '17:30',
            'learning_mode' => LearningMode::Offline->value,
            'student_package_id' => $studentPackage->id,
            'topic' => 'Trigonometri Dasar',
        ]);

        // First completion -> deducts 1 quota (4 -> 3)
        $completed = $sessionService->completeSession($tutor, $session, [
            'attendance_status' => AttendanceStatus::Present->value,
            'topic' => 'Trigonometri Dasar',
            'summary' => 'Kevin memahami konsep sinus dan cosinus dengan baik.',
            'homework_notes' => 'Latihan 5 soal halaman 12',
        ]);

        $this->assertSame(SessionStatus::Completed, $completed->status);
        $this->assertSame(AttendanceStatus::Present, $completed->attendance->status);
        $this->assertNotNull($completed->quota_deducted_at);
        $this->assertSame(3, $studentPackage->fresh()->remaining_sessions);

        // Updating notes / completing again -> MUST NOT deduct quota a second time!
        $sessionService->completeSession($tutor, $completed, [
            'attendance_status' => AttendanceStatus::Present->value,
            'topic' => 'Trigonometri Dasar (Revisi)',
            'summary' => 'Catatan diperbarui.',
        ]);

        $this->assertSame(3, $studentPackage->fresh()->remaining_sessions);

        // Parent sees completed session summary on parent portal, cannot access tutor schedule/session routes
        $this->actingAs($parent)
            ->get(route('parent.sessions'))
            ->assertOk()
            ->assertSee('Trigonometri Dasar (Revisi)')
            ->assertSee('Hadir');

        $this->actingAs($parent)->get(route('tutor.schedules'))->assertForbidden();
        $this->actingAs($parent)->get(route('tutor.sessions'))->assertForbidden();
    }

    public function test_tutor_can_create_multi_day_recurring_schedule_atomically(): void
    {
        Notification::fake();

        $tutor = User::factory()->tutor()->create();
        $res = app(ParentOnboardingService::class)->createOrLinkParentWithStudents(
            tutor: $tutor,
            parentData: ['name' => 'Ibu Rini', 'email' => 'rini@example.com'],
            studentsData: [
                ['name' => 'Tomi', 'education_level' => EducationLevel::Smp->value, 'grade' => 'Kelas 8'],
                ['name' => 'Siti', 'education_level' => EducationLevel::Smp->value, 'grade' => 'Kelas 9'],
            ],
        );
        $tomi = $res['students'][0];
        $siti = $res['students'][1];

        $service = app(ScheduleService::class);
        $start = today()->toDateString();
        $end = today()->addMonth()->toDateString();

        // Create 2x/week schedule (Senin=1 & Kamis=4) for Tomi in one call
        $created = $service->createRecurringSchedulesForDays($tutor, $tomi, [1, 4], [
            'title' => 'Matematika 2x Seminggu',
            'learning_mode' => LearningMode::Offline->value,
            'effective_from' => $start,
            'effective_until' => $end,
            'start_time' => '16:00',
            'end_time' => '17:30',
        ]);

        $this->assertCount(2, $created);
        $this->assertDatabaseCount('schedules', 2);

        // Creating Tuesday (2) & Thursday (4) for Siti at same time -> Thursday conflicts -> rollback ALL (still 2 total!)
        try {
            $service->createRecurringSchedulesForDays($tutor, $siti, [2, 4], [
                'title' => 'IPA 2x Seminggu',
                'learning_mode' => LearningMode::Online->value,
                'effective_from' => $start,
                'effective_until' => $end,
                'start_time' => '16:30',
                'end_time' => '18:00',
            ]);
            $this->fail('Seharusnya menolak bentrok pada hari Kamis dan rollback hari Selasa.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('start_time', $e->errors());
        }

        $this->assertDatabaseCount('schedules', 2);
    }
}
