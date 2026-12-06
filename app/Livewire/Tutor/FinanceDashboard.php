<?php

namespace App\Livewire\Tutor;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\TutorFinanceReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.tutor')]
#[Title('Keuangan Pribadi')]
class FinanceDashboard extends Component
{
    use WithPagination;
    #[Url]
    public string $period = 'this_month';

    public bool $showExpenseModal = false;

    public string $expenseDate = '';

    public string $expenseCategory = 'transport';

    public string $expenseDescription = '';

    public int $expenseAmount = 0;

    public string $expensePaymentMethod = 'cash';

    public string $expenseNotes = '';

    public function mount(): void
    {
        $this->expenseDate = today()->toDateString();
    }

    public function updatedPeriod(): void
    {
        $this->resetPage('expensesPage');
        $this->resetPage('paymentsPage');
    }

    public function saveExpense(AuditLogService $auditLog): void
    {
        $validated = $this->validate([
            'expenseDate' => ['required', 'date'],
            'expenseCategory' => ['required', Rule::enum(ExpenseCategory::class)],
            'expenseDescription' => ['required', 'string', 'max:255'],
            'expenseAmount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'expensePaymentMethod' => ['required', Rule::enum(PaymentMethod::class)],
            'expenseNotes' => ['nullable', 'string', 'max:500'],
        ], [
            'expenseDescription.required' => 'Deskripsi pengeluaran wajib diisi.',
            'expenseAmount.min' => 'Nominal pengeluaran minimal Rp1.',
        ]);

        /** @var User $tutor */
        $tutor = Auth::user();

        $expense = Expense::create([
            'tutor_id' => $tutor->id,
            'expense_date' => $validated['expenseDate'],
            'category' => $validated['expenseCategory'],
            'description' => trim($validated['expenseDescription']),
            'amount' => (int) $validated['expenseAmount'],
            'payment_method' => $validated['expensePaymentMethod'],
            'notes' => $validated['expenseNotes'] ?: null,
        ]);

        $auditLog->record('expense.created', $expense, [
            'category' => $expense->category->value,
            'amount' => $expense->amount,
        ], $tutor);

        $this->reset(['expenseDescription', 'expenseAmount', 'expenseNotes', 'showExpenseModal']);
        $this->expenseDate = today()->toDateString();
        $this->dispatch('sibel:toast', icon: 'success', title: 'Pengeluaran operasional dicatat');
    }

    public function deleteExpense(int $expenseId, AuditLogService $auditLog): void
    {
        $expense = Expense::query()->findOrFail($expenseId);
        $this->authorize('delete', $expense);

        /** @var User $tutor */
        $tutor = Auth::user();

        $auditLog->record('expense.deleted', $expense, [
            'description' => $expense->description,
            'amount' => $expense->amount,
        ], $tutor);

        $expense->delete();
        $this->dispatch('sibel:toast', icon: 'success', title: 'Catatan pengeluaran dihapus');
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolvePeriodRange(): array
    {
        return match ($this->period) {
            'last_month' => [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()],
            'last_3_months' => [now()->subMonths(2)->startOfMonth(), now()->endOfMonth()],
            'this_year' => [now()->startOfYear(), now()->endOfYear()],
            default => [now()->startOfMonth(), now()->endOfMonth()],
        };
    }

    public function render(TutorFinanceReportService $financeService): View
    {
        /** @var User $tutor */
        $tutor = Auth::user();

        [$from, $to] = $this->resolvePeriodRange();
        $summary = $financeService->summaryForPeriod($tutor, $from, $to);

        $recentExpenses = Expense::query()
            ->where('tutor_id', $tutor->id)
            ->whereDate('expense_date', '>=', $from->toDateString())
            ->whereDate('expense_date', '<=', $to->toDateString())
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(10, pageName: 'expensesPage');

        $recentPayments = Payment::query()
            ->where('tutor_id', $tutor->id)
            ->whereDate('payment_date', '>=', $from->toDateString())
            ->whereDate('payment_date', '<=', $to->toDateString())
            ->with(['student:id,name', 'parent:id,name'])
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->paginate(10, pageName: 'paymentsPage');

        return view('livewire.tutor.finance-dashboard', [
            'summary' => $summary,
            'fromDate' => $from,
            'toDate' => $to,
            'recentExpenses' => $recentExpenses,
            'recentPayments' => $recentPayments,
            'expenseCategories' => ExpenseCategory::cases(),
            'paymentMethods' => PaymentMethod::cases(),
        ]);
    }
}
