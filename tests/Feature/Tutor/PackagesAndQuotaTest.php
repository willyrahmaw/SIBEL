<?php

namespace Tests\Feature\Tutor;

use App\Enums\AccountStatus;
use App\Enums\BillingType;
use App\Enums\EducationLevel;
use App\Enums\LearningMode;
use App\Enums\QuotaLedgerEntryType;
use App\Enums\StudentPackageStatus;
use App\Livewire\Tutor\PackagesAndRates;
use App\Models\StudentPackage;
use App\Models\TutoringPackage;
use App\Models\User;
use App\Services\PackageQuotaService;
use App\Services\ParentOnboardingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class PackagesAndQuotaTest extends TestCase
{
    use RefreshDatabase;

    public function test_tutor_can_manage_subject_rates_and_packages(): void
    {
        $tutor = User::factory()->tutor()->create();

        Livewire::actingAs($tutor)
            ->test(PackagesAndRates::class)
            ->set('subjectName', 'Matematika')
            ->set('subjectEducationLevel', EducationLevel::Smp->value)
            ->set('subjectHourlyRate', 100000)
            ->call('saveSubjectRate')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('subjects', ['slug' => 'matematika']);
        $this->assertDatabaseHas('tutor_subject', [
            'tutor_id' => $tutor->id,
            'education_level' => 'smp',
            'hourly_rate' => 100000,
        ]);

        Livewire::actingAs($tutor)
            ->test(PackagesAndRates::class)
            ->set('packageName', 'Paket Intensif 4 Sesi')
            ->set('packageEducationLevel', EducationLevel::Smp->value)
            ->set('packageLearningMode', LearningMode::Offline->value)
            ->set('packageBillingType', BillingType::PackageQuota->value)
            ->set('packageSessionCount', 4)
            ->set('packageDurationMinutes', 90)
            ->set('packagePrice', 400000)
            ->set('packageValidityDays', 30)
            ->call('savePackage')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('tutoring_packages', [
            'tutor_id' => $tutor->id,
            'name' => 'Paket Intensif 4 Sesi',
            'session_count' => 4,
            'price' => 400000,
        ]);
    }

    public function test_assigning_package_snapshots_price_and_records_initial_quota_ledger(): void
    {
        Notification::fake();

        $tutor = User::factory()->tutor()->create();
        $onboarding = app(ParentOnboardingService::class);
        $res = $onboarding->createOrLinkParentWithStudents(
            tutor: $tutor,
            parentData: ['name' => 'Ibu Lina', 'email' => 'lina@example.com'],
            studentsData: [[
                'name' => 'Dimas',
                'education_level' => EducationLevel::Sd->value,
                'grade' => 'Kelas 5',
            ]],
        );

        $student = $res['students']->first();
        $package = TutoringPackage::create([
            'tutor_id' => $tutor->id,
            'name' => 'Paket SD 2 Sesi',
            'learning_mode' => LearningMode::Offline,
            'billing_type' => BillingType::PackageQuota,
            'session_count' => 2,
            'duration_minutes' => 90,
            'price' => 200000,
            'is_active' => true,
        ]);

        $quotaService = app(PackageQuotaService::class);
        $studentPackage = $quotaService->assignPackageToStudent($tutor, $student, $package);

        // Editing original package later must NOT mutate snapshot
        $package->update(['name' => 'Paket Baru', 'price' => 350000]);

        $studentPackage->refresh();
        $this->assertSame('Paket SD 2 Sesi', $studentPackage->package_name_snapshot);
        $this->assertSame(200000, $studentPackage->price_snapshot);
        $this->assertSame(2, $studentPackage->remaining_sessions);
        $this->assertSame(StudentPackageStatus::Active, $studentPackage->status);

        $this->assertDatabaseHas('session_quota_ledger', [
            'student_package_id' => $studentPackage->id,
            'entry_type' => QuotaLedgerEntryType::InitialGrant->value,
            'delta' => 2,
            'balance_after' => 2,
        ]);
    }

    public function test_quota_deduction_is_idempotent_and_prevents_double_deduction(): void
    {
        Notification::fake();

        $tutor = User::factory()->tutor()->create();
        $res = app(ParentOnboardingService::class)->createOrLinkParentWithStudents(
            tutor: $tutor,
            parentData: ['name' => 'Pak Joko', 'email' => 'joko@example.com'],
            studentsData: [[
                'name' => 'Fajar',
                'education_level' => EducationLevel::Sma->value,
                'grade' => 'Kelas 12',
            ]],
        );

        $student = $res['students']->first();
        $package = TutoringPackage::create([
            'tutor_id' => $tutor->id,
            'name' => 'Paket 2 Sesi',
            'learning_mode' => LearningMode::Online,
            'billing_type' => BillingType::PackageQuota,
            'session_count' => 2,
            'duration_minutes' => 90,
            'price' => 300000,
            'is_active' => true,
        ]);

        $quotaService = app(PackageQuotaService::class);
        $sp = $quotaService->assignPackageToStudent($tutor, $student, $package);

        // Deduct session #101 twice with same idempotency key -> must only deduct ONCE
        $first = $quotaService->deductSessionQuota($sp, 'session-deduction:101', 'learning_session', 101, 'Sesi 1', $tutor);
        $second = $quotaService->deductSessionQuota($sp, 'session-deduction:101', 'learning_session', 101, 'Sesi 1', $tutor);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, $sp->fresh()->remaining_sessions);
        $this->assertSame(StudentPackageStatus::Active, $sp->fresh()->status);

        // Deduct session #102 -> hits 0 and becomes Exhausted
        $quotaService->deductSessionQuota($sp, 'session-deduction:102', 'learning_session', 102, 'Sesi 2', $tutor);
        $this->assertSame(0, $sp->fresh()->remaining_sessions);
        $this->assertSame(StudentPackageStatus::Exhausted, $sp->fresh()->status);

        // Deducting when exhausted fails
        $this->expectException(ValidationException::class);
        $quotaService->deductSessionQuota($sp->fresh(), 'session-deduction:103', 'learning_session', 103, 'Sesi 3', $tutor);
    }

    public function test_authorization_prevents_cross_tutor_and_parent_access_to_packages(): void
    {
        Notification::fake();

        $tutorA = User::factory()->tutor()->create();
        $tutorB = User::factory()->tutor()->create();

        $res = app(ParentOnboardingService::class)->createOrLinkParentWithStudents(
            tutor: $tutorA,
            parentData: ['name' => 'Ibu Mega', 'email' => 'mega@example.com'],
            studentsData: [[
                'name' => 'Gita',
                'education_level' => EducationLevel::Smp->value,
                'grade' => 'Kelas 9',
            ]],
        );

        $parent = $res['parent'];
        $parent->forceFill(['status' => AccountStatus::Active, 'activated_at' => now()])->save();
        $studentA = $res['students']->first();

        $packageA = TutoringPackage::create([
            'tutor_id' => $tutorA->id,
            'name' => 'Paket Privat SMP',
            'learning_mode' => LearningMode::Offline,
            'billing_type' => BillingType::PackageQuota,
            'session_count' => 8,
            'duration_minutes' => 90,
            'price' => 800000,
            'is_active' => true,
        ]);

        $quotaService = app(PackageQuotaService::class);
        $spA = $quotaService->assignPackageToStudent($tutorA, $studentA, $packageA);

        // Parent sees remaining quota on parent dashboard, but cannot open tutor package page
        $this->actingAs($parent)
            ->get(route('parent.dashboard'))
            ->assertOk()
            ->assertSee('Paket Privat SMP')
            ->assertSee('8 / 8 sesi');

        $this->actingAs($parent)
            ->get(route('tutor.packages-rates'))
            ->assertForbidden();

        // Tutor B cannot edit Tutor A's package or adjust Tutor A's student package
        $this->assertFalse($tutorB->can('update', $packageA));
        $this->assertFalse($tutorB->can('adjust', $spA));

        $this->expectException(AuthorizationException::class);
        $quotaService->adjustQuota($tutorB, $spA, 1, 'Coba ubah');
    }
}
