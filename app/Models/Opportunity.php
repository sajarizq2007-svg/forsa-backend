<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Opportunity extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider_id',
        'category_id',
        'title',
        'description',
        'organization_name',
        'location',
        'is_remote',
        'education_level',
        'field',
        'min_experience_years',
        'required_skills',
        'interests',
        'publish_date',
        'deadline',
        'apply_url',
        'status',
        'rejection_reason',
        'views_count',
    ];

    protected $casts = [
        'required_skills' => 'array',
        'interests' => 'array',
        'is_remote' => 'boolean',
        'publish_date' => 'date',
        'deadline' => 'date',
        'min_experience_years' => 'integer',
        'views_count' => 'integer',
    ];

    // الناشر (مقدم الفرصة)
    public function provider()
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    // تصنيف الفرصة
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // المستخدمين الذين حفظوا الفرصة
    public function savedByUsers()
    {
        return $this->belongsToMany(User::class, 'saved_opportunities')->withTimestamps();
    }

    // طلبات متابعة التقديم
    public function applications()
    {
        return $this->hasMany(OpportunityApplication::class);
    }

    // البلاغات
    public function reports()
    {
        return $this->hasMany(OpportunityReport::class);
    }

    // Scope لجلب الفرص المعتمدة فقط للعامة (BR-04 و BR-11)
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }
}