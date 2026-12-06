<?php

namespace Tests\Feature\Security;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OwaspTop10Test extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_applied_to_responses(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->assertHeader('Permissions-Policy')
            ->assertHeader('Content-Security-Policy');
    }

    public function test_authenticated_responses_prevent_browser_caching(): void
    {
        $tutor = User::factory()->create([
            'role' => UserRole::Tutor,
            'status' => AccountStatus::Active,
        ]);

        $response = $this->actingAs($tutor)->get(route('tutor.dashboard'));

        $response->assertOk();
        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);
    }

    public function test_path_traversal_and_null_byte_uri_are_blocked(): void
    {
        $this->get('/masuk?next=../../etc/passwd')->assertStatus(400);
        $this->get('/masuk?foo=bar%00baz')->assertStatus(400);
    }

    public function test_ssrf_guard_blocks_internal_or_non_https_gateway_url(): void
    {
        $tutor = User::factory()->create([
            'role' => UserRole::Tutor,
            'status' => AccountStatus::Active,
        ]);
        $parent = User::factory()->create([
            'role' => UserRole::Parent,
            'status' => AccountStatus::Active,
        ]);
        $student = \App\Models\Student::create([
            'name' => 'Test Student',
            'education_level' => \App\Enums\EducationLevel::Smp,
            'grade' => 'Kelas 8',
        ]);
        $student->parents()->attach($parent->id, ['relationship' => 'Ibu', 'is_primary' => true]);
        $student->tutorRelations()->create([
            'tutor_id' => $tutor->id,
            'learning_mode' => \App\Enums\LearningMode::Offline,
            'status' => \App\Enums\RelationStatus::Active,
            'started_at' => today(),
        ]);

        $invoice = app(\App\Services\BillingService::class)->createInvoice($tutor, $student, [
            'due_date' => today()->addDays(7)->toDateString(),
            'issue_now' => true,
        ], [
            ['description' => 'Les Privat', 'quantity' => 1, 'unit_price' => 100000],
        ]);

        Config::set('services.doit.api_key', 'test-key');
        Config::set('services.doit.base_url', 'https://169.254.169.254');

        $this->expectException(ValidationException::class);
        app(\App\Services\DoitPaymentService::class)->createPayment($parent, $invoice, 'qris');
    }
}
