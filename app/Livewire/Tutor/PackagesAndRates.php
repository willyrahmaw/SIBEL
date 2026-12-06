<?php

namespace App\Livewire\Tutor;

use App\Enums\BillingType;
use App\Enums\EducationLevel;
use App\Enums\LearningMode;
use App\Models\Student;
use App\Models\StudentPackage;
use App\Models\Subject;
use App\Models\TutoringPackage;
use App\Models\TutorSubject;
use App\Models\User;
use App\Services\BillingService;
use App\Services\PackageQuotaService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.tutor')]
#[Title('Paket Belajar')]
class PackagesAndRates extends Component
{
    use WithPagination;
    #[Url]
    public string $tab = 'packages';

    // Package form
    public ?int $editingPackageId = null;

    public string $packageName = '';

    public ?int $packageSubjectId = null;

    public string $packageEducationLevel = '';

    public string $packageLearningMode = 'offline';

    public string $packageBillingType = 'package_quota';

    public ?int $packageSessionCount = 8;

    public int $packageDurationMinutes = 90;

    public int $packagePrice = 0;

    public ?int $packageValidityDays = 30;

    public string $packageDescription = '';

    // Tutor subject competency form
    public string $subjectName = '';

    public string $subjectEducationLevel = 'sd';

    public int $subjectHourlyRate = 0;

    public string $subjectNotes = '';

    // Assign package to student form
    public ?int $assignStudentId = null;

    public ?int $assignPackageId = null;

    public string $assignStartsAt = '';

    public string $assignDueDate = '';

    public bool $assignAutoInvoice = true;

    public string $assignNotes = '';

    // Ledger & quota adjustment
    public ?int $selectedStudentPackageId = null;

    public int $adjustDelta = 1;

    public string $adjustReason = '';

