<?php

namespace Tests\Feature\Billing;

use App\Enums\AccountStatus;
use App\Enums\EducationLevel;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentConfirmationStatus;
use App\Enums\PaymentMethod;
use App\Livewire\Parent\InvoicesIndex as ParentInvoicesIndex;
use App\Models\PaymentConfirmation;
use App\Models\User;
use App\Services\BillingService;
use App\Services\ParentOnboardingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class InvoicesAndPaymentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_installment_payments_derive_invoice_status_and_reject_overpayment(): void
    {
        Notification::fake();

        $tutor = User::factory()->tutor()->create();
        $res = app(ParentOnboardingService::class)->createOrLinkParentWithStudents(
            tutor: $tutor,
            parentData: ['name' => 'Pak Hendro', 'email' => 'hendro@example.com'],
            studentsData: [['name' => 'Naufal', 'education_level' => EducationLevel::Smp->value, 'grade' => 'Kelas 8']],
        );
        $student = $res['students']->first();

        $billing = app(BillingService::class);
        $invoice = $billing->createInvoice($tutor, $student, [
            'due_date' => today()->addDays(7)->toDateString(),
            'discount_amount' => 50000,
            'issue_now' => true,
        ], [
            ['description' => 'Paket Matematika 8 Sesi', 'quantity' => 1, 'unit_price' => 800000],
            ['description' => 'Modul Latihan', 'quantity' => 1, 'unit_price' => 50000],
        ]);

        $this->assertSame(850000, $invoice->subtotal);
        $this->assertSame(800000, $invoice->total_amount);
        $this->assertSame(800000, $invoice->remaining_amount);
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->status);

        // First installment: 300.000 -> PartiallyPaid
        $payment1 = $billing->recordPayment($tutor, $invoice, [
            'amount' => 300000,
            'method' => PaymentMethod::Transfer->value,
        ]);

        $invoice->refresh();
        $this->assertSame(300000, $invoice->paid_amount);
        $this->assertSame(500000, $invoice->remaining_amount);
        $this->assertSame(InvoiceStatus::PartiallyPaid, $invoice->status);
        $this->assertNotNull($payment1->receipt);

        // Overpayment (600.000 > remaining 500.000) -> MUST be rejected
        try {
            $billing->recordPayment($tutor, $invoice, [
                'amount' => 600000,
                'method' => PaymentMethod::Transfer->value,
            ]);
            $this->fail('Seharusnya menolak alokasi melebihi sisa tagihan.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }

        // Second installment: 500.000 -> Paid
        $billing->recordPayment($tutor, $invoice, [
            'amount' => 500000,
            'method' => PaymentMethod::Qris->value,
        ]);

        $invoice->refresh();
        $this->assertSame(800000, $invoice->paid_amount);
        $this->assertSame(0, $invoice->remaining_amount);
        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertNotNull($invoice->paid_at);
        $this->assertCount(2, $invoice->receipts);
    }

    public function test_parent_payment_confirmation_requires_tutor_approval_and_protects_proof_and_receipt(): void
    {
        Notification::fake();
        Storage::fake('local');

        $tutorA = User::factory()->tutor()->create();
        $tutorB = User::factory()->tutor()->create();

        $res = app(ParentOnboardingService::class)->createOrLinkParentWithStudents(
            tutor: $tutorA,
            parentData: ['name' => 'Ibu Kartika', 'email' => 'kartika@example.com'],
            studentsData: [['name' => 'Salsa', 'education_level' => EducationLevel::Sd->value, 'grade' => 'Kelas 5']],
        );

        $parentA = $res['parent'];
        $parentA->forceFill(['status' => AccountStatus::Active, 'activated_at' => now()])->save();
        $studentA = $res['students']->first();
        $parentB = User::factory()->parent()->create();

        $billing = app(BillingService::class);
        $invoice = $billing->createInvoice($tutorA, $studentA, [
            'due_date' => today()->addDays(5)->toDateString(),
            'issue_now' => true,
        ], [
            ['description' => 'Les Privat 4 Sesi', 'quantity' => 1, 'unit_price' => 400000],
        ]);

        // Parent submits confirmation with proof via Livewire
        $proof = UploadedFile::fake()->create('bukti-transfer.jpg', 150, 'image/jpeg');

        Livewire::actingAs($parentA)
            ->test(ParentInvoicesIndex::class)
            ->call('openConfirmationForm', $invoice->id)
            ->set('submittedAmount', 400000)
            ->set('method', PaymentMethod::Transfer->value)
            ->set('proofFile', $proof)
            ->call('submitConfirmation')
            ->assertHasNoErrors();

        $confirmation = PaymentConfirmation::firstOrFail();
        $this->assertSame(PaymentConfirmationStatus::Pending, $confirmation->status);
        $this->assertSame(InvoiceStatus::AwaitingVerification, $invoice->fresh()->status);
        Storage::disk('local')->assertExists($confirmation->proof_path);

        // Private proof download authorization
        $proofUrl = route('attachments.payment-confirmations.download', $confirmation);
        $this->actingAs($tutorA)->get($proofUrl)->assertOk();
        $this->actingAs($parentA)->get($proofUrl)->assertOk();
        $this->actingAs($tutorB)->get($proofUrl)->assertForbidden();
        $this->actingAs($parentB)->get($proofUrl)->assertForbidden();

        // Parent CANNOT approve their own payment confirmation!
        try {
            $billing->approveConfirmation($parentA, $confirmation);
            $this->fail('Wali murid tidak boleh menyetujui pembayaran sendiri.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        // Unrelated Tutor B CANNOT approve Tutor A's confirmation!
        try {
            $billing->approveConfirmation($tutorB, $confirmation);
            $this->fail('Tutor lain tidak boleh menyetujui pembayaran tutor A.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        // Owning Tutor A approves confirmation -> creates payment & receipt, marks invoice Paid
        $payment = $billing->approveConfirmation($tutorA, $confirmation);
        $this->assertSame(PaymentConfirmationStatus::Approved, $confirmation->fresh()->status);
        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status);

        $receipt = $payment->receipt;
        $this->assertNotNull($receipt);

        // Receipt authorization
        $receiptUrl = route('receipts.show', $receipt);
        $this->actingAs($tutorA)->get($receiptUrl)->assertOk()->assertSee($receipt->receipt_number);
        $this->actingAs($parentA)->get($receiptUrl)->assertOk()->assertSee($receipt->receipt_number);
        $this->actingAs($tutorB)->get($receiptUrl)->assertForbidden();
        $this->actingAs($parentB)->get($receiptUrl)->assertForbidden();

        // Approving a second time is rejected
        $this->expectException(ValidationException::class);
        $billing->approveConfirmation($tutorA, $confirmation->fresh());
    }
}
