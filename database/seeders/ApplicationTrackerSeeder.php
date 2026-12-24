<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Opportunity;
use App\Models\SavedOpportunity; // أو ApplicationTracker حسب اسم الموديل لديك

class ApplicationTrackerSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'user@forsa.com')->first();
        $approvedOpportunities = Opportunity::where('status', 'approved')->take(3)->get();

        $statuses = ['تم التقديم', 'قيد المراجعة', 'لم أتقدم'];

        foreach ($approvedOpportunities as $index => $opportunity) {
            SavedOpportunity::create([
                'user_id' => $user->id,
                'opportunity_id' => $opportunity->id,
                'application_status' => $statuses[$index] ?? 'لم أتقدم',
                'notes' => 'تم حفظ الفرصة للمتابعة قبل انتهاء الموعد.',
                'saved_at' => now()->subDays($index + 1),
            ]);
        }
    }
}
