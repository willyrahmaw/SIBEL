<?php

namespace Tests\Feature\Messaging;

use App\Enums\AccountStatus;
use App\Enums\EducationLevel;
use App\Models\User;
use App\Services\MessagingService;
use App\Services\ParentOnboardingService;
use Database\Seeders\DemoSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MessagingAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_connected_tutor_and_parent_can_message_and_receive_notifications(): void
    {
        $tutor = User::factory()->tutor()->create(['name' => 'Tutor Budi']);
        Notification::fake();

        $res = app(ParentOnboardingService::class)->createOrLinkParentWithStudents(
            tutor: $tutor,
            parentData: ['name' => 'Ibu Sari', 'email' => 'sari@example.com'],
            studentsData: [['name' => 'Tono', 'education_level' => EducationLevel::Sd->value, 'grade' => 'Kelas 4']],
        );

        $parent = $res['parent'];
        $parent->forceFill(['status' => AccountStatus::Active, 'activated_at' => now()])->save();

        // Restore real notifications for database notification test
        $this->app->forgetInstance(\Illuminate\Contracts\Notifications\Dispatcher::class);
        $this->app->register(\Illuminate\Notifications\NotificationServiceProvider::class, true);

        $messaging = app(MessagingService::class);
        $msg = $messaging->sendMessage($tutor, $tutor, $parent, 'Halo Ibu Sari, besok les mulai jam 16.00 ya.');

        $this->assertDatabaseHas('messages', [
            'id' => $msg->id,
            'tutor_id' => $tutor->id,
            'parent_id' => $parent->id,
            'sender_id' => $tutor->id,
        ]);

        $this->assertSame(1, $parent->notifications()->count());

        $this->actingAs($parent)
            ->get(route('parent.messages'))
            ->assertOk()
            ->assertSee('Halo Ibu Sari, besok les mulai jam 16.00 ya.');
    }

    public function test_unrelated_tutor_cannot_message_other_tutors_parent(): void
    {
        Notification::fake();

        $tutorA = User::factory()->tutor()->create();
        $tutorB = User::factory()->tutor()->create();

        $res = app(ParentOnboardingService::class)->createOrLinkParentWithStudents(
            tutor: $tutorA,
            parentData: ['name' => 'Wali A', 'email' => 'walia@example.com'],
            studentsData: [['name' => 'Anak A', 'education_level' => EducationLevel::Smp->value, 'grade' => 'Kelas 7']],
        );

        $parentA = $res['parent'];

        $this->expectException(AuthorizationException::class);
        app(MessagingService::class)->sendMessage($tutorB, $tutorB, $parentA, 'Pesan tidak sah');
    }

    public function test_demo_seeder_runs_cleanly_and_populates_both_portals(): void
    {
        $this->seed(DemoSeeder::class);

        $tutor = User::where('email', 'tutor@sibel.test')->firstOrFail();
        $parent = User::where('email', 'wali@sibel.test')->firstOrFail();

        $this->actingAs($tutor)->get(route('tutor.dashboard'))->assertOk()->assertSee('Liam Carter');
        $this->actingAs($tutor)->get(route('tutor.finance'))->assertOk()->assertSee('Rp500.000');

        $liam = $parent->children()->where('name', 'Liam Carter')->firstOrFail();

        $this->actingAs($parent)->get(route('parent.dashboard'))->assertOk()->assertSee('Liam Carter');
        $this->actingAs($parent)->get(route('parent.invoices'))->assertOk()->assertSee('Rp1.000.000');
        $this->actingAs($parent)->get(route('parent.progress', ['anak' => $liam->id]))->assertOk()->assertSee('Laporan Perkembangan Bulan Ini');
    }
}
