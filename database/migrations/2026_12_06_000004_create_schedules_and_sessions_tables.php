<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('student_package_id')->nullable()->constrained('student_packages')->nullOnDelete();
            $table->string('title', 150);
            $table->string('schedule_type', 20)->default('one_time');
            $table->string('learning_mode', 20)->default('offline');
            $table->string('location_or_link', 255)->nullable();
            $table->unsignedTinyInteger('day_of_week')->index(); // 1=Senin .. 7=Minggu
            $table->date('scheduled_date')->nullable();
            $table->date('effective_from')->index();
            $table->date('effective_until')->index();
            $table->time('start_time');
            $table->time('end_time');
            $table->string('status', 20)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tutor_id', 'status', 'day_of_week']);
            $table->index(['student_id', 'status', 'day_of_week']);
        });

        Schema::create('schedule_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('schedules')->cascadeOnDelete();
            $table->date('exception_date');
            $table->string('action', 20)->default('cancelled'); // cancelled | rescheduled
            $table->date('new_date')->nullable();
            $table->time('new_start_time')->nullable();
            $table->time('new_end_time')->nullable();
            $table->string('reason', 255)->nullable();
            $table->timestamps();

            $table->unique(['schedule_id', 'exception_date']);
        });

        Schema::create('learning_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('schedule_id')->nullable()->constrained('schedules')->nullOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('student_package_id')->nullable()->constrained('student_packages')->nullOnDelete();
            $table->date('session_date')->index();
            $table->time('started_at');
            $table->time('ended_at');
            $table->unsignedInteger('duration_minutes')->default(90);
            $table->string('learning_mode', 20)->default('offline');
            $table->string('location_or_link', 255)->nullable();
            $table->string('status', 20)->default('scheduled')->index();
            $table->string('topic', 200)->nullable();
            $table->text('summary')->nullable();
            $table->text('homework_notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('quota_deducted_at')->nullable();
            $table->timestamps();

            $table->index(['tutor_id', 'session_date']);
            $table->index(['student_id', 'session_date']);
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_session_id')->unique()->constrained('learning_sessions')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('notes', 255)->nullable();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('learning_sessions');
        Schema::dropIfExists('schedule_exceptions');
        Schema::dropIfExists('schedules');
    }
};
