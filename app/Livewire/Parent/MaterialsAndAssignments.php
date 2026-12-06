<?php

namespace App\Livewire\Parent;

use App\Enums\AssignmentStatus;
use App\Models\Assignment;
use App\Models\LearningMaterial;
use App\Models\User;
use App\Notifications\SibelActivityNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('components.layouts.parent')]
#[Title('Materi & Tugas')]
class MaterialsAndAssignments extends Component
{
    use WithFileUploads;
    use WithPagination;

    #[Url(as: 'anak')]
    public ?int $selectedStudentId = null;

    public ?int $submittingAssignmentId = null;

    public mixed $submissionFile = null;

    public string $submissionNotes = '';

    public function selectStudent(int $studentId): void
    {
        /** @var User $parent */
        $parent = Auth::user();

        if ($parent->children()->where('students.id', $studentId)->exists()) {
            $this->selectedStudentId = $studentId;
            $this->submittingAssignmentId = null;
            $this->resetPage('materialsPage');
            $this->resetPage('assignmentsPage');
        }
    }

    public function openSubmissionForm(int $assignmentId): void
    {
        /** @var User $parent */
        $parent = Auth::user();

        $assignment = Assignment::query()
            ->whereIn('student_id', $parent->children()->pluck('students.id'))
            ->find($assignmentId);

        if (! $assignment) {
            return;
        }

        $this->submittingAssignmentId = $assignment->id;
        $this->submissionNotes = $assignment->submission_notes ?? '';
        $this->submissionFile = null;
        $this->resetValidation();
    }

    public function submitAssignmentProof(): void
    {
        if (! $this->submittingAssignmentId) {
            return;
        }

        /** @var User $parent */
        $parent = Auth::user();

        $assignment = Assignment::query()
            ->with('student:id,name')
            ->whereIn('student_id', $parent->children()->pluck('students.id'))
            ->findOrFail($this->submittingAssignmentId);

        $validated = $this->validate([
            'submissionFile' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'submissionNotes' => ['nullable', 'string', 'max:500'],
        ], [
            'submissionFile.required' => 'Unggah foto atau file PDF hasil pengerjaan tugas terlebih dahulu.',
            'submissionFile.mimes' => 'Format file harus JPG, PNG, WEBP, atau PDF.',
            'submissionFile.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        if ($assignment->submission_file_path && Storage::disk('local')->exists($assignment->submission_file_path)) {
            Storage::disk('local')->delete($assignment->submission_file_path);
        }

        $storedPath = $this->submissionFile->store('assignment-submissions', 'local');

        $assignment->update([
            'submission_file_path' => $storedPath,
            'submission_file_name' => $this->submissionFile->getClientOriginalName(),
            'submission_notes' => trim($validated['submissionNotes'] ?? '') ?: null,
            'submitted_at' => now(),
            'submitted_by_user_id' => $parent->id,
            'status' => $assignment->status === AssignmentStatus::Assigned
                ? AssignmentStatus::Submitted
                : $assignment->status,
        ]);

        $assignment->tutor?->notify(new SibelActivityNotification(
            type: 'assignment_submitted',
            title: 'Bukti Tugas Diunggah',
            body: "{$parent->name} mengunggah hasil tugas \"{$assignment->title}\" untuk {$assignment->student->name}.",
            actionUrl: route('tutor.materials-assignments', ['tab' => 'assignments']),
        ));

        $this->reset(['submittingAssignmentId', 'submissionFile', 'submissionNotes']);
        $this->dispatch('sibel:toast', icon: 'success', title: 'Bukti pengerjaan tugas berhasil dikirim ke tutor');
    }

    public function render(): View
    {
        /** @var User $parent */
        $parent = Auth::user();

        $children = $parent->children()->orderBy('name')->get();
        $selectedStudent = $children->firstWhere('id', $this->selectedStudentId) ?? $children->first();
        $this->selectedStudentId = $selectedStudent?->id;

        $materials = $selectedStudent
            ? LearningMaterial::query()
                ->where('student_id', $selectedStudent->id)
                ->with(['tutor:id,name', 'subject:id,name'])
                ->latest()
                ->paginate(8, pageName: 'materialsPage')
            : null;

        $assignments = $selectedStudent
            ? Assignment::query()
                ->where('student_id', $selectedStudent->id)
                ->with(['tutor:id,name', 'subject:id,name'])
                ->latest()
                ->paginate(8, pageName: 'assignmentsPage')
            : null;

        return view('livewire.parent.materials-and-assignments', [
            'children' => $children,
            'selectedStudent' => $selectedStudent,
            'materials' => $materials,
            'assignments' => $assignments,
        ]);
    }
}
