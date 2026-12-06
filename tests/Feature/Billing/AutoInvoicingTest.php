<?php

namespace Tests\Feature\Billing;

use App\Enums\AttendanceStatus;
use App\Enums\BillingType;
use App\Enums\EducationLevel;
use App\Enums\InvoiceStatus;
use App\Enums\LearningMode;
use App\Livewire\Tutor\PackagesAndRates;
use App\Models\Invoice;
use App\Models\TutoringPackage;
use App\Models\User;
use App\Services\LearningSessionService;
use App\Services\PackageQuotaService;
use App\Services\ParentOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class AutoInvoicingTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigning_quota_package_automatically_creates_issued_invoice(): void
    {
        Notification::fake();

        $tutor = User::factory()->tutor()->create();
        $res = app(ParentOnboardingService::class)->createOrLinkParentWithStudents(
            tutor: $tutor,
            parentData: ['name' => 'Ibu Maya', 'email' => 'maya@example.com'],
            studentsData: [['name' => 'Reza', 'education_level' => EducationLevel::Smp->value, 'grade' => 'Kelas 9']],
        );
        $student = $res['students']->first();
        $parent = $res['parent'];

        $pkg = TutoringPackage::create([
            'tutor_id' => $tutor->id,
            'name' => 'Paket IPA 8 Sesi',
            'learning_mode' => LearningMode::Offline,
            'billing_type' => BillingType::PackageQuota,
            'session_count' => 8,
            'duration_minutes' => 90,
            'price' => 800000,
            'is_active' => true,
        ]);

        Livewire::actingAs($tutor)
            ->test(PackagesAndRates::class)
            ->set('assignStudentId', $student->id)
            ->set('assignPackageId', $pkg->id)
            ->set('assignAutoInvoice', true)
            ->call('assignPackage')
            ->assertHasNoErrors();

        $invoice = Invoice::firstOrFail();
        $this->assertSame($tutor->id, $invoice->tutor_id);
        $this->assertSame($parent->id, $invoice->parent_id);
        $this->assertSame($student->id, $invoice->student_id);
        $this->assertSame(800000, $invoice->total_amount);
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->status);
        $this->assertNotNull($invoice->student_package_id);
    }

    public function test_completing_per_session_package_session_auto_creates_single_idempotent_invoice(): void
    {
        Notification::fake();

        $tutor = User::factory()->tutor()->create();
        $res = app(ParentOnboardingService::class)->createOrLinkParentWithStudents(
            tutor: $tutor,
            parentData: ['name' => 'Pak Arman', 'email' => 'arman@example.com'],
            studentsData: [['name' => 'Lia', 'education_level' => EducationLevel::Sma->value, 'grade' => 'Kelas 10']],
        );
        $student = $res['students']->first();

        $pkg = TutoringPackage::create([
            'tutor_id' => $tutor->id,
            'name' => 'Les Fisika per Sesi',
            'learning_mode' => LearningMode::Online,
            'billing_type' => BillingType::PerSession,
            'session_count' => null,
            'duration_minutes' => 90,
            'price' => 150000,
            'is_active' => true,
        ]);

        $studentPkg = app(PackageQuotaService::class)->assignPackageToStudent($tutor, $student, $pkg);
        $sessionService = app(LearningSessionService::class);

        $session = $sessionService->createSession($tutor, $student, [
            'session_date' => today()->toDateString(),
            'started_at' => '16:00',
            'ended_at' => '17:30',
            'learning_mode' => LearningMode::Online->value,
            'student_package_id' => $studentPkg->id,
            'topic' => 'Hukum Newton',
        ]);

        $completed = $sessionService->completeSession($tutor, $session, [
            'attendance_status' => AttendanceStatus::Present->value,
            'topic' => 'Hukum Newton',
            'summary' => 'Memahami gaya dan percepatan.',
        ]);

        $this->assertSame(1, Invoice::where('learning_session_id', $session->id)->count());
        $invoice = Invoice::where('learning_session_id', $session->id)->firstOrFail();
        $this->assertSame(150000, $invoice->total_amount);
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->status);

        // Updating completed session notes again MUST NOT create a duplicate invoice
        $sessionService->completeSession($tutor, $completed, [
            'attendance_status' => AttendanceStatus::Present->value,
            'topic' => 'Hukum Newton (Revisi)',
        ]);

        $this->assertSame(1, Invoice::where('learning_session_id', $session->id)->count());
    }
}
