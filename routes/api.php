<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\OpportunityController;
use App\Http\Controllers\Api\ProviderOpportunityController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AIAssistantController;

/*
|--------------------------------------------------------------------------
| المسارات العامة (بدون تسجيل دخول - الزائر)
|--------------------------------------------------------------------------
*/
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/public-stats', [AdminController::class, 'publicStats']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/opportunities', [OpportunityController::class, 'index']);
Route::get('/opportunities/{id}', [OpportunityController::class, 'show']);

/*
|--------------------------------------------------------------------------
| المسارات المحمية للمستخدمين المسجلين (Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    // إدارة الحساب والملف الشخصي ورفع الصورة
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user/profile', [AuthController::class, 'profile']);
    Route::put('/user/profile', [AuthController::class, 'updateProfile']);
    Route::post('/user/avatar', [AuthController::class, 'uploadAvatar']);

    // المطابقة الذكية والترشيحات
    Route::get('/opportunities/{id}/match', [OpportunityController::class, 'getMatchDetails']);
    Route::get('/user/recommended-opportunities', [OpportunityController::class, 'recommended']);

    // حفظ الفرص والتقديم عبر الفورم ومتابعة الطلبات
    Route::post('/opportunities/{id}/toggle-save', [OpportunityController::class, 'toggleSave']);
    Route::get('/user/saved-opportunities', [OpportunityController::class, 'getSavedOpportunities']);
    Route::post('/opportunities/{id}/apply', [OpportunityController::class, 'apply']);
    Route::post('/opportunities/{id}/apply-status', [OpportunityController::class, 'updateApplicationStatus']);
    Route::get('/user/applications', [OpportunityController::class, 'getApplicationsTracker']);
    Route::post('/opportunities/{id}/report', [OpportunityController::class, 'report']);

    // المساعد الذكي وتوليد رسالة التقديم (AI)
    Route::post('/ai-assistant/chat', [AIAssistantController::class, 'chat']);
    Route::post('/ai-assistant/cover-letter', [AIAssistantController::class, 'generateCoverLetter']);

    // مسارات مقدمي الفرص
    Route::prefix('provider')->group(function () {
        Route::get('/opportunities', [ProviderOpportunityController::class, 'index']);
        Route::post('/opportunities', [ProviderOpportunityController::class, 'store']);
        Route::put('/opportunities/{id}', [ProviderOpportunityController::class, 'update']);
        Route::delete('/opportunities/{id}', [ProviderOpportunityController::class, 'destroy']);
        Route::get('/opportunities/{id}/applicants', [ProviderOpportunityController::class, 'applicants']);
        Route::put('/applications/{applicationId}/status', [ProviderOpportunityController::class, 'updateApplicantStatus']);
    });

    // مسارات لوحة الإدارة
    Route::prefix('admin')->group(function () {
        Route::get('/stats', [AdminController::class, 'getStats']);
        Route::get('/pending-opportunities', [AdminController::class, 'pendingOpportunities']);
        Route::put('/opportunities/{id}/status', [AdminController::class, 'updateOpportunityStatus']);

        Route::get('/users', [AdminController::class, 'usersList']);
        Route::post('/users', [AdminController::class, 'storeUser']);
        Route::put('/users/{id}/role', [AdminController::class, 'updateUserRole']);
        Route::delete('/users/{id}', [AdminController::class, 'destroyUser']);

        Route::post('/categories', [AdminController::class, 'storeCategory']);
        Route::get('/reports', [AdminController::class, 'reportsList']);
        Route::put('/reports/{id}/resolve', [AdminController::class, 'resolveReport']);
    });
});// مسارات لوحة الإدارة
    Route::prefix('admin')->group(function () {
        Route::get('/stats', [AdminController::class, 'getStats']);
        Route::get('/pending-opportunities', [AdminController::class, 'pendingOpportunities']);
        Route::put('/opportunities/{id}/status', [AdminController::class, 'updateOpportunityStatus']);

        // --- صلاحيات إدارة الفرص (عرض الكل، إضافة، تعديل، حذف) ---
        Route::get('/opportunities', [AdminController::class, 'allOpportunities']);
        Route::post('/opportunities', [AdminController::class, 'storeOpportunity']);
        Route::put('/opportunities/{id}', [AdminController::class, 'updateOpportunity']);
        Route::delete('/opportunities/{id}', [AdminController::class, 'destroyOpportunity']);

        Route::get('/users', [AdminController::class, 'usersList']);
        Route::post('/users', [AdminController::class, 'storeUser']);
        Route::put('/users/{id}/role', [AdminController::class, 'updateUserRole']);
        Route::delete('/users/{id}', [AdminController::class, 'destroyUser']);

        Route::post('/categories', [AdminController::class, 'storeCategory']);
        Route::get('/reports', [AdminController::class, 'reportsList']);
        Route::put('/reports/{id}/resolve', [AdminController::class, 'resolveReport']);
    });