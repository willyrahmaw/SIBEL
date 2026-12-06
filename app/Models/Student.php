<?php

namespace App\Models;

use App\Enums\EducationLevel;
use App\Enums\RelationStatus;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'birth_date',
    'education_level',
    'grade',
    'school_name',
    'learning_needs',
])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'education_level' => EducationLevel::class,
        ];
    }

    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'parent_student', 'student_id', 'parent_id')
            ->withPivot(['relationship', 'is_primary'])
            ->withTimestamps();
    }

    public function tutors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'student_tutor', 'student_id', 'tutor_id')
            ->withPivot(['id', 'status', 'learning_mode', 'subject_summary', 'notes', 'started_at', 'ended_at'])
            ->withTimestamps();
    }

    public function tutorRelations(): HasMany
    {
        return $this->hasMany(StudentTutor::class);
    }

    public function studentPackages(): HasMany
    {
        return $this->hasMany(StudentPackage::class);
    }

    public function scopeForTutor(Builder $query, User $tutor, bool $onlyActive = false): Builder
    {
        return $query->whereHas('tutorRelations', function (Builder $sub) use ($tutor, $onlyActive): void {
            $sub->where('tutor_id', $tutor->id);

            if ($onlyActive) {
                $sub->where('status', RelationStatus::Active->value);
            }
        });
    }

    public function scopeForParent(Builder $query, User $parent): Builder
    {
        return $query->whereHas('parents', function (Builder $sub) use ($parent): void {
            $sub->where('users.id', $parent->id);
        });
    }

    public function relationForTutor(User $tutor): ?StudentTutor
    {
        return $this->tutorRelations()->where('tutor_id', $tutor->id)->first();
    }
}
