<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('parent')->after('email')->index();
            $table->string('phone', 30)->nullable()->unique()->after('role');
            $table->string('status', 30)->default('active')->after('phone')->index();
            $table->timestamp('activated_at')->nullable()->after('email_verified_at');
            $table->foreignId('created_by_user_id')
                ->nullable()
                ->after('status')
                ->constrained('users')
                ->nullOnDelete();
            $table->string('password')->nullable()->change();
        });

        Schema::create('account_activation_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamp('used_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_activation_tokens');

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by_user_id');
            $table->dropColumn(['role', 'phone', 'status', 'activated_at']);
            $table->string('password')->nullable(false)->change();
        });
    }
};
