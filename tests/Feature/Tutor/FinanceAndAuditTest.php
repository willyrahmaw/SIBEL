<?php

namespace Tests\Feature\Tutor;

use App\Enums\EducationLevel;
use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Livewire\Tutor\FinanceDashboard;
use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\BillingService;
use App\Services\ParentOnboardingService;
use App\Services\TutorFinanceReportService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class FinanceAndAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_tutor_personal_finance_is_accurate_and_strictly_isolated_from_other_tutors_and_parents(): void
    {
        Notification::fake();

        $tutorA = User::factory()->tutor()->create();
        $tutorB = User::factory()->tutor()->create();
        $parent = User::factory()->parent()->create();

        $onboarding = app(ParentOnboardingService::class);
        $billing = app(BillingService::class);

        $resA = $onboarding->createOrLinkParentWithStudents(
            tutor: $tutorA,
            parentData: ['name' => 'Wali A', 'email' => 'walia@example.com'],
            studentsData: [['name' => 'Siswa A', 'education_level' => EducationLevel::Smp->value, 'grade' => 'Kelas 8']],
        );
        $studentA = $resA['students']->first();

        $resB = $onboarding->createOrLinkParentWithStudents(
            tutor: $tutorB,
            parentData: ['name' => 'Wali B', 'email' => 'walib@example.com'],
            studentsData: [['name' => 'Siswa B', 'education_level' => EducationLevel::Sma->value, 'grade' => 'Kelas 11']],
        );
        $studentB = $resB['students']->first();

        // Tutor A: Invoice 1.000.000, paid 600.000 -> receivables 400.000
        $invA = $billing->createInvoice($tutorA, $studentA, [
            'due_date' => today()->addDays(7)->toDateString(),
            'issue_now' => true,
        ], [
            ['description' => 'Paket Les A', 'quantity' => 1, 'unit_price' => 1000000],
        ]);
        $billing->recordPayment($tutorA, $invA, [
            'amount' => 600000,
            'payment_date' => today()->toDateString(),
            'method' => PaymentMethod::Transfer->value,
        ]);

        // Tutor B: Invoice 2.500.000, paid 2.500.000 (MUST NOT leak into Tutor A!)
        $invB = $billing->createInvoice($tutorB, $studentB, [
            'due_date' => today()->addDays(7)->toDateString(),
            'issue_now' => true,
        ], [
            ['description' => 'Paket Les B', 'quantity' => 1, 'unit_price' => 2500000],
        ]);
        $billing->recordPayment($tutorB, $invB, [
            'amount' => 2500000,
            'payment_date' => today()->toDateString(),
            'method' => PaymentMethod::Transfer->value,
        ]);

        // Tutor A records an expense of 150.000
        Livewire::actingAs($tutorA)
            ->test(FinanceDashboard::class)
            ->set('expenseDate', today()->toDateString())
            ->set('expenseCategory', ExpenseCategory::Transport->value)
            ->set('expenseDescription', 'Bensin mengajar')
            ->set('expenseAmount', 150000)
            ->set('expensePaymentMethod', PaymentMethod::Cash->value)
            ->call('saveExpense')
            ->assertHasNoErrors();

        $expenseA = Expense::firstOrFail();

        // Check Tutor A summary: income 600k, expenses 150k, net profit 450k, receivables 400k
        $summaryA = app(TutorFinanceReportService::class)->summaryForPeriod(
            $tutorA,
            now()->startOfMonth(),
            now()->endOfMonth(),
        );

        $this->assertSame(600000, $summaryA['income']);
        $this->assertSame(150000, $summaryA['expenses']);
        $this->assertSame(450000, $summaryA['net_profit']);
        $this->assertSame(400000, $summaryA['receivables']);

        // Tutor B cannot delete Tutor A's expense
        $this->assertFalse($tutorB->can('delete', $expenseA));

        // Parent CANNOT access Tutor Finance route or service
        $this->actingAs($parent)
            ->get(route('tutor.finance'))
            ->assertForbidden();

        $this->expectException(AuthorizationException::class);
        app(TutorFinanceReportService::class)->summaryForPeriod($parent, now()->startOfMonth(), now()->endOfMonth());
    }

    public function test_audit_log_records_sensitive_events_and_strips_secrets(): void
    {
        $tutor = User::factory()->tutor()->create();

        $log = app(AuditLogService::class)->record('auth.test', $tutor, [
            'note' => 'safe-value',
            'password' => 'secret-should-be-stripped',
            'token' => 'secret-token',
        ], $tutor);

        $this->assertDatabaseHas('audit_logs', [
            'id' => $log->id,
            'action' => 'auth.test',
            'actor_user_id' => $tutor->id,
        ]);

        $fresh = AuditLog::findOrFail($log->id);
        $this->assertSame(['note' => 'safe-value'], $fresh->metadata);
        $this->assertArrayNotHasKey('password', $fresh->metadata);
        $this->assertArrayNotHasKey('token', $fresh->metadata);
    }
}
