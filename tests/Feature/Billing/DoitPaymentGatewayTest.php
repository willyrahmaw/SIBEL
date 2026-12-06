<?php

namespace Tests\Feature\Billing;

use App\Enums\AccountStatus;
use App\Enums\EducationLevel;
use App\Enums\GatewayTransactionStatus;
use App\Enums\InvoiceStatus;
use App\Livewire\Parent\InvoicesIndex as ParentInvoicesIndex;
use App\Models\GatewayTransaction;
use App\Models\Payment;
use App\Models\User;
use App\Services\BillingService;
use App\Services\DoitPaymentService;
use App\Services\ParentOnboardingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class DoitPaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.doit.base_url' => 'https://pay.doit.id',
            'services.doit.api_key' => 'pb_test_secret_key_123',
            'services.doit.webhook_secret' => 'whsec_doit_test_secret_456',
            'services.doit.webhook_tolerance' => 300,
        ]);
    }

    public function test_parent_can_create_doit_payment_and_receive_hosted_checkout_url(): void
    {
        Notification::fake();

        Http::fake([
            'https://pay.doit.id/v1/payments' => Http::response([
                'id' => 'pay_doit_998877',
                'status' => 'pending',
                'hosted_url' => 'https://pay.doit.id/checkout/pay_doit_998877',
                'qr_content' => '00020101021226...',
                'expires_at' => now()->addHours(24)->toIso8601String(),
            ], 201),
        ]);

        $tutor = User::factory()->tutor()->create();
        $res = app(ParentOnboardingService::class)->createOrLinkParentWithStudents(
            tutor: $tutor,
            parentData: ['name' => 'Ibu Rina', 'email' => 'rina@example.com'],
            studentsData: [['name' => 'Alya', 'education_level' => EducationLevel::Smp->value, 'grade' => 'Kelas 8']],
        );

        $parent = $res['parent'];
        $parent->forceFill(['status' => AccountStatus::Active, 'activated_at' => now()])->save();
        $student = $res['students']->first();

        $invoice = app(BillingService::class)->createInvoice($tutor, $student, [
            'due_date' => today()->addDays(7)->toDateString(),
            'issue_now' => true,
        ], [
            ['description' => 'Paket Les 8 Sesi', 'quantity' => 1, 'unit_price' => 500000],
        ]);

        Livewire::actingAs($parent)
            ->test(ParentInvoicesIndex::class)
            ->call('openGatewayForm', $invoice->id)
            ->set('gatewayRail', 'qris')
            ->set('gatewayAmount', 500000)
            ->call('createGatewayPayment')
            ->assertHasNoErrors();

        Http::assertSent(function (HttpRequest $request): bool {
            return $request->url() === 'https://pay.doit.id/v1/payments'
                && $request->hasHeader('Authorization', 'Bearer pb_test_secret_key_123')
                && $request->hasHeader('Idempotency-Key')
                && $request['amount'] === 500000
                && $request['rail'] === 'qris';
        });

        $tx = GatewayTransaction::firstOrFail();
        $this->assertSame('pay_doit_998877', $tx->external_id);
        $this->assertSame('https://pay.doit.id/checkout/pay_doit_998877', $tx->hosted_url);
        $this->assertSame(GatewayTransactionStatus::Pending, $tx->status);

        // Unrelated parent cannot create Doit.id payment for this invoice
        $otherParent = User::factory()->parent()->create();
        $this->expectException(AuthorizationException::class);
        app(DoitPaymentService::class)->createPayment($otherParent, $invoice, 'qris');
    }

    public function test_doit_webhook_verifies_paybridge_signature_and_settles_invoice_idempotently(): void
    {
        Notification::fake();

        Http::fake([
            'https://pay.doit.id/v1/payments' => Http::response([
                'id' => 'pay_doit_554433',
                'status' => 'pending',
                'hosted_url' => 'https://pay.doit.id/checkout/pay_doit_554433',
                'va_number' => '88001234567890',
            ], 201),
        ]);

        $tutor = User::factory()->tutor()->create();
        $res = app(ParentOnboardingService::class)->createOrLinkParentWithStudents(
            tutor: $tutor,
            parentData: ['name' => 'Pak Doni', 'email' => 'doni@example.com'],
            studentsData: [['name' => 'Bima', 'education_level' => EducationLevel::Sma->value, 'grade' => 'Kelas 11']],
        );

        $parent = $res['parent'];
        $parent->forceFill(['status' => AccountStatus::Active, 'activated_at' => now()])->save();
        $student = $res['students']->first();

        $invoice = app(BillingService::class)->createInvoice($tutor, $student, [
            'due_date' => today()->addDays(7)->toDateString(),
            'issue_now' => true,
        ], [
            ['description' => 'Paket Fisika SMA', 'quantity' => 1, 'unit_price' => 750000],
        ]);

        $tx = app(DoitPaymentService::class)->createPayment($parent, $invoice, 'va_bca');

        $payload = [
            'event' => 'payment.paid',
            'data' => [
                'id' => 'pay_doit_554433',
                'reference' => $tx->reference,
                'amount' => 750000,
            ],
        ];
        $rawBody = json_encode($payload, JSON_THROW_ON_ERROR);

        // 1) Missing signature -> 401
        $this->call('POST', route('webhooks.doit'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], $rawBody)->assertUnauthorized();

        // 2) Expired timestamp (> 5 min old) -> 401
        $expiredTs = now()->subMinutes(10)->timestamp;
        $expiredSig = hash_hmac('sha256', "{$expiredTs}.{$rawBody}", 'whsec_doit_test_secret_456');
        $this->call('POST', route('webhooks.doit'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PAYBRIDGE_SIGNATURE' => "t={$expiredTs},v1={$expiredSig}",
        ], $rawBody)->assertUnauthorized();

        // 3) Valid PayBridge-Signature -> 200 OK & settles invoice + creates receipt
        $validTs = now()->timestamp;
        $validSig = hash_hmac('sha256', "{$validTs}.{$rawBody}", 'whsec_doit_test_secret_456');

        $this->call('POST', route('webhooks.doit'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PAYBRIDGE_SIGNATURE' => "t={$validTs},v1={$validSig}",
        ], $rawBody)
            ->assertOk()
            ->assertJson(['received' => true, 'status' => 'paid']);

        $invoice->refresh();
        $tx->refresh();
        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertSame(750000, $invoice->paid_amount);
        $this->assertSame(0, $invoice->remaining_amount);
        $this->assertSame(GatewayTransactionStatus::Paid, $tx->status);
        $this->assertNotNull($tx->payment_id);
        $this->assertSame(1, Payment::count());
        $this->assertCount(1, $invoice->receipts);

        // 4) Replaying the exact same webhook MUST be idempotent (still only 1 payment & 1 receipt!)
        $this->call('POST', route('webhooks.doit'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PAYBRIDGE_SIGNATURE' => "t={$validTs},v1={$validSig}",
        ], $rawBody)->assertOk();

        $this->assertSame(1, Payment::count());
        $this->assertCount(1, $invoice->fresh()->receipts);
    }
}
