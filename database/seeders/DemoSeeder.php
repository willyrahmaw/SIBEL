<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\AssessmentCategory;
use App\Enums\AssignmentStatus;
use App\Enums\AttendanceStatus;
use App\Enums\BillingType;
use App\Enums\EducationLevel;
use App\Enums\ExpenseCategory;
use App\Enums\LearningMode;
use App\Enums\PaymentMethod;
use App\Enums\ScheduleType;
use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\Assignment;
use App\Models\Expense;
use App\Models\LearningMaterial;
use App\Models\StudentProgressReport;
use App\Models\Subject;
use App\Models\TutoringPackage;
use App\Models\TutorProfile;
use App\Models\User;
use App\Services\BillingService;
use App\Services\LearningSessionService;
use App\Services\MessagingService;
use App\Services\PackageQuotaService;
use App\Services\ParentOnboardingService;
use App\Services\ScheduleService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Notification;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SubjectSeeder::class);

        if (User::where('email', 'tutor@sibel.test')->exists()) {
            return;
        }

        Notification::fake();

        // 1. Tutor Utama & Tutor Kedua (untuk demo 1 siswa 2 tutor)
        $tutor = User::create([
            'name' => 'Daniel Brooks, M.Ed',
            'email' => 'tutor@sibel.test',
            'phone' => '081200001001',
            'role' => UserRole::Tutor,
            'status' => AccountStatus::Active,
            'email_verified_at' => now(),
            'activated_at' => now(),
            'password' => 'password',
        ]);

        TutorProfile::create([
            'user_id' => $tutor->id,
            'bio' => 'Tutor les privat Matematika, IPA, dan Fisika untuk jenjang SD, SMP, dan SMA. Fokus pada pemahaman konsep dan latihan terstruktur.',
            'address' => 'Jl. Kemang Selatan No. 8',
            'city' => 'Jakarta Selatan',
            'learning_mode' => LearningMode::Hybrid,
            'education_levels' => ['sd', 'smp', 'sma'],
            'default_hourly_rate' => 125000,
        ]);

        $tutor2 = User::create([
            'name' => 'Hannah Collins, M.A',
            'email' => 'tutor2@sibel.test',
            'phone' => '081200001002',
            'role' => UserRole::Tutor,
            'status' => AccountStatus::Active,
            'email_verified_at' => now(),
            'activated_at' => now(),
            'password' => 'password',
        ]);

        TutorProfile::create([
            'user_id' => $tutor2->id,
            'bio' => 'Tutor Bahasa Inggris akademik & percakapan untuk jenjang SD–SMA.',
            'city' => 'Jakarta Selatan',
            'learning_mode' => LearningMode::Online,
            'education_levels' => ['sd', 'smp', 'sma'],
            'default_hourly_rate' => 120000,
        ]);

        $onboarding = app(ParentOnboardingService::class);

        // 2. Wali Murid 1 (Aktif, 2 anak)
        $res1 = $onboarding->createOrLinkParentWithStudents(
            tutor: $tutor,
            parentData: [
                'name' => 'Mrs. Emily Carter',
                'email' => 'wali@sibel.test',
                'phone' => '081200002002',
                'address' => 'Jl. Kemang Raya No. 12, Jakarta Selatan',
                'relationship' => 'Ibu',
            ],
            studentsData: [
                [
                    'name' => 'Liam Carter',
                    'birth_date' => '2013-04-15',
                    'education_level' => EducationLevel::Smp->value,
                    'grade' => 'Kelas 8',
                    'school_name' => 'SMPN 19 Jakarta',
                    'learning_mode' => LearningMode::Offline->value,
                    'subject_summary' => 'Matematika & IPA',
                    'learning_needs' => 'Persiapan ujian semester & pendalaman aljabar.',
                ],
                [
                    'name' => 'Chloe Carter',
                    'birth_date' => '2016-08-21',
                    'education_level' => EducationLevel::Sd->value,
                    'grade' => 'Kelas 5',
                    'school_name' => 'SDN 01 Kemang',
                    'learning_mode' => LearningMode::Online->value,
                    'subject_summary' => 'Matematika',
                    'learning_needs' => 'Latihan soal cerita pecahan dan bangun datar.',
                ],
            ],
        );

        /** @var User $parent1 */
        $parent1 = $res1['parent'];
        $parent1->forceFill([
            'password' => 'password',
            'status' => AccountStatus::Active,
            'activated_at' => now()->subMonths(4),
            'email_verified_at' => now()->subMonths(4),
        ])->save();

        $raka = $res1['students'][0];
        $nadia = $res1['students'][1];

        // Hubungkan Raka juga dengan Tutor 2 (1 siswa 2 tutor)
        $onboarding->linkExistingStudentToTutor($tutor2, $raka, [
            'learning_mode' => LearningMode::Online->value,
            'subject_summary' => 'Bahasa Inggris',
        ]);

        // 3. Wali Murid 2 (Aktif, 1 anak SMA)
        $res2 = $onboarding->createOrLinkParentWithStudents(
            tutor: $tutor,
            parentData: [
                'name' => 'Mr. Michael Reed',
                'email' => 'wali2@sibel.test',
                'phone' => '081200002003',
                'address' => 'Jl. Panglima Polim No. 45, Jakarta Selatan',
                'relationship' => 'Ayah',
            ],
            studentsData: [
                [
                    'name' => 'Ethan Reed',
                    'birth_date' => '2010-02-10',
                    'education_level' => EducationLevel::Sma->value,
                    'grade' => 'Kelas 11',
                    'school_name' => 'SMAN 70 Jakarta',
                    'learning_mode' => LearningMode::Offline->value,
                    'subject_summary' => 'Fisika & Matematika',
                    'learning_needs' => 'Persiapan UTBK dan pendalaman mekanika.',
                ],
            ],
        );

        /** @var User $parent2 */
        $parent2 = $res2['parent'];
        $parent2->forceFill([
            'password' => 'password',
            'status' => AccountStatus::Active,
            'activated_at' => now()->subMonths(3),
            'email_verified_at' => now()->subMonths(3),
        ])->save();
        $bima = $res2['students'][0];

        // 4. Wali Murid 3 (Menunggu Aktivasi)
        $onboarding->createOrLinkParentWithStudents(
            tutor: $tutor,
            parentData: [
                'name' => 'Mrs. Rachel Foster',
                'email' => 'wali.baru@sibel.test',
                'phone' => '081200002004',
                'address' => 'Jl. Cipete Raya No. 7',
                'relationship' => 'Ibu',
            ],
            studentsData: [
                [
                    'name' => 'Sophia Foster',
                    'education_level' => EducationLevel::Sd->value,
                    'grade' => 'Kelas 6',
                    'school_name' => 'SD Al-Azhar',
                    'learning_mode' => LearningMode::Offline->value,
                    'subject_summary' => 'Matematika & IPA',
                ],
            ],
        );

        // 5. Mata Pelajaran & Paket Belajar
        $math = Subject::where('slug', 'matematika')->first();
        $ipa = Subject::where('slug', 'ipa')->first();
        $fisika = Subject::where('slug', 'fisika')->first();
        $inggris = Subject::where('slug', 'bahasa-inggris')->first();

        $pkgSmp = TutoringPackage::create([
            'tutor_id' => $tutor->id,
            'subject_id' => $math?->id,
            'name' => 'Paket Matematika SMP 8 Sesi',
            'education_level' => EducationLevel::Smp,
            'learning_mode' => LearningMode::Offline,
            'billing_type' => BillingType::PackageQuota,
            'session_count' => 8,
            'duration_minutes' => 90,
            'price' => 1000000,
            'validity_days' => 45,
            'description' => '8 pertemuan tatap muka @ 90 menit, termasuk modul latihan.',
            'is_active' => true,
        ]);

        $pkgSd = TutoringPackage::create([
            'tutor_id' => $tutor->id,
            'subject_id' => $math?->id,
            'name' => 'Paket Matematika SD 4 Sesi',
            'education_level' => EducationLevel::Sd,
            'learning_mode' => LearningMode::Online,
            'billing_type' => BillingType::PackageQuota,
            'session_count' => 4,
            'duration_minutes' => 60,
            'price' => 400000,
            'validity_days' => 30,
            'description' => '4 pertemuan online @ 60 menit.',
            'is_active' => true,
        ]);

        $pkgSma = TutoringPackage::create([
            'tutor_id' => $tutor->id,
            'subject_id' => $fisika?->id,
            'name' => 'Les Fisika SMA per Sesi',
            'education_level' => EducationLevel::Sma,
            'learning_mode' => LearningMode::Offline,
            'billing_type' => BillingType::PerSession,
            'session_count' => null,
            'duration_minutes' => 90,
            'price' => 175000,
            'validity_days' => null,
            'description' => 'Bayar per pertemuan selesai, fokus pendalaman soal SMA & UTBK.',
            'is_active' => true,
        ]);

        $quotaService = app(PackageQuotaService::class);
        $rakaPkg = $quotaService->assignPackageToStudent($tutor, $raka, $pkgSmp, [
            'starts_at' => today()->subDays(10)->toDateString(),
        ]);
        $nadiaPkg = $quotaService->assignPackageToStudent($tutor, $nadia, $pkgSd, [
            'starts_at' => today()->subDays(5)->toDateString(),
        ]);
        $bimaPkg = $quotaService->assignPackageToStudent($tutor, $bima, $pkgSma, [
            'starts_at' => today()->subDays(14)->toDateString(),
        ]);

        // 6. Jadwal Les Berulang
        $scheduleService = app(ScheduleService::class);

        $scheduleService->createSchedule($tutor, $raka, [
            'title' => 'Matematika SMP Rutin',
            'schedule_type' => ScheduleType::Recurring->value,
            'learning_mode' => LearningMode::Offline->value,
            'location_or_link' => 'Jl. Kemang Raya No. 12',
            'subject_id' => $math?->id,
            'student_package_id' => $rakaPkg->id,
            'day_of_week' => 1, // Senin
            'effective_from' => today()->subDays(10)->toDateString(),
            'effective_until' => today()->addMonths(2)->toDateString(),
            'start_time' => '16:00',
            'end_time' => '17:30',
        ]);

        $scheduleService->createSchedule($tutor, $raka, [
            'title' => 'IPA & Latihan Soal SMP',
            'schedule_type' => ScheduleType::Recurring->value,
            'learning_mode' => LearningMode::Offline->value,
            'location_or_link' => 'Jl. Kemang Raya No. 12',
            'subject_id' => $ipa?->id,
            'student_package_id' => $rakaPkg->id,
            'day_of_week' => 3, // Rabu
            'effective_from' => today()->subDays(10)->toDateString(),
            'effective_until' => today()->addMonths(2)->toDateString(),
            'start_time' => '16:00',
            'end_time' => '17:30',
        ]);

        $scheduleService->createSchedule($tutor2, $raka, [
            'title' => 'English Conversation & Grammar',
            'schedule_type' => ScheduleType::Recurring->value,
            'learning_mode' => LearningMode::Online->value,
            'location_or_link' => 'https://meet.google.com/sibel-demo-eng',
            'subject_id' => $inggris?->id,
            'day_of_week' => 5, // Jumat
            'effective_from' => today()->subDays(7)->toDateString(),
            'effective_until' => today()->addMonths(2)->toDateString(),
            'start_time' => '15:00',
            'end_time' => '16:30',
        ]);

        $scheduleService->createSchedule($tutor, $nadia, [
            'title' => 'Matematika SD Online',
            'schedule_type' => ScheduleType::Recurring->value,
            'learning_mode' => LearningMode::Online->value,
            'location_or_link' => 'https://meet.google.com/sibel-chloe-mtk',
            'subject_id' => $math?->id,
            'student_package_id' => $nadiaPkg->id,
            'day_of_week' => 2, // Selasa
            'effective_from' => today()->subDays(5)->toDateString(),
            'effective_until' => today()->addMonths(2)->toDateString(),
            'start_time' => '15:00',
            'end_time' => '16:00',
        ]);

        $scheduleService->createSchedule($tutor, $bima, [
            'title' => 'Fisika SMA & Persiapan UTBK',
            'schedule_type' => ScheduleType::Recurring->value,
            'learning_mode' => LearningMode::Offline->value,
            'location_or_link' => 'Jl. Panglima Polim No. 45',
            'subject_id' => $fisika?->id,
            'student_package_id' => $bimaPkg->id,
            'day_of_week' => 6, // Sabtu
            'effective_from' => today()->subDays(14)->toDateString(),
            'effective_until' => today()->addMonths(2)->toDateString(),
            'start_time' => '09:00',
            'end_time' => '10:30',
        ]);

        // 7. Sesi Pembelajaran (Selesai & Terjadwal)
        $sessionService = app(LearningSessionService::class);

        $rakaSessions = [
            ['daysAgo' => 9, 'topic' => 'Sistem Persamaan Linear Dua Variabel', 'summary' => 'Liam menguasai metode substitusi dengan baik.', 'hw' => 'Kerjakan 5 soal halaman 12.'],
            ['daysAgo' => 6, 'topic' => 'SPLDV Metode Eliminasi & Campuran', 'summary' => 'Ketelitian menghitung meningkat signifikan.', 'hw' => 'Latihan soal cerita nomor 1–4.'],
            ['daysAgo' => 2, 'topic' => 'Teorema Pythagoras & Aplikasinya', 'summary' => 'Cepat memahami konsep segitiga siku-siku.', 'hw' => 'Review rumus bangun datar.'],
        ];

        foreach ($rakaSessions as $item) {
            $ses = $sessionService->createSession($tutor, $raka, [
                'session_date' => today()->subDays($item['daysAgo'])->toDateString(),
                'started_at' => '16:00',
                'ended_at' => '17:30',
                'learning_mode' => LearningMode::Offline->value,
                'subject_id' => $math?->id,
                'student_package_id' => $rakaPkg->id,
                'topic' => $item['topic'],
            ]);
            $sessionService->completeSession($tutor, $ses, [
                'attendance_status' => AttendanceStatus::Present->value,
                'topic' => $item['topic'],
                'summary' => $item['summary'],
                'homework_notes' => $item['hw'],
            ]);
        }

        // Sesi Nadia selesai 1x
        $nadiaSes = $sessionService->createSession($tutor, $nadia, [
            'session_date' => today()->subDays(3)->toDateString(),
            'started_at' => '15:00',
            'ended_at' => '16:00',
            'learning_mode' => LearningMode::Online->value,
            'subject_id' => $math?->id,
            'student_package_id' => $nadiaPkg->id,
            'topic' => 'Penjumlahan & Pengurangan Pecahan',
        ]);
        $sessionService->completeSession($tutor, $nadiaSes, [
            'attendance_status' => AttendanceStatus::Present->value,
            'topic' => 'Penjumlahan & Pengurangan Pecahan',
            'summary' => 'Chloe sudah lancar menyamakan penyebut pecahan.',
            'homework_notes' => 'Latihan 5 soal pecahan campuran.',
        ]);

        // Sesi Bima (per sesi -> auto-invoice!)
        $bimaSes = $sessionService->createSession($tutor, $bima, [
            'session_date' => today()->subDays(4)->toDateString(),
            'started_at' => '09:00',
            'ended_at' => '10:30',
            'learning_mode' => LearningMode::Offline->value,
            'subject_id' => $fisika?->id,
            'student_package_id' => $bimaPkg->id,
            'topic' => 'Dinamika Gerak & Hukum Newton',
        ]);
        $sessionService->completeSession($tutor, $bimaSes, [
            'attendance_status' => AttendanceStatus::Present->value,
            'topic' => 'Dinamika Gerak & Hukum Newton',
            'summary' => 'Ethan sudah memahami diagram gaya benda pada bidang miring.',
            'homework_notes' => 'Kerjakan paket latihan UTBK nomor 1–10.',
        ]);

        // 1 sesi terjadwal besok (siap dicoba Catat Hasil)
        $sessionService->createSession($tutor, $raka, [
            'session_date' => today()->addDay()->toDateString(),
            'started_at' => '16:00',
            'ended_at' => '17:30',
            'learning_mode' => LearningMode::Offline->value,
            'subject_id' => $math?->id,
            'student_package_id' => $rakaPkg->id,
            'topic' => 'Lingkaran & Garis Singgung',
        ]);

        // 8. Materi Belajar & Tugas
        LearningMaterial::create([
            'tutor_id' => $tutor->id,
            'student_id' => $raka->id,
            'subject_id' => $math?->id,
            'title' => 'Ringkasan Materi SPLDV & Contoh Soal Cerita',
            'description' => 'Panduan langkah demi langkah metode substitusi, eliminasi, dan grafik.',
            'external_url' => 'https://id.khanacademy.org/math/algebra',
        ]);

        LearningMaterial::create([
            'tutor_id' => $tutor->id,
            'student_id' => $nadia->id,
            'subject_id' => $math?->id,
            'title' => 'Kartu Latihan Pecahan SD Kelas 5',
            'description' => 'Kumpulan latihan pecahan senilai dan penyederhanaan pecahan.',
            'external_url' => 'https://id.khanacademy.org/math/arithmetic/fraction-arithmetic',
        ]);

        LearningMaterial::create([
            'tutor_id' => $tutor->id,
            'student_id' => $bima->id,
            'subject_id' => $fisika?->id,
            'title' => 'Bank Soal Mekanika & Hukum Newton SMA',
            'description' => 'Pembahasan soal tingkat menengah hingga persiapan UTBK.',
        ]);

        Assignment::create([
            'tutor_id' => $tutor->id,
            'student_id' => $raka->id,
            'subject_id' => $math?->id,
            'title' => 'Latihan Soal Cerita SPLDV',
            'instructions' => 'Kerjakan 5 soal cerita pada catatan pertemuan terakhir lengkap dengan langkah pengerjaan.',
            'due_date' => today()->addDays(3),
            'status' => AssignmentStatus::Assigned,
        ]);

        Assignment::create([
            'tutor_id' => $tutor->id,
            'student_id' => $raka->id,
            'subject_id' => $math?->id,
            'title' => 'Latihan Dasar Aljabar',
            'instructions' => 'Sederhanakan 10 bentuk aljabar pada lembar latihan.',
            'due_date' => today()->subDays(4),
            'status' => AssignmentStatus::Completed,
            'score' => 92,
            'feedback' => 'Sangat teliti, semua langkah pengerjaan tepat.',
        ]);

        Assignment::create([
            'tutor_id' => $tutor->id,
            'student_id' => $nadia->id,
            'subject_id' => $math?->id,
            'title' => 'PR Pecahan Campuran',
            'instructions' => 'Kerjakan 5 soal penjumlahan pecahan campuran di buku latihan.',
            'due_date' => today()->addDays(2),
            'status' => AssignmentStatus::Assigned,
        ]);

        // 9. Penilaian (untuk Grafik Tren Nilai Chart.js yang informatif)
        $rakaScores = [
            ['daysAgo' => 40, 'title' => 'Kuis Awal Aljabar', 'cat' => AssessmentCategory::Quiz, 'score' => 76, 'notes' => 'Perlu latihan tanda negatif/positif.'],
            ['daysAgo' => 30, 'title' => 'Latihan Persamaan Satu Variabel', 'cat' => AssessmentCategory::Practice, 'score' => 82, 'notes' => 'Sudah jauh lebih rapi.'],
            ['daysAgo' => 20, 'title' => 'Kuis SPLDV Substitusi', 'cat' => AssessmentCategory::Quiz, 'score' => 85, 'notes' => 'Pemahaman konsep sangat baik.'],
            ['daysAgo' => 10, 'title' => 'Evaluasi Bab SPLDV', 'cat' => AssessmentCategory::Exam, 'score' => 88, 'notes' => 'Peningkatan konsisten.'],
            ['daysAgo' => 2, 'title' => 'Kuis Teorema Pythagoras', 'cat' => AssessmentCategory::Quiz, 'score' => 92, 'notes' => 'Sangat cepat dan teliti.'],
        ];

        foreach ($rakaScores as $s) {
            Assessment::create([
                'tutor_id' => $tutor->id,
                'student_id' => $raka->id,
                'subject_id' => $math?->id,
                'title' => $s['title'],
                'category' => $s['cat'],
                'assessed_at' => today()->subDays($s['daysAgo']),
                'score' => $s['score'],
                'max_score' => 100,
                'notes' => $s['notes'],
            ]);
        }

        foreach ([
            ['daysAgo' => 21, 'title' => 'Kuis Pecahan Dasar', 'score' => 80],
            ['daysAgo' => 11, 'title' => 'Latihan Pecahan Senilai', 'score' => 86],
            ['daysAgo' => 3, 'title' => 'Kuis Penjumlahan Pecahan', 'score' => 90],
        ] as $ns) {
            Assessment::create([
                'tutor_id' => $tutor->id,
                'student_id' => $nadia->id,
                'subject_id' => $math?->id,
                'title' => $ns['title'],
                'category' => AssessmentCategory::Quiz,
                'assessed_at' => today()->subDays($ns['daysAgo']),
                'score' => $ns['score'],
                'max_score' => 100,
            ]);
        }

        // 10. Laporan Perkembangan (2 diterbitkan + 1 draft)
        StudentProgressReport::create([
            'tutor_id' => $tutor->id,
            'student_id' => $raka->id,
            'title' => 'Laporan Perkembangan Bulan Ini',
            'period_start' => today()->startOfMonth(),
            'period_end' => today()->endOfMonth(),
            'summary' => 'Liam menunjukkan peningkatan ketelitian dan kecepatan yang sangat baik dalam menyelesaikan soal SPLDV serta Teorema Pythagoras. Nilai evaluasi terus meningkat dari 76 hingga 92.',
            'strengths' => 'Cepat menangkap konsep baru, aktif bertanya saat menemukan soal menantang, dan konsisten mengerjakan latihan.',
            'areas_for_improvement' => 'Memperbanyak variasi soal cerita agar semakin terbiasa menerjemahkan kalimat ke persamaan matematika.',
            'recommendations' => 'Lanjutkan latihan mandiri 15 menit per hari menjelang penilaian tengah semester.',
            'published_at' => now(),
        ]);

        StudentProgressReport::create([
            'tutor_id' => $tutor->id,
            'student_id' => $nadia->id,
            'title' => 'Laporan Perkembangan Matematika SD',
            'period_start' => today()->startOfMonth(),
            'period_end' => today()->endOfMonth(),
            'summary' => 'Chloe semakin percaya diri dalam mengerjakan soal pecahan. Partisipasi selama sesi online sangat aktif dan ceria.',
            'strengths' => 'Teliti saat menyamakan penyebut dan antusias saat sesi tanya jawab.',
            'recommendations' => 'Ajak latihan singkat soal cerita pecahan dalam aktivitas sehari-hari.',
            'published_at' => now(),
        ]);

        StudentProgressReport::create([
            'tutor_id' => $tutor->id,
            'student_id' => $bima->id,
            'title' => 'Draft Evaluasi Fisika SMA',
            'period_start' => today()->startOfMonth(),
            'period_end' => today()->endOfMonth(),
            'summary' => 'Ethan menunjukkan pemahaman kuat pada kinematika dan dinamika gerak.',
            'published_at' => null,
        ]);

        // 11. Tagihan & Pembayaran 5 Bulan Terakhir (agar Grafik Arus Kas 6 Bulan penuh & realistis!)
        $billing = app(BillingService::class);

        $historicalMonths = [
            ['monthsAgo' => 4, 'amount' => 1200000, 'student' => $raka, 'desc' => 'Paket Les Privat (Periode 4 Bulan Lalu)'],
            ['monthsAgo' => 3, 'amount' => 1400000, 'student' => $raka, 'desc' => 'Paket Les Privat (Periode 3 Bulan Lalu)'],
            ['monthsAgo' => 2, 'amount' => 1650000, 'student' => $bima, 'desc' => 'Paket Les Fisika & Matematika (2 Bulan Lalu)'],
            ['monthsAgo' => 1, 'amount' => 1850000, 'student' => $raka, 'desc' => 'Paket Les Privat (Bulan Lalu)'],
        ];

        foreach ($historicalMonths as $hm) {
            $date = now()->subMonths($hm['monthsAgo'])->startOfMonth()->addDays(10);
            $inv = $billing->createInvoice($tutor, $hm['student'], [
                'issue_date' => $date->toDateString(),
                'due_date' => $date->copy()->addDays(7)->toDateString(),
                'issue_now' => true,
            ], [
                ['description' => $hm['desc'], 'quantity' => 1, 'unit_price' => $hm['amount']],
            ]);

            $billing->recordPayment($tutor, $inv, [
                'amount' => $hm['amount'],
                'payment_date' => $date->copy()->addDays(2)->toDateString(),
                'method' => PaymentMethod::Transfer->value,
                'notes' => 'Pelunasan tepat waktu',
            ]);
        }

        // Tagihan bulan ini: 1 Cicilan (Raka), 1 Belum Lunas (Nadia — siap dicoba Doit.id QRIS!)
        $invRaka = $billing->createInvoice($tutor, $raka, [
            'due_date' => today()->addDays(7)->toDateString(),
            'student_package_id' => $rakaPkg->id,
            'issue_now' => true,
        ], [
            ['description' => 'Paket Matematika SMP 8 Sesi (8 sesi)', 'quantity' => 1, 'unit_price' => 1000000],
        ]);
        $billing->recordPayment($tutor, $invRaka, [
            'amount' => 500000,
            'payment_date' => today()->toDateString(),
            'method' => PaymentMethod::Transfer->value,
            'notes' => 'Pembayaran tahap 1',
        ]);

        $billing->createInvoice($tutor, $nadia, [
            'due_date' => today()->addDays(5)->toDateString(),
            'student_package_id' => $nadiaPkg->id,
            'issue_now' => true,
        ], [
            ['description' => 'Paket Matematika SD 4 Sesi (4 sesi)', 'quantity' => 1, 'unit_price' => 400000],
        ]);

        // 12. Pengeluaran Operasional 5 Bulan Terakhir + Bulan Ini
        $expensesSeed = [
            ['monthsAgo' => 4, 'cat' => ExpenseCategory::Transport, 'desc' => 'Transportasi mengajar', 'amt' => 280000],
            ['monthsAgo' => 3, 'cat' => ExpenseCategory::Materials, 'desc' => 'Cetak modul & soal latihan', 'amt' => 310000],
            ['monthsAgo' => 2, 'cat' => ExpenseCategory::InternetSoftware, 'desc' => 'Paket internet & Zoom Pro', 'amt' => 350000],
            ['monthsAgo' => 1, 'cat' => ExpenseCategory::Transport, 'desc' => 'Bensin & parkir mengajar', 'amt' => 390000],
            ['monthsAgo' => 0, 'cat' => ExpenseCategory::Transport, 'desc' => 'Transportasi mengajar pekan ini', 'amt' => 150000],
            ['monthsAgo' => 0, 'cat' => ExpenseCategory::Materials, 'desc' => 'Fotokopi bank soal SMP & SMA', 'amt' => 95000],
            ['monthsAgo' => 0, 'cat' => ExpenseCategory::InternetSoftware, 'desc' => 'Langganan internet bulanan', 'amt' => 175000],
        ];

        foreach ($expensesSeed as $exp) {
            $expDate = $exp['monthsAgo'] === 0
                ? today()->subDays(rand(0, 3))
                : now()->subMonths($exp['monthsAgo'])->startOfMonth()->addDays(12);

            Expense::create([
                'tutor_id' => $tutor->id,
                'expense_date' => $expDate,
                'category' => $exp['cat'],
                'description' => $exp['desc'],
                'amount' => $exp['amt'],
                'payment_method' => PaymentMethod::Cash,
            ]);
        }

        // 13. Pesan Dua Arah
        $messaging = app(MessagingService::class);
        $messaging->sendMessage(
            $tutor,
            $tutor,
            $parent1,
            'Halo Mrs. Emily, laporan perkembangan Liam & Chloe bulan ini sudah diterbitkan ya. Bisa langsung dilihat atau diunduh PDF di menu Perkembangan.',
            $raka,
        );
        $messaging->sendMessage(
            $parent1,
            $tutor,
            $parent1,
            'Terima kasih banyak Mr. Daniel! Nilai Liam meningkat terus. Untuk jadwal Rabu tetap jam 16.00 ya?',
            $raka,
        );
        $messaging->sendMessage(
            $tutor,
            $tutor,
            $parent2,
            'Selamat siang Mr. Michael, sesi Fisika Ethan hari Sabtu berjalan lancar. Materi Hukum Newton sudah sangat dikuasai.',
            $bima,
        );
    }
}
