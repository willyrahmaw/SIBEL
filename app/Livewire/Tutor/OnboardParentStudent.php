<?php

namespace App\Livewire\Tutor;

use App\Enums\EducationLevel;
use App\Enums\LearningMode;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\ParentOnboardingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.tutor')]
#[Title('Tambah Wali Murid & Siswa')]
class OnboardParentStudent extends Component
{
    public string $parentName = '';

    public string $parentEmail = '';

    public string $parentPhone = '';

    public string $parentAddress = '';

    public string $relationship = 'Orang Tua';

    public bool $existingParentFound = false;

    public ?string $existingParentName = null;

    /**
     * @var list<array{name: string, education_level: string, grade: string, school_name: string, birth_date: string, learning_mode: string, subject_summary: string, learning_needs: string}>
     */
    public array $students = [];

    public function mount(): void
    {
        $this->students = [$this->blankStudent()];
    }

    public function updatedParentEmail(string $value): void
    {
        $email = mb_strtolower(trim($value));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->existingParentFound = false;
            $this->existingParentName = null;

            return;
        }

        $existing = User::query()
            ->where('email', $email)
            ->where('role', UserRole::Parent->value)
            ->first();

        $this->existingParentFound = $existing !== null;
        $this->existingParentName = $existing?->name;

        if ($existing && $this->parentName === '') {
            $this->parentName = $existing->name;
        }
    }

    public function addStudentRow(): void
    {
        if (count($this->students) >= 6) {
            return;
        }

        $this->students[] = $this->blankStudent();
    }

    public function removeStudentRow(int $index): void
    {
        if (count($this->students) <= 1) {
            return;
        }

        unset($this->students[$index]);
        $this->students = array_values($this->students);
    }

    public function save(ParentOnboardingService $onboardingService): mixed
    {
        $validated = $this->validate([
            'parentName' => ['required', 'string', 'max:120'],
            'parentEmail' => ['required', 'email', 'max:255'],
            'parentPhone' => ['nullable', 'string', 'max:30'],
            'parentAddress' => ['nullable', 'string', 'max:255'],
            'relationship' => ['nullable', 'string', 'max:40'],
            'students' => ['required', 'array', 'min:1', 'max:6'],
            'students.*.name' => ['required', 'string', 'max:120'],
            'students.*.education_level' => ['required', Rule::enum(EducationLevel::class)],
            'students.*.grade' => ['required', 'string', 'max:30'],
            'students.*.school_name' => ['nullable', 'string', 'max:150'],
            'students.*.birth_date' => ['nullable', 'date', 'before:today'],
            'students.*.learning_mode' => ['required', Rule::enum(LearningMode::class)],
            'students.*.subject_summary' => ['nullable', 'string', 'max:255'],
            'students.*.learning_needs' => ['nullable', 'string', 'max:500'],
        ], [
            'parentName.required' => 'Nama wali murid wajib diisi.',
            'parentEmail.required' => 'Email wali murid wajib diisi.',
            'parentEmail.email' => 'Format email wali murid tidak valid.',
            'students.*.name.required' => 'Nama siswa wajib diisi.',
            'students.*.education_level.required' => 'Jenjang pendidikan wajib dipilih.',
            'students.*.grade.required' => 'Kelas siswa wajib diisi.',
        ]);

        /** @var User $tutor */
        $tutor = Auth::user();

        $result = $onboardingService->createOrLinkParentWithStudents(
            tutor: $tutor,
            parentData: [
                'name' => $validated['parentName'],
                'email' => $validated['parentEmail'],
                'phone' => $validated['parentPhone'] ?: null,
                'address' => $validated['parentAddress'] ?: null,
                'relationship' => $validated['relationship'] ?: 'Wali Murid',
            ],
            studentsData: $validated['students'],
        );

        $message = $result['is_new_parent']
            ? 'Akun wali murid dan data siswa berhasil dibuat. Tautan aktivasi telah dikirimkan ke email wali murid.'
            : 'Siswa berhasil ditambahkan dan dihubungkan ke akun wali murid yang sudah terdaftar.';

        session()->flash('status', $message);

        return $this->redirect(route('tutor.parents.show', ['parent' => $result['parent']->id]), navigate: false);
    }

    /**
     * @return array{name: string, education_level: string, grade: string, school_name: string, birth_date: string, learning_mode: string, subject_summary: string, learning_needs: string}
     */
    private function blankStudent(): array
    {
        return [
            'name' => '',
            'education_level' => EducationLevel::Sd->value,
            'grade' => '',
            'school_name' => '',
            'birth_date' => '',
            'learning_mode' => LearningMode::Offline->value,
            'subject_summary' => '',
            'learning_needs' => '',
        ];
    }

    public function render(): View
    {
        return view('livewire.tutor.onboard-parent-student', [
            'educationLevels' => EducationLevel::cases(),
            'learningModes' => LearningMode::cases(),
        ]);
    }
}
