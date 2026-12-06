<?php

namespace App\Livewire\Parent;

use App\Models\Assessment;
use App\Models\StudentProgressReport;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.parent')]
#[Title('Perkembangan Belajar')]
class ProgressIndex extends Component
{
    use WithPagination;
    #[Url(as: 'anak')]
    public ?int $selectedStudentId = null;

    public function selectStudent(int $studentId): void
    {
        /** @var User $parent */
        $parent = Auth::user();

        if ($parent->children()->where('students.id', $studentId)->exists()) {
            $this->selectedStudentId = $studentId;
            $this->resetPage('assessmentsPage');
            $this->resetPage('reportsPage');
        }
    }

    public function render(): View
    {
        /** @var User $parent */
        $parent = Auth::user();

        $children = $parent->children()->orderBy('name')->get();
        $selectedStudent = $children->firstWhere('id', $this->selectedStudentId) ?? $children->first();
        $this->selectedStudentId = $selectedStudent?->id;

        $chartAssessments = $selectedStudent
            ? Assessment::query()
                ->where('student_id', $selectedStudent->id)
                ->orderBy('assessed_at')
                ->limit(24)
                ->get()
            : collect();

        $assessments = $selectedStudent
            ? Assessment::query()
                ->where('student_id', $selectedStudent->id)
                ->with(['tutor:id,name', 'subject:id,name'])
                ->orderByDesc('assessed_at')
                ->paginate(10, pageName: 'assessmentsPage')
            : null;

        $reports = $selectedStudent
            ? StudentProgressReport::query()
                ->where('student_id', $selectedStudent->id)
                ->whereNotNull('published_at')
                ->with('tutor:id,name')
                ->orderByDesc('period_end')
                ->paginate(5, pageName: 'reportsPage')
            : null;

        $chartLabels = $chartAssessments->map(fn (Assessment $a) => $a->assessed_at->translatedFormat('j M'))->values()->all();
        $chartValues = $chartAssessments->map(fn (Assessment $a) => $a->percentage())->values()->all();

        return view('livewire.parent.progress-index', [
            'children' => $children,
            'selectedStudent' => $selectedStudent,
            'assessments' => $assessments,
            'reports' => $reports,
            'chartLabels' => $chartLabels,
            'chartValues' => $chartValues,
        ]);
    }
}
