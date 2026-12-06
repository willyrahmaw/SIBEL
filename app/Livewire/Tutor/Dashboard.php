<?php

namespace App\Livewire\Tutor;

use App\Enums\AccountStatus;
use App\Enums\AttendanceStatus;
use App\Enums\BillingType;
use App\Enums\RescheduleRequestStatus;
use App\Enums\ScheduleStatus;
use App\Enums\SessionStatus;
use App\Enums\StudentPackageStatus;
use App\Models\LearningSession;
use App\Models\Schedule;
use App\Models\SessionRescheduleRequest;
use App\Models\Student;
use App\Models\StudentPackage;
use App\Models\TutoringPackage;
use App\Models\User;
use App\Services\LearningSessionService;
use App\Services\PackageQuotaService;
use App\Services\ScheduleService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.tutor')]
#[Title('Dashboard Tutor')]
class Dashboard extends Component
{
    public ?int $quickSessionId = null;

    public ?int $quickScheduleId = null;

    public string $quickAttendanceStatus = 'present';

    public string $quickTopic = '';

    public string $quickSummary = '';

    public string $quickHomework = '';

    public function openQuickCompleteSession(int $sessionId): void
    {
        /** @var User $tutor */
        $tutor = Auth::user();
        $session = LearningSession::query()->where('tutor_id', $tutor->id)->find($sessionId);
        if (! $session) {
            return;
        }

        $this->quickSessionId = $session->id;
        $this->quickScheduleId = null;
        $this->quickAttendanceStatus = AttendanceStatus::Present->value;
        $this->quickTopic = $session->topic ?? '';
        $this->quickSummary = $session->summary ?? '';
        $this->quickHomework = $session->homework_notes ?? '';
        $this->resetValidation();
    }

    public function openQuickCompleteSchedule(int $scheduleId): void
    {
        /** @var User $tutor */
        $tutor = Auth::user();
        $schedule = Schedule::query()->where('tutor_id', $tutor->id)->find($scheduleId);
        if (! $schedule) {
            return;
        }

        $this->quickScheduleId = $schedule->id;
        $this->quickSessionId = null;
        $this->quickAttendanceStatus = AttendanceStatus::Present->value;
        $this->quickTopic = $schedule->title ?? '';
        $this->quickSummary = '';
        $this->quickHomework = '';
        $this->resetValidation();
    }

    public function closeQuickModal(): void
    {
        $this->reset(['quickSessionId', 'quickScheduleId', 'quickTopic', 'quickSummary', 'quickHomework']);
    }

    public function saveQuickCompletion(LearningSessionService $sessionService): void
    {
        $validated = $this->validate([
            'quickAttendanceStatus' => ['required', Rule::enum(AttendanceStatus::class)],
            'quickTopic' => ['required', 'string', 'max:200'],
            'quickSummary' => ['nullable', 'string', 'max:2000'],
            'quickHomework' => ['nullable', 'string', 'max:1000'],
        ], [
            'quickTopic.required' => 'Materi yang dibahas wajib diisi.',
        ]);

        /** @var User $tutor */
        $tutor = Auth::user();

        if ($this->quickSessionId) {
            $session = LearningSession::query()->where('tutor_id', $tutor->id)->findOrFail($this->quickSessionId);
        } elseif ($this->quickScheduleId) {
            $schedule = Schedule::query()->where('tutor_id', $tutor->id)->with('student')->findOrFail($this->quickScheduleId);
            $session = $sessionService->createSession($tutor, $schedule->student, [
                'session_date' => today()->toDateString(),
                'started_at' => substr($schedule->start_time, 0, 5),
                'ended_at' => substr($schedule->end_time, 0, 5),
                'learning_mode' => $schedule->learning_mode->value,
                'location_or_link' => $schedule->location_or_link,
                'schedule_id' => $schedule->id,
                'subject_id' => $schedule->subject_id,
                'student_package_id' => $schedule->student_package_id,
                'topic' => $validated['quickTopic'],
            ]);
        } else {
            return;
        }

        $sessionService->completeSession($tutor, $session, [
            'attendance_status' => $validated['quickAttendanceStatus'],
            'topic' => $validated['quickTopic'],
            'summary' => $validated['quickSummary'] ?: null,
            'homework_notes' => $validated['quickHomework'] ?: null,
        ]);

        $this->closeQuickModal();
        $this->dispatch('sibel:toast', icon: 'success', title: 'Sesi selesai dicatat & kuota/tagihan diperbarui');
    }

