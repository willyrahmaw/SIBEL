<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\AssessmentCategory;
use App\Enums\AttendanceStatus;
use App\Enums\EducationLevel;
use App\Enums\ExpenseCategory;
use App\Enums\LearningMode;
use App\Enums\PaymentMethod;
use App\Models\Assessment;
use App\Models\Assignment;
use App\Models\Expense;
use App\Models\LearningMaterial;
use App\Models\Subject;
use App\Models\TutoringPackage;
use App\Models\User;
use App\Services\BillingService;
use App\Services\LearningSessionService;
use App\Services\PackageQuotaService;
use App\Services\ParentOnboardingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Notification;

class BulkStudentSeeder extends Seeder
{
    public function run(): void
    {
        $tutor = User::where('email', 'tutor@sibel.test')->first();

        if (! $tutor) {
            $this->call(DemoSeeder::class);
            $tutor = User::where('email', 'tutor@sibel.test')->firstOrFail();
        }

        if (User::where('email', 'wali.bulk1@sibel.test')->exists()) {
            return;
        }

        Notification::fake();

        $onboarding = app(ParentOnboardingService::class);
        $quotaService = app(PackageQuotaService::class);
        $billingService = app(BillingService::class);
        $sessionService = app(LearningSessionService::class);

        $packages = TutoringPackage::where('tutor_id', $tutor->id)->where('is_active', true)->get();
        $subjects = Subject::where('is_active', true)->get();

        $families = [
            ['parent' => 'Mrs. Sarah Bennett', 'phone' => '081311110001', 'active' => true, 'children' => [
                ['name' => 'Noah Bennett', 'level' => EducationLevel::Smp, 'grade' => 'Kelas 7', 'school' => 'SMPN 115 Jakarta', 'mode' => LearningMode::Offline, 'subj' => 'Matematika'],
                ['name' => 'Ava Bennett', 'level' => EducationLevel::Sd, 'grade' => 'Kelas 4', 'school' => 'SDN 05 Menteng', 'mode' => LearningMode::Online, 'subj' => 'Matematika & IPA'],
            ]],
            ['parent' => 'Mr. David Morgan', 'phone' => '081311110002', 'active' => true, 'children' => [
                ['name' => 'Lucas Morgan', 'level' => EducationLevel::Sma, 'grade' => 'Kelas 12', 'school' => 'SMAN 8 Jakarta', 'mode' => LearningMode::Offline, 'subj' => 'Fisika & Matematika'],
            ]],
            ['parent' => 'Mrs. Claire Parker', 'phone' => '081311110003', 'active' => true, 'children' => [
                ['name' => 'Mia Parker', 'level' => EducationLevel::Smp, 'grade' => 'Kelas 9', 'school' => 'SMP Al-Azhar 1', 'mode' => LearningMode::Hybrid, 'subj' => 'IPA & Matematika'],
                ['name' => 'Oliver Parker', 'level' => EducationLevel::Sd, 'grade' => 'Kelas 6', 'school' => 'SD Al-Azhar 1', 'mode' => LearningMode::Offline, 'subj' => 'Matematika'],
            ]],
            ['parent' => 'Mr. Robert Hayes', 'phone' => '081311110004', 'active' => true, 'children' => [
                ['name' => 'Mason Hayes', 'level' => EducationLevel::Sma, 'grade' => 'Kelas 10', 'school' => 'SMA LabSchool', 'mode' => LearningMode::Online, 'subj' => 'Fisika'],
            ]],
            ['parent' => 'Mrs. Laura Cooper', 'phone' => '081311110005', 'active' => true, 'children' => [
                ['name' => 'Emma Cooper', 'level' => EducationLevel::Sd, 'grade' => 'Kelas 3', 'school' => 'SDN 02 Kebayoran', 'mode' => LearningMode::Offline, 'subj' => 'Calistung & Matematika'],
            ]],
            ['parent' => 'Mr. Thomas Walker', 'phone' => '081311110006', 'active' => true, 'children' => [
                ['name' => 'James Walker', 'level' => EducationLevel::Smp, 'grade' => 'Kelas 8', 'school' => 'SMPN 19 Jakarta', 'mode' => LearningMode::Offline, 'subj' => 'Matematika'],
                ['name' => 'Lily Walker', 'level' => EducationLevel::Sd, 'grade' => 'Kelas 5', 'school' => 'SDN 01 Kemang', 'mode' => LearningMode::Online, 'subj' => 'IPA'],
            ]],
            ['parent' => 'Mrs. Grace Turner', 'phone' => '081311110007', 'active' => false, 'children' => [
                ['name' => 'Logan Turner', 'level' => EducationLevel::Smp, 'grade' => 'Kelas 7', 'school' => 'SMPN 12 Jakarta', 'mode' => LearningMode::Offline, 'subj' => 'Matematika'],
            ]],
            ['parent' => 'Mr. Andrew Phillips', 'phone' => '081311110008', 'active' => true, 'children' => [
                ['name' => 'Henry Phillips', 'level' => EducationLevel::Sma, 'grade' => 'Kelas 11', 'school' => 'SMAN 70 Jakarta', 'mode' => LearningMode::Hybrid, 'subj' => 'Fisika & Kimia'],
            ]],
            ['parent' => 'Mrs. Megan Campbell', 'phone' => '081311110009', 'active' => true, 'children' => [
                ['name' => 'Zoe Campbell', 'level' => EducationLevel::Sd, 'grade' => 'Kelas 6', 'school' => 'SD Islam Al-Ikhlas', 'mode' => LearningMode::Offline, 'subj' => 'Matematika & IPA'],
                ['name' => 'Leo Campbell', 'level' => EducationLevel::Sd, 'grade' => 'Kelas 2', 'school' => 'SD Islam Al-Ikhlas', 'mode' => LearningMode::Offline, 'subj' => 'Calistung'],
            ]],
            ['parent' => 'Mr. Kevin Mitchell', 'phone' => '081311110010', 'active' => true, 'children' => [
                ['name' => 'Jack Mitchell', 'level' => EducationLevel::Smp, 'grade' => 'Kelas 9', 'school' => 'SMPN 41 Jakarta', 'mode' => LearningMode::Online, 'subj' => 'Matematika'],
            ]],
            ['parent' => 'Mrs. Olivia Roberts', 'phone' => '081311110011', 'active' => true, 'children' => [
                ['name' => 'Charlotte Roberts', 'level' => EducationLevel::Sma, 'grade' => 'Kelas 12', 'school' => 'SMAN 6 Jakarta', 'mode' => LearningMode::Online, 'subj' => 'Matematika Lanjut'],
                ['name' => 'Owen Roberts', 'level' => EducationLevel::Smp, 'grade' => 'Kelas 8', 'school' => 'SMP Pangudi Luhur', 'mode' => LearningMode::Offline, 'subj' => 'IPA'],
            ]],
            ['parent' => 'Mr. Nathan Evans', 'phone' => '081311110012', 'active' => false, 'children' => [
                ['name' => 'Caleb Evans', 'level' => EducationLevel::Sd, 'grade' => 'Kelas 5', 'school' => 'SDIT Al-Falah', 'mode' => LearningMode::Offline, 'subj' => 'Matematika'],
            ]],
            ['parent' => 'Mrs. Hannah Edwards', 'phone' => '081311110013', 'active' => true, 'children' => [
                ['name' => 'Amelia Edwards', 'level' => EducationLevel::Smp, 'grade' => 'Kelas 7', 'school' => 'SMPN 85 Jakarta', 'mode' => LearningMode::Online, 'subj' => 'Matematika & Bahasa Inggris'],
            ]],
            ['parent' => 'Mr. Benjamin Stewart', 'phone' => '081311110014', 'active' => true, 'children' => [
                ['name' => 'Samuel Stewart', 'level' => EducationLevel::Sma, 'grade' => 'Kelas 10', 'school' => 'SMAN 28 Jakarta', 'mode' => LearningMode::Offline, 'subj' => 'Fisika'],
                ['name' => 'Ella Stewart', 'level' => EducationLevel::Sd, 'grade' => 'Kelas 4', 'school' => 'SDN 07 Cilandak', 'mode' => LearningMode::Offline, 'subj' => 'Matematika'],
            ]],
            ['parent' => 'Mrs. Victoria Morris', 'phone' => '081311110015', 'active' => true, 'children' => [
                ['name' => 'Harper Morris', 'level' => EducationLevel::Smp, 'grade' => 'Kelas 8', 'school' => 'SMPN 11 Jakarta', 'mode' => LearningMode::Hybrid, 'subj' => 'IPA'],
            ]],
            ['parent' => 'Mr. Christopher Ward', 'phone' => '081311110016', 'active' => true, 'children' => [
                ['name' => 'Ryan Ward', 'level' => EducationLevel::Sma, 'grade' => 'Kelas 11', 'school' => 'SMAN 34 Jakarta', 'mode' => LearningMode::Offline, 'subj' => 'Matematika & Fisika'],
            ]],
            ['parent' => 'Mrs. Natalie Brooks', 'phone' => '081311110017', 'active' => true, 'children' => [
                ['name' => 'Grace Brooks', 'level' => EducationLevel::Sd, 'grade' => 'Kelas 5', 'school' => 'SDN 03 Pondok Labu', 'mode' => LearningMode::Online, 'subj' => 'Matematika'],
                ['name' => 'Max Brooks', 'level' => EducationLevel::Sd, 'grade' => 'Kelas 1', 'school' => 'SDN 03 Pondok Labu', 'mode' => LearningMode::Offline, 'subj' => 'Calistung'],
            ]],
            ['parent' => 'Mr. Jonathan Price', 'phone' => '081311110018', 'active' => true, 'children' => [
                ['name' => 'Dylan Price', 'level' => EducationLevel::Smp, 'grade' => 'Kelas 9', 'school' => 'SMPN 68 Jakarta', 'mode' => LearningMode::Offline, 'subj' => 'Persiapan Ujian SMP'],
            ]],
        ];

        $dayOffset = 1;

        foreach ($families as $idx => $fam) {
            $num = $idx + 1;
            $studentsInput = collect($fam['children'])->map(fn ($c) => [
                'name' => $c['name'],
                'education_level' => $c['level']->value,
                'grade' => $c['grade'],
                'school_name' => $c['school'],
                'learning_mode' => $c['mode']->value,
                'subject_summary' => $c['subj'],
            ])->all();

            $res = $onboarding->createOrLinkParentWithStudents(
                tutor: $tutor,
                parentData: [
                    'name' => $fam['parent'],
                    'email' => "wali.bulk{$num}@sibel.test",
                    'phone' => $fam['phone'],
                    'address' => "Jl. Kemang Blok {$num}, Jakarta Selatan",
                    'relationship' => str_starts_with($fam['parent'], 'Mrs.') ? 'Ibu' : 'Ayah',
                ],
                studentsData: $studentsInput,
            );

            $parent = $res['parent'];
            if ($fam['active']) {
                $parent->forceFill([
                    'password' => 'password',
                    'status' => AccountStatus::Active,
                    'activated_at' => now()->subDays(rand(5, 60)),
                    'email_verified_at' => now()->subDays(rand(5, 60)),
                ])->save();
            }

            foreach ($res['students'] as $student) {
                $pkg = $packages->firstWhere('education_level', $student->education_level) ?? $packages->first();
                $subject = $subjects->random();

                if ($pkg) {
                    $sp = $quotaService->assignPackageToStudent($tutor, $student, $pkg, [
                        'starts_at' => today()->subDays(rand(1, 20))->toDateString(),
                    ]);

                    // Buat tagihan + sebagian lunas / sebagian belum lunas untuk uji pagination tagihan
                    $inv = $billingService->createInvoice($tutor, $student, [
                        'due_date' => today()->addDays(rand(3, 14))->toDateString(),
                        'student_package_id' => $sp->id,
                        'issue_now' => true,
                    ], [[
                        'description' => $sp->package_name_snapshot,
                        'quantity' => 1,
                        'unit_price' => max(100000, $sp->price_snapshot),
                    ]]);

                    if ($num % 3 !== 0) {
                        $billingService->recordPayment($tutor, $inv, [
                            'amount' => $num % 2 === 0 ? $inv->total_amount : (int) ($inv->total_amount / 2),
                            'payment_date' => today()->subDays(rand(0, 12))->toDateString(),
                            'method' => $num % 2 === 0 ? PaymentMethod::Transfer->value : PaymentMethod::Qris->value,
                        ]);
                    }
                }

                // 1 sesi selesai per siswa di tanggal berbeda (aman dari bentrok)
                $sesDate = today()->subDays(12 + $dayOffset)->toDateString();
                $dayOffset++;

                $ses = $sessionService->createSession($tutor, $student, [
                    'session_date' => $sesDate,
                    'started_at' => '14:00',
                    'ended_at' => '15:30',
                    'learning_mode' => LearningMode::Offline->value,
                    'subject_id' => $subject?->id,
                    'topic' => "Materi Latihan {$student->grade}",
                ]);
                $sessionService->completeSession($tutor, $ses, [
                    'attendance_status' => AttendanceStatus::Present->value,
                    'topic' => "Materi Latihan {$student->grade}",
                    'summary' => "{$student->name} mengikuti sesi dengan fokus dan aktif bertanya.",
                ]);

                // Materi, tugas, & nilai
                LearningMaterial::create([
                    'tutor_id' => $tutor->id,
                    'student_id' => $student->id,
                    'subject_id' => $subject?->id,
                    'title' => "Modul {$subject?->name} — {$student->name}",
                    'description' => "Ringkasan konsep inti untuk {$student->education_level->label()} {$student->grade}.",
                ]);

                Assignment::create([
                    'tutor_id' => $tutor->id,
                    'student_id' => $student->id,
                    'subject_id' => $subject?->id,
                    'title' => "Latihan Mandiri {$subject?->name}",
                    'instructions' => 'Kerjakan 5 soal latihan yang telah dibahas bersama.',
                    'due_date' => today()->addDays(rand(2, 7)),
                ]);

                Assessment::create([
                    'tutor_id' => $tutor->id,
                    'student_id' => $student->id,
                    'subject_id' => $subject?->id,
                    'title' => "Kuis {$subject?->name}",
                    'category' => AssessmentCategory::Quiz,
                    'assessed_at' => today()->subDays(rand(1, 15)),
                    'score' => rand(75, 96),
                    'max_score' => 100,
                ]);
            }
        }

        // Tambah 12 catatan pengeluaran bulan ini agar pagination pengeluaran di /tutor/keuangan juga teruji
        $expenseItems = [
            ['Transportasi ke Kemang', ExpenseCategory::Transport, 45000],
            ['Fotokopi modul SMP', ExpenseCategory::Materials, 38000],
            ['Parkir & bensin mengajar', ExpenseCategory::Transport, 65000],
            ['Spidol whiteboard & penghapus', ExpenseCategory::Equipment, 52000],
            ['Cetak soal latihan SD', ExpenseCategory::Materials, 29000],
            ['Kuota internet cadangan', ExpenseCategory::InternetSoftware, 85000],
            ['Transportasi ke Kebayoran', ExpenseCategory::Transport, 50000],
            ['Buku referensi soal UTBK', ExpenseCategory::Materials, 120000],
            ['Kertas HVS A4 1 rim', ExpenseCategory::Equipment, 58000],
            ['Transportasi ke Cilandak', ExpenseCategory::Transport, 40000],
            ['Tinta printer hitam', ExpenseCategory::Equipment, 95000],
            ['Langganan penyimpanan cloud', ExpenseCategory::InternetSoftware, 35000],
        ];

        foreach ($expenseItems as $i => [$desc, $cat, $amt]) {
            Expense::create([
                'tutor_id' => $tutor->id,
                'expense_date' => today()->subDays($i % 6),
                'category' => $cat,
                'description' => $desc,
                'amount' => $amt,
                'payment_method' => PaymentMethod::Cash,
            ]);
        }
    }
}
