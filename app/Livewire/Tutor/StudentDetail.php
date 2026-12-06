<?php

namespace App\Livewire\Tutor;

use App\Enums\EducationLevel;
use App\Enums\LearningMode;
use App\Enums\RelationStatus;
use App\Models\Student;
use App\Models\User;
use App\Services\ParentOnboardingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.tutor')]
#[Title('Detail Siswa')]
class StudentDetail extends Component
{
    public Student $student;

    public string $tab = 'ringkasan';

    public string $name = '';

    public string $educationLevel = '';

    public string $grade = '';

    public string $schoolName = '';

    public string $birthDate = '';

    public string $learningNeeds = '';

    public string $relationLearningMode = '';

    public string $relationSubjectSummary = '';

    public string $relationNotes = '';

    public function mount(Student $student): void
    {
        $this->authorize('view', $student);

        $this->student = $student;
        $this->fillForm();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['ringkasan', 'wali', 'tutor', 'ubah'], true)) {
            $this->tab = $tab;
        }
    }

    public function updateStudent(): void
    {
        $this->authorize('update', $this->student);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'educationLevel' => ['required', Rule::enum(EducationLevel::class)],
            'grade' => ['required', 'string', 'max:30'],
            'schoolName' => ['nullable', 'string', 'max:150'],
            'birthDate' => ['nullable', 'date', 'before:today'],
            'learningNeeds' => ['nullable', 'string', 'max:500'],
            'relationLearningMode' => ['required', Rule::enum(LearningMode::class)],
            'relationSubjectSummary' => ['nullable', 'string', 'max:255'],
            'relationNotes' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $tutor */
        $tutor = Auth::user();

        $this->student->update([
            'name' => trim($validated['name']),
            'education_level' => $validated['educationLevel'],
            'grade' => trim($validated['grade']),
            'school_name' => $validated['schoolName'] ?: null,
            'birth_date' => $validated['birthDate'] ?: null,
            'learning_needs' => $validated['learningNeeds'] ?: null,
        ]);

        $relation = $this->student->relationForTutor($tutor);
        if ($relation) {
            $relation->update([
                'learning_mode' => $validated['relationLearningMode'],
                'subject_summary' => $validated['relationSubjectSummary'] ?: null,
                'notes' => $validated['relationNotes'] ?: null,
            ]);
        }

        $this->student->refresh();
        $this->dispatch('sibel:toast', icon: 'success', title: 'Data siswa diperbarui');
    }

    public function changeRelationStatus(string $status, ParentOnboardingService $onboardingService): void
    {
        $this->authorize('manageRelation', $this->student);

        $enumStatus = RelationStatus::from($status);

        /** @var User $tutor */
        $tutor = Auth::user();

        $onboardingService->updateRelationStatus($tutor, $this->student, $enumStatus);

        $this->student->refresh();
        $this->dispatch('sibel:toast', icon: 'success', title: 'Status relasi diubah menjadi '.$enumStatus->label());
    }

    private function fillForm(): void
    {
        /** @var User $tutor */
        $tutor = Auth::user();
        $relation = $this->student->relationForTutor($tutor);

        $this->name = $this->student->name;
        $this->educationLevel = $this->student->education_level->value;
        $this->grade = $this->student->grade;
        $this->schoolName = $this->student->school_name ?? '';
        $this->birthDate = $this->student->birth_date?->format('Y-m-d') ?? '';
        $this->learningNeeds = $this->student->learning_needs ?? '';

        $this->relationLearningMode = $relation?->learning_mode?->value ?? LearningMode::Offline->value;
        $this->relationSubjectSummary = $relation?->subject_summary ?? '';
        $this->relationNotes = $relation?->notes ?? '';
    }

    public function render(): View
    {
        /** @var User $tutor */
        $tutor = Auth::user();

        $this->student->load([
            'parents:id,name,email,phone,status',
            'tutorRelations.tutor:id,name,email',
        ]);

        $myRelation = $this->student->tutorRelations->firstWhere('tutor_id', $tutor->id);

        return view('livewire.tutor.student-detail', [
            'myRelation' => $myRelation,
            'educationLevels' => EducationLevel::cases(),
            'learningModes' => LearningMode::cases(),
            'relationStatuses' => RelationStatus::cases(),
        ]);
    }
}
