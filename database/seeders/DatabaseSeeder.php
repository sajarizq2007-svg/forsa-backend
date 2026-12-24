<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Category;
use App\Models\Opportunity;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. المستخدمين
        $superAdmin = User::updateOrCreate(
            ['email' => 'superadmin@forsa.com'],
            ['name' => 'المدير الأعلى', 'password' => Hash::make('password123'), 'role' => 'super_admin']
        );

        $admin = User::updateOrCreate(
            ['email' => 'admin@forsa.com'],
            ['name' => 'أحمد الإداري', 'password' => Hash::make('password123'), 'role' => 'admin']
        );

        $provider = User::updateOrCreate(
            ['email' => 'provider1@forsa.com'],
            ['name' => 'شركة تك المستقبل', 'password' => Hash::make('password123'), 'role' => 'provider', 'location' => 'رام الله']
        );

        $user = User::updateOrCreate(
            ['email' => 'user@forsa.com'],
            [
                'name' => 'سارة محمد',
                'password' => Hash::make('password123'),
                'role' => 'user',
                'education_level' => 'بكالوريوس',
                'major' => 'تكنولوجيا المعلومات',
                'experience_years' => 1,
                'skills' => ['Vue.js', 'Tailwind CSS', 'JavaScript', 'HTML5'],
                'interests' => ['تطوير الويب'],
                'location' => 'عن بُعد'
            ]
        );

        // 2. التصنيفات
        $cats = [
            ['name' => 'الوظائف', 'slug' => 'jobs'],
            ['name' => 'المنح الدراسية', 'slug' => 'scholarships'],
            ['name' => 'التدريبات العملية', 'slug' => 'internships'],
            ['name' => 'البرامج التدريبية', 'slug' => 'training-programs'],
            ['name' => 'الدورات التعليمية', 'slug' => 'courses'],
            ['name' => 'المسابقات والهاكاثونات', 'slug' => 'competitions-hackathons'],
        ];

        $categoryMap = [];
        foreach ($cats as $c) {
            $cat = Category::updateOrCreate(['slug' => $c['slug']], ['name' => $c['name']]);
            $categoryMap[$c['slug']] = $cat->id;
        }

        // 3. الفرص (مضمونة ومطابقة لقاعدة البيانات)
        Opportunity::truncate();

        Opportunity::create([
            'provider_id' => $provider->id,
            'category_id' => $categoryMap['jobs'],
            'title' => 'مطور واجهات أمامية Vue.js & Tailwind',
            'organization_name' => 'شركة تك المستقبل',
            'description' => 'مطلوب مطور واجهات أمامية للعمل على منصات حديثة تدعم اللغة العربية. العمل متاح عن بعد.',
            'location' => 'عن بُعد',
            'is_remote' => true,
            'education_level' => 'بكالوريوس',
            'field' => 'تكنولوجيا المعلومات',
            'min_experience_years' => 1,
            'required_skills' => ['Vue.js', 'Tailwind CSS', 'JavaScript'],
            'publish_date' => Carbon::now()->subDays(2),
            'deadline' => Carbon::now()->addDays(30),
            'apply_url' => 'https://example.com',
            'status' => 'approved',
        ]);

        Opportunity::create([
            'provider_id' => $provider->id,
            'category_id' => $categoryMap['internships'],
            'title' => 'تدريب عملي Full-Stack Web Developer',
            'organization_name' => 'أكاديمية مسار',
            'description' => 'تدريب مدفوع لمدة 3 شهور للخريجين الجدد في تطوير تطبيقات الويب باستخدام Laravel و Vue.js.',
            'location' => 'رام الله',
            'is_remote' => false,
            'education_level' => 'دبلوم',
            'field' => 'علوم الحاسوب',
            'min_experience_years' => 0,
            'required_skills' => ['HTML5', 'Laravel', 'Vue.js'],
            'publish_date' => Carbon::now()->subDay(),
            'deadline' => Carbon::now()->addDays(20),
            'apply_url' => 'https://example.com',
            'status' => 'approved',
        ]);

        Opportunity::create([
            'provider_id' => $admin->id,
            'category_id' => $categoryMap['scholarships'],
            'title' => 'منحة التميز لدراسة الماجستير في الذكاء الاصطناعي',
            'organization_name' => 'مؤسسة رواد التعليم',
            'description' => 'منحة دراسية ممولة بالكامل لدرجة الماجستير للطلبة المتفوقين في مجالات الحاسوب والذكاء الاصطناعي.',
            'location' => 'أونلاين / دولي',
            'is_remote' => true,
            'education_level' => 'بكالوريوس',
            'field' => 'الذكاء الاصطناعي',
            'min_experience_years' => 0,
            'required_skills' => ['Python', 'Machine Learning'],
            'publish_date' => Carbon::now()->subDays(3),
            'deadline' => Carbon::now()->addDays(40),
            'apply_url' => 'https://example.com',
            'status' => 'approved',
        ]);

        Opportunity::create([
            'provider_id' => $admin->id,
            'category_id' => $categoryMap['competitions-hackathons'],
            'title' => 'هاكاثون فلسطين للابتكار الرقمي 2026',
            'organization_name' => 'حاضنة الأعمال التقنية',
            'description' => 'تحدي تقني لمدة 3 أيام لبناء حلول تقنية ذكية. جوائز نقدية وتمويل للمشاريع الفائزة.',
            'location' => 'نابلس',
            'is_remote' => false,
            'education_level' => 'لا يشترط',
            'field' => 'ابتكار',
            'min_experience_years' => 0,
            'required_skills' => ['UI/UX', 'Vue.js', 'Python'],
            'publish_date' => Carbon::now()->subDays(1),
            'deadline' => Carbon::now()->addDays(15),
            'apply_url' => 'https://example.com',
            'status' => 'approved',
        ]);
    }
}