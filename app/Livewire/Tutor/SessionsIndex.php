<?php

namespace App\Livewire\Tutor;

use App\Enums\AttendanceStatus;
use App\Enums\LearningMode;
use App\Enums\RescheduleRequestStatus;
use App\Enums\SessionStatus;
use App\Enums\StudentPackageStatus;
use App\Models\LearningSession;
use App\Models\SessionRescheduleRequest;
use App\Models\Student;
use App\Models\StudentPackage;
use App\Models\Subject;
use App\Models\User;
use App\Services\LearningSessionService;
use App\Services\RescheduleRequestService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.tutor')]
#[Title('Sesi Pembelajaran')]
class SessionsIndex extends Component
{
    use WithPagination;

    #[Url]
    public string $filterStudentId = '';

    #[Url]
    public string $filterStatus = '';

    #[Url(as: 'selesaikan')]
    public ?int $completingSessionId = null;

    public bool $showCreateForm = false;

    // Create ad-hoc session form
    public ?int $studentId = null;

    public ?int $subjectId = null;

    public ?int $studentPackageId = null;

    public string $sessionDate = '';

    public string $startedAt = '16:00';

    public string $endedAt = '17:30';

    public string $learningMode = 'offline';

    public string $locationOrLink = '';

    public string $topic = '';

    // Complete session form
    public string $attendanceStatus = 'present';

    public string $attendanceNotes = '';

    public string $completeTopic = '';

    public string $completeSummary = '';

    public string $completeHomework = '';

    /** @var array<int, string> */
    public array $rescheduleNotes = [];

    public function mount(): void
    {
        $this->sessionDate = today()->toDateString();

        if ($this->completingSessionId) {
            $this->openCompleteForm($this->completingSessionId);
        }
    }

    public function updatedFilterStudentId(): void
    {
        $this->resetPage();
    }

    public function updatedFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatedStudentId(): void
    {
        $this->studentPackageId = null;
    }

    public function createSession(LearningSessionService $sessionService): void
    {
        $validated = $this->validate([
            'studentId' => ['required', 'integer', 'exists:students,id'],
            'subjectId' => ['nullable', 'integer', 'exists:subjects,id'],
            'studentPackageId' => ['nullable', 'integer', 'exists:student_packages,id'],
            'sessionDate' => ['required', 'date'],
            'startedAt' => ['required', 'date_format:H:i'],
            'endedAt' => ['required', 'date_format:H:i'],
            'learningMode' => ['required', Rule::in([LearningMode::Offline->value, LearningMode::Online->value])],
            'locationOrLink' => ['nullable', 'string', 'max:255'],
            'topic' => ['nullable', 'string', 'max:200'],
        ], [
            'studentId.required' => 'Pilih siswa terlebih dahulu.',
        ]);

        /** @var User $tutor */
        $tutor = Auth::user();
        $student = Student::query()->findOrFail($validated['studentId']);

        $sessionService->createSession($tutor, $student, [
            'session_date' => $validated['sessionDate'],
            'started_at' => $validated['startedAt'],
            'ended_at' => $validated['endedAt'],
            'learning_mode' => $validated['learningMode'],
            'location_or_link' => $validated['locationOrLink'] ?: null,
            'subject_id' => $validated['subjectId'] ?: null,
            'student_package_id' => $validated['studentPackageId'] ?: null,
            'topic' => $validated['topic'] ?: null,
        ]);

        $this->reset(['locationOrLink', 'topic', 'showCreateForm']);
        $this->dispatch('sibel:toast', icon: 'success', title: 'Sesi pembelajaran berhasil dicatat');
    }

    public function openCompleteForm(int $sessionId): void
    {
        $session = LearningSession::query()->with('attendance')->find($sessionId);

        if (! $session || ! Gate::allows('update', $session)) {
            $this->completingSessionId = null;

            return;
        }

        $this->completingSessionId = $session->id;
        $this->attendanceStatus = $session->attendance?->status?->value ?? AttendanceStatus::Present->value;
        $this->attendanceNotes = $session->attendance?->notes ?? '';
        $this->completeTopic = $session->topic ?? '';
        $this->completeSummary = $session->summary ?? '';
        $this->completeHomework = $session->homework_notes ?? '';
    }

