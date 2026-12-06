<?php

namespace Tests\Feature\Auth;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_home_to_login(): void
    {
        $this->get('/')
            ->assertRedirect(route('login'));
    }

    public function test_tutor_can_register_and_access_tutor_dashboard(): void
    {
        $response = $this->post(route('register.tutor.store'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('tutor.dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertSame(UserRole::Tutor, $user->role);
        $this->assertSame(AccountStatus::Active, $user->status);
        $this->assertNotNull($user->activated_at);

        $this->get(route('tutor.dashboard'))
            ->assertOk()
            ->assertSee('Budi Santoso');
    }

    public function test_public_tutor_registration_is_closed_once_primary_tutor_exists(): void
    {
        User::factory()->tutor()->create();

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Buat Akun Tutor Utama');

        $this->get(route('register.tutor'))
            ->assertRedirect(route('login'));

        $this->post(route('register.tutor.store'), [
            'name' => 'Tutor Lain',
            'email' => 'lain@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'lain@example.com']);
    }

    public function test_tutor_can_login_with_email_or_phone(): void
    {
        $tutor = User::factory()->tutor()->create([
            'email' => 'tutor@example.com',
            'phone' => '081111111111',
            'password' => Hash::make('password123'),
        ]);

        $this->post(route('login.store'), [
            'identifier' => 'tutor@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('tutor.dashboard'));

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login.store'), [
            'identifier' => '081111111111',
            'password' => 'password123',
        ])->assertRedirect(route('tutor.dashboard'));

        $this->assertAuthenticatedAs($tutor);
    }

    public function test_parent_can_login_and_is_redirected_to_parent_dashboard(): void
    {
        $parent = User::factory()->parent()->create([
            'email' => 'wali@example.com',
            'password' => Hash::make('password123'),
        ]);

        $this->post(route('login.store'), [
            'identifier' => 'wali@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('parent.dashboard'));

        $this->assertAuthenticatedAs($parent);
        $this->get(route('parent.dashboard'))->assertOk();
    }

    public function test_pending_activation_parent_cannot_login(): void
    {
        User::factory()->pendingActivation()->create([
            'email' => 'belumaktif@example.com',
        ]);

        $this->post(route('login.store'), [
            'identifier' => 'belumaktif@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('identifier');

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->parent()->inactive()->create([
            'email' => 'nonaktif@example.com',
            'password' => Hash::make('password123'),
        ]);

        $this->post(route('login.store'), [
            'identifier' => 'nonaktif@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('identifier');

        $this->assertGuest();
    }

    public function test_role_isolation_between_tutor_and_parent_dashboards(): void
    {
        $tutor = User::factory()->tutor()->create();
        $parent = User::factory()->parent()->create();

        $this->actingAs($tutor)
            ->get(route('parent.dashboard'))
            ->assertForbidden();

        $this->actingAs($parent)
            ->get(route('tutor.dashboard'))
            ->assertForbidden();
    }

    public function test_login_is_rate_limited_after_repeated_failures(): void
    {
        User::factory()->tutor()->create([
            'email' => 'limit@example.com',
            'password' => Hash::make('correct-password'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), [
                'identifier' => 'limit@example.com',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('identifier');
        }

        $response = $this->post(route('login.store'), [
            'identifier' => 'limit@example.com',
            'password' => 'correct-password',
        ]);

        $response->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }
}
