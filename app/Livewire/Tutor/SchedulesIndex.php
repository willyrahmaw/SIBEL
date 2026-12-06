<?php

namespace App\Livewire\Tutor;

use App\Enums\LearningMode;
use App\Enums\ScheduleStatus;
use App\Enums\ScheduleType;
use App\Enums\StudentPackageStatus;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentPackage;
use App\Models\Subject;
use App\Models\User;
use App\Services\LearningSessionService;
use App\Services\ScheduleService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.tutor')]
#[Title('Jadwal Les')]
class SchedulesIndex extends Component
{
    #[Url]
    public string $viewMode = 'week';

    #[Url]
    public string $filterStudentId = '';

    #[Url]
    public string $filterStatus = 'active';

    public string $weekStart = '';

    public bool $showCreateForm = false;

    // Create form fields
    public ?int $studentId = null;

    public ?int $subjectId = null;

    public ?int $studentPackageId = null;

    public string $title = '';

    public string $scheduleType = 'recurring';

    public string $learningMode = 'offline';

    public string $locationOrLink = '';

    /** @var list<int|string> */
    public array $daysOfWeek = [];

    public string $scheduledDate = '';

    public string $effectiveFrom = '';

    public string $effectiveUntil = '';

    public string $startTime = '16:00';

    public string $endTime = '17:30';

    public string $notes = '';

    public function mount(): void
    {
        $this->weekStart = now()->startOfWeek()->toDateString();
        $this->scheduledDate = today()->toDateString();
        $this->effectiveFrom = today()->toDateString();
        $this->effectiveUntil = today()->addMonths(3)->toDateString();
        $this->daysOfWeek = [today()->dayOfWeekIso];
    }

    public function previousWeek(): void
    {
        $this->weekStart = Carbon::parse($this->weekStart)->subWeek()->toDateString();
    }

    public function nextWeek(): void
    {
        $this->weekStart = Carbon::parse($this->weekStart)->addWeek()->toDateString();
    }

    public function currentWeek(): void
    {
        $this->weekStart = now()->startOfWeek()->toDateString();
    }

    public function updatedStudentId(): void
    {
        $this->studentPackageId = null;
    }

    public function createSchedule(ScheduleService $scheduleService): void
    {
        $rules = [
            'studentId' => ['required', 'integer', 'exists:students,id'],
            'subjectId' => ['nullable', 'integer', 'exists:subjects,id'],
            'studentPackageId' => ['nullable', 'integer', 'exists:student_packages,id'],
            'title' => ['required', 'string', 'max:150'],
            'scheduleType' => ['required', Rule::enum(ScheduleType::class)],
            'learningMode' => ['required', Rule::in([LearningMode::Offline->value, LearningMode::Online->value])],
            'locationOrLink' => ['nullable', 'string', 'max:255'],
            'scheduledDate' => ['nullable', 'date'],
            'effectiveFrom' => ['nullable', 'date'],
            'effectiveUntil' => ['nullable', 'date'],
            'startTime' => ['required', 'date_format:H:i'],
            'endTime' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];

        if ($this->scheduleType === ScheduleType::Recurring->value) {
            $rules['daysOfWeek'] = ['required', 'array', 'min:1'];
            $rules['daysOfWeek.*'] = ['integer', 'min:1', 'max:7'];
        }

        $validated = $this->validate($rules, [
            'studentId.required' => 'Pilih siswa terlebih dahulu.',
            'title.required' => 'Judul jadwal wajib diisi.',
            'daysOfWeek.required' => 'Pilih minimal satu hari untuk jadwal berulang.',
            'daysOfWeek.min' => 'Pilih minimal satu hari untuk jadwal berulang.',
        ]);

        /** @var User $tutor */
        $tutor = Auth::user();
        $student = Student::query()->findOrFail($validated['studentId']);

        $payload = [
            'title' => $validated['title'],
            'schedule_type' => $validated['scheduleType'],
            'learning_mode' => $validated['learningMode'],
            'location_or_link' => $validated['locationOrLink'] ?: null,
            'subject_id' => $validated['subjectId'] ?: null,
            'student_package_id' => $validated['studentPackageId'] ?: null,
            'scheduled_date' => $validated['scheduledDate'] ?: null,
            'effective_from' => $validated['effectiveFrom'] ?: null,
            'effective_until' => $validated['effectiveUntil'] ?: null,
            'start_time' => $validated['startTime'],
            'end_time' => $validated['endTime'],
            'notes' => $validated['notes'] ?: null,
        ];

        if ($validated['scheduleType'] === ScheduleType::Recurring->value) {
            $created = $scheduleService->createRecurringSchedulesForDays($tutor, $student, $validated['daysOfWeek'], $payload);
            $toastTitle = $created->count() > 1
                ? "{$created->count()} jadwal les berulang berhasil dibuat"
                : 'Jadwal les berulang berhasil dibuat';
        } else {
            $scheduleService->createSchedule($tutor, $student, $payload);
            $toastTitle = 'Jadwal les berhasil dibuat';
        }

        $this->reset(['title', 'locationOrLink', 'notes', 'showCreateForm']);
        $this->daysOfWeek = [today()->dayOfWeekIso];
        $this->dispatch('sibel:toast', icon: 'success', title: $toastTitle);
    }

