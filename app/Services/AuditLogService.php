<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    private const FORBIDDEN_KEYS = [
        'password',
        'password_confirmation',
        'token',
        'token_hash',
        'remember_token',
    ];

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        string $action,
        ?Model $auditable = null,
        array $metadata = [],
        ?User $actor = null,
    ): AuditLog {
        $resolvedActor = $actor ?? Auth::user();
        $sanitized = collect($metadata)
            ->reject(fn ($v, $k) => in_array(mb_strtolower((string) $k), self::FORBIDDEN_KEYS, true))
            ->all();

        return AuditLog::create([
            'actor_user_id' => $resolvedActor instanceof User ? $resolvedActor->id : null,
            'action' => $action,
            'auditable_type' => $auditable ? $auditable::class : null,
            'auditable_id' => $auditable?->getKey(),
            'metadata' => $sanitized ?: null,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
