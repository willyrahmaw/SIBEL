<?php

namespace Tests\Feature\Profile;

use App\Enums\AccountStatus;
use App\Enums\EducationLevel;
use App\Enums\LearningMode;
use App\Livewire\Parent\ProfileSettings as ParentProfileSettings;
use App\Livewire\Tutor\ProfileSettings as TutorProfileSettings;
use App\Models\User;
use App\Services\ParentOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_tutor_can_update_profile_settings(): void
    {
        $tutor = User::factory()->tutor()->create();

        Livewire::actingAs($tutor)
            ->test(TutorProfileSettings::class)
            ->set('name', 'Budi Santoso, S.Pd')
            ->set('phone', '081200001111')
            ->set('city', 'Bandung')
            ->set('address', 'Jl. Dago No. 5')
            ->set('learningMode', LearningMode::Hybrid->value)
            ->set('educationLevels', [EducationLevel::Smp->value, EducationLevel::Sma->value])
            ->set('defaultHourlyRate', 125000)
            ->set('bio', 'Berpengalaman mengajar Matematika 5 tahun.')
            ->call('save')
            ->assertHasNoErrors();

        $tutor->refresh();
        $this->assertSame('Budi Santoso, S.Pd', $tutor->name);
        $this->assertSame('081200001111', $tutor->phone);
        $this->assertSame('Bandung', $tutor->tutorProfile->city);
        $this->assertSame(LearningMode::Hybrid, $tutor->tutorProfile->learning_mode);
        $this->assertSame(['smp', 'sma'], $tutor->tutorProfile->education_levels);
        $this->assertSame(125000, $tutor->tutorProfile->default_hourly_rate);
    }

    public function test_parent_can_update_own_profile_and_cannot_access_tutor_profile(): void
    {
        $parent = User::factory()->parent()->create();

        Livewire::actingAs($parent)
            ->test(ParentProfileSettings::class)
            ->set('name', 'Ibu Sari Wijaya')
            ->set('phone', '081300002222')
            ->set('address', 'Jl. Sudirman No. 20')
            ->set('occupation', 'Karyawan Swasta')
            ->set('emergencyContact', 'Pak Budi - 081300003333')
            ->call('save')
            ->assertHasNoErrors();

        $parent->refresh();
        $this->assertSame('Ibu Sari Wijaya', $parent->name);
        $this->assertSame('Jl. Sudirman No. 20', $parent->parentProfile->address);
        $this->assertSame('Karyawan Swasta', $parent->parentProfile->occupation);

        $this->actingAs($parent)
            ->get(route('tutor.profile'))
            ->assertForbidden();
    }

    public function test_tutor_can_save_bank_account_and_private_qris_image_visible_only_to_connected_parents(): void
    {
        Notification::fake();
        Storage::fake('local');

        $tutor = User::factory()->tutor()->create();
        $res = app(ParentOnboardingService::class)->createOrLinkParentWithStudents(
            tutor: $tutor,
            parentData: ['name' => 'Wali Terhubung', 'email' => 'connected@example.com'],
            studentsData: [['name' => 'Siswa 1', 'education_level' => EducationLevel::Sd->value, 'grade' => 'Kelas 5']],
        );
        $connectedParent = $res['parent'];
        $connectedParent->forceFill(['status' => AccountStatus::Active, 'activated_at' => now()])->save();

        $unrelatedParent = User::factory()->parent()->create();
        $qrisFile = UploadedFile::fake()->image('qris-tutor.png', 300, 300);

        Livewire::actingAs($tutor)
            ->test(TutorProfileSettings::class)
            ->set('bankName', 'BCA')
            ->set('bankAccountNumber', '1234567890')
            ->set('bankAccountHolder', 'Budi Santoso')
            ->set('ewalletInfo', 'GoPay: 081200001001')
            ->set('qrisImage', $qrisFile)
            ->call('save')
            ->assertHasNoErrors();

        $tutor->refresh();
        $this->assertSame('BCA', $tutor->tutorProfile->bank_name);
        $this->assertSame('1234567890', $tutor->tutorProfile->bank_account_number);
        $this->assertNotNull($tutor->tutorProfile->qris_image_path);
        Storage::disk('local')->assertExists($tutor->tutorProfile->qris_image_path);

        $qrisUrl = route('attachments.tutor-qris.show', $tutor);
        $this->actingAs($tutor)->get($qrisUrl)->assertOk();
        $this->actingAs($connectedParent)->get($qrisUrl)->assertOk();
        $this->actingAs($unrelatedParent)->get($qrisUrl)->assertForbidden();
    }
}
