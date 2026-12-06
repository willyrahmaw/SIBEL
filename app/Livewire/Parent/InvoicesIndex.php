<?php

namespace App\Livewire\Parent;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\GatewayTransaction;
use App\Models\Invoice;
use App\Models\User;
use App\Services\BillingService;
use App\Services\DoitPaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('components.layouts.parent')]
#[Title('Tagihan & Pembayaran')]
class InvoicesIndex extends Component
{
    use WithFileUploads, WithPagination;

    // Online payment (Doit.id)
    public ?int $gatewayInvoiceId = null;

    public string $gatewayRail = 'qris';

    public int $gatewayAmount = 0;

    // Manual confirmation
    public ?int $confirmingInvoiceId = null;

    public int $submittedAmount = 0;

    public string $paymentDate = '';

    public string $method = 'transfer';

    public string $senderName = '';

    public string $referenceNumber = '';

    public string $notes = '';

    public mixed $proofFile = null;

    public function openGatewayForm(int $invoiceId): void
    {
        $invoice = Invoice::query()->findOrFail($invoiceId);
        $this->authorize('submitConfirmation', $invoice);

        $this->confirmingInvoiceId = null;
        $this->gatewayInvoiceId = $invoice->id;
        $this->gatewayRail = 'qris';
        $this->gatewayAmount = $invoice->remaining_amount;
    }

    public function createGatewayPayment(DoitPaymentService $doitService): void
    {
        if (! $this->gatewayInvoiceId) {
            return;
        }

        $invoice = Invoice::query()->findOrFail($this->gatewayInvoiceId);
        $this->authorize('submitConfirmation', $invoice);

        $validated = $this->validate([
            'gatewayRail' => ['required', 'string', Rule::in(array_keys(GatewayTransaction::RAIL_LABELS))],
            'gatewayAmount' => ['required', 'integer', 'min:1'],
        ]);

        /** @var User $parent */
        $parent = Auth::user();

        $doitService->createPayment(
            actor: $parent,
            invoice: $invoice,
            rail: $validated['gatewayRail'],
            amount: (int) $validated['gatewayAmount'],
        );

        $this->gatewayInvoiceId = null;
        $this->dispatch('sibel:toast', icon: 'success', title: 'Tautan pembayaran Doit.id berhasil dibuat');
    }

    public function checkGatewayStatus(int $transactionId, DoitPaymentService $doitService): void
    {
        /** @var User $parent */
        $parent = Auth::user();

        $tx = GatewayTransaction::query()
            ->whereKey($transactionId)
            ->where('parent_id', $parent->id)
            ->firstOrFail();

        $updated = $doitService->syncPaymentStatus($tx);

        if ($updated->status === \App\Enums\GatewayTransactionStatus::Paid) {
            $this->dispatch('sibel:toast', icon: 'success', title: 'Pembayaran terkonfirmasi lunas! Kuitansi sudah tersedia.');
        } elseif ($updated->status === \App\Enums\GatewayTransactionStatus::Expired) {
            $this->dispatch('sibel:toast', icon: 'warning', title: 'Transaksi pembayaran sudah kedaluwarsa.');
        } else {
            $this->dispatch('sibel:toast', icon: 'info', title: 'Status masih menunggu pembayaran.');
        }
    }

    public function refreshPendingPayments(DoitPaymentService $doitService): void
    {
        /** @var User $parent */
        $parent = Auth::user();

        $pendingTxs = GatewayTransaction::query()
            ->where('parent_id', $parent->id)
            ->where('status', \App\Enums\GatewayTransactionStatus::Pending->value)
            ->get();

        foreach ($pendingTxs as $tx) {
            $updated = $doitService->syncPaymentStatus($tx);
            if ($updated->status === \App\Enums\GatewayTransactionStatus::Paid) {
                $this->dispatch('sibel:toast', icon: 'success', title: 'Pembayaran berhasil terkonfirmasi lunas!');
            }
        }
    }

    public function openConfirmationForm(int $invoiceId): void
    {
        $invoice = Invoice::query()->findOrFail($invoiceId);
        $this->authorize('submitConfirmation', $invoice);

        $this->gatewayInvoiceId = null;
        $this->confirmingInvoiceId = $invoice->id;
        $this->submittedAmount = $invoice->remaining_amount;
        $this->paymentDate = today()->toDateString();
        $this->method = PaymentMethod::Transfer->value;
        $this->senderName = Auth::user()->name;
        $this->reset(['referenceNumber', 'notes', 'proofFile']);
    }

    public function submitConfirmation(BillingService $billingService): void
    {
        if (! $this->confirmingInvoiceId) {
            return;
        }

        $invoice = Invoice::query()->findOrFail($this->confirmingInvoiceId);
        $this->authorize('submitConfirmation', $invoice);

        $validated = $this->validate([
            'submittedAmount' => ['required', 'integer', 'min:1'],
            'paymentDate' => ['required', 'date'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'senderName' => ['nullable', 'string', 'max:120'],
            'referenceNumber' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'proofFile' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'proofFile.required' => 'Bukti pembayaran wajib diunggah.',
            'proofFile.mimes' => 'Bukti pembayaran harus berupa gambar (JPG/PNG) atau PDF.',
            'proofFile.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        /** @var User $parent */
        $parent = Auth::user();

        $proofPath = $this->proofFile->store("sibel/payment-proofs/{$parent->id}", 'local');
        $proofName = $this->proofFile->getClientOriginalName();

        $billingService->submitPaymentConfirmation($parent, $invoice, [
            'submitted_amount' => (int) $validated['submittedAmount'],
            'payment_date' => $validated['paymentDate'],
            'method' => $validated['method'],
            'sender_name' => $validated['senderName'] ?: null,
            'reference_number' => $validated['referenceNumber'] ?: null,
            'proof_path' => $proofPath,
            'proof_name' => $proofName,
            'notes' => $validated['notes'] ?: null,
        ]);

        $this->reset(['confirmingInvoiceId', 'proofFile', 'referenceNumber', 'notes']);
        $this->dispatch('sibel:toast', icon: 'success', title: 'Konfirmasi pembayaran dikirim dan menunggu verifikasi tutor');
    }

    public function render(DoitPaymentService $doitService): View
    {
        /** @var User $parent */
        $parent = Auth::user();

        $invoices = Invoice::query()
            ->where('parent_id', $parent->id)
            ->where('status', '!=', InvoiceStatus::Draft->value)
            ->with(['student:id,name', 'tutor:id,name', 'tutor.tutorProfile', 'items', 'confirmations', 'receipts', 'gatewayTransactions'])
            ->latest()
            ->paginate(10, pageName: 'invoicesPage');

        return view('livewire.parent.invoices-index', [
            'invoices' => $invoices,
            'paymentMethods' => collect(PaymentMethod::cases())
                ->reject(fn (PaymentMethod $m) => $m === PaymentMethod::DoitGateway)
                ->values()
                ->all(),
            'gatewayRails' => GatewayTransaction::RAIL_LABELS,
            'doitConfigured' => $doitService->isConfigured(),
            'doitGloballyEnabled' => (bool) config('services.doit.enabled', true),
        ]);
    }
}
