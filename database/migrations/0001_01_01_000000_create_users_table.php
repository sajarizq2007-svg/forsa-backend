<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. إنشاء جدول المستخدمين مع حقول منصة فرصة
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');

            // حقول منصة فرصة (وفق SRS)
            $table->enum('role', ['user', 'provider', 'admin', 'super_admin'])->default('user');
            $table->string('phone')->nullable();
            $table->string('education_level')->nullable(); // المؤهل
            $table->string('major')->nullable();           // التخصص
            $table->unsignedInteger('experience_years')->default(0);
            $table->string('location')->nullable();
            $table->json('skills')->nullable();            // المهارات
            $table->json('interests')->nullable();         // الاهتمامات
            
            // بيانات الجهات ومقدمي الفرص
            $table->string('company_name')->nullable();
            $table->text('bio')->nullable();

            $table->rememberToken();
            $table->timestamps();
        });

        // 2. الجداول الافتراضية للارافيل
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};