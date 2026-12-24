<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'الوظائف', 'slug' => 'jobs', 'description' => 'فرص عمل بدوام كامل وجزئي'],
            ['name' => 'المنح الدراسية', 'slug' => 'scholarships', 'description' => 'منح للبكالوريوس والماجستير'],
            ['name' => 'التدريبات العملية', 'slug' => 'internships', 'description' => 'تدريب عملي للطلاب والخريجين'],
            ['name' => 'البرامج التدريبية', 'slug' => 'training-programs', 'description' => 'برامج تطويرية وتأهيلية'],
            ['name' => 'الدورات التعليمية', 'slug' => 'courses', 'description' => 'دورات وكورسات معتمدة'],
            ['name' => 'المسابقات والهاكاثونات', 'slug' => 'competitions-hackathons', 'description' => 'تحديات تقنية وابتكارية'],
            ['name' => 'فرص التطوع', 'slug' => 'volunteering', 'description' => 'مبادرات تطوعية ومجتمعية'],
            ['name' => 'البرامج والمبادرات المهنية', 'slug' => 'professional-programs', 'description' => 'مبادرات لتطوير الخبرات القيادية'],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(['slug' => $cat['slug']], $cat);
        }
    }
}