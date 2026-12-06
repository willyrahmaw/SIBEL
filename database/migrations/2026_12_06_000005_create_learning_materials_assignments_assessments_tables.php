<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('learning_session_id')->nullable()->constrained('learning_sessions')->nullOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('external_url', 500)->nullable();
            $table->string('file_path', 255)->nullable();
            $table->string('file_name', 255)->nullable();
            $table->string('file_mime', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamps();

            $table->index(['tutor_id', 'student_id']);
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('learning_session_id')->nullable()->constrained('learning_sessions')->nullOnDelete();
            $table->string('title', 180);
            $table->text('instructions');
            $table->date('due_date')->nullable()->index();
            $table->string('status', 20)->default('assigned')->index();
            $table->string('file_path', 255)->nullable();
            $table->string('file_name', 255)->nullable();
            $table->decimal('score', 6, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->timestamps();

            $table->index(['tutor_id', 'student_id', 'status']);
        });

        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->string('title', 180);
            $table->string('category', 20)->default('quiz');
            $table->date('assessed_at')->index();
            $table->decimal('score', 6, 2);
            $table->decimal('max_score', 6, 2)->default(100);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'assessed_at']);
        });

        Schema::create('student_progress_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('title', 180);
            $table->date('period_start');
            $table->date('period_end');
            $table->text('summary');
            $table->text('strengths')->nullable();
            $table->text('areas_for_improvement')->nullable();
            $table->text('recommendations')->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();

            $table->index(['student_id', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_progress_reports');
        Schema::dropIfExists('assessments');
        Schema::dropIfExists('assignments');
        Schema::dropIfExists('learning_materials');
    }
};
