<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\AssignmentStatus;
use App\Enums\BillingType;
use App\Enums\EducationLevel;
use App\Enums\LearningMode;
use App\Enums\RelationStatus;
use App\Enums\RescheduleRequestStatus;
use App\Enums\RescheduleRequestType;
use App\Enums\SessionStatus;
use App\Enums\UserRole;
use App\Livewire\Parent\MaterialsAndAssignments as ParentMaterialsAndAssignments;
use App\Livewire\Tutor\Dashboard as TutorDashboard;
use App\Livewire\Tutor\GlobalSearch;
use App\Models\Assignment;
use App\Models\Student;
use App\Models\TutoringPackage;
use App\Models\User;
use App\Services\BillingService;
use App\Services\LearningSessionService;
use App\Services\PackageQuotaService;
use App\Services\RescheduleRequestService;
use App\Support\WhatsAppLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class EnhancementsTest extends TestCase
{
    use RefreshDatabase;

    private function seedTutorParentStudent(): array
    {
        $tutor = User::factory()->create([
            'role' => UserRole::Tutor,
            'status' => AccountStatus::Active,
            'phone' => '081234567890',
        ]);
        $parent = User::factory()->create([
            'role' => UserRole::Parent,
            'status' => AccountStatus::Active,
            'phone' => '081298765432',
        ]);
        $student = Student::create([
            'name' => 'Liam Carter',
            'education_level' => EducationLevel::Smp,
            'grade' => 'Kelas 8',
        ]);
        $student->parents()->attach($parent->id, ['relationship' => 'Ibu', 'is_primary' => true]);
        $student->tutorRelations()->create([
            'tutor_id' => $tutor->id,
            'learning_mode' => LearningMode::Offline,
            'status' => RelationStatus::Active,
            'started_at' => today(),
        ]);

        return [$tutor, $parent, $student];
    }

    public function test_whatsapp_link_normalizes_indonesian_numbers(): void
    {
        $this->assertSame('6281234567890', WhatsAppLink::normalizePhone('0812-3456-7890'));
        $this->assertSame('6281234567890', WhatsAppLink::normalizePhone('+62 812 3456 7890'));
        $url = WhatsAppLink::url('081234567890', 'Halo tes');
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $url);
    }

    public function test_parent_reschedule_request_and_tutor_approval_updates_session(): void
    {
        [$tutor, $parent, $student] = $this->seedTutorParentStudent();

        $session = app(LearningSessionService::class)->createSession($tutor, $student, [
            'session_date' => today()->addDays(2)->toDateString(),
            'started_at' => '16:00',
            'ended_at' => '17:30',
            'learning_mode' => LearningMode::Offline->value,
            'topic' => 'Aljabar Linear',
        ]);

        $rescheduleService = app(RescheduleRequestService::class);
        $newDate = today()->addDays(4)->toDateString();

        $req = $rescheduleService->submitRequest($parent, $session, [
            'request_type' => RescheduleRequestType::Reschedule->value,
            'proposed_date' => $newDate,
            'proposed_start_time' => '14:00',
            'proposed_end_time' => '15:30',
            'reason' => 'Ada kegiatan ekstrakurikuler sekolah.',
        ]);

        $this->assertSame(RescheduleRequestStatus::Pending, $req->status);

        $approved = $rescheduleService->approveRequest($tutor, $req, 'Baik, jadwal disesuaikan.');
        $this->assertSame(RescheduleRequestStatus::Approved, $approved->status);

        $session->refresh();
        $this->assertSame($newDate, $session->session_date->toDateString());
        $this->assertSame('14:00', substr($session->started_at, 0, 5));
        $this->assertSame(SessionStatus::Scheduled, $session->status);
    }

    public function test_quick_renew_package_creates_new_student_package_and_invoice(): void
    {
        [$tutor, $parent, $student] = $this->seedTutorParentStudent();

        $pkg = TutoringPackage::create([
            'tutor_id' => $tutor->id,
            'name' => 'Paket 4 Sesi SMP',
            'billing_type' => BillingType::PackageQuota,
            'learning_mode' => LearningMode::Offline,
            'session_count' => 4,
            'duration_minutes' => 90,
            'price' => 500000,
            'is_active' => true,
        ]);

        $quotaService = app(PackageQuotaService::class);
        $oldSp = $quotaService->assignPackageToStudent($tutor, $student, $pkg);

        $result = $quotaService->renewStudentPackage($tutor, $oldSp, createInvoice: true);

        $this->assertNotSame($oldSp->id, $result['student_package']->id);
        $this->assertSame(4, $result['student_package']->remaining_sessions);
        $this->assertNotNull($result['invoice']);
        $this->assertSame(500000, $result['invoice']->total_amount);
    }

    public function test_invoice_pdf_and_finance_pdf_enforce_authorization(): void
    {
        [$tutor, $parent, $student] = $this->seedTutorParentStudent();
        $otherParent = User::factory()->create(['role' => UserRole::Parent, 'status' => AccountStatus::Active]);

        $invoice = app(BillingService::class)->createInvoice($tutor, $student, [
            'due_date' => today()->addDays(7)->toDateString(),
            'issue_now' => true,
        ], [
            ['description' => 'Paket 4 Sesi', 'quantity' => 1, 'unit_price' => 500000],
        ]);

        // Tutor & owning parent can download Invoice PDF
        $this->actingAs($tutor)->get(route('invoices.pdf', $invoice))->assertOk();
        $this->actingAs($parent)->get(route('invoices.pdf', $invoice))->assertOk();
        // Other parent is blocked
        $this->actingAs($otherParent)->get(route('invoices.pdf', $invoice))->assertForbidden();

        // Tutor can download Finance PDF; parent is blocked
        $this->actingAs($tutor)->get(route('tutor.finance.pdf'))->assertOk();
        $this->actingAs($parent)->get(route('tutor.finance.pdf'))->assertForbidden();
    }

    public function test_parent_can_upload_assignment_proof_and_both_roles_can_download(): void
    {
        Storage::fake('local');
        [$tutor, $parent, $student] = $this->seedTutorParentStudent();

        $assignment = Assignment::create([
            'tutor_id' => $tutor->id,
            'student_id' => $student->id,
            'title' => 'Latihan Persamaan Linear',
            'instructions' => 'Kerjakan 5 soal di buku tulis.',
            'status' => AssignmentStatus::Assigned,
        ]);

        $file = UploadedFile::fake()->create('jawaban-liam.pdf', 120, 'application/pdf');

        Livewire::actingAs($parent)
            ->test(ParentMaterialsAndAssignments::class)
            ->call('openSubmissionForm', $assignment->id)
            ->set('submissionFile', $file)
            ->set('submissionNotes', 'Sudah dikerjakan semua nomor.')
            ->call('submitAssignmentProof')
            ->assertHasNoErrors();

        $assignment->refresh();
        $this->assertSame(AssignmentStatus::Submitted, $assignment->status);
        $this->assertNotNull($assignment->submission_file_path);

        $this->actingAs($parent)->get(route('attachments.assignments.submission', $assignment))->assertOk();
        $this->actingAs($tutor)->get(route('attachments.assignments.submission', $assignment))->assertOk();
    }

    public function test_tutor_global_search_and_dashboards_render_cleanly(): void
    {
        [$tutor, $parent, $student] = $this->seedTutorParentStudent();

        Livewire::actingAs($tutor)
            ->test(GlobalSearch::class)
            ->set('query', 'Liam')
            ->assertSee('Liam Carter');

        Livewire::actingAs($tutor)
            ->test(TutorDashboard::class)
            ->assertOk()
            ->assertSee('Langkah Awal Memulai SIBEL');

        $this->actingAs($parent)
            ->get(route('parent.dashboard'))
            ->assertOk()
            ->assertSee('Liam Carter');
    }

    public function test_doit_gateway_can_be_toggled_off_per_tutor_and_blocks_creation(): void
    {
        [$tutor, $parent, $student] = $this->seedTutorParentStudent();
        $tutor->tutorProfile()->create(['doit_enabled' => false]);

        $invoice = app(BillingService::class)->createInvoice($tutor, $student, [
            'due_date' => today()->addDays(7)->toDateString(),
            'issue_now' => true,
        ], [
            ['description' => 'Paket 4 Sesi', 'quantity' => 1, 'unit_price' => 500000],
        ]);

        // Parent UI should hide Bayar Online (Doit.id) button
        $this->actingAs($parent)
            ->get(route('parent.invoices'))
            ->assertOk()
            ->assertDontSee('Bayar Online (Doit.id)')
            ->assertSee('Konfirmasi Transfer Manual');

        // Service-level enforcement blocks Doit payment creation
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(\App\Services\DoitPaymentService::class)->createPayment($parent, $invoice, 'qris');
    }
}
