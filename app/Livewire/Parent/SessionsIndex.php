<?php

namespace App\Livewire\Parent;

use App\Enums\RescheduleRequestType;
use App\Models\LearningSession;
use App\Models\User;
use App\Services\RescheduleRequestService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.parent')]
#[Title('Riwayat Pembelajaran')]
class SessionsIndex extends Component
{
    use WithPagination;

    #[Url(as: 'anak')]
    public ?int $selectedStudentId = null;

    public ?int $reschedulingSessionId = null;

    public string $requestType = 'reschedule';

    public string $proposedDate = '';

    public string $proposedStartTime = '16:00';

    public string $proposedEndTime = '17:30';

    public string $reason = '';

    public function selectStudent(int $studentId): void
    {
        /** @var User $parent */
        $parent = Auth::user();

        if ($parent->children()->where('students.id', $studentId)->exists()) {
            $this->selectedStudentId = $studentId;
            $this->reschedulingSessionId = null;
            $this->resetPage();
        }
    }

    public function openRescheduleForm(int $sessionId): void
    {
        /** @var User $parent */
        $parent = Auth::user();

        $session = LearningSession::query()
            ->whereIn('student_id', $parent->children()->pluck('students.id'))
            ->find($sessionId);

        if (! $session) {
            return;
        }

        $this->reschedulingSessionId = $session->id;
        $this->requestType = RescheduleRequestType::Reschedule->value;
        $this->proposedDate = $session->session_date->copy()->addDay()->toDateString();
        $this->proposedStartTime = substr($session->started_at, 0, 5);
        $this->proposedEndTime = substr($session->ended_at, 0, 5);
        $this->reason = '';
        $this->resetValidation();
    }

    public function submitRescheduleRequest(RescheduleRequestService $rescheduleService): void
    {
        if (! $this->reschedulingSessionId) {
            return;
        }

        $rules = [
            'requestType' => ['required', Rule::enum(RescheduleRequestType::class)],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];

        if ($this->requestType === RescheduleRequestType::Reschedule->value) {
            $rules['proposedDate'] = ['required', 'date'];
            $rules['proposedStartTime'] = ['required', 'date_format:H:i'];
            $rules['proposedEndTime'] = ['required', 'date_format:H:i'];
        }

        $validated = $this->validate($rules, [
            'reason.required' => 'Alasan pengajuan wajib diisi.',
            'reason.min' => 'Alasan minimal 5 karakter.',
            'proposedDate.required' => 'Tanggal usulan wajib diisi.',
        ]);

        /** @var User $parent */
        $parent = Auth::user();
        $session = LearningSession::query()->findOrFail($this->reschedulingSessionId);

        $rescheduleService->submitRequest($parent, $session, [
            'request_type' => $validated['requestType'],
            'proposed_date' => $validated['proposedDate'] ?? null,
            'proposed_start_time' => $validated['proposedStartTime'] ?? null,
            'proposed_end_time' => $validated['proposedEndTime'] ?? null,
            'reason' => $validated['reason'],
        ]);

        $this->reschedulingSessionId = null;
        $this->reason = '';
        $this->dispatch('sibel:toast', icon: 'success', title: 'Pengajuan berhasil dikirim ke tutor');
    }

    public function render(): View
    {
        /** @var User $parent */
        $parent = Auth::user();

        $children = $parent->children()->orderBy('name')->get();
        $selectedStudent = $children->firstWhere('id', $this->selectedStudentId) ?? $children->first();
        $this->selectedStudentId = $selectedStudent?->id;

        $sessions = $selectedStudent
            ? LearningSession::query()
                ->where('student_id', $selectedStudent->id)
                ->with(['tutor:id,name', 'subject:id,name', 'attendance', 'rescheduleRequests' => fn ($q) => $q->latest()])
                ->orderByDesc('session_date')
                ->orderByDesc('started_at')
                ->paginate(10)
            : null;

        return view('livewire.parent.sessions-index', [
            'children' => $children,
            'selectedStudent' => $selectedStudent,
            'sessions' => $sessions,
            'requestTypes' => RescheduleRequestType::cases(),
        ]);
    }
}
