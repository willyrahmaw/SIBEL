<?php

namespace App\Livewire\Tutor;

use App\Enums\EducationLevel;
use App\Enums\LearningMode;
use App\Models\User;
use App\Services\ParentOnboardingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.tutor')]
#[Title('Detail Wali Murid')]
class ParentDetail extends Component
{
    public User $parent;

    public bool $showAddChildForm = false;

    public string $childName = '';

    public string $childEducationLevel = 'sd';

    public string $childGrade = '';

    public string $childSchoolName = '';

    public string $childLearningMode = 'offline';

    public string $childSubjectSummary = '';

    public string $childRelationship = 'Orang Tua';

    public function mount(User $parent): void
    {
        Gate::authorize('manage-parent-account', $parent);

        $this->parent = $parent;
    }

    public function resendActivation(ParentOnboardingService $onboardingService): void
    {
        Gate::authorize('manage-parent-account', $this->parent);

        /** @var User $tutor */
        $tutor = Auth::user();

        $onboardingService->resendActivation($tutor, $this->parent);

        $this->dispatch('sibel:toast', icon: 'success', title: 'Tautan aktivasi berhasil dikirim ulang');
    }

    public function addChild(ParentOnboardingService $onboardingService): void
    {
        Gate::authorize('manage-parent-account', $this->parent);

        $validated = $this->validate([
            'childName' => ['required', 'string', 'max:120'],
            'childEducationLevel' => ['required', Rule::enum(EducationLevel::class)],
            'childGrade' => ['required', 'string', 'max:30'],
            'childSchoolName' => ['nullable', 'string', 'max:150'],
            'childLearningMode' => ['required', Rule::enum(LearningMode::class)],
            'childSubjectSummary' => ['nullable', 'string', 'max:255'],
            'childRelationship' => ['nullable', 'string', 'max:40'],
        ], [
            'childName.required' => 'Nama anak wajib diisi.',
            'childGrade.required' => 'Kelas wajib diisi.',
        ]);

        /** @var User $tutor */
        $tutor = Auth::user();

        $onboardingService->addStudentForParent($tutor, $this->parent, [
            'name' => $validated['childName'],
            'education_level' => $validated['childEducationLevel'],
            'grade' => $validated['childGrade'],
            'school_name' => $validated['childSchoolName'] ?: null,
            'learning_mode' => $validated['childLearningMode'],
            'subject_summary' => $validated['childSubjectSummary'] ?: null,
            'relationship' => $validated['childRelationship'] ?: 'Wali Murid',
        ]);

        $this->reset(['childName', 'childGrade', 'childSchoolName', 'childSubjectSummary', 'showAddChildForm']);
        $this->childEducationLevel = EducationLevel::Sd->value;
        $this->childLearningMode = LearningMode::Offline->value;

        $this->dispatch('sibel:toast', icon: 'success', title: 'Data anak berhasil ditambahkan');
    }

    public function render(): View
    {
        /** @var User $tutor */
        $tutor = Auth::user();

        $this->parent->load('parentProfile');

        $children = $this->parent->children()
            ->forTutor($tutor)
            ->with([
                'tutorRelations' => fn ($q) => $q->where('tutor_id', $tutor->id),
            ])
            ->orderBy('name')
            ->get();

        return view('livewire.tutor.parent-detail', [
            'children' => $children,
            'educationLevels' => EducationLevel::cases(),
            'learningModes' => LearningMode::cases(),
        ]);
    }
}
