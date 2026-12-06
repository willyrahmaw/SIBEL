<?php

namespace Tests\Feature\Auth;

use App\Enums\AccountStatus;
use App\Models\AccountActivationToken;
use App\Models\User;
use App\Notifications\ParentAccountActivationNotification;
use App\Services\AccountActivationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountActivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_receives_activation_notification_and_completes_activation(): void
    {
        Notification::fake();

        $tutor = User::factory()->tutor()->create(['name' => 'Ibu Sari']);
        $parent = User::factory()->pendingActivation()->create([
            'name' => 'Pak Andi',
            'email' => 'andi@example.com',
            'created_by_user_id' => $tutor->id,
        ]);

        $service = app(AccountActivationService::class);
        $plainToken = $service->sendActivationNotification($parent, $tutor);

        // Plain token is never stored directly in database
        $this->assertDatabaseMissing('account_activation_tokens', [
            'token_hash' => $plainToken,
        ]);
        $this->assertDatabaseHas('account_activation_tokens', [
            'user_id' => $parent->id,
            'token_hash' => hash('sha256', $plainToken),
        ]);

        Notification::assertSentTo(
            $parent,
            ParentAccountActivationNotification::class,
            function (ParentAccountActivationNotification $notification) use ($parent, $plainToken): bool {
                $mail = $notification->toMail($parent);

                return $notification->token === $plainToken
                    && str_contains($mail->actionUrl, $plainToken);
            }
        );

        $this->get(route('account.activate.show', ['token' => $plainToken]))
            ->assertOk()
            ->assertSee('Tetapkan Kata Sandi Anda')
            ->assertSee('Pak Andi');

        $this->post(route('account.activate.store', ['token' => $plainToken]), [
            'password' => 'sandibaru123',
            'password_confirmation' => 'sandibaru123',
        ])->assertRedirect(route('parent.dashboard'));

        $parent->refresh();
        $this->assertSame(AccountStatus::Active, $parent->status);
        $this->assertNotNull($parent->activated_at);
        $this->assertTrue(Hash::check('sandibaru123', $parent->password));
        $this->assertAuthenticatedAs($parent);

        // Token cannot be reused
        $this->post(route('logout'));
        $this->post(route('account.activate.store', ['token' => $plainToken]), [
            'password' => 'sandilain123',
            'password_confirmation' => 'sandilain123',
        ])->assertSessionHasErrors('token');
    }

    public function test_expired_activation_token_is_rejected(): void
    {
        $parent = User::factory()->pendingActivation()->create();
        $service = app(AccountActivationService::class);
        $plainToken = $service->issueToken($parent);

        AccountActivationToken::query()
            ->where('user_id', $parent->id)
            ->update(['expires_at' => now()->subMinute()]);

        $this->get(route('account.activate.show', ['token' => $plainToken]))
            ->assertOk()
            ->assertSee('Tautan Aktivasi Tidak Valid');

        $this->post(route('account.activate.store', ['token' => $plainToken]), [
            'password' => 'sandibaru123',
            'password_confirmation' => 'sandibaru123',
        ])->assertSessionHasErrors('token');

        $this->assertSame(AccountStatus::PendingActivation, $parent->fresh()->status);
    }

    public function test_issuing_new_token_invalidates_previous_unused_tokens(): void
    {
        $parent = User::factory()->pendingActivation()->create();
        $service = app(AccountActivationService::class);

        $firstToken = $service->issueToken($parent);
        $secondToken = $service->issueToken($parent);

        $this->assertNull($service->findValidToken($firstToken));
        $this->assertNotNull($service->findValidToken($secondToken));
    }
}
