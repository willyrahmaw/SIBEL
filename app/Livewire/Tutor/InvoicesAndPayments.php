<?php

namespace App\Livewire\Tutor;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentConfirmationStatus;
use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\PaymentConfirmation;
use App\Models\Student;
use App\Models\StudentPackage;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.tutor')]
#[Title('Tagihan & Pembayaran')]
class InvoicesAndPayments extends Component
{
    use WithPagination;
    #[Url]
    public string $tab = 'invoices';

    #[Url]
    public string $filterStatus = '';

    public bool $showCreateForm = false;

    // Create invoice form
    public ?int $studentId = null;

    public ?int $studentPackageId = null;

    public string $dueDate = '';

    public int $discountAmount = 0;

    public string $notes = '';

    public bool $issueNow = true;

    /** @var list<array{description: string, quantity: int, unit_price: int}> */
    public array $items = [];

    // Direct payment recording panel
    public ?int $payingInvoiceId = null;

    public int $paymentAmount = 0;

    public string $paymentDate = '';

    public string $paymentMethod = 'transfer';

    public string $paymentReference = '';

    public string $paymentNotes = '';

    // Rejection reason
    public ?int $rejectingConfirmationId = null;

    public string $rejectionReason = '';

    public function mount(): void
    {
        $this->dueDate = today()->addDays(7)->toDateString();
        $this->paymentDate = today()->toDateString();
        $this->items = [['description' => '', 'quantity' => 1, 'unit_price' => 0]];
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['invoices', 'confirmations'], true)) {
            $this->tab = $tab;
            $this->resetPage('invoicesPage');
            $this->resetPage('confirmationsPage');
        }
    }

    public function updatedFilterStatus(): void
    {
        $this->resetPage('invoicesPage');
    }

    public function updatedStudentId(): void
    {
        $this->studentPackageId = null;

        if (! $this->studentId) {
            return;
        }

        /** @var User $tutor */
        $tutor = Auth::user();

        $packages = StudentPackage::query()
            ->where('tutor_id', $tutor->id)
            ->where('student_id', $this->studentId)
            ->latest()
            ->get();

        if ($packages->count() === 1) {
            $this->studentPackageId = $packages->first()->id;
            $this->applyStudentPackageToItems($packages->first());
        }
    }

    public function updatedStudentPackageId(): void
    {
        if (! $this->studentPackageId) {
            return;
        }

        /** @var User $tutor */
        $tutor = Auth::user();

        $package = StudentPackage::query()
            ->where('id', $this->studentPackageId)
            ->where('tutor_id', $tutor->id)
            ->where('student_id', $this->studentId)
            ->first();

        if ($package) {
            $this->applyStudentPackageToItems($package);
        }
    }

    private function applyStudentPackageToItems(StudentPackage $package): void
    {
        $desc = $package->isQuotaBased()
            ? "{$package->package_name_snapshot} ({$package->session_count_snapshot} sesi)"
            : $package->package_name_snapshot;

        $this->items[0] = [
            'description' => $desc,
            'quantity' => 1,
            'unit_price' => $package->price_snapshot,
        ];
    }

    public function addItemRow(): void
    {
        $this->items[] = ['description' => '', 'quantity' => 1, 'unit_price' => 0];
    }

    public function removeItemRow(int $index): void
    {
        if (count($this->items) <= 1) {
            return;
        }
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function createInvoice(BillingService $billingService): void
    {
        $validated = $this->validate([
            'studentId' => ['required', 'integer', 'exists:students,id'],
            'dueDate' => ['required', 'date'],
            'discountAmount' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'items.*.unit_price' => ['required', 'integer', 'min:1'],
        ], [
            'studentId.required' => 'Pilih siswa terlebih dahulu.',
            'items.*.description.required' => 'Deskripsi item wajib diisi.',
            'items.*.unit_price.min' => 'Harga satuan minimal Rp1.',
        ]);

        /** @var User $tutor */
        $tutor = Auth::user();
        $student = Student::query()->findOrFail($validated['studentId']);

        $billingService->createInvoice($tutor, $student, [
            'due_date' => $validated['dueDate'],
            'discount_amount' => (int) $validated['discountAmount'],
            'student_package_id' => $this->studentPackageId ?: null,
            'notes' => $validated['notes'] ?: null,
            'issue_now' => $this->issueNow,
        ], $validated['items']);

        $this->reset(['studentId', 'studentPackageId', 'discountAmount', 'notes', 'showCreateForm']);
        $this->items = [['description' => '', 'quantity' => 1, 'unit_price' => 0]];
        $this->dispatch('sibel:toast', icon: 'success', title: 'Tagihan berhasil dibuat');
    }

    public function issueDraft(int $invoiceId, BillingService $billingService): void
    {
        $invoice = Invoice::query()->findOrFail($invoiceId);
        $this->authorize('manage', $invoice);

        /** @var User $tutor */
        $tutor = Auth::user();
        $billingService->issueInvoice($tutor, $invoice);
        $this->dispatch('sibel:toast', icon: 'success', title: 'Tagihan diterbitkan ke wali murid');
    }

    public function openPaymentForm(int $invoiceId): void
    {
        $invoice = Invoice::query()->findOrFail($invoiceId);
        $this->authorize('manage', $invoice);

        $this->payingInvoiceId = $invoice->id;
        $this->paymentAmount = $invoice->remaining_amount;
        $this->paymentDate = today()->toDateString();
        $this->paymentMethod = PaymentMethod::Transfer->value;
        $this->reset(['paymentReference', 'paymentNotes']);
    }

    public function recordPayment(BillingService $billingService): void
    {
        if (! $this->payingInvoiceId) {
            return;
        }

        $invoice = Invoice::query()->findOrFail($this->payingInvoiceId);
        $this->authorize('manage', $invoice);

        $validated = $this->validate([
            'paymentAmount' => ['required', 'integer', 'min:1'],
            'paymentDate' => ['required', 'date'],
            'paymentMethod' => ['required', Rule::enum(PaymentMethod::class)],
            'paymentReference' => ['nullable', 'string', 'max:100'],
            'paymentNotes' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $tutor */
        $tutor = Auth::user();

        $billingService->recordPayment($tutor, $invoice, [
            'amount' => (int) $validated['paymentAmount'],
            'payment_date' => $validated['paymentDate'],
            'method' => $validated['paymentMethod'],
            'reference_number' => $validated['paymentReference'] ?: null,
            'notes' => $validated['paymentNotes'] ?: null,
        ]);

        $this->payingInvoiceId = null;
        $this->dispatch('sibel:toast', icon: 'success', title: 'Pembayaran dicatat & kuitansi diterbitkan');
    }

    public function approveConfirmation(int $confirmationId, BillingService $billingService): void
    {
        $confirmation = PaymentConfirmation::query()->findOrFail($confirmationId);
        $this->authorize('review', $confirmation);

        /** @var User $tutor */
        $tutor = Auth::user();

        $billingService->approveConfirmation($tutor, $confirmation);
        $this->dispatch('sibel:toast', icon: 'success', title: 'Pembayaran disetujui & kuitansi diterbitkan');
    }

    public function submitRejectConfirmation(BillingService $billingService): void
    {
        if (! $this->rejectingConfirmationId) {
            return;
        }

        $confirmation = PaymentConfirmation::query()->findOrFail($this->rejectingConfirmationId);
        $this->authorize('review', $confirmation);

        $validated = $this->validate([
            'rejectionReason' => ['required', 'string', 'max:255'],
        ], [
            'rejectionReason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        /** @var User $tutor */
        $tutor = Auth::user();

        $billingService->rejectConfirmation($tutor, $confirmation, $validated['rejectionReason']);
        $this->reset(['rejectingConfirmationId', 'rejectionReason']);
        $this->dispatch('sibel:toast', icon: 'info', title: 'Konfirmasi pembayaran ditolak');
    }

    public function cancelInvoice(int $invoiceId, BillingService $billingService): void
    {
        $invoice = Invoice::query()->findOrFail($invoiceId);
        $this->authorize('manage', $invoice);

        /** @var User $tutor */
        $tutor = Auth::user();
        $billingService->cancelInvoice($tutor, $invoice);
        $this->dispatch('sibel:toast', icon: 'success', title: 'Tagihan dibatalkan');
    }

    public function render(): View
    {
        /** @var User $tutor */
        $tutor = Auth::user();

        $students = Student::query()->forTutor($tutor)->orderBy('name')->get();

        $studentPackagesForForm = $this->studentId
            ? StudentPackage::query()
                ->where('tutor_id', $tutor->id)
                ->where('student_id', $this->studentId)
                ->latest()
                ->get()
            : collect();

        $invoices = Invoice::query()
            ->where('tutor_id', $tutor->id)
            ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
            ->with(['student:id,name', 'parent:id,name,phone', 'items', 'receipts.payment', 'gatewayTransactions'])
            ->latest()
            ->paginate(10, pageName: 'invoicesPage');

        $confirmations = PaymentConfirmation::query()
            ->where('tutor_id', $tutor->id)
            ->with(['invoice.student:id,name', 'parent:id,name'])
            ->latest()
            ->paginate(10, pageName: 'confirmationsPage');

        $unpaidTotal = (int) Invoice::query()
            ->where('tutor_id', $tutor->id)
            ->whereIn('status', [
                InvoiceStatus::Unpaid->value,
                InvoiceStatus::AwaitingVerification->value,
                InvoiceStatus::PartiallyPaid->value,
                InvoiceStatus::Overdue->value,
            ])
            ->sum('remaining_amount');

        $pendingConfirmationsCount = PaymentConfirmation::query()
            ->where('tutor_id', $tutor->id)
            ->where('status', PaymentConfirmationStatus::Pending->value)
            ->count();

        $paidTotal = (int) Invoice::query()
            ->where('tutor_id', $tutor->id)
            ->sum('paid_amount');

        return view('livewire.tutor.invoices-and-payments', [
            'students' => $students,
            'studentPackagesForForm' => $studentPackagesForForm,
            'invoices' => $invoices,
            'confirmations' => $confirmations,
            'unpaidTotal' => $unpaidTotal,
            'pendingConfirmationsCount' => $pendingConfirmationsCount,
            'paidTotal' => $paidTotal,
            'invoiceStatuses' => InvoiceStatus::cases(),
            'paymentMethods' => PaymentMethod::cases(),
        ]);
    }
}
