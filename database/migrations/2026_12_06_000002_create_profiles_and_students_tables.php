<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutor_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->text('bio')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('address', 255)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('learning_mode', 20)->default('hybrid');
            $table->json('education_levels')->nullable();
            $table->unsignedBigInteger('default_hourly_rate')->default(0);
            $table->timestamps();
        });

        Schema::create('parent_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('address', 255)->nullable();
            $table->string('occupation', 120)->nullable();
            $table->string('emergency_contact', 60)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->date('birth_date')->nullable();
            $table->string('education_level', 10)->index();
            $table->string('grade', 30);
            $table->string('school_name', 150)->nullable();
            $table->text('learning_needs')->nullable();
            $table->timestamps();
        });

        Schema::create('parent_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('relationship', 40)->default('Wali Murid');
            $table->boolean('is_primary')->default(true);
            $table->timestamps();

            $table->unique(['parent_id', 'student_id']);
        });

        Schema::create('student_tutor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('active')->index();
            $table->string('learning_mode', 20)->default('offline');
            $table->string('subject_summary', 255)->nullable();
            $table->text('notes')->nullable();
            $table->date('started_at')->nullable();
            $table->date('ended_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'tutor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_tutor');
        Schema::dropIfExists('parent_student');
        Schema::dropIfExists('students');
        Schema::dropIfExists('parent_profiles');
        Schema::dropIfExists('tutor_profiles');
    }
};