    public function mount(): void
    {
        $this->assignStartsAt = today()->format('Y-m-d');
        $this->assignDueDate = today()->addDays(7)->format('Y-m-d');
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['packages', 'student-packages'], true)) {
            $this->tab = $tab;
        }
    }

    public function editPackage(int $packageId): void
    {
        $package = TutoringPackage::query()->findOrFail($packageId);
        $this->authorize('update', $package);

        $this->editingPackageId = $package->id;
        $this->packageName = $package->name;
        $this->packageSubjectId = $package->subject_id;
        $this->packageEducationLevel = $package->education_level?->value ?? '';
        $this->packageLearningMode = $package->learning_mode->value;
        $this->packageBillingType = $package->billing_type->value;
        $this->packageSessionCount = $package->session_count;
        $this->packageDurationMinutes = $package->duration_minutes;
        $this->packagePrice = $package->price;
        $this->packageValidityDays = $package->validity_days;
        $this->packageDescription = $package->description ?? '';
    }

    public function resetPackageForm(): void
    {
        $this->reset([
            'editingPackageId',
            'packageName',
            'packageSubjectId',
            'packageEducationLevel',
            'packageDescription',
        ]);
        $this->packageLearningMode = LearningMode::Offline->value;
        $this->packageBillingType = BillingType::PackageQuota->value;
        $this->packageSessionCount = 8;
        $this->packageDurationMinutes = 90;
        $this->packagePrice = 0;
        $this->packageValidityDays = 30;
    }

    public function savePackage(): void
    {
        $rules = [
            'packageName' => ['required', 'string', 'max:120'],
            'packageSubjectId' => ['nullable', 'integer', 'exists:subjects,id'],
            'packageEducationLevel' => ['nullable', Rule::enum(EducationLevel::class)],
            'packageLearningMode' => ['required', Rule::enum(LearningMode::class)],
            'packageBillingType' => ['required', Rule::enum(BillingType::class)],
            'packageDurationMinutes' => ['required', 'integer', 'min:30', 'max:360'],
            'packagePrice' => ['required', 'integer', 'min:0', 'max:100000000'],
            'packageValidityDays' => ['nullable', 'integer', 'min:1', 'max:365'],
            'packageDescription' => ['nullable', 'string', 'max:500'],
        ];

        if ($this->packageBillingType === BillingType::PackageQuota->value) {
            $rules['packageSessionCount'] = ['required', 'integer', 'min:1', 'max:100'];
        } else {
            $rules['packageSessionCount'] = ['nullable', 'integer'];
        }

        $validated = $this->validate($rules, [
            'packageName.required' => 'Nama paket wajib diisi.',
            'packageSessionCount.required' => 'Jumlah sesi wajib diisi untuk paket kuota.',
            'packagePrice.required' => 'Harga paket wajib diisi.',
        ]);

        /** @var User $tutor */
        $tutor = Auth::user();

        $payload = [
            'subject_id' => $validated['packageSubjectId'] ?: null,
            'name' => trim($validated['packageName']),
            'education_level' => $validated['packageEducationLevel'] ?: null,
            'learning_mode' => $validated['packageLearningMode'],
            'billing_type' => $validated['packageBillingType'],
            'session_count' => $validated['packageBillingType'] === BillingType::PackageQuota->value
                ? (int) $validated['packageSessionCount']
                : null,
            'duration_minutes' => (int) $validated['packageDurationMinutes'],
            'price' => (int) $validated['packagePrice'],
            'validity_days' => $validated['packageValidityDays'] ?: null,
            'description' => $validated['packageDescription'] ?: null,
        ];

        if ($this->editingPackageId) {
            $package = TutoringPackage::query()->findOrFail($this->editingPackageId);
            $this->authorize('update', $package);
            $package->update($payload);
            $title = 'Paket belajar berhasil diperbarui';
        } else {
            $tutor->tutoringPackages()->create($payload + ['is_active' => true]);
            $title = 'Paket belajar berhasil dibuat';
        }

        $this->resetPackageForm();
        $this->dispatch('sibel:toast', icon: 'success', title: $title);
    }

    public function togglePackageActive(int $packageId): void
    {
        $package = TutoringPackage::query()->findOrFail($packageId);
        $this->authorize('update', $package);

        $package->update(['is_active' => ! $package->is_active]);
        $this->dispatch('sibel:toast', icon: 'success', title: $package->is_active ? 'Paket diaktifkan' : 'Paket dinonaktifkan');
    }

    public function saveSubjectRate(): void
    {
        $validated = $this->validate([
            'subjectName' => ['required', 'string', 'max:100'],
            'subjectEducationLevel' => ['required', Rule::enum(EducationLevel::class)],
            'subjectHourlyRate' => ['required', 'integer', 'min:0', 'max:100000000'],
            'subjectNotes' => ['nullable', 'string', 'max:255'],
        ], [
            'subjectName.required' => 'Nama mata pelajaran wajib diisi.',
        ]);

        /** @var User $tutor */
        $tutor = Auth::user();
        $subject = Subject::firstOrCreateByName($validated['subjectName']);

        TutorSubject::updateOrCreate(
            [
                'tutor_id' => $tutor->id,
                'subject_id' => $subject->id,
                'education_level' => $validated['subjectEducationLevel'],
            ],
            [
                'hourly_rate' => (int) $validated['subjectHourlyRate'],
                'notes' => $validated['subjectNotes'] ?: null,
                'is_active' => true,
            ]
        );

        $this->reset(['subjectName', 'subjectHourlyRate', 'subjectNotes']);
        $this->dispatch('sibel:toast', icon: 'success', title: 'Kompetensi & tarif mata pelajaran disimpan');
    }

    public function deleteSubjectRate(int $tutorSubjectId): void
    {
        /** @var User $tutor */
        $tutor = Auth::user();

        $record = TutorSubject::query()
            ->where('id', $tutorSubjectId)
            ->where('tutor_id', $tutor->id)
            ->firstOrFail();

        $record->delete();
        $this->dispatch('sibel:toast', icon: 'success', title: 'Mata pelajaran dihapus dari profil Anda');
    }

    public function assignPackage(PackageQuotaService $quotaService, BillingService $billingService): void
    {
        $validated = $this->validate([
            'assignStudentId' => ['required', 'integer', 'exists:students,id'],
            'assignPackageId' => ['required', 'integer', 'exists:tutoring_packages,id'],
            'assignStartsAt' => ['required', 'date'],
            'assignDueDate' => ['nullable', 'date'],
            'assignNotes' => ['nullable', 'string', 'max:500'],
        ], [
            'assignStudentId.required' => 'Pilih siswa terlebih dahulu.',
            'assignPackageId.required' => 'Pilih paket belajar terlebih dahulu.',
        ]);

        /** @var User $tutor */
        $tutor = Auth::user();
        $student = Student::query()->findOrFail($validated['assignStudentId']);
        $package = TutoringPackage::query()->findOrFail($validated['assignPackageId']);

        $studentPackage = $quotaService->assignPackageToStudent($tutor, $student, $package, [
            'starts_at' => $validated['assignStartsAt'],
            'notes' => $validated['assignNotes'] ?: null,
        ]);

        $invoiceCreated = false;
        if (
            $this->assignAutoInvoice
            && $studentPackage->billing_type === BillingType::PackageQuota
            && $studentPackage->price_snapshot > 0
            && $student->parents()->exists()
        ) {
            $billingService->createInvoice(
                tutor: $tutor,
                student: $student,
                data: [
                    'due_date' => ($validated['assignDueDate'] ?? null) ?: today()->addDays(7)->toDateString(),
                    'student_package_id' => $studentPackage->id,
                    'issue_now' => true,
                    'notes' => $validated['assignNotes'] ?: null,
                ],
                items: [[
                    'description' => "{$studentPackage->package_name_snapshot} ({$studentPackage->session_count_snapshot} sesi)",
                    'quantity' => 1,
                    'unit_price' => $studentPackage->price_snapshot,
                ]],
            );
            $invoiceCreated = true;
        }

        $this->reset(['assignStudentId', 'assignPackageId', 'assignNotes']);
        $this->assignStartsAt = today()->format('Y-m-d');
        $this->assignDueDate = today()->addDays(7)->format('Y-m-d');
        $this->assignAutoInvoice = true;

        $this->dispatch(
            'sibel:toast',
            icon: 'success',
            title: $invoiceCreated
                ? 'Paket diberikan & tagihan otomatis diterbitkan'
                : 'Paket berhasil diberikan kepada siswa'
        );
    }

    public function selectStudentPackage(int $studentPackageId): void
    {
        $sp = StudentPackage::query()->findOrFail($studentPackageId);
        $this->authorize('view', $sp);

        $this->selectedStudentPackageId = $sp->id;
        $this->reset(['adjustReason']);
        $this->adjustDelta = 1;
    }

    public function renewPackage(int $studentPackageId, PackageQuotaService $quotaService): void
    {
        $sp = StudentPackage::query()->with(['tutoringPackage', 'student'])->findOrFail($studentPackageId);
        $this->authorize('view', $sp);

        /** @var User $tutor */
        $tutor = Auth::user();

        $result = $quotaService->renewStudentPackage($tutor, $sp, createInvoice: true);

        $this->dispatch(
            'sibel:toast',
            icon: 'success',
            title: $result['invoice']
                ? "Paket {$sp->student->name} diperpanjang & tagihan baru diterbitkan"
                : "Paket {$sp->student->name} berhasil diperpanjang"
        );
    }

    public function submitQuotaAdjustment(PackageQuotaService $quotaService): void
    {
        if (! $this->selectedStudentPackageId) {
            return;
        }

        $sp = StudentPackage::query()->findOrFail($this->selectedStudentPackageId);
        $this->authorize('adjust', $sp);

        $validated = $this->validate([
            'adjustDelta' => ['required', 'integer', 'not_in:0', 'min:-50', 'max:50'],
            'adjustReason' => ['required', 'string', 'max:255'],
        ], [
            'adjustDelta.not_in' => 'Perubahan kuota tidak boleh 0.',
            'adjustReason.required' => 'Alasan penyesuaian wajib diisi.',
        ]);

        /** @var User $tutor */
        $tutor = Auth::user();

        $quotaService->adjustQuota($tutor, $sp, (int) $validated['adjustDelta'], $validated['adjustReason']);

        $this->reset(['adjustReason']);
        $this->adjustDelta = 1;
        $this->dispatch('sibel:toast', icon: 'success', title: 'Penyesuaian kuota dicatat di ledger');
    }

    public function render(): View
    {
        /** @var User $tutor */
        $tutor = Auth::user();

        $subjects = Subject::query()->where('is_active', true)->orderBy('name')->get();
        $tutorSubjects = $tutor->tutorSubjects()->with('subject')->orderBy('education_level')->get();
        $packages = $tutor->tutoringPackages()->with('subject')->latest()->get();
        $activeStudents = Student::query()->forTutor($tutor, onlyActive: true)->orderBy('name')->get();
        $studentPackages = $tutor->studentPackages()
            ->with(['student:id,name,education_level,grade'])
            ->latest()
            ->paginate(10, pageName: 'studentPackagesPage');

        $selectedStudentPackage = $this->selectedStudentPackageId
            ? StudentPackage::query()
                ->where('tutor_id', $tutor->id)
                ->with(['student:id,name', 'quotaLedger.createdBy:id,name'])
                ->find($this->selectedStudentPackageId)
            : null;

        return view('livewire.tutor.packages-and-rates', [
            'subjects' => $subjects,
            'tutorSubjects' => $tutorSubjects,
            'packages' => $packages,
            'activeStudents' => $activeStudents,
            'studentPackages' => $studentPackages,
            'selectedStudentPackage' => $selectedStudentPackage,
            'educationLevels' => EducationLevel::cases(),
            'learningModes' => LearningMode::cases(),
            'billingTypes' => BillingType::cases(),
        ]);
    }
}
