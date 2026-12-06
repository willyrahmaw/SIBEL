<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug', 'is_active'])]
class Subject extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function tutorSubjects(): HasMany
    {
        return $this->hasMany(TutorSubject::class);
    }

    public static function firstOrCreateByName(string $name): self
    {
        $cleanName = trim($name);
        $slug = Str::slug($cleanName);

        return self::firstOrCreate(
            ['slug' => $slug],
            ['name' => $cleanName, 'is_active' => true],
        );
    }
}
