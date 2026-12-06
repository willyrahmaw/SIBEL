<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tutor_subject', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->string('education_level', 10);
            $table->unsignedBigInteger('hourly_rate')->default(0);
            $table->string('notes', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tutor_id', 'subject_id', 'education_level']);
        });

        Schema::create('tutoring_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->string('name', 120);
            $table->string('education_level', 10)->nullable();
            $table->string('learning_mode', 20)->default('offline');
            $table->string('billing_type', 20)->default('package_quota');
            $table->unsignedInteger('session_count')->nullable();
            $table->unsignedInteger('duration_minutes')->default(90);
            $table->unsignedBigInteger('price');
            $table->unsignedInteger('validity_days')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('student_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('tutoring_package_id')->nullable()->constrained('tutoring_packages')->nullOnDelete();
            $table->string('package_name_snapshot', 120);
            $table->string('billing_type', 20);
            $table->unsignedBigInteger('price_snapshot');
            $table->unsignedInteger('session_count_snapshot')->default(0);
            $table->unsignedInteger('duration_minutes_snapshot')->default(90);
            $table->integer('remaining_sessions')->default(0);
            $table->string('status', 20)->default('active')->index();
            $table->date('starts_at');
            $table->date('expires_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tutor_id', 'student_id', 'status']);
        });

        Schema::create('session_quota_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_package_id')->constrained('student_packages')->cascadeOnDelete();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('entry_type', 30);
            $table->integer('delta');
            $table->integer('balance_after');
            $table->string('reference_type', 60)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('idempotency_key', 120)->nullable()->unique();
            $table->string('reason', 255)->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['student_package_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_quota_ledger');
        Schema::dropIfExists('student_packages');
        Schema::dropIfExists('tutoring_packages');
        Schema::dropIfExists('tutor_subject');
        Schema::dropIfExists('subjects');
    }
};
