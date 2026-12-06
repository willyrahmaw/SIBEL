<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tutor_profiles', function (Blueprint $table) {
            $table->string('bank_name', 80)->nullable()->after('default_hourly_rate');
            $table->string('bank_account_number', 60)->nullable()->after('bank_name');
            $table->string('bank_account_holder', 120)->nullable()->after('bank_account_number');
            $table->string('ewallet_info', 180)->nullable()->after('bank_account_holder');
            $table->string('qris_image_path', 255)->nullable()->after('ewallet_info');
            $table->text('payment_instructions')->nullable()->after('qris_image_path');
        });
    }

    public function down(): void
    {
        Schema::table('tutor_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'bank_name',
                'bank_account_number',
                'bank_account_holder',
                'ewallet_info',
                'qris_image_path',
                'payment_instructions',
            ]);
        });
    }
};
