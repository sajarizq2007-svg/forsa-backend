<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Opportunity;
use App\Models\Category;
use App\Models\User;
use Carbon\Carbon;

class OpportunitySeeder extends Seeder
{
    public function run(): void
    {
        // جلب مقدمي الفرص أو أول مستخدم متاح لتفادي أخطاء الـ Foreign Key
        $provider1 = User::where('email', 'provider1@forsa.com')->first() ?? User::first();
        $provider2 = User::where('email', 'provider2@forsa.com')->first() ?? $provider1;

        if (!$provider1) {
            $this->command->error('لا يوجد مستخدمون في قاعدة البيانات لربط الفرص بهم!');
            return;
        }

        $categories = Category::pluck('id', 'slug');

        $opportunities = [
            [
                'title' => 'مطور واجهات أمامية (Vue.js & Tailwind)',
                'category_id' => $categories['jobs'] ?? 1,
                'provider_id' => $provider1->id,
                'organization_name' => 'شركة تك المستقبل',
                'description' => 'فرصة عمل لتطوير واجهات منصات حديثة ومتجاوبة تدعم اللغة العربية RTL باستخدام Vue.js و Tailwind CSS.',
                'location' => 'عن بُعد',
                'is_remote' => true,
                'education_level' => 'بكالوريوس',
                'field' => 'تكنولوجيا المعلومات',
                'min_experience_years' => 1,
                'required_skills' => ['Vue.js', 'Tailwind CSS', 'HTML5', 'JavaScript'],
                'interests' => ['تطوير الويب'],
                'publish_date' => Carbon::now()->subDays(2),
                'deadline' => Carbon::now()->addDays(20),
                'apply_url' => 'https://example.com/apply/frontend-vue',
                'status' => 'approved',
            ],
            [
                'title' => 'تدريب عملي في تطوير تطبيقات الويب (Full Stack)',
                'category_id' => $categories['internships'] ?? 1,
                'provider_id' => $provider1->id,
                'organization_name' => 'شركة تك المستقبل',
                'description' => 'برنامج تدريب عملي مدفوع لمدة 3 أشهر لحديثي التخرج في تطوير الويب باستخدام Laravel و Vue.js.',
                'location' => 'عن بُعد',
                'is_remote' => true,
                'education_level' => 'بكالوريوس',
                'field' => 'هندسة البرمجيات',
                'min_experience_years' => 0,
                'required_skills' => ['HTML5', 'Laravel', 'Vue.js', 'Git'],
                'interests' => ['التدريبات العملية', 'تطوير الويب'],
                'publish_date' => Carbon::now()->subDays(3),
                'deadline' => Carbon::now()->addDays(12),
                'apply_url' => 'https://example.com/apply/internship-fullstack',
                'status' => 'approved',
            ],
            [
                'title' => 'منحة دراسية لدرجة الماجستير في الذكاء الاصطناعي',
                'category_id' => $categories['scholarships'] ?? 1,
                'provider_id' => $provider2->id,
                'organization_name' => 'مؤسسة رواد للتدريب والمنح',
                'description' => 'منحة ممولة بالكامل لدراسة الماجستير في تخصصات الذكاء الاصطناعي وتحليل البيانات.',
                'location' => 'دولي / أونلاين',
                'is_remote' => true,
                'education_level' => 'بكالوريوس',
                'field' => 'علوم الحاسوب',
                'min_experience_years' => 1,
                'required_skills' => ['Python', 'Machine Learning', 'Data Analysis'],
                'interests' => ['المنح الدراسية', 'الذكاء الاصطناعي'],
                'publish_date' => Carbon::now()->subDays(4),
                'deadline' => Carbon::now()->addDays(35),
                'apply_url' => 'https://example.com/apply/ai-scholarship',
                'status' => 'approved',
            ],
            [
                'title' => 'هاكاثون الابتكار الرقمي 2026',
                'category_id' => $categories['competitions-hackathons'] ?? 1,
                'provider_id' => $provider1->id,
                'organization_name' => 'شركة تك المستقبل',
                'description' => 'مسابقة تقنية لمدة 48 ساعة لبناء حلول ذكية تخدم المجتمع والشباب الباحثين عن عمل.',
                'location' => 'رام الله',
                'is_remote' => false,
                'education_level' => 'لا يشترط',
                'field' => 'تقنية وابتكار',
                'min_experience_years' => 0,
                'required_skills' => ['UI/UX', 'Vue.js', 'Python'],
                'interests' => ['المسابقات والهاكاثونات'],
                'publish_date' => Carbon::now()->subDay(),
                'deadline' => Carbon::now()->addDays(10),
                'apply_url' => 'https://example.com/apply/hackathon',
                'status' => 'approved',
            ],
            [
                'title' => 'برنامج تدريبي مكثف في تحليل البيانات و SQL',
                'category_id' => $categories['training-programs'] ?? 1,
                'provider_id' => $provider2->id,
                'organization_name' => 'مؤسسة رواد للتدريب والمنح',
                'description' => 'برنامج تدريبي مكثف لمدة 6 أسابيع لتأهيل المشاركين لسوق العمل في تحليل البيانات.',
                'location' => 'عن بُعد',
                'is_remote' => true,
                'education_level' => 'دبلوم',
                'field' => 'علم البيانات',
                'min_experience_years' => 0,
                'required_skills' => ['SQL', 'Python', 'Excel'],
                'interests' => ['البرامج التدريبية'],
                'publish_date' => Carbon::now()->subDays(2),
                'deadline' => Carbon::now()->addDays(15),
                'apply_url' => 'https://example.com/apply/data-training',
                'status' => 'approved',
            ],
            [
                'title' => 'دورة تدريبية في تصميم واجهات وتجربة المستخدم UI/UX',
                'category_id' => $categories['courses'] ?? 1,
                'provider_id' => $provider2->id,
                'organization_name' => 'مؤسسة رواد للتدريب والمنح',
                'description' => 'دورة مجانية بشهادة معتمدة لتعلم مبادئ تصميم الواجهات الحديثة باستخدام أداة Figma.',
                'location' => 'عن بُعد',
                'is_remote' => true,
                'education_level' => 'لا يشترط',
                'field' => 'تصميم رقمي',
                'min_experience_years' => 0,
                'required_skills' => ['Figma', 'Design Thinking'],
                'interests' => ['الدورات التعليمية'],
                'publish_date' => Carbon::now()->subDays(5),
                'deadline' => Carbon::now()->addDays(30),
                'apply_url' => 'https://example.com/apply/uiux-course',
                'status' => 'approved',
            ]
        ];

        foreach ($opportunities as $opp) {
            Opportunity::create($opp);
        }
    }
}