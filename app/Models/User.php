<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\RelationStatus;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'role',
    'phone',
    'status',
    'created_by_user_id',
    'email_verified_at',
    'activated_at',
    'password',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'status' => AccountStatus::class,
            'email_verified_at' => 'datetime',
            'activated_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isTutor(): bool
    {
        return $this->role === UserRole::Tutor;
    }

    public function isParent(): bool
    {
        return $this->role === UserRole::Parent;
    }

    public function isActive(): bool
    {
        return $this->status === AccountStatus::Active;
    }

    public function isPendingActivation(): bool
    {
        return $this->status === AccountStatus::PendingActivation;
    }

    public function isInactive(): bool
    {
        return $this->status === AccountStatus::Inactive;
    }

    public function dashboardRoute(): string
    {
        return $this->role->dashboardRoute();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_by_user_id');
    }

    public function activationTokens(): HasMany
    {
        return $this->hasMany(AccountActivationToken::class);
    }

    public function tutorProfile(): HasOne
    {
        return $this->hasOne(TutorProfile::class);
    }

    public function parentProfile(): HasOne
    {
        return $this->hasOne(ParentProfile::class);
    }

    public function children(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'parent_student', 'parent_id', 'student_id')
            ->withPivot(['relationship', 'is_primary'])
            ->withTimestamps();
    }

    public function taughtStudents(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_tutor', 'tutor_id', 'student_id')
            ->withPivot(['id', 'status', 'learning_mode', 'subject_summary', 'notes', 'started_at', 'ended_at'])
            ->withTimestamps();
    }

    public function activeTaughtStudents(): BelongsToMany
    {
        return $this->taughtStudents()->wherePivot('status', RelationStatus::Active->value);
    }

    public function studentTutorRelations(): HasMany
    {
        return $this->hasMany(StudentTutor::class, 'tutor_id');
    }

    public function tutorSubjects(): HasMany
    {
        return $this->hasMany(TutorSubject::class, 'tutor_id');
    }

    public function tutoringPackages(): HasMany
    {
        return $this->hasMany(TutoringPackage::class, 'tutor_id');
    }

    public function studentPackages(): HasMany
    {
        return $this->hasMany(StudentPackage::class, 'tutor_id');
    }

    public function scopeParentsForTutor(Builder $query, User $tutor): Builder
    {
        return $query
            ->where('role', UserRole::Parent->value)
            ->where(function (Builder $sub) use ($tutor): void {
                $sub->where('created_by_user_id', $tutor->id)
                    ->orWhereHas('children.tutorRelations', function (Builder $rel) use ($tutor): void {
                        $rel->where('tutor_id', $tutor->id);
                    });
            });
    }

    public function canManageParent(User $parent): bool
    {
        if (! $this->isTutor() || ! $parent->isParent()) {
            return false;
        }

        if ($parent->created_by_user_id === $this->id) {
            return true;
        }

        return $parent->children()
            ->whereHas('tutorRelations', fn (Builder $q) => $q->where('tutor_id', $this->id))
            ->exists();
    }
}
