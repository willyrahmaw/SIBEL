<?php

namespace App\Livewire\Tutor;

use App\Enums\EducationLevel;
use App\Enums\RelationStatus;
use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.tutor')]
#[Title('Siswa & Wali Murid')]
class StudentsAndParentsIndex extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'students';

    #[Url]
    public string $search = '';

    #[Url]
    public string $educationLevel = '';

    #[Url]
    public string $relationStatus = '';

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['students', 'parents'], true)) {
            $this->tab = $tab;
            $this->resetPage();
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedEducationLevel(): void
    {
        $this->resetPage();
    }

    public function updatedRelationStatus(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        /** @var User $tutor */
        $tutor = Auth::user();
        $search = trim($this->search);

        $students = Student::query()
            ->forTutor($tutor)
            ->when($this->educationLevel !== '', fn ($q) => $q->where('education_level', $this->educationLevel))
            ->when($this->relationStatus !== '', function ($q) use ($tutor): void {
                $q->whereHas('tutorRelations', fn ($rel) => $rel
                    ->where('tutor_id', $tutor->id)
                    ->where('status', $this->relationStatus));
            })
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('grade', 'like', "%{$search}%")
                        ->orWhere('school_name', 'like', "%{$search}%")
                        ->orWhereHas('parents', fn ($p) => $p->where('name', 'like', "%{$search}%"));
                });
            })
            ->with([
                'parents:id,name,email,phone,status',
                'tutorRelations' => fn ($q) => $q->where('tutor_id', $tutor->id),
            ])
            ->orderBy('name')
            ->paginate(10, pageName: 'studentsPage');

        $parents = User::query()
            ->parentsForTutor($tutor)
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->with([
                'children' => fn ($q) => $q->forTutor($tutor)->select('students.id', 'students.name', 'students.education_level', 'students.grade'),
            ])
            ->orderBy('name')
            ->paginate(10, pageName: 'parentsPage');

        return view('livewire.tutor.students-and-parents-index', [
            'students' => $students,
            'parents' => $parents,
            'educationLevels' => EducationLevel::cases(),
            'relationStatuses' => RelationStatus::cases(),
        ]);
    }
}
