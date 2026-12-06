<?php

namespace Database\Factories;

use App\Enums\EducationLevel;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        $level = fake()->randomElement(EducationLevel::cases());
        $grade = match ($level) {
            EducationLevel::Sd => 'Kelas '.fake()->numberBetween(1, 6),
            EducationLevel::Smp => 'Kelas '.fake()->numberBetween(7, 9),
            EducationLevel::Sma => 'Kelas '.fake()->numberBetween(10, 12),
        };

        return [
            'name' => fake()->name(),
            'birth_date' => fake()->dateTimeBetween('-17 years', '-7 years')->format('Y-m-d'),
            'education_level' => $level,
            'grade' => $grade,
            'school_name' => 'Sekolah '.fake()->city(),
            'learning_needs' => null,
        ];
    }
}
