<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opportunity_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('opportunity_id')->constrained()->cascadeOnDelete();

            // بيانات نموذج التقديم (Form)
            $table->string('full_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->unsignedInteger('experience_years')->default(0);
            $table->text('cover_letter')->nullable();
            $table->string('portfolio_url')->nullable();
            $table->string('cv_path')->nullable();

            // الحالات اليدوية للتقديم المنصوص عليها في البند FR-41
            $table->enum('status', [
                'not_applied',   // لم أتقدم
                'applied',       // تم التقديم
                'under_review',  // قيد المراجعة
                'accepted',      // مقبول
                'rejected'       // مرفوض
            ])->default('applied');

            $table->text('notes')->nullable();
            $table->timestamp('status_updated_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'opportunity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opportunity_applications');
    }
};