<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Opportunity;
use App\Models\OpportunityApplication;
use Illuminate\Http\Request;

class ProviderOpportunityController extends Controller
{
    private function checkProvider(Request $request)
    {
        if (!in_array($request->user()->role, ['provider', 'admin', 'super_admin'])) {
            abort(403, 'غير مصرح لك بالوصول إلى لوحة مقدمي الفرص.');
        }
    }

    // عرض فرص مقدم الفرصة الحالي فقط
    public function index(Request $request)
    {
        $this->checkProvider($request);

        $opportunities = Opportunity::where('provider_id', $request->user()->id)
            ->with('category')
            ->withCount('applications')
            ->latest()
            ->get();

        return response()->json($opportunities);
    }

    // إضافة فرصة جديدة (تدخل بحالة pending للمراجعة وفق BR-11)
    public function store(Request $request)
    {
        $this->checkProvider($request);

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'organization_name' => 'nullable|string|max:255',
            'location' => 'required|string|max:255',
            'is_remote' => 'boolean',
            'education_level' => 'required|string|max:255',
            'field' => 'nullable|string|max:255',
            'min_experience_years' => 'nullable|integer|min:0',
            'required_skills' => 'required|array|min:1',
            'interests' => 'nullable|array',
            'deadline' => 'required|date|after_or_equal:today', // منع تاريخ منتهي (SRS 15)
            'apply_url' => 'nullable|url',
        ], [
            'deadline.after_or_equal' => 'لا يمكن أن يكون آخر موعد للتقديم في الماضي.',
        ]);

        $opportunity = Opportunity::create([
            'provider_id' => $request->user()->id,
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'organization_name' => $validated['organization_name'] ?? $request->user()->company_name ?? $request->user()->name,
            'location' => $validated['location'],
            'is_remote' => $validated['is_remote'] ?? false,
            'education_level' => $validated['education_level'],
            'field' => $validated['field'] ?? 'تخصصات متعددة',
            'min_experience_years' => $validated['min_experience_years'] ?? 0,
            'required_skills' => $validated['required_skills'],
            'interests' => $validated['interests'] ?? [],
            'publish_date' => now(),
            'deadline' => $validated['deadline'],
            'apply_url' => $validated['apply_url'] ?? '',
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'تم إرسال الفرصة بنجاح، وهي الآن بانتظار موافقة الإدارة.',
            'opportunity' => $opportunity
        ], 201);
    }

    // تعديل فرصة (فقط إذا كان يملكها BR-06)
    public function update(Request $request, $id)
    {
        $this->checkProvider($request);

        $opportunity = Opportunity::where('id', $id)
            ->where('provider_id', $request->user()->id)
            ->firstOrFail();

        $validated = $request->validate([
            'category_id' => 'sometimes|exists:categories,id',
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'organization_name' => 'sometimes|string|max:255',
            'location' => 'sometimes|string|max:255',
            'is_remote' => 'boolean',
            'education_level' => 'sometimes|string|max:255',
            'field' => 'nullable|string|max:255',
            'min_experience_years' => 'nullable|integer|min:0',
            'required_skills' => 'sometimes|array',
            'interests' => 'nullable|array',
            'deadline' => 'sometimes|date|after_or_equal:today',
            'apply_url' => 'nullable|url',
            'status' => 'sometimes|in:closed', // يسمح للمزود بإغلاق الفرصة فقط
        ]);

        $opportunity->update($validated);

        return response()->json([
            'message' => 'تم تحديث بيانات الفرصة بنجاح',
            'opportunity' => $opportunity
        ]);
    }

    // حذف فرصة (فقط إذا كان يملكها BR-06)
    public function destroy(Request $request, $id)
    {
        $this->checkProvider($request);

        $opportunity = Opportunity::where('id', $id)
            ->where('provider_id', $request->user()->id)
            ->firstOrFail();

        $opportunity->delete();

        return response()->json(['message' => 'تم حذف الفرصة بنجاح']);
    }

    // عرض المتقدمين على فرصة معينة لمقدم الفرصة
    public function applicants(Request $request, $id)
    {
        $this->checkProvider($request);

        $opportunity = Opportunity::where('id', $id)
            ->where('provider_id', $request->user()->id)
            ->firstOrFail();

        $applications = OpportunityApplication::where('opportunity_id', $opportunity->id)
            ->with('user:id,name,email,education_level,major,experience_years,skills')
            ->latest()
            ->get();

        return response()->json([
            'opportunity' => $opportunity,
            'applications' => $applications
        ]);
    }

    // تحديث حالة طلب متقدم من قبل مقدم الفرصة
    public function updateApplicantStatus(Request $request, $applicationId)
    {
        $this->checkProvider($request);

        $application = OpportunityApplication::with('opportunity')->findOrFail($applicationId);

        if ($application->opportunity->provider_id !== $request->user()->id) {
            abort(403, 'غير مصرح لك بتعديل هذا الطلب.');
        }

        $validated = $request->validate([
            'status' => 'required|in:under_review,accepted,rejected',
        ]);

        $application->update([
            'status' => $validated['status'],
            'status_updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'تم تحديث حالة المتقدم بنجاح',
            'application' => $application
        ]);
    }
}