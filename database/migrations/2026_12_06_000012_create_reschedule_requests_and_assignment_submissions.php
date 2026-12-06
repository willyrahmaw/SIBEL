<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_reschedule_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_session_id')->constrained('learning_sessions')->cascadeOnDelete();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('request_type', 20)->default('reschedule'); // reschedule | excuse
            $table->date('proposed_date')->nullable();
            $table->time('proposed_start_time')->nullable();
            $table->time('proposed_end_time')->nullable();
            $table->text('reason');
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->text('tutor_response_notes')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['tutor_id', 'status']);
            $table->index(['parent_id', 'status']);
            $table->index(['learning_session_id', 'status']);
        });

        Schema::table('assignments', function (Blueprint $table): void {
            $table->string('submission_file_path')->nullable()->after('file_name');
            $table->string('submission_file_name')->nullable()->after('submission_file_path');
            $table->text('submission_notes')->nullable()->after('submission_file_name');
            $table->timestamp('submitted_at')->nullable()->after('submission_notes');
            $table->foreignId('submitted_by_user_id')->nullable()->after('submitted_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('submitted_by_user_id');
            $table->dropColumn([
                'submission_file_path',
                'submission_file_name',
                'submission_notes',
                'submitted_at',
            ]);
        });

        Schema::dropIfExists('session_reschedule_requests');
    }
};
