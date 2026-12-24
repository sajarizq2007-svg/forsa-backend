<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'education_level',
        'major',
        'experience_years',
        'location',
        'skills',
        'interests',
        'company_name',
        'bio',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = ['avatar_url'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'skills' => 'array',
            'interests' => 'array',
            'experience_years' => 'integer',
        ];
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar ? asset('storage/' . $this->avatar) : null;
    }

    public function savedOpportunities()
    {
        return $this->belongsToMany(Opportunity::class, 'saved_opportunities')->withTimestamps();
    }

    public function applications()
    {
        return $this->hasMany(OpportunityApplication::class);
    }

    public function opportunities()
    {
        return $this->hasMany(Opportunity::class, 'provider_id');
    }
}