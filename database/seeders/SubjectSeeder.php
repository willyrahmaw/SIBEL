<?php

namespace Database\Seeders;

use App\Models\Subject;
use Illuminate\Database\Seeder;

class SubjectSeeder extends Seeder
{
    public function run(): void
    {
        $subjects = [
            'Matematika',
            'Bahasa Indonesia',
            'Bahasa Inggris',
            'IPA',
            'IPS',
            'Fisika',
            'Kimia',
            'Biologi',
            'Ekonomi',
            'Geografi',
            'Sosiologi',
            'Sejarah',
            'Calistung',
            'Informatika',
        ];

        foreach ($subjects as $name) {
            Subject::firstOrCreateByName($name);
        }
    }
}
