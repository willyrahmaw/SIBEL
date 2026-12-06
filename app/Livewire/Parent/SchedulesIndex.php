<?php

namespace App\Livewire\Parent;

use App\Enums\ScheduleStatus;
use App\Models\Schedule;
use App\Models\User;
use App\Services\ScheduleService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.parent')]
#[Title('Jadwal Les')]
class SchedulesIndex extends Component
{
    #[Url(as: 'anak')]
    public ?int $selectedStudentId = null;

    public function selectStudent(int $studentId): void
    {
        /** @var User $parent */
        $parent = Auth::user();

        if ($parent->children()->where('students.id', $studentId)->exists()) {
            $this->selectedStudentId = $studentId;
        }
    }

    public function render(ScheduleService $scheduleService): View
    {
        /** @var User $parent */
        $parent = Auth::user();

        $children = $parent->children()->orderBy('name')->get();
        $selectedStudent = $children->firstWhere('id', $this->selectedStudentId) ?? $children->first();
        $this->selectedStudentId = $selectedStudent?->id;

        $upcomingOccurrences = collect();
        if ($selectedStudent) {
            $schedules = Schedule::query()
                ->where('student_id', $selectedStudent->id)
                ->where('status', ScheduleStatus::Active->value)
                ->with(['tutor:id,name,phone', 'subject:id,name', 'exceptions'])
                ->get();

            $upcomingOccurrences = $scheduleService->occurrencesInRange(
                $schedules,
                today(),
                today()->addDays(14),
            );
        }

        return view('livewire.parent.schedules-index', [
            'children' => $children,
            'selectedStudent' => $selectedStudent,
            'upcomingOccurrences' => $upcomingOccurrences,
        ]);
    }
}
