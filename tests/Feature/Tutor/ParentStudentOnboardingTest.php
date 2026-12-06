<?php

namespace Tests\Feature\Tutor;

use App\Enums\AccountStatus;
use App\Enums\EducationLevel;
use App\Enums\LearningMode;
use App\Enums\RelationStatus;
use App\Enums\UserRole;
use App\Livewire\Parent\Dashboard as ParentDashboard;
use App\Livewire\Tutor\OnboardParentStudent;
use App\Livewire\Tutor\StudentDetail;
use App\Models\Student;
use App\Models\User;
use App\Notifications\ParentAccountActivationNotification;
use App\Services\ParentOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class ParentStudentOnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_tutor_can_onboard_parent_with_multiple_students_and_send_activation(): void
    {
        Notification::fake();

        $tutor = User::factory()->tutor()->create();

        Livewire::actingAs($tutor)
            ->test(OnboardParentStudent::class)
            ->set('parentName', 'Ibu Dewi')
            ->set('parentEmail', 'dewi@example.com')
            ->set('parentPhone', '081299990001')
            ->set('parentAddress', 'Jl. Melati No. 10')
            ->set('relationship', 'Ibu')
            ->set('students.0.name', 'Raka Pratama')
            ->set('students.0.education_level', EducationLevel::Sd->value)
            ->set('students.0.grade', 'Kelas 5')
            ->set('students.0.learning_mode', LearningMode::Offline->value)
            ->set('students.0.subject_summary', 'Matematika')
            ->call('addStudentRow')
            ->set('students.1.name', 'Nadia Pratama')
            ->set('students.1.education_level', EducationLevel::Smp->value)
            ->set('students.1.grade', 'Kelas 8')
            ->set('students.1.learning_mode', LearningMode::Online->value)
            ->set('students.1.subject_summary', 'IPA')
            ->call('save')
            ->assertHasNoErrors();

        $parent = User::where('email', 'dewi@example.com')->firstOrFail();
        $this->assertSame(UserRole::Parent, $parent->role);
        $this->assertSame(AccountStatus::PendingActivation, $parent->status);
        $this->assertNull($parent->password);
        $this->assertSame($tutor->id, $parent->created_by_user_id);

        $this->assertCount(2, $parent->children);
        $this->assertCount(2, $tutor->taughtStudents);

        Notification::assertSentTo($parent, ParentAccountActivationNotification::class);
    }

    public function test_onboarding_existing_parent_email_reuses_account_without_duplicating(): void
    {
        Notification::fake();

        $tutor = User::factory()->tutor()->create();
        $existingParent = User::factory()->parent()->create([
            'name' => 'Pak Hendra',
            'email' => 'hendra@example.com',
        ]);

        Livewire::actingAs($tutor)
            ->test(OnboardParentStudent::class)
            ->set('parentEmail', 'hendra@example.com')
            ->assertSet('existingParentFound', true)
            ->set('parentName', 'Pak Hendra')
            ->set('students.0.name', 'Bima Putra')
            ->set('students.0.education_level', EducationLevel::Sma->value)
            ->set('students.0.grade', 'Kelas 11')
            ->set('students.0.learning_mode', LearningMode::Hybrid->value)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(1, User::where('email', 'hendra@example.com')->count());
        $this->assertTrue($existingParent->children()->where('name', 'Bima Putra')->exists());
        Notification::assertNotSentTo($existingParent, ParentAccountActivationNotification::class);
    }

    public function test_one_student_can_have_multiple_tutors_and_deactivating_relation_preserves_history(): void
    {
        Notification::fake();

        $tutorA = User::factory()->tutor()->create(['name' => 'Tutor Matematika']);
        $tutorB = User::factory()->tutor()->create(['name' => 'Tutor Fisika']);

        $service = app(ParentOnboardingService::class);
        $result = $service->createOrLinkParentWithStudents(
            tutor: $tutorA,
            parentData: ['name' => 'Ibu Rina', 'email' => 'rina@example.com'],
            studentsData: [[
                'name' => 'Alya',
                'education_level' => EducationLevel::Sma->value,
                'grade' => 'Kelas 10',
                'learning_mode' => LearningMode::Online->value,
                'subject_summary' => 'Matematika',
            ]],
        );

        /** @var Student $student */
        $student = $result['students']->first();

        $service->linkExistingStudentToTutor($tutorB, $student, [
            'learning_mode' => LearningMode::Offline->value,
            'subject_summary' => 'Fisika',
        ]);

        $this->assertCount(2, $student->tutors);

        // Both tutors can view the student
        $this->actingAs($tutorA)->get(route('tutor.students.show', $student))->assertOk()->assertSee('Alya');
        $this->actingAs($tutorB)->get(route('tutor.students.show', $student))->assertOk()->assertSee('Alya');

        // Tutor A deactivates relation; historical data remains intact
        Livewire::actingAs($tutorA)
            ->test(StudentDetail::class, ['student' => $student])
            ->call('changeRelationStatus', RelationStatus::Ended->value)
            ->assertHasNoErrors();

        $relationA = $student->relationForTutor($tutorA);
        $this->assertNotNull($relationA);
        $this->assertSame(RelationStatus::Ended, $relationA->status);
        $this->assertNotNull($relationA->ended_at);
        $this->assertDatabaseHas('students', ['id' => $student->id, 'name' => 'Alya']);

        // Tutor A can still view historical student, but cannot edit academic record while inactive
        $this->assertTrue($tutorA->can('view', $student));
        $this->assertFalse($tutorA->can('update', $student));
    }

    public function test_tutor_cannot_access_or_modify_unrelated_tutor_student_or_parent(): void
    {
        Notification::fake();

        $tutorA = User::factory()->tutor()->create();
        $tutorB = User::factory()->tutor()->create();

        $service = app(ParentOnboardingService::class);
        $result = $service->createOrLinkParentWithStudents(
            tutor: $tutorA,
            parentData: ['name' => 'Wali Tutor A', 'email' => 'walia@example.com'],
            studentsData: [[
                'name' => 'Siswa Milik A',
                'education_level' => EducationLevel::Smp->value,
                'grade' => 'Kelas 7',
            ]],
        );

        $parentA = $result['parent'];
        $studentA = $result['students']->first();

        // Tutor B cannot see Student A in listing or access detail
        $this->actingAs($tutorB)
            ->get(route('tutor.students-parents'))
            ->assertOk()
            ->assertDontSee('Siswa Milik A');

        $this->actingAs($tutorB)
            ->get(route('tutor.students.show', $studentA))
            ->assertForbidden();

        $this->actingAs($tutorB)
            ->get(route('tutor.parents.show', $parentA))
            ->assertForbidden();

        $this->assertFalse($tutorB->can('view', $studentA));
        $this->assertFalse($tutorB->can('update', $studentA));
        $this->assertFalse($tutorB->canManageParent($parentA));
    }

    public function test_parent_only_sees_own_children_and_cannot_view_other_parents_children(): void
    {
        Notification::fake();

        $tutor = User::factory()->tutor()->create();
        $service = app(ParentOnboardingService::class);

        $resA = $service->createOrLinkParentWithStudents(
            tutor: $tutor,
            parentData: ['name' => 'Wali A', 'email' => 'parenta@example.com'],
            studentsData: [[
                'name' => 'Anak Wali A',
                'education_level' => EducationLevel::Sd->value,
                'grade' => 'Kelas 4',
            ]],
        );
        $resB = $service->createOrLinkParentWithStudents(
            tutor: $tutor,
            parentData: ['name' => 'Wali B', 'email' => 'parentb@example.com'],
            studentsData: [[
                'name' => 'Anak Wali B',
                'education_level' => EducationLevel::Sd->value,
                'grade' => 'Kelas 6',
            ]],
        );

        $parentA = $resA['parent'];
        $parentA->forceFill(['status' => AccountStatus::Active, 'activated_at' => now()])->save();

        $studentA = $resA['students']->first();
        $studentB = $resB['students']->first();

        $this->actingAs($parentA)
            ->get(route('parent.children'))
            ->assertOk()
            ->assertSee('Anak Wali A')
            ->assertDontSee('Anak Wali B');

        // Attempting to select Parent B's child is ignored server-side
        Livewire::actingAs($parentA)
            ->test(ParentDashboard::class)
            ->call('selectStudent', $studentB->id)
            ->assertSet('selectedStudentId', $studentA->id)
            ->assertSee('Anak Wali A')
            ->assertDontSee('Anak Wali B');

        $this->assertFalse($parentA->can('view', $studentB));
        $this->assertFalse($parentA->can('update', $studentA));
    }
}
