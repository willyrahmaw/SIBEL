<?php

namespace App\Livewire\Parent;

use App\Enums\BillingType;
use App\Enums\InvoiceStatus;
use App\Enums\SessionStatus;
use App\Enums\StudentPackageStatus;
use App\Models\Assessment;
use App\Models\Invoice;
use App\Models\LearningSession;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.parent')]
#[Title('Ringkasan')]
class Dashboard extends Component
{
    #[Url(as: 'anak')]
    public ?int $selectedStudentId = null;

    public function selectStudent(int $studentId): void
    {
        /** @var User $parent */
        $parent = Auth::user();

        $exists = $parent->children()->where('students.id', $studentId)->exists();
        if ($exists) {
            $this->selectedStudentId = $studentId;
        }
    }

    public function render(): View
    {
        /** @var User $parent */
        $parent = Auth::user();

        $children = $parent->children()
            ->with([
                'tutorRelations' => fn ($q) => $q->with('tutor:id,name,email,phone'),
                'studentPackages' => fn ($q) => $q->with('tutor:id,name')->latest(),
            ])
            ->orderBy('name')
            ->get();

        $selectedStudent = $children->firstWhere('id', $this->selectedStudentId) ?? $children->first();
        $this->selectedStudentId = $selectedStudent?->id;

        $childStats = [
            'remaining_quota' => 0,
            'completed_sessions' => 0,
            'avg_score' => null,
            'unpaid_amount' => 0,
        ];
        $lowQuotaPackages = collect();
        $upcomingSessions = collect();
        $unpaidInvoices = collect();

        if ($selectedStudent) {
            $activeQuotaPackages = $selectedStudent->studentPackages
                ->where('billing_type', BillingType::PackageQuota)
                ->whereIn('status', [StudentPackageStatus::Active, StudentPackageStatus::Exhausted]);

            $childStats['remaining_quota'] = (int) $activeQuotaPackages->sum('remaining_sessions');
            $lowQuotaPackages = $activeQuotaPackages->filter(fn ($sp) => $sp->remaining_sessions <= 1)->values();

            $childStats['completed_sessions'] = LearningSession::query()
                ->where('student_id', $selectedStudent->id)
                ->where('status', SessionStatus::Completed->value)
                ->count();

            $avg = Assessment::query()
                ->where('student_id', $selectedStudent->id)
                ->avg('score');
            $childStats['avg_score'] = $avg !== null ? round((float) $avg, 1) : null;

            $unpaidInvoices = Invoice::query()
                ->where('parent_id', $parent->id)
                ->where('student_id', $selectedStudent->id)
                ->whereIn('status', [
                    InvoiceStatus::Unpaid->value,
                    InvoiceStatus::AwaitingVerification->value,
                    InvoiceStatus::PartiallyPaid->value,
                    InvoiceStatus::Overdue->value,
                ])
                ->orderBy('due_date')
                ->limit(3)
                ->get();

            $childStats['unpaid_amount'] = (int) Invoice::query()
                ->where('parent_id', $parent->id)
                ->where('student_id', $selectedStudent->id)
                ->whereIn('status', [
                    InvoiceStatus::Unpaid->value,
                    InvoiceStatus::AwaitingVerification->value,
                    InvoiceStatus::PartiallyPaid->value,
                    InvoiceStatus::Overdue->value,
                ])
                ->sum('remaining_amount');

            $upcomingSessions = LearningSession::query()
                ->where('student_id', $selectedStudent->id)
                ->where('status', SessionStatus::Scheduled->value)
                ->whereDate('session_date', '>=', today()->toDateString())
                ->with('tutor:id,name')
                ->orderBy('session_date')
                ->orderBy('started_at')
                ->limit(3)
                ->get();
        }

        return view('livewire.parent.dashboard', [
            'children' => $children,
            'selectedStudent' => $selectedStudent,
            'childStats' => $childStats,
            'lowQuotaPackages' => $lowQuotaPackages,
            'upcomingSessions' => $upcomingSessions,
            'unpaidInvoices' => $unpaidInvoices,
        ]);
    }
}
