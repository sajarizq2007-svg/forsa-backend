<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Opportunity;
use App\Models\OpportunityApplication;
use App\Models\OpportunityReport;
use App\Services\SmartMatchingService;
use Illuminate\Http\Request;

class OpportunityController extends Controller
{
    // عرض وبحث وتصفية الفرص العامة (FR-11 إلى FR-23)
    public function index(Request $request)
    {
        $query = Opportunity::approved()->with('category');

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhere('organization_name', 'like', "%{$q}%");
            });
        }

        if ($request->filled('category_id') && $request->category_id !== 'all') {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('location')) {
            $query->where('location', 'like', "%{$request->location}%");
        }

        if ($request->filled('education_level')) {
            $query->where('education_level', $request->education_level);
        }

        $sortBy = $request->get('sort', 'newest');
        if ($sortBy === 'deadline') {
            $query->orderBy('deadline', 'asc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        return response()->json($query->paginate(12));
    }

    // تفاصيل فرصة معينة مع حماية الفرص غير المعتمدة (FR-12 و BR-04)
    public function show(Request $request, $id)
    {
        $opportunity = Opportunity::with(['category', 'provider:id,name,company_name'])->findOrFail($id);

        $user = $request->user('sanctum');
        if ($opportunity->status !== 'approved') {
            if (!$user || ($user->id !== $opportunity->provider_id && !in_array($user->role, ['admin', 'super_admin']))) {
                abort(404, 'هذه الفرصة غير متاحة للعرض.');
            }
        }

        $opportunity->increment('views_count');

        return response()->json($opportunity);
    }

    // جلب نتيجة المطابقة لفرصة معينة للمستخدم الحالي (FR-26/27/28)
    public function getMatchDetails(Request $request, $id, SmartMatchingService $matchingService)
    {
        $opportunity = Opportunity::findOrFail($id);
        $match = $matchingService->calculateMatch($opportunity, $request->user());

        return response()->json($match);
    }

    // جلب الفرص المقترحة المبنية على أعلى نسبة مطابقة (FR-29)
    public function recommended(Request $request, SmartMatchingService $matchingService)
    {
        $user = $request->user();
        $opportunities = Opportunity::approved()->with('category')->get();

        $recommended = $opportunities->map(function ($opp) use ($matchingService, $user) {
            $match = $matchingService->calculateMatch($opp, $user);
            $opp->match_score = $match['score'];
            $opp->match_reasons = $match['reasons'];
            $opp->missing_skills = $match['missing_skills'];
            return $opp;
        })
        ->filter(fn($opp) => $opp->match_score >= 40)
        ->sortByDesc('match_score')
        ->values();

        return response()->json($recommended);
    }

    // حفظ / إزالة الفرصة من المفضلة (FR-37/38)
    public function toggleSave(Request $request, $id)
    {
        $opportunity = Opportunity::findOrFail($id);
        $user = $request->user();
        $isSaved = $user->savedOpportunities()->where('opportunity_id', $opportunity->id)->exists();

        if ($isSaved) {
            $user->savedOpportunities()->detach($opportunity->id);
            return response()->json(['message' => 'تمت إزالة الفرصة من المحفوظات', 'saved' => false]);
        }

        $user->savedOpportunities()->attach($opportunity->id);
        return response()->json(['message' => 'تم حفظ الفرصة في المفضلة', 'saved' => true]);
    }

    // عرض الفرص المحفوظة
    public function getSavedOpportunities(Request $request)
    {
        $saved = $request->user()->savedOpportunities()->with('category')->get();
        return response()->json($saved);
    }

    // التقديم على الفرصة عبر الفورم
    public function apply(Request $request, $id)
    {
        $opportunity = Opportunity::approved()->findOrFail($id);

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:30',
            'experience_years' => 'nullable|integer|min:0',
            'cover_letter' => 'required|string|min:20',
            'portfolio_url' => 'nullable|url|max:255',
            'cv' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
            'notes' => 'nullable|string',
        ], [
            'cover_letter.min' => 'يرجى كتابة رسالة تقديم لا تقل عن 20 حرفاً.',
            'cv.mimes' => 'يجب أن تكون السيرة الذاتية بصيغة PDF أو Word.',
        ]);

        $cvPath = null;
        if ($request->hasFile('cv')) {
            $cvPath = $request->file('cv')->store('cvs', 'public');
        }

        $existing = OpportunityApplication::where('user_id', $request->user()->id)
            ->where('opportunity_id', $opportunity->id)
            ->first();

        $application = OpportunityApplication::updateOrCreate(
            ['user_id' => $request->user()->id, 'opportunity_id' => $opportunity->id],
            [
                'full_name' => $validated['full_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'experience_years' => $validated['experience_years'] ?? 0,
                'cover_letter' => $validated['cover_letter'],
                'portfolio_url' => $validated['portfolio_url'] ?? null,
                'cv_path' => $cvPath ?? ($existing->cv_path ?? null),
                'notes' => $validated['notes'] ?? null,
                'status' => 'applied',
                'applied_at' => now(),
                'status_updated_at' => now(),
            ]
        );

        return response()->json([
            'message' => 'تم إرسال طلب التقديم على الفرصة بنجاح!',
            'application' => $application->load('opportunity.category'),
        ], 201);
    }

    // تحديث حالة التقديم اليدوي ومتابعة الطلب (FR-40/41)
    public function updateApplicationStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:not_applied,applied,under_review,accepted,rejected',
            'notes' => 'nullable|string',
        ]);

        $application = OpportunityApplication::updateOrCreate(
            ['user_id' => $request->user()->id, 'opportunity_id' => $id],
            [
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
                'status_updated_at' => now(),
            ]
        );

        return response()->json([
            'message' => 'تم تحديث حالة التقديم بنجاح',
            'application' => $application
        ]);
    }

    // جلب جميع طلبات المتابعة للمستخدم
    public function getApplicationsTracker(Request $request)
    {
        $applications = OpportunityApplication::where('user_id', $request->user()->id)
            ->with('opportunity.category')
            ->orderByDesc('applied_at')
            ->orderByDesc('status_updated_at')
            ->get();

        return response()->json($applications);
    }

    // إرسال بلاغ عن فرصة مخالفة
    public function report(Request $request, $id)
    {
        $opportunity = Opportunity::findOrFail($id);

        $validated = $request->validate([
            'reason' => 'required|string|min:10|max:500',
        ]);

        OpportunityReport::create([
            'user_id' => $request->user()->id,
            'opportunity_id' => $opportunity->id,
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return response()->json(['message' => 'تم استلام بلاغك وستتم مراجعته من قبل الإدارة.'], 201);
    }
}