    public function submitCompletion(LearningSessionService $sessionService): void
    {
        if (! $this->completingSessionId) {
            return;
        }

        $session = LearningSession::query()->findOrFail($this->completingSessionId);
        $this->authorize('update', $session);

        $validated = $this->validate([
            'attendanceStatus' => ['required', Rule::enum(AttendanceStatus::class)],
            'attendanceNotes' => ['nullable', 'string', 'max:255'],
            'completeTopic' => ['required', 'string', 'max:200'],
            'completeSummary' => ['nullable', 'string', 'max:2000'],
            'completeHomework' => ['nullable', 'string', 'max:1000'],
        ], [
            'completeTopic.required' => 'Materi yang dibahas wajib diisi.',
        ]);

        /** @var User $tutor */
        $tutor = Auth::user();

        $sessionService->completeSession($tutor, $session, [
            'attendance_status' => $validated['attendanceStatus'],
            'attendance_notes' => $validated['attendanceNotes'] ?: null,
            'topic' => $validated['completeTopic'],
            'summary' => $validated['completeSummary'] ?: null,
            'homework_notes' => $validated['completeHomework'] ?: null,
        ]);

        $this->completingSessionId = null;
        $this->dispatch('sibel:toast', icon: 'success', title: 'Hasil pertemuan & presensi berhasil disimpan');
    }

    public function cancelSession(int $sessionId, LearningSessionService $sessionService): void
    {
        $session = LearningSession::query()->findOrFail($sessionId);
        $this->authorize('update', $session);

        /** @var User $tutor */
        $tutor = Auth::user();

        $sessionService->cancelSession($tutor, $session);
        $this->dispatch('sibel:toast', icon: 'success', title: 'Sesi dibatalkan');
    }

    public function approveReschedule(int $requestId, RescheduleRequestService $rescheduleService): void
    {
        /** @var User $tutor */
        $tutor = Auth::user();
        $req = SessionRescheduleRequest::query()->where('tutor_id', $tutor->id)->findOrFail($requestId);

        $rescheduleService->approveRequest($tutor, $req, $this->rescheduleNotes[$requestId] ?? null);
        unset($this->rescheduleNotes[$requestId]);
        $this->dispatch('sibel:toast', icon: 'success', title: 'Pengajuan perubahan jadwal disetujui');
    }

    public function rejectReschedule(int $requestId, RescheduleRequestService $rescheduleService): void
    {
        /** @var User $tutor */
        $tutor = Auth::user();
        $req = SessionRescheduleRequest::query()->where('tutor_id', $tutor->id)->findOrFail($requestId);

        $rescheduleService->rejectRequest($tutor, $req, $this->rescheduleNotes[$requestId] ?? null);
        unset($this->rescheduleNotes[$requestId]);
        $this->dispatch('sibel:toast', icon: 'info', title: 'Pengajuan perubahan jadwal ditolak');
    }

    public function render(): View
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

        $sessions = LearningSession::query()
            ->where('tutor_id', $tutor->id)
            ->when($this->filterStudentId !== '', fn ($q) => $q->where('student_id', $this->filterStudentId))
            ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
            ->with(['student:id,name,education_level,grade', 'student.parents:id,name,phone', 'subject:id,name', 'attendance', 'studentPackage:id,package_name_snapshot,remaining_sessions'])
            ->orderByDesc('session_date')
            ->orderByDesc('started_at')
            ->paginate(10);

        $pendingRescheduleRequests = SessionRescheduleRequest::query()
            ->where('tutor_id', $tutor->id)
            ->where('status', RescheduleRequestStatus::Pending->value)
            ->with(['session', 'student:id,name', 'parent:id,name,phone'])
            ->latest()
            ->get();

        $completingSession = $this->completingSessionId
            ? LearningSession::query()
                ->where('tutor_id', $tutor->id)
                ->with(['student:id,name', 'studentPackage:id,package_name_snapshot,remaining_sessions,billing_type'])
                ->find($this->completingSessionId)
            : null;

        return view('livewire.tutor.sessions-index', [
            'activeStudents' => $activeStudents,
            'subjects' => $subjects,
            'studentPackagesForForm' => $studentPackagesForForm,
            'sessions' => $sessions,
            'pendingRescheduleRequests' => $pendingRescheduleRequests,
            'completingSession' => $completingSession,
            'sessionStatuses' => SessionStatus::cases(),
            'attendanceStatuses' => AttendanceStatus::cases(),
        ]);
    }
}
