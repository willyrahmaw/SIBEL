<?php

namespace App\Livewire\Tutor;

use App\Enums\AssignmentStatus;
use App\Enums\RelationStatus;
use App\Models\Assignment;
use App\Models\LearningMaterial;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('components.layouts.tutor')]
#[Title('Materi & Tugas')]
class MaterialsAndAssignments extends Component
{
    use WithFileUploads, WithPagination;

    #[Url]
    public string $tab = 'materials';

    #[Url]
    public string $filterStudentId = '';

    // Material form
    public ?int $materialStudentId = null;

    public ?int $materialSubjectId = null;

    public string $materialTitle = '';

    public string $materialDescription = '';

    public string $materialExternalUrl = '';

    public mixed $materialFile = null;

    // Assignment form
    public ?int $assignmentStudentId = null;

    public ?int $assignmentSubjectId = null;

    public string $assignmentTitle = '';

    public string $assignmentInstructions = '';

    public string $assignmentDueDate = '';

    public mixed $assignmentFile = null;

    // Review assignment inline
    public ?int $reviewingAssignmentId = null;

    public string $reviewStatus = 'reviewed';

    public ?float $reviewScore = null;

    public string $reviewFeedback = '';

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['materials', 'assignments'], true)) {
            $this->tab = $tab;
            $this->resetPage('materialsPage');
            $this->resetPage('assignmentsPage');
        }
    }

    public function updatedFilterStudentId(): void
    {
        $this->resetPage('materialsPage');
        $this->resetPage('assignmentsPage');
    }

    public function saveMaterial(): void
    {
        $validated = $this->validate([
            'materialStudentId' => ['required', 'integer', 'exists:students,id'],
            'materialSubjectId' => ['nullable', 'integer', 'exists:subjects,id'],
            'materialTitle' => ['required', 'string', 'max:180'],
            'materialDescription' => ['nullable', 'string', 'max:1000'],
            'materialExternalUrl' => ['nullable', 'url', 'max:500'],
            'materialFile' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png', 'max:5120'],
        ], [
            'materialStudentId.required' => 'Pilih siswa terlebih dahulu.',
            'materialTitle.required' => 'Judul materi wajib diisi.',
            'materialFile.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        /** @var User $tutor */
        $tutor = Auth::user();
        $this->ensureActiveRelation($tutor, (int) $validated['materialStudentId']);

        $filePath = null;
        $fileName = null;
        $fileMime = null;
        $fileSize = null;

        if ($this->materialFile) {
            $filePath = $this->materialFile->store("sibel/materials/{$tutor->id}", 'local');
            $fileName = $this->materialFile->getClientOriginalName();
            $fileMime = $this->materialFile->getMimeType();
            $fileSize = $this->materialFile->getSize();
        }

        LearningMaterial::create([
            'tutor_id' => $tutor->id,
            'student_id' => (int) $validated['materialStudentId'],
            'subject_id' => $validated['materialSubjectId'] ?: null,
            'title' => trim($validated['materialTitle']),
            'description' => $validated['materialDescription'] ?: null,
            'external_url' => $validated['materialExternalUrl'] ?: null,
            'file_path' => $filePath,
            'file_name' => $fileName,
            'file_mime' => $fileMime,
            'file_size' => $fileSize,
        ]);

        $this->reset(['materialTitle', 'materialDescription', 'materialExternalUrl', 'materialFile']);
        $this->dispatch('sibel:toast', icon: 'success', title: 'Materi belajar berhasil ditambahkan');
    }

    public function deleteMaterial(int $materialId): void
    {
        $material = LearningMaterial::query()->findOrFail($materialId);
        $this->authorize('delete', $material);

        if ($material->file_path && Storage::disk('local')->exists($material->file_path)) {
            Storage::disk('local')->delete($material->file_path);
        }

        $material->delete();
        $this->dispatch('sibel:toast', icon: 'success', title: 'Materi dihapus');
    }

    public function saveAssignment(): void
    {
        $validated = $this->validate([
            'assignmentStudentId' => ['required', 'integer', 'exists:students,id'],
            'assignmentSubjectId' => ['nullable', 'integer', 'exists:subjects,id'],
            'assignmentTitle' => ['required', 'string', 'max:180'],
            'assignmentInstructions' => ['required', 'string', 'max:2000'],
            'assignmentDueDate' => ['nullable', 'date'],
            'assignmentFile' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png', 'max:5120'],
        ], [
            'assignmentStudentId.required' => 'Pilih siswa terlebih dahulu.',
            'assignmentTitle.required' => 'Judul tugas wajib diisi.',
            'assignmentInstructions.required' => 'Instruksi tugas wajib diisi.',
        ]);

        /** @var User $tutor */
        $tutor = Auth::user();
        $this->ensureActiveRelation($tutor, (int) $validated['assignmentStudentId']);

        $filePath = null;
        $fileName = null;

        if ($this->assignmentFile) {
            $filePath = $this->assignmentFile->store("sibel/assignments/{$tutor->id}", 'local');
            $fileName = $this->assignmentFile->getClientOriginalName();
        }

        Assignment::create([
            'tutor_id' => $tutor->id,
            'student_id' => (int) $validated['assignmentStudentId'],
            'subject_id' => $validated['assignmentSubjectId'] ?: null,
            'title' => trim($validated['assignmentTitle']),
            'instructions' => trim($validated['assignmentInstructions']),
            'due_date' => $validated['assignmentDueDate'] ?: null,
            'status' => AssignmentStatus::Assigned,
            'file_path' => $filePath,
            'file_name' => $fileName,
        ]);

        $this->reset(['assignmentTitle', 'assignmentInstructions', 'assignmentDueDate', 'assignmentFile']);
        $this->dispatch('sibel:toast', icon: 'success', title: 'Tugas berhasil diberikan kepada siswa');
    }

    public function openReview(int $assignmentId): void
    {
        $assignment = Assignment::query()->findOrFail($assignmentId);
        $this->authorize('update', $assignment);

        $this->reviewingAssignmentId = $assignment->id;
        $this->reviewStatus = $assignment->status->value;
        $this->reviewScore = $assignment->score;
        $this->reviewFeedback = $assignment->feedback ?? '';
    }

    public function saveReview(): void
    {
        if (! $this->reviewingAssignmentId) {
            return;
        }

        $assignment = Assignment::query()->findOrFail($this->reviewingAssignmentId);
        $this->authorize('update', $assignment);

        $validated = $this->validate([
            'reviewStatus' => ['required', Rule::enum(AssignmentStatus::class)],
            'reviewScore' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'reviewFeedback' => ['nullable', 'string', 'max:1000'],
        ]);

        $assignment->update([
            'status' => $validated['reviewStatus'],
            'score' => $validated['reviewScore'],
            'feedback' => $validated['reviewFeedback'] ?: null,
        ]);

        $this->reviewingAssignmentId = null;
        $this->dispatch('sibel:toast', icon: 'success', title: 'Status dan penilaian tugas disimpan');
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

        $materials = LearningMaterial::query()
            ->where('tutor_id', $tutor->id)
            ->when($this->filterStudentId !== '', fn ($q) => $q->where('student_id', $this->filterStudentId))
            ->with(['student:id,name', 'subject:id,name'])
            ->latest()
            ->paginate(10, pageName: 'materialsPage');

        $assignments = Assignment::query()
            ->where('tutor_id', $tutor->id)
            ->when($this->filterStudentId !== '', fn ($q) => $q->where('student_id', $this->filterStudentId))
            ->with(['student:id,name', 'subject:id,name'])
            ->latest()
            ->paginate(10, pageName: 'assignmentsPage');

        return view('livewire.tutor.materials-and-assignments', [
            'activeStudents' => $activeStudents,
            'subjects' => $subjects,
            'materials' => $materials,
            'assignments' => $assignments,
            'assignmentStatuses' => AssignmentStatus::cases(),
        ]);
    }
}
