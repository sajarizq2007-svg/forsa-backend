<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    // إنشاء حساب جديد (FR-01)
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => 'nullable|in:user,provider',
            'phone' => 'nullable|string|max:30',
            'education_level' => 'nullable|string',
            'major' => 'nullable|string',
            'experience_years' => 'nullable|integer|min:0',
            'location' => 'nullable|string',
            'skills' => 'nullable|array',
            'interests' => 'nullable|array',
            'company_name' => 'nullable|string',
            'bio' => 'nullable|string',
        ]);

        /** @var User $user */
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'] ?? 'user',
            'phone' => $validated['phone'] ?? null,
            'education_level' => $validated['education_level'] ?? null,
            'major' => $validated['major'] ?? null,
            'experience_years' => $validated['experience_years'] ?? 0,
            'location' => $validated['location'] ?? null,
            'skills' => $validated['skills'] ?? [],
            'interests' => $validated['interests'] ?? [],
            'company_name' => $validated['company_name'] ?? null,
            'bio' => $validated['bio'] ?? null,
        ]);

        $token = $user->createToken('forsa_auth_token')->plainTextToken;

        return response()->json([
            'message' => 'تم إنشاء الحساب بنجاح',
            'token' => $token,
            'user' => $user,
        ], 201);
    }

    // تسجيل الدخول (FR-02)
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        /** @var User|null $user */
        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['بيانات الاعتماد المدخلة غير صحيحة.'],
            ]);
        }

        $token = $user->createToken('forsa_auth_token')->plainTextToken;

        return response()->json([
            'message' => 'تم تسجيل الدخول بنجاح',
            'token' => $token,
            'user' => $user,
        ]);
    }

    // بيانات الملف الشخصي (FR-06 إلى FR-10)
    public function profile(Request $request)
    {
        return response()->json($request->user());
    }

    // تحديث الملف الشخصي والمهارات (FR-10)
    public function updateProfile(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'nullable|string',
            'education_level' => 'nullable|string',
            'major' => 'nullable|string',
            'experience_years' => 'nullable|integer|min:0',
            'location' => 'nullable|string',
            'skills' => 'nullable|array',
            'interests' => 'nullable|array',
            'company_name' => 'nullable|string',
            'bio' => 'nullable|string',
        ]);

        $user->update($validated);

        return response()->json([
            'message' => 'تم تحديث الملف الشخصي والمهارات بنجاح',
            'user' => $user->fresh(),
        ]);
    }

    // رفع الصورة الشخصية عبر multipart/form-data
    public function uploadAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'avatar.required' => 'يرجى اختيار صورة.',
            'avatar.image' => 'الملف المختار يجب أن يكون صورة صالحة.',
            'avatar.mimes' => 'الصيغ المدعومة هي: jpg, jpeg, png, webp.',
            'avatar.max' => 'حجم الصورة يجب ألا يتجاوز 2 ميجابايت.',
        ]);

        /** @var User $user */
        $user = $request->user();

        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $path = $request->file('avatar')->store('avatars', 'public');
        $user->update(['avatar' => $path]);

        return response()->json([
            'message' => 'تم رفع الصورة بنجاح',
            'avatar_url' => asset('storage/' . $path),
            'user' => $user->fresh(),
        ]);
    }

    // تسجيل الخروج (FR-05)
    public function logout(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json([
            'message' => 'تم تسجيل الخروج بنجاح',
        ]);
    }
}