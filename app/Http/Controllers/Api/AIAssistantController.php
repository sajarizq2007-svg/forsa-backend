<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Opportunity;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AIAssistantController extends Controller
{
    public function chat(Request $request)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:1500',
            'opportunity_id' => 'nullable|exists:opportunities,id',
            'history' => 'nullable|array|max:10',
            'history.*.role' => 'required_with:history|in:user,assistant',
            'history.*.content' => 'required_with:history|string|max:1500',
        ]);

        // التعامل الآمن مع المستخدم (سواء كان مسجلاً أو زائراً)
        /** @var User|null $user */
        $user = $request->user();
        $userName = $user ? $user->name : 'زائر فُرصة';

        $opportunity = null;
        $match = null;

        // 1. جلب بيانات الفرصة المحددة إن وُجدت وحساب التوافق
        if (!empty($validated['opportunity_id'])) {
            $opportunity = Opportunity::with('category')->find($validated['opportunity_id']);
            if ($opportunity) {
                $match = $this->calculateMatch($opportunity, $user);
            }
        }

        // 2. جلب أعلى الفرص المتاحة
        $topOpportunities = Opportunity::approved()
            ->with('category')
            ->latest()
            ->take(6)
            ->get()
            ->map(function ($opp) use ($user) {
                $m = $this->calculateMatch($opp, $user);
                $opp->match_score = $m['score'];
                $opp->missing_skills = $m['missing_skills'];
                return $opp;
            })
            ->sortByDesc('match_score')
            ->values();

        // 3. تجهيز بيانات سياق المستخدم
        $userContext = json_encode([
            'name' => $userName,
            'is_logged_in' => (bool) $user,
            'education_level' => $user?->education_level ?? 'غير محدد',
            'major' => $user?->major ?? 'غير محدد',
            'experience_years' => $user?->experience_years ?? 0,
            'location' => $user?->location ?? 'غير محدد',
            'skills' => is_array($user?->skills) ? $user->skills : [],
            'interests' => is_array($user?->interests) ? $user->interests : [],
        ], JSON_UNESCAPED_UNICODE);

        // 4. ملخص الفرص
        $oppsSummary = $topOpportunities->map(fn($o)=>
         [
            'id' => $o->id,
            'title' => $o->title,
            'category' => optional($o->category)->name ?? 'عام',
            'organization' => $o->organization_name,
            'location' => $o->location,
            'education_level' => $o->education_level,
            'min_experience_years' => $o->min_experience_years,
            'required_skills' => is_array($o->required_skills) ? $o->required_skills : [],
            'deadline' => $o->deadline ? Carbon::parse($o->deadline)->format('Y-m-d') : null,
            'match_score' => $o->match_score . '%',
            'missing_skills' => $o->missing_skills,
        ])->toJson(JSON_UNESCAPED_UNICODE);

        $specificOppContext = ($opportunity && $match) ? json_encode([
            'id' => $opportunity->id,
            'title' => $opportunity->title,
            'description' => $opportunity->description,
            'organization' => $opportunity->organization_name,
            'location' => $opportunity->location,
            'education_level' => $opportunity->education_level,
            'min_experience_years' => $opportunity->min_experience_years,
            'required_skills' => is_array($opportunity->required_skills) ? $opportunity->required_skills : [],
            'deadline' => $opportunity->deadline ? Carbon::parse($opportunity->deadline)->format('Y-m-d') : null,
            'match_score' => $match['score'] . '%',
            'match_reasons' => $match['reasons'],
            'missing_skills' => $match['missing_skills'],
        ], JSON_UNESCAPED_UNICODE) : 'لا توجد فرصة محددة حالياً.';

        $systemPrompt = "أنت المساعد الذكي الرسمي لمنصة «فُرصة» لاكتشاف الوظائف والمنح والتدريبات.\n"
            . "تحدّث دائماً باللغة العربية بأسلوب مهني وودود ومختصر وواضح.\n"
            . "قواعد صارمة:\n"
            . "1. اعتمد فقط على بيانات المستخدم والفرص الحقيقية المرفقة.\n"
            . "2. لا تختلق فرصاً غير موجودة.\n"
            . "3. قدّم نصائح عملية ومختصرة.\n\n"
            . "بيانات المستخدم:\n{$userContext}\n\n"
            . "الفرصة المحددة:\n{$specificOppContext}\n\n"
            . "الفرص المتاحة:\n{$oppsSummary}";

        $messages = $validated['history'] ?? [];
        $messages[] = ['role' => 'user', 'content' => $validated['message']];

        // محاولة الاتصال بنموذج الذكاء الاصطناعي
        $aiReply = $this->callExternalAI($systemPrompt, $messages);

        if ($aiReply) {
            return response()->json([
                'reply' => $aiReply,
                'ai_powered' => true,
                'match' => $match,
                'suggested_opportunities' => $topOpportunities->take(3),
            ]);
        }

        // في حال عدم توفر مفتاح AI أو تعذر الاتصال، الرد الذكي المدمج (Fallback)
        return $this->fallbackReply($validated['message'], $userName, $user, $opportunity, $match, $topOpportunities);
    }

    public function generateCoverLetter(Request $request)
    {
        $validated = $request->validate([
            'opportunity_id' => 'required|exists:opportunities,id',
        ]);

        /** @var User|null $user */
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'يرجى تسجيل الدخول أولاً لتوليد رسالة التقديم.'], 401);
        }

        $opportunity = Opportunity::findOrFail($validated['opportunity_id']);

        $userSkillsArr = is_array($user->skills) ? $user->skills : [];
        $skills = implode('، ', $userSkillsArr);

        $prompt = "اسم المتقدم: {$user->name}\nالمؤهل: {$user->education_level}\nالتخصص: {$user->major}\nالمهارات: {$skills}\nالفرصة: {$opportunity->title}\nالجهة: {$opportunity->organization_name}";

        $systemPrompt = "أنت خبير توظيف. اكتب رسالة تقديم (Cover Letter) مهنية وموجزة باللغة العربية بين 80 و 130 كلمة بناءً على المعطيات وبدون مقدمات خارجية.";

        $letter = $this->callExternalAI($systemPrompt, [['role' => 'user', 'content' => $prompt]]);

        if (!$letter) {
            $letter = "السادة في {$opportunity->organization_name} المحترمين،\n"
                . "يسرني التقدم بطلبي لفرصة \"{$opportunity->title}\". أمتلك مؤهل {$user->education_level} في تخصص {$user->major} ولدي خبرة عملية في مجالات تشمل ({$skills}). أثق بقدرتي على تقديم إضافة نوعية لفريقكم والمساهمة في تحقيق أهدافكم بكل كفاءة.\n"
                . "مع فائق الاحترام والتقدير،\n{$user->name}";
        }

        return response()->json([
            'cover_letter' => trim($letter),
        ]);
    }

    // دالة المطابقة الذكية المدمجة لحماية الكود من الانهيار
    private function calculateMatch(Opportunity $opportunity, ?User $user): array
    {
        if (!$user) {
            return [
                'score' => 0,
                'matched_skills' => [],
                'missing_skills' => is_array($opportunity->required_skills) ? $opportunity->required_skills : [],
                'reasons' => ['سجّل الدخول لعرض نسبة توافقك الشخصية مع متطلبات الفرصة.'],
            ];
        }

        $userSkills = array_map('mb_strtolower', (array) ($user->skills ?? []));
        $reqSkills = array_map('mb_strtolower', (array) ($opportunity->required_skills ?? []));

        $matched = array_intersect($userSkills, $reqSkills);
        $missing = array_diff($reqSkills, $userSkills);

        $skillsScore = count($reqSkills) > 0 ? (count($matched) / count($reqSkills)) * 60 : 60;
        $expScore = (($user->experience_years ?? 0) >= ($opportunity->min_experience_years ?? 0)) ? 20 : 0;
        $eduScore = ($user->education_level === $opportunity->education_level || $opportunity->education_level === 'لا يشترط') ? 20 : 10;

        return [
            'score' => min(100, (int) round($skillsScore + $expScore + $eduScore)),
            'matched_skills' => array_values($matched),
            'missing_skills' => array_values($missing),
            'reasons' => [
                'المهارات المتطابقة: ' . count($matched) . ' من ' . count($reqSkills),
                'الخبرة المطلوبة: ' . ($expScore > 0 ? 'مستوفية' : 'تحتاج لمزيد من الخبرة'),
            ],
        ];
    }

    // استدعاء Gemini أو OpenAI مع معالجة الأخطاء
    private function callExternalAI(string $systemPrompt, array $messages): ?string
    {
        $apiKey = env('GEMINI_API_KEY');
        if (empty($apiKey)) {
            return null;
        }

        try {
            $contents = array_map(function ($msg) {
                return [
                    'role' => ($msg['role'] ?? 'user') === 'assistant' ? 'model' : 'user',
                    'parts' => [['text' => (string) ($msg['content'] ?? '')]],
                ];
            }, $messages);

            $response = Http::timeout(10)->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key={$apiKey}", [
                'systemInstruction' => [
                    'parts' => [['text' => $systemPrompt]],
                ],
                'contents' => $contents,
            ]);

            if ($response->successful()) {
                return $response->json('candidates.0.content.parts.0.text');
            }
        } catch (\Throwable $e) {
            Log::warning('AI Service Error: ' . $e->getMessage());
        }

        return null;
    }

    // ردود ذكية محلية في حال عدم الاتصال بـ API خارجي
    private function fallbackReply(string $rawMessage, string $userName, ?User $user, ?Opportunity $opportunity, ?array $match, $topOpportunities)
    {
        $message = mb_strtolower($rawMessage);

        if ($opportunity && $match) {
            $reqSkillsArr = is_array($opportunity->required_skills) ? $opportunity->required_skills : [];
            $skillsStr = implode('، ', $reqSkillsArr);
            $missingStr = count($match['missing_skills']) > 0
                ? 'المهارات المقترح اكتسابها: ' . implode('، ', $match['missing_skills'])
                : 'أنت تمتلك كافة المهارات المطلوبة!';

            return response()->json([
                'reply' => "نسبة توافقك مع \"{$opportunity->title}\" هي {$match['score']}%. المهارات المطلوبة: {$skillsStr}. {$missingStr}",
                'ai_powered' => false,
                'match' => $match,
            ]);
        }

        if (str_contains($message, 'فرص') || str_contains($message, 'اقترح') || str_contains($message, 'منح') || str_contains($message, 'وظائف')) {
            $listText = $topOpportunities->take(3)->map(fn($o) => "• {$o->title} (الجهة: {$o->organization_name})")->implode("\n");
            return response()->json([
                'reply' => $listText ? "إليك أبرز الفرص المتاحة حالياً:\n{$listText}" : 'لا توجد فرص متاحة حالياً.',
                'ai_powered' => false,
                'suggested_opportunities' => $topOpportunities->take(3),
            ]);
        }

        if (str_contains($message, 'مهارات') || str_contains($message, 'اتعلم') || str_contains($message, 'انصحني')) {
            return response()->json([
                'reply' => "أنصحك بتعلم مهارات تطوير الويب الأساسية مثل Vue.js و Tailwind CSS، بالإضافة إلى لغات تحليل البيانات مثل Python و SQL، فهي الأكثر طلباً حالياً في الفرص المعروضة.",
                'ai_powered' => false,
            ]);
        }

        return response()->json([
            'reply' => "مرحباً بك يا {$userName}! أنا المساعد الذكي لمنصة «فُرصة». يمكنك سؤالي عن اقتراح أفضل الفرص المتاحة لك، أو الاستفسار عن المهارات المطلوبة لسوق العمل.",
            'ai_powered' => false,
            'suggested_opportunities' => $topOpportunities->take(3),
        ]);
    }
}