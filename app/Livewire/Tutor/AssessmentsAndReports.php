<?php

namespace App\Livewire\Tutor;

use App\Enums\AssessmentCategory;
use App\Enums\RelationStatus;
use App\Models\Assessment;
use App\Models\Student;
use App\Models\StudentProgressReport;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.tutor')]
#[Title('Penilaian & Laporan')]
class AssessmentsAndReports extends Component
{
    use WithPagination;
    #[Url]
    public string $tab = 'assessments';

    #[Url]
    public string $filterStudentId = '';

    // Assessment form
    public ?int $assessmentStudentId = null;

    public ?int $assessmentSubjectId = null;

    public string $assessmentTitle = '';

    public string $assessmentCategory = 'quiz';

    public string $assessedAt = '';

    public float $score = 0;

    public float $maxScore = 100;

    public string $assessmentNotes = '';

    // Progress Report form
    public ?int $reportStudentId = null;

    public string $reportTitle = '';

    public string $periodStart = '';

    public string $periodEnd = '';

    public string $reportSummary = '';

    public string $reportStrengths = '';

    public string $reportAreas = '';

    public string $reportRecommendations = '';

    public bool $publishImmediately = true;

    public function mount(): void
    {
        $this->assessedAt = today()->toDateString();
        $this->periodStart = today()->startOfMonth()->toDateString();
        $this->periodEnd = today()->endOfMonth()->toDateString();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['assessments', 'reports'], true)) {
            $this->tab = $tab;
            $this->resetPage('assessmentsPage');
            $this->resetPage('reportsPage');
        }
    }

    public function updatedFilterStudentId(): void
    {
        $this->resetPage('assessmentsPage');
        $this->resetPage('reportsPage');
    }

    public function saveAssessment(): void
    {
        $validated = $this->validate([
            'assessmentStudentId' => ['required', 'integer', 'exists:students,id'],
            'assessmentSubjectId' => ['nullable', 'integer', 'exists:subjects,id'],
            'assessmentTitle' => ['required', 'string', 'max:180'],
            'assessmentCategory' => ['required', Rule::enum(AssessmentCategory::class)],
            'assessedAt' => ['required', 'date'],
            'score' => ['required', 'numeric', 'min:0', 'lte:maxScore'],
            'maxScore' => ['required', 'numeric', 'min:1', 'max:1000'],
            'assessmentNotes' => ['nullable', 'string', 'max:1000'],
        ], [
            'assessmentStudentId.required' => 'Pilih siswa terlebih dahulu.',
            'assessmentTitle.required' => 'Judul penilaian wajib diisi.',
            'score.lte' => 'Nilai tidak boleh melebihi nilai maksimal.',
        ]);

        /** @var User $tutor */
        $tutor = Auth::user();
        $this->ensureActiveRelation($tutor, (int) $validated['assessmentStudentId']);

        Assessment::create([
            'tutor_id' => $tutor->id,
            'student_id' => (int) $validated['assessmentStudentId'],
            'subject_id' => $validated['assessmentSubjectId'] ?: null,
            'title' => trim($validated['assessmentTitle']),
            'category' => $validated['assessmentCategory'],
            'assessed_at' => $validated['assessedAt'],
            'score' => $validated['score'],
            'max_score' => $validated['maxScore'],
            'notes' => $validated['assessmentNotes'] ?: null,
        ]);

        $this->reset(['assessmentTitle', 'assessmentNotes']);
        $this->score = 0;
        $this->maxScore = 100;
        $this->dispatch('sibel:toast', icon: 'success', title: 'Nilai evaluasi berhasil dicatat');
    }

    public function saveReport(): void
    {
        $validated = $this->validate([
            'reportStudentId' => ['required', 'integer', 'exists:students,id'],
            'reportTitle' => ['required', 'string', 'max:180'],
            'periodStart' => ['required', 'date'],
            'periodEnd' => ['required', 'date', 'after_or_equal:periodStart'],
            'reportSummary' => ['required', 'string', 'max:3000'],
            'reportStrengths' => ['nullable', 'string', 'max:1500'],
            'reportAreas' => ['nullable', 'string', 'max:1500'],
            'reportRecommendations' => ['nullable', 'string', 'max:1500'],
        ], [
            'reportStudentId.required' => 'Pilih siswa terlebih dahulu.',
            'reportTitle.required' => 'Judul laporan wajib diisi.',
            'reportSummary.required' => 'Ringkasan perkembangan wajib diisi.',
        ]);

        /** @var User $tutor */
        $tutor = Auth::user();
        $this->ensureActiveRelation($tutor, (int) $validated['reportStudentId']);

        StudentProgressReport::create([
            'tutor_id' => $tutor->id,
            'student_id' => (int) $validated['reportStudentId'],
            'title' => trim($validated['reportTitle']),
            'period_start' => $validated['periodStart'],
            'period_end' => $validated['periodEnd'],
            'summary' => trim($validated['reportSummary']),
            'strengths' => $validated['reportStrengths'] ?: null,
            'areas_for_improvement' => $validated['reportAreas'] ?: null,
            'recommendations' => $validated['reportRecommendations'] ?: null,
            'published_at' => $this->publishImmediately ? now() : null,
        ]);

        $this->reset(['reportTitle', 'reportSummary', 'reportStrengths', 'reportAreas', 'reportRecommendations']);
        $this->dispatch('sibel:toast', icon: 'success', title: $this->publishImmediately ? 'Laporan perkembangan diterbitkan' : 'Draft laporan disimpan');
    }

    public function publishReport(int $reportId): void
    {
        $report = StudentProgressReport::query()->findOrFail($reportId);
        $this->authorize('update', $report);

        $report->update(['published_at' => now()]);
        $this->dispatch('sibel:toast', icon: 'success', title: 'Laporan diterbitkan ke wali murid');
    }

    private function ensureActiveRelation(User $tutor, int $studentId): void
    {
        $exists = Student::query()
            ->whereKey($studentId)
            ->whereHas('tutorRelations', fn ($q) => $q
                ->where('tutor_id', $tutor->id)
                ->where('status', RelationStatus::Active->value))
            ->exists();

        if (! $exists) {
            abort(403, 'Anda tidak memiliki relasi mengajar aktif dengan siswa ini.');
        }
    }

    public function render(): View
    {
        /** @var User $tutor */
        $tutor = Auth::user();

        $activeStudents = Student::query()->forTutor($tutor, onlyActive: true)->orderBy('name')->get();
        $subjects = Subject::query()->where('is_active', true)->orderBy('name')->get();

        $assessments = Assessment::query()
            ->where('tutor_id', $tutor->id)
            ->when($this->filterStudentId !== '', fn ($q) => $q->where('student_id', $this->filterStudentId))
            ->with(['student:id,name', 'subject:id,name'])
            ->orderByDesc('assessed_at')
            ->paginate(10, pageName: 'assessmentsPage');

        $reports = StudentProgressReport::query()
            ->where('tutor_id', $tutor->id)
            ->when($this->filterStudentId !== '', fn ($q) => $q->where('student_id', $this->filterStudentId))
            ->with('student:id,name')
            ->latest()
            ->paginate(10, pageName: 'reportsPage');

        return view('livewire.tutor.assessments-and-reports', [
            'activeStudents' => $activeStudents,
            'subjects' => $subjects,
            'assessments' => $assessments,
            'reports' => $reports,
            'categories' => AssessmentCategory::cases(),
        ]);
    }
}
