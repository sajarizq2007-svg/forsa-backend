<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Opportunity;
use App\Models\OpportunityApplication;
use App\Models\OpportunityReport;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    private function checkAdmin(Request $request)
    {
        $user = $request->user();
        if (!$user || !in_array($user->role, ['admin', 'super_admin'])) {
            abort(403, 'غير مصرح لك بالوصول إلى لوحة الإدارة.');
        }
        return $user;
    }

    public function getStats(Request $request)
    {
        $this->checkAdmin($request);

        $opportunitiesByCategory = DB::table('categories')
            ->leftJoin('opportunities', 'categories.id', '=', 'opportunities.category_id')
            ->select('categories.id', 'categories.name', DB::raw('COUNT(opportunities.id) as total'))
            ->groupBy('categories.id', 'categories.name')
            ->get();

        return response()->json([
            'total_accounts' => User::count(),
            'total_users' => User::where('role', 'user')->count(),
            'total_providers' => User::where('role', 'provider')->count(),
            'total_admins' => User::whereIn('role', ['admin', 'super_admin'])->count(),
            'total_opportunities' => Opportunity::count(),
            'approved_opportunities' => Opportunity::where('status', 'approved')->count(),
            'pending_opportunities' => Opportunity::where('status', 'pending')->count(),
            'rejected_opportunities' => Opportunity::where('status', 'rejected')->count(),
            'closed_opportunities' => Opportunity::where('status', 'closed')->count(),
            'total_applications' => OpportunityApplication::count(),
            'accepted_applications' => OpportunityApplication::where('status', 'accepted')->count(),
            'pending_reports' => OpportunityReport::where('status', 'pending')->count(),
            'total_categories' => Category::count(),
            'opportunities_by_category' => $opportunitiesByCategory,
        ]);
    }

    public function publicStats()
    {
        return response()->json([
            'approved_opportunities' => Opportunity::where('status', 'approved')->count(),
            'total_providers' => User::where('role', 'provider')->count(),
            'total_users' => User::where('role', 'user')->count(),
            'total_categories' => Category::count(),
        ]);
    }

    // جلب كل الفرص للمدير
    public function allOpportunities(Request $request)
    {
        $this->checkAdmin($request);

        $query = Opportunity::with(['category', 'provider:id,name,email']);

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('organization_name', 'like', "%{$q}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        return response()->json($query->latest()->paginate(20));
    }

    // إضافة فرصة بواسطة المدير
    public function storeOpportunity(Request $request)
    {
        $user = $this->checkAdmin($request);

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'organization_name' => 'required|string|max:255',
            'location' => 'required|string|max:255',
            'is_remote' => 'nullable|boolean',
            'education_level' => 'required|string|max:255',
            'field' => 'nullable|string|max:255',
            'min_experience_years' => 'nullable|integer|min:0',
            'required_skills' => 'required|array|min:1',
            'deadline' => 'required|date',
            'apply_url' => 'nullable|string',
            'status' => 'nullable|in:approved,pending,rejected,closed',
        ]);

        $opportunity = Opportunity::create([
            'provider_id' => $user->id,
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'organization_name' => $validated['organization_name'],
            'location' => $validated['location'],
            'is_remote' => $validated['is_remote'] ?? false,
            'education_level' => $validated['education_level'],
            'field' => $validated['field'] ?? 'عام',
            'min_experience_years' => $validated['min_experience_years'] ?? 0,
            'required_skills' => $validated['required_skills'],
            'interests' => [],
            'publish_date' => now(),
            'deadline' => $validated['deadline'],
            'apply_url' => $validated['apply_url'] ?? '',
            'status' => $validated['status'] ?? 'approved',
        ]);

        return response()->json([
            'message' => 'تم إضافة الفرصة بنجاح',
            'opportunity' => $opportunity->load('category')
        ], 201);
    }

    // تعديل فرصة
    public function updateOpportunity(Request $request, $id)
    {
        $this->checkAdmin($request);

        $opportunity = Opportunity::findOrFail($id);

        $validated = $request->validate([
            'category_id' => 'sometimes|exists:categories,id',
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'organization_name' => 'sometimes|string|max:255',
            'location' => 'sometimes|string|max:255',
            'is_remote' => 'nullable|boolean',
            'education_level' => 'sometimes|string|max:255',
            'field' => 'nullable|string|max:255',
            'min_experience_years' => 'nullable|integer|min:0',
            'required_skills' => 'sometimes|array',
            'deadline' => 'sometimes|date',
            'apply_url' => 'nullable|string',
            'status' => 'sometimes|in:approved,pending,rejected,closed',
        ]);

        $opportunity->update($validated);

        return response()->json([
            'message' => 'تم تحديث الفرصة بنجاح',
            'opportunity' => $opportunity->fresh('category')
        ]);
    }

    // حذف فرصة
    public function destroyOpportunity(Request $request, $id)
    {
        $this->checkAdmin($request);
        $opportunity = Opportunity::findOrFail($id);
        $opportunity->delete();
        return response()->json(['message' => 'تم حذف الفرصة بنجاح']);
    }

    // جلب المستخدمين
    public function usersList(Request $request)
    {
        $this->checkAdmin($request);

        $query = User::select('id', 'name', 'email', 'role', 'phone', 'location', 'created_at');

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        if ($request->filled('role') && $request->role !== 'all') {
            $query->where('role', $request->role);
        }

        return response()->json($query->latest()->paginate(15));
    }

    // تغيير صلاحية مستخدم
    public function updateUserRole(Request $request, $id)
    {
        $admin = $this->checkAdmin($request);
        if ($admin->role !== 'super_admin') {
            abort(403, 'تعديل الصلاحيات مخصص للمدير الأعلى فقط.');
        }

        $validated = $request->validate([
            'role' => 'required|in:user,provider,admin,super_admin',
        ]);

        $user = User::findOrFail($id);
        $user->update(['role' => $validated['role']]);

        return response()->json(['message' => 'تم تعديل الصلاحية بنجاح', 'user' => $user]);
    }

    // حذف مستخدم
    public function destroyUser(Request $request, $id)
    {
        $admin = $this->checkAdmin($request);
        $user = User::findOrFail($id);

        if ($user->id === $admin->id) {
            return response()->json(['message' => 'لا يمكنك حذف حسابك الحالي.'], 422);
        }

        $user->delete();
        return response()->json(['message' => 'تم حذف المستخدم بنجاح']);
    }
}