<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\LearningMode;
use App\Enums\RelationStatus;
use App\Enums\UserRole;
use App\Models\ParentProfile;
use App\Models\Student;
use App\Models\StudentTutor;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ParentOnboardingService
{
    public function __construct(
        private readonly AccountActivationService $activationService,
    ) {}

    /**
     * Create a new parent account (or reuse an existing verified parent account without duplicating)
     * and attach one or more students to both the parent and the tutor.
     *
     * @param  array{name: string, email: string, phone?: ?string, address?: ?string, relationship?: ?string}  $parentData
     * @param  list<array{name: string, education_level: string, grade: string, school_name?: ?string, birth_date?: ?string, learning_needs?: ?string, learning_mode?: ?string, subject_summary?: ?string, notes?: ?string}>  $studentsData
     * @return array{parent: User, is_new_parent: bool, students: Collection<int, Student>}
     */
    public function createOrLinkParentWithStudents(User $tutor, array $parentData, array $studentsData): array
    {
        if (! $tutor->isTutor() || ! $tutor->isActive()) {
            throw new AuthorizationException('Hanya tutor aktif yang dapat mendaftarkan wali murid dan siswa.');
        }

        if (count($studentsData) === 0) {
            throw ValidationException::withMessages([
                'students' => 'Minimal satu data siswa harus ditambahkan.',
            ]);
        }

        $email = mb_strtolower(trim($parentData['email']));
        $phone = isset($parentData['phone']) && trim((string) $parentData['phone']) !== ''
            ? trim((string) $parentData['phone'])
            : null;

        return DB::transaction(function () use ($tutor, $parentData, $studentsData, $email, $phone): array {
            $existingByEmail = User::query()->where('email', $email)->first();

            if ($existingByEmail && ! $existingByEmail->isParent()) {
                throw ValidationException::withMessages([
                    'parent.email' => 'Email ini sudah terdaftar sebagai akun tutor dan tidak dapat digunakan untuk akun wali murid.',
                ]);
            }

            if (! $existingByEmail && $phone !== null) {
                $existingByPhone = User::query()->where('phone', $phone)->first();
                if ($existingByPhone) {
                    if (! $existingByPhone->isParent()) {
                        throw ValidationException::withMessages([
                            'parent.phone' => 'Nomor telepon ini sudah digunakan oleh akun lain.',
                        ]);
                    }

                    throw ValidationException::withMessages([
                        'parent.phone' => 'Nomor telepon ini sudah terdaftar pada akun wali murid lain. Gunakan email yang sesuai untuk menghubungkan akun yang sudah ada.',
                    ]);
                }
            }

            $isNewParent = $existingByEmail === null;

            if ($isNewParent) {
                $parent = User::create([
                    'name' => trim($parentData['name']),
                    'email' => $email,
                    'phone' => $phone,
                    'role' => UserRole::Parent,
                    'status' => AccountStatus::PendingActivation,
                    'created_by_user_id' => $tutor->id,
                    'password' => null,
                ]);

                ParentProfile::create([
                    'user_id' => $parent->id,
                    'address' => $parentData['address'] ?? null,
                ]);
            } else {
                $parent = $existingByEmail;
            }

            $relationship = trim((string) ($parentData['relationship'] ?? 'Wali Murid')) ?: 'Wali Murid';
            $createdStudents = collect();

            foreach ($studentsData as $studentInput) {
                $student = Student::create([
                    'name' => trim($studentInput['name']),
                    'birth_date' => ($studentInput['birth_date'] ?? null) ?: null,
                    'education_level' => $studentInput['education_level'],
                    'grade' => trim($studentInput['grade']),
                    'school_name' => ($studentInput['school_name'] ?? null) ?: null,
                    'learning_needs' => ($studentInput['learning_needs'] ?? null) ?: null,
                ]);

                $parent->children()->attach($student->id, [
                    'relationship' => $relationship,
                    'is_primary' => true,
                ]);

                StudentTutor::create([
                    'student_id' => $student->id,
                    'tutor_id' => $tutor->id,
                    'status' => RelationStatus::Active,
                    'learning_mode' => $studentInput['learning_mode'] ?? LearningMode::Offline->value,
                    'subject_summary' => ($studentInput['subject_summary'] ?? null) ?: null,
                    'notes' => ($studentInput['notes'] ?? null) ?: null,
                    'started_at' => today(),
                ]);

                $createdStudents->push($student);
            }

            if ($isNewParent) {
                $this->activationService->sendActivationNotification($parent, $tutor);
            }

            return [
                'parent' => $parent,
                'is_new_parent' => $isNewParent,
                'students' => $createdStudents,
            ];
        });
    }

    /**
     * Add a new student to an existing parent managed by the tutor.
     *
     * @param  array{name: string, education_level: string, grade: string, school_name?: ?string, birth_date?: ?string, learning_needs?: ?string, learning_mode?: ?string, subject_summary?: ?string, notes?: ?string, relationship?: ?string}  $studentData
     */
    public function addStudentForParent(User $tutor, User $parent, array $studentData): Student
    {
        if (! $tutor->canManageParent($parent)) {
            throw new AuthorizationException('Anda tidak memiliki izin untuk menambahkan anak pada akun wali murid ini.');
        }

        return DB::transaction(function () use ($tutor, $parent, $studentData): Student {
            $student = Student::create([
                'name' => trim($studentData['name']),
                'birth_date' => ($studentData['birth_date'] ?? null) ?: null,
                'education_level' => $studentData['education_level'],
                'grade' => trim($studentData['grade']),
                'school_name' => ($studentData['school_name'] ?? null) ?: null,
                'learning_needs' => ($studentData['learning_needs'] ?? null) ?: null,
            ]);

            $parent->children()->attach($student->id, [
                'relationship' => trim((string) ($studentData['relationship'] ?? 'Wali Murid')) ?: 'Wali Murid',
                'is_primary' => true,
            ]);

            StudentTutor::create([
                'student_id' => $student->id,
                'tutor_id' => $tutor->id,
                'status' => RelationStatus::Active,
                'learning_mode' => $studentData['learning_mode'] ?? LearningMode::Offline->value,
                'subject_summary' => ($studentData['subject_summary'] ?? null) ?: null,
                'notes' => ($studentData['notes'] ?? null) ?: null,
                'started_at' => today(),
            ]);

            return $student;
        });
    }

    /**
     * Connect an existing student (belonging to a verified parent) to an additional tutor.
     *
     * @param  array{learning_mode?: ?string, subject_summary?: ?string, notes?: ?string}  $relationData
     */
    public function linkExistingStudentToTutor(User $tutor, Student $student, array $relationData = []): StudentTutor
    {
        if (! $tutor->isTutor() || ! $tutor->isActive()) {
            throw new AuthorizationException('Hanya tutor aktif yang dapat terhubung dengan siswa.');
        }

        return StudentTutor::updateOrCreate(
            [
                'student_id' => $student->id,
                'tutor_id' => $tutor->id,
            ],
            [
                'status' => RelationStatus::Active,
                'learning_mode' => $relationData['learning_mode'] ?? LearningMode::Offline->value,
                'subject_summary' => $relationData['subject_summary'] ?? null,
                'notes' => $relationData['notes'] ?? null,
                'started_at' => today(),
                'ended_at' => null,
            ]
        );
    }

    public function resendActivation(User $tutor, User $parent): void
    {
        if (! $tutor->canManageParent($parent)) {
            throw new AuthorizationException('Anda tidak memiliki izin untuk mengirim ulang aktivasi akun ini.');
        }

        if (! $parent->isPendingActivation()) {
            throw ValidationException::withMessages([
                'parent' => 'Akun wali murid ini sudah aktif atau tidak dalam status menunggu aktivasi.',
            ]);
        }

        $this->activationService->sendActivationNotification($parent, $tutor);
    }

    public function updateRelationStatus(User $tutor, Student $student, RelationStatus $status): StudentTutor
    {
        $relation = StudentTutor::query()
            ->where('student_id', $student->id)
            ->where('tutor_id', $tutor->id)
            ->first();

        if (! $relation) {
            throw new AuthorizationException('Anda tidak memiliki relasi mengajar dengan siswa ini.');
        }

        $relation->forceFill([
            'status' => $status,
            'ended_at' => $status === RelationStatus::Ended ? today() : null,
        ])->save();

        return $relation->fresh();
    }
}