    public function createSessionFromOccurrence(int $scheduleId, string $date, LearningSessionService $sessionService): void
    {
        $schedule = Schedule::query()->with('student')->findOrFail($scheduleId);
        $this->authorize('update', $schedule);

        /** @var User $tutor */
        $tutor = Auth::user();

        $session = $sessionService->createSession($tutor, $schedule->student, [
            'session_date' => $date,
            'started_at' => substr($schedule->start_time, 0, 5),
            'ended_at' => substr($schedule->end_time, 0, 5),
            'learning_mode' => $schedule->learning_mode->value,
            'location_or_link' => $schedule->location_or_link,
            'schedule_id' => $schedule->id,
            'subject_id' => $schedule->subject_id,
            'student_package_id' => $schedule->student_package_id,
            'topic' => $schedule->title,
        ]);

        session()->flash('status', 'Sesi belajar dibuat dari jadwal. Anda dapat langsung mencatat kehadiran dan hasil pertemuan.');

        $this->redirect(route('tutor.sessions', ['selesaikan' => $session->id]), navigate: false);
    }

    public function cancelOccurrence(int $scheduleId, string $date, ScheduleService $scheduleService): void
    {
        $schedule = Schedule::query()->findOrFail($scheduleId);
        $this->authorize('update', $schedule);

        /** @var User $tutor */
        $tutor = Auth::user();

        $scheduleService->cancelOccurrence($tutor, $schedule, $date, 'Dibatalkan oleh tutor');
        $this->dispatch('sibel:toast', icon: 'success', title: 'Pertemuan pada tanggal tersebut dibatalkan');
    }

    public function updateScheduleStatus(int $scheduleId, string $status, ScheduleService $scheduleService): void
    {
        $schedule = Schedule::query()->findOrFail($scheduleId);
        $this->authorize('update', $schedule);

        /** @var User $tutor */
        $tutor = Auth::user();

        $enumStatus = ScheduleStatus::from($status);
        $scheduleService->updateStatus($tutor, $schedule, $enumStatus);
        $this->dispatch('sibel:toast', icon: 'success', title: 'Status jadwal diperbarui');
    }

    public function render(ScheduleService $scheduleService): View
    {
        /** @var User $tutor */
        $tutor = Auth::user();

        $activeStudents = Student::query()->forTutor($tutor, onlyActive: true)->orderBy('name')->get();
        $subjects = Subject::query()->where('is_active', true)->orderBy('name')->get();

        $studentPackagesForForm = $this->studentId
            ? StudentPackage::query()
                ->where('tutor_id', $tutor->id)
                ->where('student_id', $this->studentId)
                ->where('status', StudentPackageStatus::Active->value)
                ->get()
            : collect();

        /** @var EloquentCollection<int, Schedule> $schedules */
        $schedules = Schedule::query()
            ->where('tutor_id', $tutor->id)
            ->when($this->filterStudentId !== '', fn ($q) => $q->where('student_id', $this->filterStudentId))
            ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
            ->with(['student:id,name,education_level,grade', 'student.parents:id,name,phone', 'subject:id,name', 'exceptions'])
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        $weekStartDate = Carbon::parse($this->weekStart)->startOfDay();
        $weekEndDate = $weekStartDate->copy()->addDays(6);

        $weeklyOccurrences = $scheduleService->occurrencesInRange($schedules, $weekStartDate, $weekEndDate);

        $weekDays = collect(range(0, 6))->map(function (int $offset) use ($weekStartDate, $weeklyOccurrences): array {
            $day = $weekStartDate->copy()->addDays($offset);
            $dayKey = $day->toDateString();

            return [
                'date' => $day,
                'is_today' => $day->isToday(),
                'items' => $weeklyOccurrences->filter(fn (array $occ) => $occ['date']->toDateString() === $dayKey)->values(),
            ];
        });

        return view('livewire.tutor.schedules-index', [
            'activeStudents' => $activeStudents,
            'subjects' => $subjects,
            'studentPackagesForForm' => $studentPackagesForForm,
            'schedules' => $schedules,
            'weekStartDate' => $weekStartDate,
            'weekDays' => $weekDays,
            'weekEndDate' => $weekEndDate,
            'weeklyOccurrences' => $weeklyOccurrences,
            'dayLabels' => Schedule::DAY_LABELS,
            'scheduleTypes' => ScheduleType::cases(),
            'scheduleStatuses' => ScheduleStatus::cases(),
        ]);
    }
}
