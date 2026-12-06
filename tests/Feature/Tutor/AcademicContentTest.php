<?php

namespace Tests\Feature\Tutor;

use App\Enums\AccountStatus;
use App\Enums\AssessmentCategory;
use App\Enums\EducationLevel;
use App\Livewire\Tutor\AssessmentsAndReports;
use App\Livewire\Tutor\MaterialsAndAssignments;
use App\Models\LearningMaterial;
use App\Models\StudentProgressReport;
use App\Models\User;
use App\Services\ParentOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AcademicContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_material_upload_and_authorized_download_enforcement(): void
    {
        Notification::fake();
        Storage::fake('local');

        $tutorA = User::factory()->tutor()->create();
        $tutorB = User::factory()->tutor()->create();

        $onboarding = app(ParentOnboardingService::class);
        $resA = $onboarding->createOrLinkParentWithStudents(
            tutor: $tutorA,
            parentData: ['name' => 'Wali A', 'email' => 'walia@example.com'],
            studentsData: [['name' => 'Siswa A', 'education_level' => EducationLevel::Smp->value, 'grade' => 'Kelas 8']],
        );
        $parentA = $resA['parent'];
        $parentA->forceFill(['status' => AccountStatus::Active, 'activated_at' => now()])->save();
        $studentA = $resA['students']->first();

        $parentB = User::factory()->parent()->create();

        $file = UploadedFile::fake()->create('modul-aljabar.pdf', 120, 'application/pdf');

        Livewire::actingAs($tutorA)
            ->test(MaterialsAndAssignments::class)
            ->set('materialStudentId', $studentA->id)
            ->set('materialTitle', 'Modul Aljabar')
            ->set('materialFile', $file)
            ->call('saveMaterial')
            ->assertHasNoErrors();

        $material = LearningMaterial::firstOrFail();
        $this->assertNotNull($material->file_path);
        Storage::disk('local')->assertExists($material->file_path);

        $downloadUrl = route('attachments.materials.download', $material);

        // Guest -> redirected to login
        auth()->logout();
        $this->get($downloadUrl)->assertRedirect(route('login'));

        // Owning tutor & child's parent -> allowed (200)
        $this->actingAs($tutorA)->get($downloadUrl)->assertOk();
        $this->actingAs($parentA)->get($downloadUrl)->assertOk();

        // Unrelated tutor & unrelated parent -> forbidden (403)
        $this->actingAs($tutorB)->get($downloadUrl)->assertForbidden();
        $this->actingAs($parentB)->get($downloadUrl)->assertForbidden();
    }

    public function test_assessments_and_progress_report_publishing_flow(): void
    {
        Notification::fake();

        $tutor = User::factory()->tutor()->create();
        $res = app(ParentOnboardingService::class)->createOrLinkParentWithStudents(
            tutor: $tutor,
            parentData: ['name' => 'Ibu Ratna', 'email' => 'ratna@example.com'],
            studentsData: [['name' => 'Dinda', 'education_level' => EducationLevel::Sd->value, 'grade' => 'Kelas 6']],
        );

        $parent = $res['parent'];
        $parent->forceFill(['status' => AccountStatus::Active, 'activated_at' => now()])->save();
        $student = $res['students']->first();

        // Record assessment
        Livewire::actingAs($tutor)
            ->test(AssessmentsAndReports::class)
            ->set('assessmentStudentId', $student->id)
            ->set('assessmentTitle', 'Kuis Pecahan')
            ->set('assessmentCategory', AssessmentCategory::Quiz->value)
            ->set('assessedAt', today()->toDateString())
            ->set('score', 88)
            ->set('maxScore', 100)
            ->set('assessmentNotes', 'Sangat teliti dalam menghitung.')
            ->call('saveAssessment')
            ->assertHasNoErrors();

        // Create DRAFT progress report first
        Livewire::actingAs($tutor)
            ->test(AssessmentsAndReports::class)
            ->set('reportStudentId', $student->id)
            ->set('reportTitle', 'Laporan Desember 2026')
            ->set('periodStart', today()->startOfMonth()->toDateString())
            ->set('periodEnd', today()->endOfMonth()->toDateString())
            ->set('reportSummary', 'Dinda menunjukkan kemajuan sangat baik.')
            ->set('publishImmediately', false)
            ->call('saveReport')
            ->assertHasNoErrors();

        $report = StudentProgressReport::firstOrFail();
        $this->assertFalse($report->isPublished());

        // Parent sees assessment, but MUST NOT see unpublished draft report or download its PDF
        $this->actingAs($parent)
            ->get(route('parent.progress'))
            ->assertOk()
            ->assertSee('Kuis Pecahan')
            ->assertDontSee('Laporan Desember 2026');

        $this->actingAs($parent)
            ->get(route('progress-reports.pdf', $report))
            ->assertForbidden();

        // Tutor CAN export draft PDF
        $this->actingAs($tutor)
            ->get(route('progress-reports.pdf', $report))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Publish report -> now visible & downloadable as PDF by parent, still forbidden for unrelated users
        Livewire::actingAs($tutor)
            ->test(AssessmentsAndReports::class)
            ->call('publishReport', $report->id)
            ->assertHasNoErrors();

        $this->actingAs($parent)
            ->get(route('parent.progress'))
            ->assertOk()
            ->assertSee('Laporan Desember 2026')
            ->assertSee('Dinda menunjukkan kemajuan sangat baik.');

        $this->actingAs($parent)
            ->get(route('progress-reports.pdf', $report))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $otherTutor = User::factory()->tutor()->create();
        $otherParent = User::factory()->parent()->create();
        $this->actingAs($otherTutor)->get(route('progress-reports.pdf', $report))->assertForbidden();
        $this->actingAs($otherParent)->get(route('progress-reports.pdf', $report))->assertForbidden();
    }
}
