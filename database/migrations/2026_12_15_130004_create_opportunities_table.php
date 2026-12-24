<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opportunities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            
            $table->string('title'); // عنوان الفرصة
            $table->text('description'); // وصف الفرصة
            $table->string('organization_name'); // اسم الجهة
            $table->string('location'); // الموقع (مثلاً: فلسطين، عن بعد، بريطانيا...)
            $table->boolean('is_remote')->default(false);
            
            // شروط ومؤهلات المطابقة (SRS 13)
            $table->string('education_level'); // المؤهل المطلوب
            $table->string('field')->nullable(); // التخصص المطلوب
            $table->unsignedInteger('min_experience_years')->default(0);
            $table->json('required_skills'); // المهارات المطلوبة للمطابقة
            $table->json('interests')->nullable(); // مجالات الاهتمام
            
            // المواعيد وروابط التقديم
            $table->date('publish_date')->nullable();
            $table->date('deadline'); // آخر موعد للتقديم
            $table->string('apply_url'); // رابط التقديم الخارجي
            
            // حالة الفرصة (البند 11 - BR-04 و BR-11)
            $table->enum('status', ['pending', 'approved', 'rejected', 'closed'])->default('pending');
            $table->text('rejection_reason')->nullable(); // في حال الرفض من الإدارة
            
            $table->unsignedBigInteger('views_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opportunities');
    }
};