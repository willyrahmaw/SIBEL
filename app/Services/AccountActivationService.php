<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Models\AccountActivationToken;
use App\Models\User;
use App\Notifications\ParentAccountActivationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountActivationService
{
    public const DEFAULT_TTL_HOURS = 48;

    public function issueToken(User $user, int $ttlHours = self::DEFAULT_TTL_HOURS): string
    {
        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $plainToken);

        DB::transaction(function () use ($user, $tokenHash, $ttlHours): void {
            AccountActivationToken::query()
                ->where('user_id', $user->id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            AccountActivationToken::create([
                'user_id' => $user->id,
                'token_hash' => $tokenHash,
                'expires_at' => now()->addHours($ttlHours),
                'created_at' => now(),
            ]);
        });

        return $plainToken;
    }

    public function sendActivationNotification(User $parent, User $tutor, int $ttlHours = self::DEFAULT_TTL_HOURS): string
    {
        $plainToken = $this->issueToken($parent, $ttlHours);

        $parent->notify(new ParentAccountActivationNotification(
            token: $plainToken,
            tutorName: $tutor->name,
            expiresInHours: $ttlHours,
        ));

        return $plainToken;
    }

    public function findValidToken(string $plainToken): ?AccountActivationToken
    {
        if ($plainToken === '') {
            return null;
        }

        $tokenHash = hash('sha256', $plainToken);

        return AccountActivationToken::query()
            ->with('user')
            ->where('token_hash', $tokenHash)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    public function activate(string $plainToken, string $password): User
    {
        $tokenHash = hash('sha256', $plainToken);

        return DB::transaction(function () use ($tokenHash, $password): User {
            $record = AccountActivationToken::query()
                ->where('token_hash', $tokenHash)
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (! $record || ! $record->user) {
                throw ValidationException::withMessages([
                    'token' => 'Tautan aktivasi tidak valid atau sudah kedaluwarsa. Hubungi tutor Anda untuk meminta tautan baru.',
                ]);
            }

            $user = $record->user;

            if ($user->isInactive()) {
                throw ValidationException::withMessages([
                    'token' => 'Akun ini sedang dinonaktifkan. Hubungi tutor Anda untuk informasi lebih lanjut.',
                ]);
            }

            $user->forceFill([
                'password' => $password,
                'status' => AccountStatus::Active,
                'activated_at' => now(),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            $record->forceFill([
                'used_at' => now(),
            ])->save();

            return $user->fresh();
        });
    }
}