    public function quickRenewPackage(int $studentPackageId, PackageQuotaService $quotaService): void
    {
        /** @var User $tutor */
        $tutor = Auth::user();
        $sp = StudentPackage::query()->where('tutor_id', $tutor->id)->with(['tutoringPackage', 'student'])->findOrFail($studentPackageId);

        $result = $quotaService->renewStudentPackage($tutor, $sp, createInvoice: true);
        $this->dispatch(
            'sibel:toast',
            icon: 'success',
            title: $result['invoice']
                ? "Paket {$sp->student->name} diperpanjang & tagihan diterbitkan"
                : "Paket {$sp->student->name} diperpanjang"
        );
    }

    public function render(ScheduleService $scheduleService): View
    {
        /** @var User $tutor */
        $tutor = Auth::user();

        $activeStudentsCount = Student::query()
            ->forTutor($tutor, onlyActive: true)
            ->count();

        $pendingParentsCount = User::query()
            ->parentsForTutor($tutor)
            ->where('status', AccountStatus::PendingActivation->value)
            ->count();

        $totalParentsCount = User::query()
            ->parentsForTutor($tutor)
            ->count();

        $activeSchedules = Schedule::query()
            ->where('tutor_id', $tutor->id)
            ->where('status', ScheduleStatus::Active->value)
            ->with(['exceptions', 'student:id,name,education_level,grade', 'subject:id,name'])
            ->get();

        $todayOccurrences = $scheduleService->occurrencesInRange($activeSchedules, today(), today());
        $todaySchedulesCount = $todayOccurrences->count();

        $todaySessions = LearningSession::query()
            ->where('tutor_id', $tutor->id)
            ->whereDate('session_date', today()->toDateString())
            ->with(['student:id,name', 'attendance'])
            ->orderBy('started_at')
            ->get();

        $todaySessionScheduleIds = $todaySessions->pluck('schedule_id')->filter()->all();
        $todayUnrecordedOccurrences = $todayOccurrences->filter(
            fn (array $occ) => ! in_array($occ['schedule']->id, $todaySessionScheduleIds, true)
        );

        $lowQuotaPackages = StudentPackage::query()
            ->where('tutor_id', $tutor->id)
            ->where('billing_type', BillingType::PackageQuota->value)
            ->whereIn('status', [StudentPackageStatus::Active->value, StudentPackageStatus::Exhausted->value])
            ->where('remaining_sessions', '<=', 1)
            ->with(['student:id,name', 'tutoringPackage:id,is_active'])
            ->orderBy('remaining_sessions')
            ->limit(5)
            ->get();

        $pendingReschedulesCount = SessionRescheduleRequest::query()
            ->where('tutor_id', $tutor->id)
            ->where('status', RescheduleRequestStatus::Pending->value)
            ->count();

        // Onboarding checklist milestones (B4)
        $tp = $tutor->tutorProfile;
        $onboardingSteps = [
            [
                'done' => (bool) ($tp && ($tp->bank_account_number || $tp->qris_image_path || $tp->bio)),
                'label' => 'Lengkapi profil mengajar & rekening/QRIS',
                'route' => route('tutor.profile'),
            ],
            [
                'done' => TutoringPackage::query()->where('tutor_id', $tutor->id)->exists(),
                'label' => 'Buat paket belajar & tarif les',
                'route' => route('tutor.packages-rates'),
            ],
            [
                'done' => $activeStudentsCount > 0,
                'label' => 'Tambahkan wali murid & siswa pertama',
                'route' => route('tutor.onboard'),
            ],
            [
                'done' => $activeSchedules->isNotEmpty(),
                'label' => 'Atur jadwal les rutin atau satu kali',
                'route' => route('tutor.schedules'),
            ],
        ];
        $showOnboardingChecklist = collect($onboardingSteps)->contains(fn (array $s) => ! $s['done']);

        $recentStudents = Student::query()
            ->forTutor($tutor, onlyActive: true)
            ->with([
                'parents:id,name,email,status',
                'tutorRelations' => fn ($q) => $q->where('tutor_id', $tutor->id),
            ])
            ->latest()
            ->limit(5)
            ->get();

        return view('livewire.tutor.dashboard', [
            'activeStudentsCount' => $activeStudentsCount,
            'pendingParentsCount' => $pendingParentsCount,
            'totalParentsCount' => $totalParentsCount,
            'todaySchedulesCount' => $todaySchedulesCount,
            'todaySessions' => $todaySessions,
            'todayUnrecordedOccurrences' => $todayUnrecordedOccurrences,
            'lowQuotaPackages' => $lowQuotaPackages,
            'pendingReschedulesCount' => $pendingReschedulesCount,
            'onboardingSteps' => $onboardingSteps,
            'showOnboardingChecklist' => $showOnboardingChecklist,
            'recentStudents' => $recentStudents,
            'attendanceStatuses' => AttendanceStatus::cases(),
        ]);
    }
}
