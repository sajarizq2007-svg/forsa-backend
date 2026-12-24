<?php

namespace App\Services;

use App\Models\Opportunity;
use App\Models\User;

class SmartMatchingService
{
    public function calculateMatch(Opportunity $opportunity, ?User $user): array
    {
        if (!$user) {
            return [
                'score' => 0,
                'reasons' => ['قم بتسجيل الدخول لمعرفة نسبة توافقك مع هذه الفرصة.'],
                'missing_skills' => $opportunity->required_skills ?? [],
            ];
        }

        $userSkills = array_map('mb_strtolower', (array) ($user->skills ?? []));
        $reqSkills = array_map('mb_strtolower', (array) ($opportunity->required_skills ?? []));

        $matchedSkills = array_intersect($userSkills, $reqSkills);
        $missingSkills = array_diff($reqSkills, $userSkills);

        $skillsScore = 0;
        if (count($reqSkills) > 0) {
            $skillsScore = (count($matchedSkills) / count($reqSkills)) * 60;
        } else {
            $skillsScore = 60;
        }

        $expScore = 0;
        if (($user->experience_years ?? 0) >= ($opportunity->min_experience_years ?? 0)) {
            $expScore = 20;
        }

        $eduScore = 0;
        if ($user->education_level === $opportunity->education_level || $opportunity->education_level === 'لا يشترط') {
            $eduScore = 20;
        }

        $finalScore = min(100, (int) round($skillsScore + $expScore + $eduScore));

        return [
            'score' => $finalScore,
            'matched_skills' => array_values($matchedSkills),
            'missing_skills' => array_values($missingSkills),
            'reasons' => [
                'المهارات المتطابقة: ' . count($matchedSkills) . ' من ' . count($reqSkills),
                'الخبرة: ' . ($expScore > 0 ? 'مستوفية للحد الأدنى' : 'أقل من المطلوب'),
            ],
        ];
    }
}