<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. المدير الأعلى (Super Administrator)
        User::updateOrCreate(
            ['email' => 'superadmin@forsa.com'],
            [
                'name' => 'المدير الأعلى للنظام',
                'password' => Hash::make('password123'),
                'role' => 'super_admin',
            ]
        );

        // 2. مدير النظام (Administrator)
        User::updateOrCreate(
            ['email' => 'admin@forsa.com'],
            [
                'name' => 'أحمد الإداري',
                'password' => Hash::make('password123'),
                'role' => 'admin',
            ]
        );

        // 3. مقدمو الفرص (Opportunity Providers)
        User::updateOrCreate(
            ['email' => 'provider1@forsa.com'],
            [
                'name' => 'شركة تك المستقبل',
                'password' => Hash::make('password123'),
                'role' => 'provider',
                'location' => 'غزة / عن بُعد',
            ]
        );

        User::updateOrCreate(
            ['email' => 'provider2@forsa.com'],
            [
                'name' => 'مؤسسة رواد للتدريب والمنح',
                'password' => Hash::make('password123'),
                'role' => 'provider',
                'location' => 'رام الله',
            ]
        );

        // 4. مستخدمون مسجلون (Registered Users) مع بيانات كاملة للمطابقة الذكية
        User::updateOrCreate(
            ['email' => 'user@forsa.com'],
            [
                'name' => 'سارة محمد',
                'password' => Hash::make('password123'),
                'role' => 'user',
                'qualification' => 'بكالوريوس',
                'specialization' => 'هندسة البرمجيات',
                'skills' => json_encode(['Vue.js', 'Tailwind CSS', 'HTML5', 'Laravel', 'Git']),
                'experience_years' => 1,
                'interests' => json_encode(['تطوير الويب', 'الذكاء الاصطناعي', 'التدريبات العملية']),
                'location' => 'عن بُعد',
            ]
        );

        User::updateOrCreate(
            ['email' => 'khaled@forsa.com'],
            [
                'name' => 'خالد يوسف',
                'password' => Hash::make('password123'),
                'role' => 'user',
                'qualification' => 'بكالوريوس',
                'specialization' => 'علم البيانات',
                'skills' => json_encode(['Python', 'SQL', 'Machine Learning', 'Data Analysis']),
                'experience_years' => 2,
                'interests' => json_encode(['المنح الدراسية', 'المسابقات والهاكاثونات']),
                'location' => 'القدس',
            ]
        );
    }
}