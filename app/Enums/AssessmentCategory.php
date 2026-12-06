<?php

namespace App\Enums;

enum AssessmentCategory: string
{
    case Quiz = 'quiz';
    case Homework = 'homework';
    case Practice = 'practice';
    case Exam = 'exam';

    public function label(): string
    {
        return match ($this) {
            self::Quiz => 'Kuis',
            self::Homework => 'Tugas',
            self::Practice => 'Latihan',
            self::Exam => 'Evaluasi / Ujian',
        };
    }
}
